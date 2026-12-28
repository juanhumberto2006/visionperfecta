<?php

return [
    'after' => 'El campo :attribute debe ser posterior a :date.',
    'boolean' => 'Elige una opción válida en :attribute.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'date' => 'El campo :attribute debe ser una fecha.',
    'email' => 'Escribe un correo válido, como nombre@correo.com.',
    'exists' => 'La opción elegida en :attribute no existe.',
    'gte' => ['numeric' => 'El campo :attribute debe ser mayor o igual a :value.'],
    'image' => 'El campo :attribute debe ser una imagen.',
    'in' => 'La opción elegida en :attribute no es válida.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
        'file' => 'El archivo de :attribute no puede pesar más de :max KB.',
        'string' => 'El campo :attribute admite máximo :max caracteres.',
    ],
    'mimes' => 'El archivo de :attribute debe ser :values.',
    'min' => [
        'numeric' => 'El campo :attribute debe ser mínimo :min.',
        'string' => 'El campo :attribute debe tener mínimo :min caracteres.',
    ],
    'numeric' => 'El campo :attribute debe ser un número.',
    'required' => 'Falta completar :attribute.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'Ya existe un registro con ese valor en :attribute.',
    'uploaded' => 'No se pudo subir :attribute. Prueba con un archivo más liviano.',

    'attributes' => [
        'name' => 'nombre', 'email' => 'correo', 'password' => 'contraseña',
        'nombre' => 'nombre', 'direccion' => 'dirección', 'telefono' => 'teléfono',
        'metodo_pago' => 'forma de pago', 'categoria_id' => 'categoría', 'codigo' => 'código',
        'descripcion' => 'descripción', 'imagen' => 'imagen', 'precio_compra' => 'precio de compra',
        'precio_venta' => 'precio de venta', 'stock_minimo' => 'stock mínimo', 'stock_maximo' => 'stock máximo',
        'unidad_medida' => 'unidad de medida', 'proveedor_id' => 'proveedor', 'activa' => 'estado',
    ],
];
