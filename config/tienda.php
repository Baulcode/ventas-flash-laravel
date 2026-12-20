<?php

return [
    'moneda' => [
        'simbolo' => env('TIENDA_MONEDA_SIMBOLO', 'S/'),
        'decimales' => 2,
    ],

    // Máximo de unidades de un mismo producto en el carrito.
    'max_por_producto' => 99,
];
