<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\FacturaService;
use Illuminate\Support\Facades\Auth;

class FacturaController extends Controller
{
    public function descargar(Order $pedido, FacturaService $facturas)
    {
        $usuario = Auth::user();

        abort_unless(
            $usuario->isStaff() || (int) $pedido->id_usuario === (int) $usuario->id,
            404
        );
        abort_unless($pedido->factura_numero, 404);

        $pdf = $facturas->pdf($pedido);

        if ($pdf === null) {
            return view('facturas.pdf', ['f' => $facturas->datos($pedido)]);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Factura-'.$pedido->factura_numero.'.pdf"',
        ]);
    }
}