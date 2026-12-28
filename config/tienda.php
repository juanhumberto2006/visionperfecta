<?php

// Datos de la óptica. Se cambian en el archivo .env, no aquí.
return [
    'nombre' => env('TIENDA_NOMBRE', 'Visión Perfecta'),
    'nit' => env('TIENDA_NIT'),
    'direccion' => env('TIENDA_DIRECCION', 'Calle Principal CR 17-95'),
    'telefono' => env('TIENDA_TELEFONO', '(313) 456-7890'),
    'email' => env('TIENDA_EMAIL', 'sisgestiondeinventario@gmail.com'),

    // Porcentaje de IVA que se suma al precio de venta base del producto.
    'iva' => (float) env('TIENDA_IVA', 19),

    // Texto con banco, tipo de cuenta y titular. Vacío = se avisa que se enviarán los datos.
    'datos_transferencia' => env('TIENDA_DATOS_TRANSFERENCIA'),
];
