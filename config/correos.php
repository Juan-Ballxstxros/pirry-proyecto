<?php

/**
 * Reglas para aceptar solo correos reales (registro y verificación).
 */
return [
    // Comprueba por DNS que el dominio del correo recibe mensajes (registro MX).
    // Pon CORREOS_VERIFICAR_DNS=false en el .env si trabajas sin internet.
    'verificar_dns' => filter_var(env('CORREOS_VERIFICAR_DNS', true), FILTER_VALIDATE_BOOLEAN),

    'minutos_codigo' => 15,          // vigencia del código
    'segundos_entre_envios' => 60,   // espera para pedir otro código
    'max_intentos' => 5,             // errores permitidos por código

    // Proveedores conocidos: se aceptan sin consultar el DNS.
    'proveedores_confiables' => [
        'gmail.com', 'googlemail.com', 'hotmail.com', 'hotmail.es', 'outlook.com', 'outlook.es',
        'live.com', 'msn.com', 'yahoo.com', 'yahoo.es', 'icloud.com', 'me.com',
        'protonmail.com', 'proton.me',
    ],

    // Correos temporales / desechables que no se aceptan.
    'dominios_desechables' => [
        'mailinator.com', 'guerrillamail.com', 'guerrillamail.net', 'guerrillamail.org',
        'sharklasers.com', '10minutemail.com', '10minutemail.net', 'tempmail.com',
        'temp-mail.org', 'tempmail.net', 'temp-mail.io', 'yopmail.com', 'yopmail.net',
        'trashmail.com', 'throwawaymail.com', 'getnada.com', 'nada.email', 'maildrop.cc',
        'dispostable.com', 'fakeinbox.com', 'mintemail.com', 'mohmal.com', 'emailondeck.com',
        'tempail.com', 'tempr.email', 'discard.email', 'burnermail.io', 'mailnesia.com',
        'spamgourmet.com', 'moakt.com', 'mytemp.email', 'tmpmail.org', 'tmpmail.net',
        'inboxkitten.com', 'mail.tm', 'fakemail.net', 'trash-mail.com', 'wegwerfmail.de',
        'mailcatch.com', 'spam4.me', 'grr.la', 'byom.de', 'dropmail.me', 'emailfake.com',
    ],
];
