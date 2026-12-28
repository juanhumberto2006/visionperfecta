<?php

namespace App\Support;

class Dinero
{
    /** 1234567 => $1.234.567 */
    public static function formato($valor): string
    {
        return '$'.number_format((float) $valor, 0, ',', '.');
    }

    /** Precio que ve el cliente: precio base más IVA, redondeado al peso. */
    public static function conIva($base): int
    {
        return (int) round((float) $base * (1 + config('tienda.iva') / 100));
    }

    /** Separa un total con IVA incluido en [base, iva]. */
    public static function desglosar($total): array
    {
        $base = (int) round($total / (1 + config('tienda.iva') / 100));

        return [$base, (int) round($total) - $base];
    }
}
