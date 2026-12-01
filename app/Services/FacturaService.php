<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Arma la factura / comprobante de un pedido pagado, la genera en PDF y la
 * envía por correo (Gmail API, vía GmailMailer).
 *
 * El PDF se genera con barryvdh/laravel-dompdf (composer require barryvdh/laravel-dompdf).
 * Si el paquete no está instalado, el correo se envía igual con la factura
 * en el cuerpo del mensaje, sin adjunto.
 */
class FacturaService
{
    private const METODOS = [
        'PAYPAL' => 'PayPal',
        'CARD' => 'Tarjeta',
        'NEQUI' => 'Nequi',
        'PSE' => 'PSE',
        'BANCOLOMBIA_TRANSFER' => 'Transferencia Bancolombia',
        'BANCOLOMBIA_COLLECT' => 'Corresponsal Bancolombia',
        'BANCOLOMBIA_QR' => 'QR Bancolombia',
        'DAVIPLATA' => 'Daviplata',
        'efectivo' => 'Efectivo',
        'tarjeta' => 'Tarjeta',
        'transferencia' => 'Transferencia',
        'nequi' => 'Nequi',
        'daviplata' => 'Daviplata',
    ];

    public function __construct(
        private GmailMailer $mailer,
        private NotificacionesClient $notificaciones,
    ) {}

    /**
     * Datos de la factura, compartidos por el correo y el PDF.
     *
     * @return array<string, mixed>
     */
    public function datos(Order $pedido): array
    {
        $pedido->loadMissing(['usuario', 'items.producto']);

        $pct = (float) config('facturacion.impuesto_porcentaje', 0);
        $total = (float) $pedido->total;
        $base = $pct > 0 ? round($total / (1 + $pct / 100), 2) : $total;

        return [
            'numero' => $pedido->factura_numero,
            'fecha' => $pedido->factura_fecha ?? now(),
            'pedido' => $pedido->codigo,
            'emisor' => config('facturacion.emisor'),
            'leyenda' => config('facturacion.leyenda'),
            'cliente' => [
                'nombre' => $pedido->nombreCliente(),
                'documento' => $pedido->usuario?->documento,
                'correo' => $pedido->usuario?->correo,
            ],
            'items' => $pedido->items->map(fn ($i) => [
                'nombre' => $i->producto?->nombre ?? 'Producto',
                'cantidad' => (int) $i->cantidad,
                'precio' => (float) $i->precio_unitario,
                'subtotal' => (float) $i->subtotal,
            ])->all(),
            'base' => $base,
            'impuesto' => round($total - $base, 2),
            'impuesto_nombre' => config('facturacion.impuesto_nombre'),
            'impuesto_porcentaje' => $pct,
            'total' => $total,
            'metodo_pago' => self::METODOS[$pedido->pago_metodo ?? ''] ?? ucfirst((string) ($pedido->pago_metodo ?? $pedido->forma_pago)),
            'transaccion' => $pedido->pago_transaccion_id,
            'fecha_pago' => $pedido->pago_fecha,
        ];
    }

    /** PDF de la factura, o null si dompdf no está instalado. */
    public function pdf(Order $pedido): ?string
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return null;
        }

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('facturas.pdf', ['f' => $this->datos($pedido)])
            ->setPaper('a4')
            ->output();
    }

    /**
     * Envía la factura al correo del cliente UNA sola vez.
     * "Reclama" el envío con un UPDATE atómico para que el webhook y el
     * retorno del cliente (que llegan casi a la vez) no la manden doble;
     * si el envío falla, libera la marca para reintentarlo después.
     */
    public function enviarSiPendiente(Order $pedido): bool
    {
        $pedido->loadMissing('usuario');

        if (! $pedido->factura_numero || ! $pedido->usuario?->correo) {
            return false; // sin factura o venta sin cliente con correo: nada que enviar
        }

        $reclamado = Order::where('id', $pedido->id)
            ->whereNull('factura_enviada_at')
            ->update(['factura_enviada_at' => now()]);

        if (! $reclamado) {
            return false; // ya enviada (o la está enviando otro proceso)
        }

        try {
            $this->enviar($pedido);

            return true;
        } catch (Throwable $e) {
            Order::where('id', $pedido->id)->update(['factura_enviada_at' => null]);
            Log::error('No se pudo enviar la factura '.$pedido->factura_numero.': '.$e->getMessage());

            return false;
        }
    }

    /** @throws Throwable */
    private function enviar(Order $pedido): void
    {
        $pedido->refresh();

        $f = $this->datos($pedido);
        $pdf = $this->pdf($pedido);

        $html = view('emails.factura', ['f' => $f, 'conAdjunto' => $pdf !== null])->render();

        $adjuntos = $pdf === null ? [] : [[
            'filename' => 'Factura-'.$pedido->factura_numero.'.pdf',
            'content' => $pdf,
            'mime' => 'application/pdf',
        ]];

        $correo = $pedido->usuario->correo;
        $asunto = 'Factura '.$pedido->factura_numero.' - '.config('app.name', 'El Pirry');

        // Preferido: el microservicio de notificaciones (cola + reintentos).
        if ($this->notificaciones->configurado()) {
            try {
                $this->notificaciones->enviarCorreo($correo, $asunto, $html, $adjuntos, $pedido->factura_numero);

                return;
            } catch (Throwable $e) {
                // Si el microservicio está caído, la factura no se pierde: se envía directo.
                Log::warning('Microservicio de notificaciones no disponible; se envía directo con Gmail: '.$e->getMessage());
            }
        }

        $this->mailer->send($correo, $asunto, $html, $adjuntos);
    }
}
