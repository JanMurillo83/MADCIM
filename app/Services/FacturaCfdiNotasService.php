<?php

namespace App\Services;

use App\Enums\TipoNotaRenta;
use App\Models\FacturaCfdiPartidas;
use App\Models\NotasVentaRenta;
use App\Models\NotasVentaVenta;
use App\Models\NotaVentaRentaPartidas;
use App\Models\NotaVentaVentaPartidas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class FacturaCfdiNotasService
{
    public const TASA_IVA_RENTA = 0.16;

    public const TASA_RETENCION_RENTA = 0.106667;

    /**
     * @return array<int, string>
     */
    public function opcionesNotasVenta(?int $clienteId, ?int $sucursalId): array
    {
        if (! $clienteId || ! $sucursalId) {
            return [];
        }

        return $this->queryNotasVenta($clienteId, $sucursalId)
            ->orderByDesc('fecha_emision')
            ->get()
            ->mapWithKeys(static function (NotasVentaVenta $nota): array {
                $label = trim(($nota->serie ?? '').($nota->folio ?? ''));
                $label .= ' | '.optional($nota->fecha_emision)->format('Y-m-d');
                $label .= ' | $'.number_format((float) $nota->total, 2);

                return [$nota->id => $label];
            })
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function opcionesNotasRenta(?int $clienteId, ?int $sucursalId): array
    {
        if (! $clienteId || ! $sucursalId) {
            return [];
        }

        return $this->queryNotasRenta($clienteId, $sucursalId)
            ->orderByDesc('fecha_emision')
            ->get()
            ->mapWithKeys(static function (NotasVentaRenta $nota): array {
                $label = trim(($nota->serie ?? '').($nota->folio ?? ''));
                $label .= ' | '.optional($nota->fecha_emision)->format('Y-m-d');
                $label .= ' | $'.number_format((float) $nota->total, 2);

                return [$nota->id => $label];
            })
            ->all();
    }

    /**
     * @param  array<int, mixed>  $notasVentaIds
     * @param  array<int, mixed>  $notasRentaIds
     * @return array<int, array<string, mixed>>
     */
    public function construirPartidas(
        array $notasVentaIds,
        array $notasRentaIds,
        ?int $clienteId,
        ?int $sucursalId,
        bool $conservarTotalNetoConRetencion = false,
    ): array {
        $notasVentaIds = $this->normalizarIds($notasVentaIds);
        $notasRentaIds = $this->normalizarIds($notasRentaIds);

        if ($notasVentaIds === [] && $notasRentaIds === []) {
            return [];
        }

        if (! $clienteId || ! $sucursalId) {
            throw ValidationException::withMessages([
                'data.notas_venta_ids' => 'Selecciona el cliente y la sucursal antes de elegir notas.',
            ]);
        }

        $notasVenta = $notasVentaIds === []
            ? collect()
            : $this->queryNotasVenta($clienteId, $sucursalId)
                ->with('partidas.producto')
                ->whereIn('id', $notasVentaIds)
                ->get();

        if ($notasVenta->count() !== count($notasVentaIds)) {
            throw ValidationException::withMessages([
                'data.notas_venta_ids' => 'Una o más notas de venta ya no están disponibles para facturar.',
            ]);
        }

        $notasRenta = $notasRentaIds === []
            ? collect()
            : $this->queryNotasRenta($clienteId, $sucursalId)
                ->with('partidas.producto')
                ->whereIn('id', $notasRentaIds)
                ->get();

        if ($notasRenta->count() !== count($notasRentaIds)) {
            throw ValidationException::withMessages([
                'data.notas_renta_ids' => 'Una o más notas de renta ya no están disponibles para facturar.',
            ]);
        }

        $partidas = [];
        $totalNetoObjetivo = 0.0;

        foreach ($notasVenta as $nota) {
            foreach ($nota->partidas as $partida) {
                $partidas[] = $this->mapearPartidaVenta($nota, $partida);
            }
        }

        foreach ($notasRenta as $nota) {
            foreach ($nota->partidas as $partida) {
                if ($this->esDepositoGarantia($partida->producto, (string) $partida->descripcion)) {
                    continue;
                }
                $partidaFactura = $this->mapearPartidaRenta($nota, $partida);
                $totalNetoObjetivo += (float) $partidaFactura['total'];
                $partidas[] = $conservarTotalNetoConRetencion
                    ? $this->ajustarPartidaParaConservarTotalNeto($partidaFactura)
                    : $partidaFactura;
            }
        }

        if ($conservarTotalNetoConRetencion && $partidas !== []) {
            $partidas = $this->reconciliarTotalNetoRetenido($partidas, round($totalNetoObjetivo, 2));
        }

        return $partidas;
    }

    private function queryNotasVenta(int $clienteId, int $sucursalId): Builder
    {
        $query = NotasVentaVenta::query()
            ->where('cliente_id', $clienteId)
            ->where('sucursal_id', $sucursalId)
            ->where(function ($query): void {
                $query->whereNull('estatus')
                    ->orWhereRaw('LOWER(estatus) <> ?', ['cancelada']);
            });

        $notasFacturadas = $this->idsNotasFacturadas('NVV');
        if ($notasFacturadas !== []) {
            $query->whereNotIn('id', $notasFacturadas);
        }

        return $query;
    }

    private function queryNotasRenta(int $clienteId, int $sucursalId): Builder
    {
        $query = NotasVentaRenta::query()
            ->where('cliente_id', $clienteId)
            ->where('sucursal_id', $sucursalId)
            ->where(function ($query): void {
                $query->whereNull('estatus')
                    ->orWhereRaw('LOWER(estatus) <> ?', ['cancelada']);
            });

        $notasFacturadas = $this->idsNotasFacturadas('NVR');
        if ($notasFacturadas !== []) {
            $query->whereNotIn('id', $notasFacturadas);
        }

        return $query;
    }

    /**
     * @return array<int, int>
     */
    private function idsNotasFacturadas(string $prefijo): array
    {
        return FacturaCfdiPartidas::query()
            ->whereHas('documento', function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->whereNull('estatus')
                        ->orWhereRaw('LOWER(estatus) <> ?', ['cancelada']);
                });
            })
            ->where('no_identificacion', 'like', $prefijo.':%')
            ->pluck('no_identificacion')
            ->map(static function (?string $identificador): ?int {
                $segmentos = explode(':', (string) $identificador);
                $id = (int) ($segmentos[1] ?? 0);

                return $id > 0 ? $id : null;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    private function normalizarIds(array $ids): array
    {
        return collect($ids)
            ->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    public static function esConceptoDepositoGarantia(array $partida): bool
    {
        $producto = filled($partida['item'] ?? null)
            ? \App\Models\Productos::query()->find($partida['item'])
            : null;

        return self::esDepositoGarantia($producto, (string) ($partida['descripcion'] ?? ''));
    }

    private static function esDepositoGarantia(?\App\Models\Productos $producto, string $descripcion): bool
    {
        $clave = mb_strtoupper(trim((string) $producto?->clave), 'UTF-8');
        $texto = mb_strtoupper($descripcion, 'UTF-8');
        $texto = strtr($texto, ['Ó' => 'O', 'Í' => 'I', 'Á' => 'A', 'É' => 'E', 'Ú' => 'U']);

        return $clave === 'DEPOGARANTIA' || str_contains($texto, 'DEPOSITO EN GARANTIA');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapearPartidaVenta(NotasVentaVenta $nota, NotaVentaVentaPartidas $partida): array
    {
        $subtotal = (float) $partida->subtotal;
        $impuestos = (float) $partida->impuestos;
        $cantidad = (float) $partida->cantidad;

        return [
            'cantidad' => $cantidad,
            'item' => (string) $partida->item,
            'clave_prod_serv' => $partida->producto?->clave_prod_serv,
            'no_identificacion' => "NVV:{$nota->id}:{$partida->id}",
            'clave_unidad' => $partida->producto?->clave_unidad,
            'unidad' => $partida->producto?->unidad_sat,
            'descripcion' => $partida->descripcion,
            'objeto_imp' => $impuestos > 0 ? '02' : ($partida->producto?->objeto_imp ?? '01'),
            'valor_unitario' => $cantidad > 0 ? $subtotal / $cantidad : (float) $partida->valor_unitario,
            'subtotal' => $subtotal,
            'descuento' => 0,
            'impuestos' => $impuestos,
            'total' => $subtotal + $impuestos,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapearPartidaRenta(NotasVentaRenta $nota, NotaVentaRentaPartidas $partida): array
    {
        $subtotal = (float) $partida->subtotal;
        $impuestos = (float) $partida->impuestos;
        $tipoRenta = TipoNotaRenta::tryFrom((string) ($partida->tipo_nota_renta ?? $nota->tipo_nota_renta));
        $cantidad = $tipoRenta?->esMaderaM2()
            ? (float) ($partida->metros_m2 ?? $nota->metros_m2)
            : (float) $partida->cantidad;
        $cantidad = $cantidad > 0 ? $cantidad : 1;

        return [
            'cantidad' => $cantidad,
            'item' => (string) $partida->item,
            'clave_prod_serv' => $partida->producto?->clave_prod_serv,
            'no_identificacion' => "NVR:{$nota->id}:{$partida->id}",
            'clave_unidad' => $partida->producto?->clave_unidad,
            'unidad' => $partida->producto?->unidad_sat,
            'descripcion' => $partida->descripcion,
            'objeto_imp' => $impuestos > 0 ? '02' : ($partida->producto?->objeto_imp ?? '01'),
            'valor_unitario' => $subtotal / $cantidad,
            'subtotal' => $subtotal,
            'descuento' => 0,
            'impuestos' => $impuestos,
            'total' => $subtotal + $impuestos,
        ];
    }

    /**
     * Grosses up the taxable base so that IVA less the configured withholding
     * leaves the original rent line total unchanged.
     *
     * @param  array<string, mixed>  $partida
     * @return array<string, mixed>
     */
    private function ajustarPartidaParaConservarTotalNeto(array $partida): array
    {
        $totalObjetivo = round((float) ($partida['total'] ?? 0), 2);
        $cantidad = (float) ($partida['cantidad'] ?? 0);

        if ($totalObjetivo <= 0 || $cantidad <= 0 || (float) ($partida['impuestos'] ?? 0) <= 0) {
            return $partida;
        }

        $tasaIva = self::TASA_IVA_RENTA;
        $tasaRetencion = self::TASA_RETENCION_RENTA;
        $baseIdeal = $totalObjetivo / (1 + $tasaIva - $tasaRetencion);
        $centro = (int) round($baseIdeal * 100);
        $mejor = null;
        $mejorError = INF;
        $mejorDistancia = INF;

        for ($centavos = $centro - 100; $centavos <= $centro + 100; $centavos++) {
            $base = round($centavos / 100, 2);
            $iva = round($base * $tasaIva, 2);
            $retenido = round($base * $tasaRetencion, 2);
            $neto = round($base + $iva - $retenido, 2);
            $error = abs($neto - $totalObjetivo);
            $distancia = abs($base - $baseIdeal);

            if ($error < $mejorError || ($error === $mejorError && $distancia < $mejorDistancia)) {
                $mejor = ['base' => $base, 'iva' => $iva];
                $mejorError = $error;
                $mejorDistancia = $distancia;
            }
        }

        if ($mejor === null) {
            throw ValidationException::withMessages([
                'data.notas_renta_ids' => 'No fue posible cuadrar el total de la renta con la retención aplicada. Revise los importes de la nota.',
            ]);
        }

        $partida['subtotal'] = $mejor['base'];
        $partida['impuestos'] = $mejor['iva'];
        $partida['valor_unitario'] = $mejor['base'] / $cantidad;
        $partida['total'] = round($mejor['base'] + $mejor['iva'], 2);

        return $partida;
    }

    /**
     * Distributes any cent rounding remainder so the rental concepts net to
     * their original billable total after withholding.
     *
     * @param  array<int, array<string, mixed>>  $partidas
     * @return array<int, array<string, mixed>>
     */
    private function reconciliarTotalNetoRetenido(array $partidas, float $totalNetoObjetivo): array
    {
        $netoActual = static function (array $conceptos): float {
            $total = 0.0;
            foreach ($conceptos as $concepto) {
                $total += (float) ($concepto['total'] ?? 0);
                if (str_starts_with((string) ($concepto['no_identificacion'] ?? ''), 'NVR:')
                    && (float) ($concepto['impuestos'] ?? 0) > 0) {
                    $total -= round((float) ($concepto['subtotal'] ?? 0) * self::TASA_RETENCION_RENTA, 2);
                }
            }

            return round($total, 2);
        };

        if ($netoActual($partidas) === $totalNetoObjetivo) {
            return $partidas;
        }

        $mejor = null;
        $mejorDistancia = INF;
        foreach ($partidas as $indice => $partida) {
            if (! str_starts_with((string) ($partida['no_identificacion'] ?? ''), 'NVR:')
                || (float) ($partida['impuestos'] ?? 0) <= 0) {
                continue;
            }

            $baseActual = round((float) ($partida['subtotal'] ?? 0), 2);
            $centavosActuales = (int) round($baseActual * 100);
            for ($desfase = -200; $desfase <= 200; $desfase++) {
                $base = round(($centavosActuales + $desfase) / 100, 2);
                if ($base <= 0) {
                    continue;
                }

                $iva = round($base * self::TASA_IVA_RENTA, 2);
                $totalPartida = round($base + $iva, 2);
                $candidato = $partidas;
                $candidato[$indice]['subtotal'] = $base;
                $candidato[$indice]['impuestos'] = $iva;
                $candidato[$indice]['total'] = $totalPartida;
                $candidato[$indice]['valor_unitario'] = $base / (float) $partida['cantidad'];

                if ($netoActual($candidato) !== $totalNetoObjetivo) {
                    continue;
                }

                $distancia = abs($desfase);
                if ($distancia < $mejorDistancia) {
                    $mejor = $candidato;
                    $mejorDistancia = $distancia;
                }
            }
        }

        if ($mejor === null) {
            throw ValidationException::withMessages([
                'data.notas_renta_ids' => 'No fue posible ajustar los centavos para conservar el total facturable de la nota.',
            ]);
        }

        return $mejor;
    }
}
