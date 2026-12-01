<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\FacturaService;
use Illuminate\Console\Command;

class ReenviarFactura extends Command
{
    protected $signature = 'factura:reenviar {pedido : ID del pedido}';

    protected $description = 'Vuelve a enviar por correo la factura de un pedido ya pagado';

    public function handle(FacturaService $facturas): int
    {
        $pedido = Order::find($this->argument('pedido'));

        if (! $pedido) {
            $this->error('No existe el pedido '.$this->argument('pedido').'.');

            return self::FAILURE;
        }

        if (! $pedido->factura_numero) {
            $this->error('Ese pedido todavía no tiene factura (no está pagado).');

            return self::FAILURE;
        }

        // Se libera la marca de "ya enviada" para permitir el reenvío.
        Order::where('id', $pedido->id)->update(['factura_enviada_at' => null]);

        if ($facturas->enviarSiPendiente($pedido->fresh())) {
            $this->info('Factura '.$pedido->factura_numero.' enviada (o en cola del microservicio).');

            return self::SUCCESS;
        }

        $this->error('No se pudo enviar. Revisa que el cliente tenga correo y mira storage/logs/laravel.log.');

        return self::FAILURE;
    }
}
