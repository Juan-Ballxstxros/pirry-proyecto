<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Rules\CorreoReal;
use App\Services\VerificacionCorreoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Throwable;

/**
 * Pantalla donde el usuario confirma su correo con el código de 6 dígitos.
 * Mientras no lo confirme, el middleware EnsureEmailIsVerified no lo deja usar el sitio.
 */
class VerificacionCorreoController extends Controller
{
    public function __construct(private VerificacionCorreoService $verificacion) {}

    public function aviso()
    {
        $usuario = Auth::user();

        if ($usuario->correo_verificado_at !== null) {
            return $this->destino($usuario);
        }

        // Primera visita (o código vencido): se envía un código automáticamente.
        $error = $this->verificacion->pendiente($usuario->id) ? null : $this->enviar($usuario);

        return view('auth.verificar-correo', [
            'correo' => $usuario->correo,
            'errorEnvio' => $error,
            'segundos' => $this->verificacion->segundosParaReenviar($usuario->id),
        ]);
    }

    public function verificar(Request $request)
    {
        $request->validate([
            'codigo' => 'required|digits:6',
        ], [
            'codigo.required' => 'Escribe el código de 6 dígitos.',
            'codigo.digits' => 'El código tiene 6 números.',
        ]);

        $usuario = Auth::user();

        return match ($this->verificacion->comprobar($usuario->id, $request->codigo)) {
            'ok' => $this->destino($usuario)->with('success', '¡Correo verificado! Ya puedes usar El Pirry 🎉'),
            'incorrecto' => back()->withErrors(['codigo' => 'Código incorrecto. Revisa tu correo e inténtalo de nuevo.']),
            'bloqueado' => back()->withErrors(['codigo' => 'Demasiados intentos fallidos. Pulsa "Reenviar código" para recibir uno nuevo.']),
            default => back()->withErrors(['codigo' => 'El código venció. Pulsa "Reenviar código" para recibir uno nuevo.']),
        };
    }

    public function reenviar()
    {
        $usuario = Auth::user();
        $espera = $this->verificacion->segundosParaReenviar($usuario->id);

        if ($espera > 0) {
            return back()->withErrors(['codigo' => "Espera {$espera} segundos antes de pedir otro código."]);
        }

        $error = $this->enviar($usuario);

        return $error
            ? back()->withErrors(['codigo' => $error])
            : back()->with('success', 'Te enviamos un código nuevo a '.$usuario->correo.'.');
    }

    /** Por si el usuario se equivocó al escribir su correo. */
    public function cambiarCorreo(Request $request)
    {
        $usuario = Auth::user();

        $request->validate([
            'correo' => ['required', 'email', 'max:254', Rule::unique('usuarios', 'correo')->ignore($usuario->id, 'id'), new CorreoReal],
        ], [
            'correo.unique' => 'Ese correo ya está registrado.',
        ]);

        DB::table('usuarios')->where('id', $usuario->id)->update([
            'correo' => strtolower(trim($request->correo)),
            'correo_verificado_at' => null,
        ]);
        DB::table('verificaciones_correo')->where('id_usuario', $usuario->id)->delete();

        // La pantalla de verificación enviará el código al correo nuevo.
        return redirect()->route('verificacion.aviso');
    }

    /** Devuelve el mensaje de error (o null si el código salió bien). */
    private function enviar(Usuario $usuario): ?string
    {
        try {
            $this->verificacion->enviarCodigo($usuario);

            return null;
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        } catch (Throwable $e) {
            report($e);

            return 'No pudimos enviar el código en este momento. Intenta de nuevo en unos minutos.';
        }
    }

    private function destino(Usuario $usuario)
    {
        return $usuario->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('home');
    }
}
