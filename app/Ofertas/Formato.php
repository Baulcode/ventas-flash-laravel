<?php

namespace App\Ofertas;

use Brick\Math\BigDecimal;
use Brick\Math\BigNumber;
use Brick\Math\RoundingMode;

class Formato
{
    /** S/ 1,234.50 */
    public static function moneda(BigNumber|string|int $importe): string
    {
        $importe = BigDecimal::of($importe)->toScale(config('tienda.moneda.decimales'), RoundingMode::HalfUp);
        [$entero, $decimales] = explode('.', (string) $importe->abs()) + [1 => ''];
        $entero = ltrim(strrev(implode(',', str_split(strrev($entero), 3))), ',');

        return ($importe->isNegative() ? '-' : '').config('tienda.moneda.simbolo').' '.$entero.($decimales !== '' ? '.'.$decimales : '');
    }
}
