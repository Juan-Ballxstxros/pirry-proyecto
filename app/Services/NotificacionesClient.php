<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente del microservicio de notificaciones (carpeta pirry-notificaciones).
 * Laravel le entrega el correo ya armado y el microservicio se encarga de
 * enviarlo por Gmail API con cola y reintentos, sin hacer esperar al cliente.
 */
class NotificacionesClient
{
    public function configurado(): bool
    {
        return (string) config('services.notificaciones.url') !== ''
            && (string) config('services.notificaciones.token') !== '';
    }

    /**
     * Encola un correo. Devuelve el id que le asignó el microservicio.
     *
     * @param  array<int, array{filename: string, content: string, mime: string}>  $adjuntos
     *
     * @throws \Illuminate\Http\Client\ConnectionException  si el microservicio no responde
     * @throws RuntimeException                              si lo rechaza
     */
    public function enviarCorreo(string $para, string $asunto, string $html, array $adjuntos = [], ?string $referencia = null): string
    {
        $respuesta = Http::withToken((string) config('services.notificaciones.token'))
            ->acceptJson()
            ->connectTimeout(2)
            ->timeout(8)
            ->post(rtrim((string) config('services.notificaciones.url'), '/').'/correos', [
                'para' => $para,
                'asunto' => $asunto,
                'html' => $html,
                'referencia' => $referencia,
                'adjuntos' => array_map(fn ($a) => [
                    'nombre' => $a['filename'],
                    'mime' => $a['mime'],
                    'contenido_base64' => base64_encode($a['content']),
                ], $adjuntos),
            ]);

        if ($respuesta->status() !== 202) {
            throw new RuntimeException('El microservicio de notificaciones respondió HTTP '.$respuesta->status().': '.$respuesta->body());
        }

        return (string) $respuesta->json('id');
    }
}
