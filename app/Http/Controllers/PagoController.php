<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PagoService;
use App\Services\PayPalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Pagos en línea con PayPal.
 *  - resultado(): a donde vuelve el cliente desde PayPal (?token=<orden>). Aquí se
 *                 captura (cobra) la orden. Con ?cancelado=1 el cliente canceló y no se cobra.
 *  - pagar():     reintentar el pago de un pedido pendiente / rechazado.
 */
class PagoController extends Controller
{
    public function resultado(Request $request, PagoService $pagos)
    {
        $pedido = null;
        $errorConsulta = false;
        $cancelado = $request->boolean('cancelado');
        $token = trim((string) $request->query('token', ''));

        if ($token !== '') {
            // Solo el DUEÑO del pedido puede ver / cobrar esta orden.
            $pedido = Order::where('pago_referencia', $token)
                ->where('id_usuario', Auth::id())
                ->first();

            if ($pedido && ! $cancelado) {
                try {
                    $pedido = $pagos->capturarYAplicar($pedido, $token);
                } catch (Throwable $e) {
                    report($e);
                    $errorConsulta = true;
                }
            }
        }

        // Sin token válido: se muestra el último pedido en línea del cliente.
        $pedido ??= Order::where('id_usuario', Auth::id())
            ->where('forma_pago', 'online')
            ->orderByDesc('id')
            ->first();

        return view('pagos.resultado', [
            'pedido' => $pedido,
            'errorConsulta' => $errorConsulta,
            'cancelado' => $cancelado,
        ]);
    }

    public function pagar(Order $pedido, PayPalService $paypal, PagoService $pagos)
    {
        abort_unless((int) $pedido->id_usuario === (int) Auth::id(), 404);

        if (! $pedido->esPagoEnLinea() || $pedido->estaPagado() || $pedido->estado === 'cancelado') {
            return redirect()->route('mis-pedidos')
                ->with('error', 'Este pedido no tiene un pago pendiente.');
        }

        if (! $paypal->configurado()) {
            return redirect()->route('mis-pedidos')
                ->with('error', 'El pago en línea no está disponible por el momento.');
        }

        try {
            return redirect()->away($pagos->iniciarPagoEnLinea($pedido));
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('mis-pedidos')
                ->with('error', 'No se pudo conectar con PayPal. Intenta de nuevo en unos minutos.');
        }
    }
}
