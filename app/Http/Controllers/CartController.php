<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\PagoService;
use App\Services\PayPalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    private function getCart(): array
    {
        return session('carrito', []);
    }

    private function saveCart(array $cart): void
    {
        session(['carrito' => $cart]);
    }

    public function show()
    {
        $cart = $this->getCart();
        $items = [];
        $total = 0;

        foreach ($cart as $item) {
            $subtotal = $item['precio'] * $item['cantidad'];
            $items[] = array_merge($item, ['subtotal' => $subtotal]);
            $total += $subtotal;
        }

        return response()->json([
            'items' => $items,
            'total' => $total,
            'count' => array_sum(array_column($cart, 'cantidad')),
            // Estado de sesión real (Auth::check del sistema existente):
            // lo usa el botón de WhatsApp para decidir si muestra el
            // modal de inicio de sesión. No altera la lógica del carrito.
            'logueado' => Auth::check(),
        ]);
    }

    public function add(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:productos,id',
        ]);

        $producto = Product::activos()->where('disponible', true)->findOrFail($request->id);
        $cart = $this->getCart();
        $found = false;

        foreach ($cart as &$item) {
            if ($item['id'] == $producto->id) {
                $item['cantidad']++;
                $found = true;
                break;
            }
        }
        unset($item);

        if (! $found) {
            $cart[] = [
                'id' => $producto->id,
                'nombre' => $producto->nombre,
                'precio' => (float) $producto->precio,
                'imagen' => $producto->imagen,
                'cantidad' => 1,
            ];
        }

        $this->saveCart($cart);

        return response()->json([
            'exito' => 'Producto agregado al carrito',
            'count' => array_sum(array_column($cart, 'cantidad')),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'cantidad' => 'required|integer|min:1',
        ]);

        $cart = $this->getCart();

        foreach ($cart as &$item) {
            if ($item['id'] == $request->id) {
                $item['cantidad'] = $request->cantidad;
                break;
            }
        }
        unset($item);

        $this->saveCart($cart);

        return $this->show();
    }

    public function remove(Request $request)
    {
        $request->validate(['id' => 'required|integer']);

        $cart = array_values(array_filter(
            $this->getCart(),
            fn ($item) => $item['id'] != $request->id
        ));

        $this->saveCart($cart);

        return $this->show();
    }

    public function confirm(Request $request)
    {
        $cart = $this->getCart();

        if (empty($cart)) {
            return response()->json(['error' => 'El carrito está vacío'], 400);
        }

        // RN-017: toda venta debe incluir al menos un método de pago.
        // El cliente elige "efectivo" o "online" (pasarela PayPal).
        // Los valores antiguos se tratan como online.
        $request->validate([
            'forma_pago' => 'required|in:efectivo,online,tarjeta,transferencia,nequi,daviplata',
        ]);

        $enLinea = $request->forma_pago !== 'efectivo';

        if ($enLinea && ! app(PayPalService::class)->configurado()) {
            return response()->json([
                'error' => 'El pago en línea no está disponible por el momento. Puedes elegir pagar en efectivo.',
            ], 422);
        }

        $total = 0;
        foreach ($cart as $item) {
            $total += $item['precio'] * $item['cantidad'];
        }

        $pedido = Order::create([
            'id_usuario' => Auth::id(),
            'total' => $total,
            'estado' => Order::ESTADOS[0], // pendiente: el pedido acaba de ser recibido
            'forma_pago' => $enLinea ? 'online' : 'efectivo',
            'estado_pago' => 'pendiente',
            'fecha' => now(),
        ]);

        foreach ($cart as $item) {
            OrderItem::create([
                'id_pedido' => $pedido->id,
                'id_producto' => $item['id'],
                'cantidad' => $item['cantidad'],
                'precio_unitario' => $item['precio'],
                'subtotal' => $item['precio'] * $item['cantidad'],
            ]);
        }

        // Primer registro del historial de seguimiento.
        $pedido->registrarCambioEstado($pedido->estado, Auth::id());

        session()->forget('carrito');

        $respuesta = [
            'exito' => 'Pedido confirmado',
            'pedido_id' => $pedido->id,
            'total' => $total,
        ];

        // Pago en línea: el front redirige a la pasarela con esta URL.
        if ($enLinea) {
            try {
                $respuesta['checkout_url'] = app(PagoService::class)->iniciarPagoEnLinea($pedido);
            } catch (\Throwable $e) {
                report($e);
                // El pedido ya existe: puede pagarlo luego desde "Mis pedidos" > "Pagar ahora".
                $respuesta['aviso'] = 'Tu pedido quedó registrado, pero no pudimos conectar con PayPal. Págalo desde "Mis pedidos".';
            }
        }

        return response()->json($respuesta);
    }
}

