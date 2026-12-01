<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Valida que un correo "parezca real":
 *  1. El dominio tiene un formato válido.
 *  2. No es un correo temporal / desechable.
 *  3. El dominio existe y recibe correo (registro MX en el DNS).
 * Esto descarta los inventados (asdf@asdf.xyz). La propiedad del buzón la confirma
 * después el código que se envía al correo.
 */
class CorreoReal implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $correo = strtolower(trim((string) $value));
        $dominio = Str::after($correo, '@');

        if (! str_contains($correo, '@') || ! preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?\.[a-z]{2,}$/', $dominio)) {
            $fail('Escribe un correo válido.');

            return;
        }

        if (in_array($dominio, config('correos.dominios_desechables', []), true)) {
            $fail('No se aceptan correos temporales o desechables. Usa tu correo real.');

            return;
        }

        if (! self::dominioRecibeCorreo($dominio)) {
            $fail('El dominio "'.$dominio.'" no existe o no recibe correos. Revisa que esté bien escrito.');
        }
    }

    /** ¿El dominio tiene servidor de correo? (los positivos se guardan 1 día; los negativos 10 minutos). */
    public static function dominioRecibeCorreo(string $dominio): bool
    {
        $dominio = strtolower($dominio);

        if (in_array($dominio, config('correos.proveedores_confiables', []), true)) {
            return true;
        }

        if (! config('correos.verificar_dns', true)) {
            return true;
        }

        $clave = 'dns_correo_'.$dominio;
        $guardado = Cache::get($clave);
        if ($guardado !== null) {
            return (bool) $guardado;
        }

        // El punto final evita que el sistema intente "dominio.local" y similares.
        $absoluto = $dominio.'.';
        $existe = checkdnsrr($absoluto, 'MX') || checkdnsrr($absoluto, 'A') || checkdnsrr($absoluto, 'AAAA');

        Cache::put($clave, $existe, $existe ? now()->addDay() : now()->addMinutes(10));

        return $existe;
    }
}
