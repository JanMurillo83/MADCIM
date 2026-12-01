<?php

namespace App\Services;

use App\Enums\TipoNotaRenta;
use App\Models\Productos;

class PrecioRentaProductoService
{
    public static function resolver(Productos $producto, ?string $periodo, TipoNotaRenta $tipo): float
    {
        if ($tipo->esMadera()) {
            return (float) $producto->precio_renta_dia;
        }

        return (float) match ($periodo ?? 'dia') {
            'semana' => $producto->precio_renta_semana,
            'mes' => $producto->precio_renta_mes,
            default => $producto->precio_renta_dia,
        };
    }
}
