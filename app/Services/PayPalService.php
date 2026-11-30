<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Integración con PayPal (Orders API v2, flujo con redirección):
 *  1. crearOrden():   crea la orden en PayPal y devuelve la URL a la que se redirige al cliente.
 *  2. El cliente aprueba el pago en PayPal y vuelve al sitio con ?token=<id de la orden>.
 *  3. capturarOrden(): el SERVIDOR captura (cobra) la orden. Sin captura no hay cobro.
 *
 * PayPal no cobra en pesos colombianos con una cuenta estándar: se cobra en USD
 * usando la tasa configurada en PAYPAL_COP_POR_USD. La factura sigue en pesos.
 * Las llaves se leen SIEMPRE de config('services.paypal.*') (.env).
 */
class PayPalService
{
    public function configurado(): bool
    {
        return (string) config('services.paypal.client_id') !== ''
            && (string) config('services.paypal.client_secret') !== ''
            && $this->tasa() > 0;
    }

    private function apiUrl(): string
    {
        return config('services.paypal.env') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    /** Pesos por cada dólar (PAYPAL_COP_POR_USD). */
    private function tasa(): float
    {
        return (float) config('services.paypal.cop_por_usd', 0);
    }

    /** Total en pesos => dólares con 2 decimales, como texto ("4.05"). */
    public function usd(float $totalCop): string
    {
        return number_format(max(0.01, round($totalCop / $this->tasa(), 2)), 2, '.', '');
    }

    /** Token de acceso (se guarda en caché hasta poco antes de que venza). */
    private function token(): string
    {
        return Cache::remember('paypal_access_token_'.config('services.paypal.env'), 3000, function () {
            $respuesta = Http::asForm()
                ->withBasicAuth(
                    (string) config('services.paypal.client_id'),
                    (string) config('services.paypal.client_secret')
                )
                ->timeout(15)
                ->post($this->apiUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

            if (! $respuesta->successful() || ! $respuesta->json('access_token')) {
                throw new RuntimeException('PayPal rechazó las credenciales (HTTP '.$respuesta->status().'). Revisa PAYPAL_CLIENT_ID, PAYPAL_CLIENT_SECRET y PAYPAL_ENV.');
            }

            return $respuesta->json('access_token');
        });
    }

    /**
     * Crea la orden de PayPal para el pedido.
     *
     * @return array{id: string, url: string}
     */
    public function crearOrden(Order $pedido): array
    {
        $respuesta = Http::withToken($this->token())
            ->acceptJson()
            ->withHeaders(['PayPal-Request-Id' => (string) Str::uuid()])
            ->timeout(15)
            ->post($this->apiUrl().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $pedido->codigo,
                    'custom_id' => $pedido->codigo,
                    'description' => 'Pedido '.$pedido->codigo.' - '.config('app.name', 'El Pirry'),
                    'amount' => [
                        'currency_code' => 'USD',
                        'value' => $this->usd($pedido->total),
                    ],
                ]],
                'payment_source' => ['paypal' => ['experience_context' => [
                    'brand_name' => config('app.name', 'El Pirry'),
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'PAY_NOW',
                    'return_url' => route('pagos.resultado'),
                    'cancel_url' => route('pagos.resultado', ['cancelado' => 1]),
                ]]],
            ]);

        if (! $respuesta->successful()) {
            throw new RuntimeException('No se pudo crear la orden en PayPal (HTTP '.$respuesta->status().'): '.$respuesta->body());
        }

        $url = collect($respuesta->json('links', []))
            ->first(fn ($l) => in_array($l['rel'] ?? '', ['payer-action', 'approve'], true))['href'] ?? null;

        if (! $url || ! $respuesta->json('id')) {
            throw new RuntimeException('PayPal no devolvió el enlace de aprobación de la orden.');
        }

        return ['id' => $respuesta->json('id'), 'url' => $url];
    }

    /**
     * Captura (cobra) una orden aprobada por el cliente y devuelve el resultado normalizado:
     * estado = aprobado | pendiente | rechazado.
     *
     * @return array{estado: string, captura_id: ?string, custom_id: ?string}
     */
    public function capturarOrden(string $ordenId): array
    {
        $respuesta = Http::withToken($this->token())
            ->acceptJson()
            ->withHeaders(['PayPal-Request-Id' => 'captura-'.$ordenId])
            ->withBody('{}', 'application/json')
            ->timeout(20)
            ->post($this->apiUrl().'/v2/checkout/orders/'.rawurlencode($ordenId).'/capture');

        if ($respuesta->successful()) {
            return $this->normalizar($respuesta->json());
        }

        $problemas = collect($respuesta->json('details', []))->pluck('issue');

        // Ya se había capturado (doble clic / recarga): se consulta la orden y se usa ese resultado.
        if ($problemas->contains('ORDER_ALREADY_CAPTURED')) {
            $orden = Http::withToken($this->token())->acceptJson()->timeout(15)
                ->get($this->apiUrl().'/v2/checkout/orders/'.rawurlencode($ordenId));

            if ($orden->successful()) {
                return $this->normalizar($orden->json());
            }
        }

        // El medio de pago del cliente fue rechazado: no hubo cobro.
        if ($problemas->contains('INSTRUMENT_DECLINED') || $problemas->contains('PAYER_ACTION_REQUIRED')) {
            return ['estado' => 'rechazado', 'captura_id' => null, 'custom_id' => null];
        }

        throw new RuntimeException('No se pudo capturar la orden de PayPal (HTTP '.$respuesta->status().'): '.$respuesta->body());
    }

    /** @return array{estado: string, captura_id: ?string, custom_id: ?string} */
    private function normalizar(array $orden): array
    {
        $unidad = $orden['purchase_units'][0] ?? [];
        $captura = $unidad['payments']['captures'][0] ?? [];

        $estado = match (strtoupper((string) ($captura['status'] ?? ''))) {
            'COMPLETED' => 'aprobado',
            'PENDING' => 'pendiente',
            default => 'rechazado',
        };

        return [
            'estado' => $estado,
            'captura_id' => $captura['id'] ?? null,
            'custom_id' => $unidad['custom_id'] ?? ($captura['custom_id'] ?? null),
        ];
    }
}
