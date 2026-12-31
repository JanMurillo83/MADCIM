<?php

namespace App\Filament\Pages\Reportes;

use App\Filament\Concerns\HasInventarioConsolidado;
use App\Models\ExistenciaSucursal;
use App\Models\Productos;
use App\Models\RegistroRenta;
use App\Models\Sucursal;
use BackedEnum;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

class InventarioRentas extends Inventario
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationLabel = 'Inventario de Rentas';
    protected static ?string $title = 'Inventario de Rentas';
    protected static string|null|\UnitEnum $navigationGroup = 'Catalogos';
    protected static ?int $navigationSort = 5;
    protected string $view = 'filament.pages.reportes.inventario-rentas';

    public function mount(): void
    {
        parent::mount();
        $this->porPagina = 25;
    }

    #[Computed]
    public function filasBase(): Collection
    {
        $sucursales = $this->sucursalesVisibles;
        $sucursalIds = $sucursales->modelKeys();
        $existencias = ExistenciaSucursal::query()
            ->whereIn('sucursal_id', $sucursalIds)
            ->get(['producto_id', 'sucursal_id', 'existencia'])
            ->groupBy('producto_id');

        $rentados = RegistroRenta::query()
            ->join('notas_venta_renta as nvr', 'nvr.id', '=', 'registro_rentas.nota_venta_renta_id')
            ->where('registro_rentas.estado', 'Activo')
            ->where('nvr.estatus', '!=', 'Cancelada')
            ->whereRaw('registro_rentas.cantidad > COALESCE(registro_rentas.cantidad_devuelta, 0)')
            ->whereIn('nvr.sucursal_id', $sucursalIds)
            ->when($this->producto_id, fn ($query) => $query->where('registro_rentas.producto_id', $this->producto_id))
            ->when($this->linea, fn ($query) => $query->whereHas('producto', fn ($product) => $product->where('linea', $this->linea)))
            ->when($this->grupo, fn ($query) => $query->whereHas('producto', fn ($product) => $product->where('grupo', $this->grupo)))
            ->selectRaw('registro_rentas.producto_id, nvr.sucursal_id, SUM(registro_rentas.cantidad - COALESCE(registro_rentas.cantidad_devuelta, 0)) as cantidad')
            ->groupBy('registro_rentas.producto_id', 'nvr.sucursal_id')
            ->get()
            ->groupBy('producto_id');

        return Productos::query()
            ->when($this->producto_id, fn ($query) => $query->whereKey($this->producto_id))
            ->when($this->linea, fn ($query) => $query->where('linea', $this->linea))
            ->when($this->grupo, fn ($query) => $query->where('grupo', $this->grupo))
            ->orderBy('clave')
            ->get()
            ->map(function (Productos $producto) use ($sucursales, $existencias, $rentados): array {
                $disponiblePorSucursal = collect();
                $rentadoPorSucursal = collect();
                $totalPorSucursal = collect();
                $rentasProducto = $rentados->get($producto->id, collect())->keyBy('sucursal_id');
                $stockProducto = $existencias->get($producto->id, collect())->keyBy('sucursal_id');

                foreach ($sucursales as $sucursal) {
                    $disponible = (float) ($stockProducto->get($sucursal->id)?->existencia ?? 0);
                    $rentado = (float) ($rentasProducto->get($sucursal->id)?->cantidad ?? 0);
                    $disponiblePorSucursal[$sucursal->id] = $disponible;
                    $rentadoPorSucursal[$sucursal->id] = $rentado;
                    $totalPorSucursal[$sucursal->id] = $disponible + $rentado;
                }

                $disponible = round((float) $disponiblePorSucursal->sum(), 2);
                $rentado = round((float) $rentadoPorSucursal->sum(), 2);
                $total = round($disponible + $rentado, 2);
                $costo = (float) $producto->costo;

                return [
                    'id' => (int) $producto->id,
                    'clave' => $producto->clave,
                    'descripcion' => $producto->descripcion,
                    'linea' => $producto->linea,
                    'grupo' => $producto->grupo,
                    'existencias' => $totalPorSucursal,
                    'disponibles' => $disponiblePorSucursal,
                    'rentadas' => $rentadoPorSucursal,
                    'total' => $total,
                    'disponible' => $disponible,
                    'rentado' => $rentado,
                    'costo' => $costo,
                    'ultimo_costo' => (float) ($producto->ultimo_costo ?? 0),
                    'valor' => round($total * $costo, 2),
                ];
            })
            ->values();
    }

    #[Computed]
    public function todasLasFilas(): Collection
    {
        return $this->filasBase
            ->when($this->existencia === 'disponibles', fn (Collection $rows): Collection => $rows->where('disponible', '>', 0))
            ->when($this->existencia === 'rentadas', fn (Collection $rows): Collection => $rows->where('rentado', '>', 0))
            ->when($this->existencia === 'sin_existencia', fn (Collection $rows): Collection => $rows->where('total', '<=', 0))
            ->values();
    }

    #[Computed]
    public function resumenSeleccionado(): array
    {
        $producto = $this->producto_id ? $this->filasBase->firstWhere('id', $this->producto_id) : null;

        return [
            'nombre' => $producto ? $producto['descripcion'] : 'Todos los productos',
            'total' => $producto['total'] ?? round((float) $this->filasBase->sum('total'), 2),
            'disponible' => $producto['disponible'] ?? round((float) $this->filasBase->sum('disponible'), 2),
            'rentado' => $producto['rentado'] ?? round((float) $this->filasBase->sum('rentado'), 2),
        ];
    }

    #[Computed]
    public function valorTotalInventario(): float
    {
        return round((float) $this->todasLasFilas->sum('valor'), 2);
    }

    public function exportar(): mixed
    {
        $sucursales = $this->sucursalesVisibles;
        $rows = $this->todasLasFilas;

        return response()->streamDownload(function () use ($rows, $sucursales): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Clave', 'Producto', ...$sucursales->map(fn (Sucursal $sucursal) => $sucursal->nombre.' Total')->all(), ...$sucursales->map(fn (Sucursal $sucursal) => $sucursal->nombre.' Disponible')->all(), ...$sucursales->map(fn (Sucursal $sucursal) => $sucursal->nombre.' Rentado')->all(), 'Total', 'Disponible', 'Rentado', 'Costo prom.', 'Último costo', 'Valor inventario']);

            foreach ($rows as $row) {
                fputcsv($output, [
                    $row['clave'], $row['descripcion'],
                    ...$sucursales->map(fn (Sucursal $sucursal) => $row['existencias'][$sucursal->id] ?? 0)->all(),
                    ...$sucursales->map(fn (Sucursal $sucursal) => $row['disponibles'][$sucursal->id] ?? 0)->all(),
                    ...$sucursales->map(fn (Sucursal $sucursal) => $row['rentadas'][$sucursal->id] ?? 0)->all(),
                    $row['total'], $row['disponible'], $row['rentado'], $row['costo'], $row['ultimo_costo'], $row['valor'],
                ]);
            }

            fclose($output);
        }, 'inventario_de_rentas_'.now()->format('Ymd_His').'.csv');
    }
}
