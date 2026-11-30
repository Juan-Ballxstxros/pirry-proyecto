<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Ciclo de vida del pago de un pedido con PayPal:
 *  - iniciarPagoEnLinea(): crea la orden en PayPal y devuelve la URL de pago.
 *  - capturarYAplicar():   al volver el cliente, cobra la orden y actualiza el pedido.
 *  - registrarPagoManual(): pedidos de efectivo, al marcarlos como entregados.
 * Cuando un pedido queda pagado se le asigna número de factura y se envía por correo.
 */
class PagoService
{
    public function __construct(
        private PayPalService $paypal,
        private FacturaService $facturas,
    ) {}

    /** Crea la orden en PayPal y devuelve la URL a la que hay que redirigir al cliente. */
    public function iniciarPagoEnLinea(Order $pedido): string
    {
        $orden = $this->paypal->crearOrden($pedido);

        $pedido->update([
            'pago_referencia' => $orden['id'],   // id de la orden de PayPal
            'pago_transaccion_id' => null,
            'estado_pago' => 'pendiente',
        ]);

        return $orden['url'];
    }

    /**
     * El cliente volvió de PayPal con ?token=<orden>: se captura (cobra) y se aplica al pedido.
     * Es idempotente: recargar la página no cobra dos veces.
     */
    public function capturarYAplicar(Order $pedido, string $ordenId): Order
    {
        // Solo cuenta la orden del intento más reciente de ESTE pedido.
        if (! $pedido->esPagoEnLinea() || $pedido->pago_referencia !== $ordenId) {
            return $pedido;
        }

        if ($pedido->estaPagado()) {
            $this->facturas->enviarSiPendiente($pedido); // reintenta el correo si falló antes

            return $pedido;
        }

        $resultado = $this->paypal->capturarOrden($ordenId);

        // La orden capturada debe ser la de este pedido.
        if ($resultado['custom_id'] !== null && $resultado['custom_id'] !== $pedido->codigo) {
            Log::warning('PayPal: la orden no corresponde al pedido', [
                'pedido' => $pedido->codigo, 'orden' => $ordenId,
            ]);

            return $pedido;
        }

        return $this->registrarResultado($pedido, $resultado['estado'], $resultado['captura_id']);
    }

    /** Pedidos NO en línea (efectivo/mostrador): al entregarse se da por cobrado y se factura. */
    public function registrarPagoManual(Order $pedido): void
    {
        if ($pedido->esPagoEnLinea() || $pedido->estaPagado()) {
            return;
        }

        $pedido->update([
            'estado_pago' => 'aprobado',
            'pago_metodo' => $pedido->forma_pago,
            'pago_fecha' => now(),
            'factura_numero' => $pedido->factura_numero ?? $this->numeroFactura($pedido),
            'factura_fecha' => now(),
        ]);

        $this->facturas->enviarSiPendiente($pedido);
    }

    private function registrarResultado(Order $pedido, string $estadoPago, ?string $capturaId): Order
    {
        $pedido = DB::transaction(function () use ($pedido, $estadoPago, $capturaId) {
            $actual = Order::lockForUpdate()->find($pedido->id);

            if ($actual->estaPagado()) {
                return $actual;
            }

            $datos = [
                'estado_pago' => $estadoPago,
                'pago_transaccion_id' => $capturaId,
                'pago_metodo' => 'PAYPAL',
            ];

            if ($estadoPago === 'aprobado') {
                $datos += [
                    'pago_fecha' => now(),
                    'factura_numero' => $this->numeroFactura($actual),
                    'factura_fecha' => now(),
                ];

                if ($actual->estado === 'cancelado') {
                    Log::warning('PayPal: pago aprobado en un pedido CANCELADO (revisar devolución)', [
                        'pedido' => $actual->codigo, 'captura' => $capturaId,
                    ]);
                }
            }

            $actual->update($datos);

            // Pago aprobado: el pedido pasa de "pendiente" a "confirmado" y queda en el historial.
            if ($estadoPago === 'aprobado' && $actual->estado === 'pendiente') {
                $actual->update(['estado' => 'confirmado']);
                $actual->registrarCambioEstado('confirmado', null, 'pendiente');
            }

            return $actual;
        });

        if ($pedido->estaPagado()) {
            $this->facturas->enviarSiPendiente($pedido);
        }

        return $pedido;
    }

    /** Consecutivo interno basado en el id del pedido: FAC-000012. */
    private function numeroFactura(Order $pedido): string
    {
        return 'FAC-'.str_pad((string) $pedido->id, 6, '0', STR_PAD_LEFT);
    }
}
