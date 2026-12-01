<?php

namespace App\Services;

use App\Models\Usuario;
use App\Rules\CorreoReal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Verificación de correo con código de 6 dígitos.
 * El código dura config('correos.minutos_codigo') minutos, se guarda solo como hash,
 * permite config('correos.max_intentos') errores y se pide de nuevo con una espera entre envíos.
 * El correo sale por el microservicio de notificaciones si está activo; si no, directo por Gmail.
 */
class VerificacionCorreoService
{
    public function __construct(
        private GmailMailer $mailer,
        private NotificacionesClient $notificaciones,
    ) {}

    /** Código vigente del usuario (o null si no hay o ya venció). */
    public function pendiente(int $idUsuario): ?object
    {
        $fila = DB::table('verificaciones_correo')->where('id_usuario', $idUsuario)->first();

        return ($fila && Carbon::parse($fila->expira_at)->isFuture()) ? $fila : null;
    }

    /** Segundos que faltan para poder pedir otro código (0 = ya puede). */
    public function segundosParaReenviar(int $idUsuario): int
    {
        $fila = DB::table('verificaciones_correo')->where('id_usuario', $idUsuario)->first();
        if (! $fila) {
            return 0;
        }

        $pasados = now()->timestamp - Carbon::parse($fila->enviado_at)->timestamp;

        return max(0, (int) config('correos.segundos_entre_envios', 60) - $pasados);
    }

    /**
     * Genera un código nuevo y lo envía al correo del usuario.
     *
     * @throws InvalidArgumentException si el dominio del correo no existe
     * @throws Throwable                si el envío falla
     */
    public function enviarCodigo(Usuario $usuario): void
    {
        $dominio = Str::after(strtolower((string) $usuario->correo), '@');
        if (! CorreoReal::dominioRecibeCorreo($dominio)) {
            throw new InvalidArgumentException('El dominio de tu correo no existe o no recibe mensajes. Cambia tu correo para continuar.');
        }

        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $minutos = (int) config('correos.minutos_codigo', 15);

        DB::table('verificaciones_correo')->updateOrInsert(
            ['id_usuario' => $usuario->id],
            [
                'codigo_hash' => $this->hash($codigo),
                'expira_at' => now()->addMinutes($minutos),
                'intentos' => 0,
                'enviado_at' => now(),
            ]
        );

        try {
            $this->enviar($usuario, $codigo, $minutos);
        } catch (Throwable $e) {
            // Si no salió el correo no se deja un código "fantasma" que bloquee el reenvío.
            DB::table('verificaciones_correo')->where('id_usuario', $usuario->id)->delete();
            throw $e;
        }
    }

    /** @return string 'ok' | 'incorrecto' | 'bloqueado' | 'vencido' */
    public function comprobar(int $idUsuario, string $codigo): string
    {
        $fila = DB::table('verificaciones_correo')->where('id_usuario', $idUsuario)->first();

        if (! $fila || Carbon::parse($fila->expira_at)->isPast()) {
            return 'vencido';
        }

        $max = (int) config('correos.max_intentos', 5);

        if ($fila->intentos >= $max) {
            DB::table('verificaciones_correo')->where('id_usuario', $idUsuario)->delete();

            return 'bloqueado';
        }

        if (! hash_equals($fila->codigo_hash, $this->hash($codigo))) {
            DB::table('verificaciones_correo')->where('id_usuario', $idUsuario)->increment('intentos');

            if ($fila->intentos + 1 >= $max) {
                DB::table('verificaciones_correo')->where('id_usuario', $idUsuario)->delete();

                return 'bloqueado';
            }

            return 'incorrecto';
        }

        DB::table('usuarios')->where('id', $idUsuario)->update(['correo_verificado_at' => now()]);
        DB::table('verificaciones_correo')->where('id_usuario', $idUsuario)->delete();

        return 'ok';
    }

    private function hash(string $codigo): string
    {
        return hash_hmac('sha256', $codigo, (string) config('app.key'));
    }

    private function enviar(Usuario $usuario, string $codigo, int $minutos): void
    {
        $html = view('emails.verificacion', [
            'nombre' => $usuario->nombre,
            'codigo' => $codigo,
            'minutos' => $minutos,
        ])->render();
        $asunto = 'Verifica tu correo - '.config('app.name', 'El Pirry');

        if ($this->notificaciones->configurado()) {
            try {
                $this->notificaciones->enviarCorreo($usuario->correo, $asunto, $html);

                return;
            } catch (Throwable $e) {
                // Microservicio caído: se envía directo para no dejar al usuario esperando.
            }
        }

        $this->mailer->send($usuario->correo, $asunto, $html);
    }
}
