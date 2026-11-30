<?php

return [
    'emisor' => [
        'razon_social' => env('FACTURA_RAZON_SOCIAL', 'El Pirry - Comidas Rápidas'),
        'nit' => env('FACTURA_NIT', ''),
        'regimen' => env('FACTURA_REGIMEN', ''),
        'direccion' => env('FACTURA_DIRECCION', ''),
        'ciudad' => env('FACTURA_CIUDAD', 'Medellín, Antioquia'),
        'telefono' => env('FACTURA_TELEFONO', ''),
        'correo' => env('FACTURA_CORREO', ''),
    ],

    // Los precios incluyen impuesto. Si el porcentaje es > 0 se discrimina base e impuesto.
    'impuesto_nombre' => env('FACTURA_IMPUESTO_NOMBRE', 'Impuesto al consumo'),
    'impuesto_porcentaje' => (float) env('FACTURA_IMPUESTO_PORCENTAJE', 0),

    'leyenda' => env('FACTURA_LEYENDA', 'Gracias por tu compra. Este documento es un comprobante de venta.'),
];