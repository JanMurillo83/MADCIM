<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ProductosRentaVencidos;
use App\Filament\Pages\Reportes\ExistenciaPorSucursal;
use App\Filament\Pages\Reportes\ControlDepositos;
use App\Filament\Resources\CajaMovimientos\CajaMovimientosResource;
use App\Models\CajaMovimiento;
use App\Models\CierreDevolucionRenta;
use App\Models\DevolucionesRenta;
use App\Models\FacturaCfdiPartidas;
use App\Models\FacturasCfdi;
use App\Models\NotasVentaRenta;
use App\Models\NotasVentaVenta;
use App\Models\NotaVentaRentaPartidas;
use App\Models\Productos;
use App\Models\RegistroRenta;
use App\Models\Sucursal;
use App\Models\ExistenciaSucursal;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class IndicadoresDashboard extends Widget
{
    protected string $view = 'filament.widgets.indicadores-dashboard';

    protected int|string|array $columnSpan = 'full';

    public ?int $sucursalId = null;

    public string $periodo = 'mes';

    public string $mes = '';

    public function mount(): void
    {
        $this->mes = now()->format('Y-m');
        if (($user = auth()->user()) && ! $user->isAdmin()) {
            $this->sucursalId = $user->sucursal_id ? (int) $user->sucursal_id : null;
        }
    }

    public function updatedPeriodo(): void
    {
        $this->dispatch('dashboard-updated');
    }

    public function updatedSucursalId(): void
    {
        $this->dispatch('dashboard-updated');
    }

    public function updatedMes(): void
    {
        $this->periodo = 'mes';
        $this->dispatch('dashboard-updated');
    }

    /** Preserves the prior stats contract used by existing tests/integrations. */
    protected function getStats(): array
    {
        $data = $this->getViewData();
        $stats = [];
        foreach ($data['metrics'] as $metric) {
            $stats[] = Stat::make($metric['label'], self::formatCurrency($metric['value']));
        }
        foreach ($data['metrics'] as $metric) {
            $stats[] = Stat::make($metric['label'], self::formatCurrency($metric['value']));
        }
        $stats[] = Stat::make('Rentas vencidas', (string) $data['alerts']['vencidas']['value']);
        $stats[] = Stat::make('Rentas por vencer', (string) $data['porVencer']);

        return $stats;
    }

    protected function getViewData(): array
    {
        [$inicio, $fin] = $this->rangoPeriodo(now());
        $sucursales = Sucursal::query()->when(! auth()->user()?->isAdmin(), fn (Builder $q) => $q->whereKey(auth()->user()?->sucursal_id))->orderBy('nombre')->get(['id', 'nombre']);
        $definitions = [
            'ventas' => ['Ventas', 'green', 'heroicon-o-chart-bar-square'], 'madera' => ['Renta de madera', 'brown', 'heroicon-o-rectangle-group'],
            'equipo' => ['Renta de equipo', 'orange', 'heroicon-o-wrench-screwdriver'], 'depositos' => ['Depósitos cobrados', 'blue', 'heroicon-o-banknotes'],
            'pendientes' => ['Depósitos pendientes por aplicar', 'red', 'heroicon-o-document-currency-dollar'],
            'por_devolver' => ['Depósitos pendientes a devolver', 'brown', 'heroicon-o-banknotes'],
        ];
        $metrics = [];
        foreach ($definitions as $key => [$label, $color, $icon]) {
            $value = $this->metric($key, $inicio, $fin);
            [$previousStart, $previousEnd] = $this->periodoAnterior($inicio, $fin);
            $previous = $this->metric($key, $previousStart, $previousEnd);
            $metrics[$key] = compact('label', 'color', 'icon', 'value') + ['branches' => $this->branchMetric($key, $inicio, $fin, $sucursales), 'change' => $previous > 0 ? round((($value - $previous) / $previous) * 100, 1) : null];
        }

        return [
            'sucursales' => $sucursales, 'inicio' => $inicio, 'fin' => $fin, 'periodoLabel' => $this->periodoLabel($inicio), 'metrics' => $metrics,
            'inventoryMetric' => [
                'label' => 'Mi inventario',
                'color' => 'green',
                'icon' => 'heroicon-o-cube',
                'value' => $this->inventoryValue($this->sucursalId),
                'helper' => 'Valuado a costo promedio',
                'branches' => $sucursales->map(fn (Sucursal $branch): array => [
                    'name' => $branch->nombre,
                    'value' => $this->inventoryValue((int) $branch->id),
                ])->values()->all(),
                'change' => null,
            ],
            'woodMetric' => [
                'label' => 'Clientes con madera vencida',
                'color' => 'brown',
                'icon' => 'heroicon-o-rectangle-group',
                'value' => $this->alertValue('madera', $inicio, $fin),
                'helper' => 'Clientes con partidas pendientes de devolución',
                'format' => 'count',
                'branches' => $this->branchAlertValues('madera', $inicio, $fin, $sucursales),
                'change' => null,
            ],
            'chart' => $this->chartData($inicio, $fin, $sucursales),
            'comparativo' => collect($metrics)->map(fn ($m) => ['label' => $m['label'], 'branches' => $m['branches'], 'value' => $m['value']])->values(),
            'alerts' => $this->alerts($inicio, $fin, $sucursales), 'porVencer' => $this->rentasActivas()->whereBetween('fecha_vencimiento', [now()->toDateString(), now()->copy()->addDays(7)->toDateString()])->count(),
            'cobros' => $this->cobrosPendientes($sucursales), 'annualMetrics' => $this->annualMetrics($sucursales), 'movimientos' => $this->movimientosRecientes(),
            'urls' => [
                'rentas' => ProductosRentaVencidos::getUrl(),
                'madera' => ProductosRentaVencidos::getUrl(['linea' => 'MADERA']),
                'inventario' => ExistenciaPorSucursal::getUrl(),
                'depositos' => ControlDepositos::getUrl(),
                'devoluciones' => url('/consulta-devoluciones'),
                'movimientos' => CajaMovimientosResource::getUrl('index'),
            ],
        ];
    }

    private function inventoryValue(?int $sucursalId): float
    {
        if (! auth()->user()?->isAdmin()) {
            $sucursalId = auth()->user()?->sucursal_id ? (int) auth()->user()->sucursal_id : null;
            if (! $sucursalId) {
                return 0.0;
            }
        }

        $query = DB::table('existencias_sucursal as existencia')
            ->join('productos', 'productos.id', '=', 'existencia.producto_id')
            ->when($sucursalId, fn ($query) => $query->where('existencia.sucursal_id', $sucursalId));

        return round((float) $query->sum(DB::raw('existencia.existencia * productos.costo')), 2);
    }

    private function rangoPeriodo(Carbon $now): array
    {
        if ($this->periodo === 'hoy') {
            return [$now->copy()->startOfDay(), $now->copy()->endOfDay()];
        }
        if ($this->periodo === 'anio') {
            return [$now->copy()->startOfYear(), $now->copy()->endOfYear()];
        }
        $date = preg_match('/^\\d{4}-\\d{2}$/', $this->mes) ? Carbon::createFromFormat('Y-m', $this->mes) : $now;

        return [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()];
    }

    private function periodoAnterior(Carbon $inicio, Carbon $fin): array
    {
        if ($this->periodo === 'mes') {
            return [$inicio->copy()->subMonth()->startOfMonth(), $inicio->copy()->startOfMonth()->subSecond()];
        }

        if ($this->periodo === 'anio') {
            return [$inicio->copy()->subYear()->startOfYear(), $inicio->copy()->startOfYear()->subSecond()];
        }

        if ($this->periodo === 'hoy') {
            return [$inicio->copy()->subDay()->startOfDay(), $inicio->copy()->startOfDay()->subSecond()];
        }

        $days = $inicio->diffInDays($fin) + 1;

        return [$inicio->copy()->subDays($days), $inicio->copy()->subSecond()];
    }

    private function metric(string $key, Carbon $inicio, Carbon $fin): float
    {
        return match ($key) {
            'ventas' => $this->ventas($inicio, $fin), 'madera' => $this->rentaPorLinea($inicio, $fin, 'MADERA'), 'equipo' => $this->rentaPorLinea($inicio, $fin, 'EQUIPO'),
            'depositos' => $this->depositosCobrados($inicio, $fin),
            'pendientes' => $this->depositosPendientes($inicio, $fin),
            'por_devolver' => $this->depositosPorDevolver($inicio, $fin),
        };
    }

    private function branchMetric(string $key, Carbon $inicio, Carbon $fin, Collection $sucursales): array
    {
        $selected = $this->sucursalId;
        $values = $sucursales->mapWithKeys(function (Sucursal $branch) use ($key, $inicio, $fin) {
            $this->sucursalId = $branch->id;

            return [$branch->id => ['name' => $branch->nombre, 'value' => $this->metric($key, $inicio, $fin)]];
        })->all();
        $this->sucursalId = $selected;

        return $values;
    }

    private function ventas(Carbon $inicio, Carbon $fin): float
    {
        $notas = (float) $this->scope(NotasVentaVenta::query())->whereBetween('fecha_emision', [$inicio, $fin])->where('estatus', '!=', 'Cancelada')->sum('total');
        $facturas = (float) $this->scope(FacturasCfdi::query())->whereBetween('fecha_emision', [$inicio, $fin])->where('estatus', '!=', 'Cancelada')->sum('total');

        // A CFDI can be generated from a note; subtract only the identified note
        // lines included in those CFDI to avoid presenting the same sale twice.
        return $notas + $facturas - $this->importeNotasIncluidasEnFacturas($inicio, $fin);
    }

    private function importeNotasIncluidasEnFacturas(Carbon $inicio, Carbon $fin): float
    {
        $partidas = FacturaCfdiPartidas::query()
            ->where('no_identificacion', 'like', 'NVV:%')
            ->whereHas('documento', function (Builder $query) use ($inicio, $fin): void {
                $query->whereBetween('fecha_emision', [$inicio, $fin])->where('estatus', '!=', 'Cancelada');
                $this->scope($query);
            })
            ->get(['no_identificacion', 'total']);

        $notaIds = $partidas->map(function (FacturaCfdiPartidas $partida): ?int {
            return preg_match('/^NVV:(\\d+):\\d+$/', (string) $partida->no_identificacion, $matches) === 1 ? (int) $matches[1] : null;
        })->filter()->unique();
        $notasActivas = $this->scope(NotasVentaVenta::query())->whereIn('id', $notaIds)->where('estatus', '!=', 'Cancelada')->pluck('id')->flip();

        return (float) $partidas->filter(function (FacturaCfdiPartidas $partida) use ($notasActivas): bool {
            return preg_match('/^NVV:(\\d+):\\d+$/', (string) $partida->no_identificacion, $matches) === 1 && $notasActivas->has((int) $matches[1]);
        })->sum('total');
    }

    private function rentaPorLinea(Carbon $inicio, Carbon $fin, string $linea): float
    {
        return (float) $this->scope(NotaVentaRentaPartidas::query())->whereHas('documento', function (Builder $q) use ($inicio, $fin) {
            $q->whereBetween('fecha_emision', [$inicio, $fin])->where('estatus', '!=', 'Cancelada');
            $this->scope($q);
        })->whereHas('producto', fn (Builder $q) => $q->whereRaw('UPPER(TRIM(linea)) = ?', [$linea]))->sum('total');
    }

    private function rentas(Carbon $inicio, Carbon $fin): float
    {
        return (float) $this->scope(NotaVentaRentaPartidas::query())
            ->whereHas('documento', function (Builder $q) use ($inicio, $fin): void {
                $q->whereBetween('fecha_emision', [$inicio, $fin])->where('estatus', '!=', 'Cancelada');
                $this->scope($q);
            })
            ->sum('total');
    }

    private function depositosPendientes(Carbon $inicio, Carbon $fin): float
    {
        $cierres = $this->scope(CierreDevolucionRenta::query())
            ->where('estatus', 'PendienteCaja')
            ->where('deposito_a_devolver', '>', 0)
            ->whereBetween('created_at', [$inicio, $fin])
            ->get(['id', 'deposito_a_devolver']);

        $movimientos = $this->scope(CajaMovimiento::query())
            ->where('tipo', 'Egreso')
            ->where('fuente', 'Devolución depósito renta')
            ->where('aplicado_a_caja', false)
            ->whereBetween('fecha', [$inicio, $fin])
            ->where(function (Builder $query) use ($cierres): void {
                $query->whereNull('movimentable_type')
                    ->orWhere('movimentable_type', '!=', CierreDevolucionRenta::class)
                    ->orWhere(fn (Builder $query) => $query
                        ->where('movimentable_type', CierreDevolucionRenta::class)
                        ->whereNotIn('movimentable_id', $cierres->pluck('id')));
            })
            ->sum('importe');

        return (float) $cierres->sum('deposito_a_devolver') + (float) $movimientos;
    }

    private function depositosCobrados(Carbon $inicio, Carbon $fin): float
    {
        return (float) $this->scope(NotasVentaRenta::query())
            ->whereBetween('fecha_emision', [$inicio, $fin])
            ->where('estatus', '!=', 'Cancelada')
            ->sum('deposito');
    }

    /**
     * Outstanding wood deposits for the selected rental-note period.
     * A deposit remains a liability until it is applied to a shortage or
     * actually paid back through caja. Merely returning the wood is not
     * enough to remove it while the refund is still pending in caja.
     */
    private function depositosPorDevolver(Carbon $inicio, Carbon $fin): float
    {
        $notas = $this->scope(NotasVentaRenta::query())
            ->whereBetween('fecha_emision', [$inicio, $fin])
            ->where('estatus', '!=', 'Cancelada')
            ->where('deposito', '>', 0)
            ->get(['id', 'deposito']);

        if ($notas->isEmpty()) {
            return 0.0;
        }

        $depositosPorNota = $notas->mapWithKeys(fn (NotasVentaRenta $nota): array => [
            (int) $nota->id => (float) $nota->deposito,
        ]);
        $idsPeriodo = $depositosPorNota->keys();
        $ajustesPorNota = $idsPeriodo->mapWithKeys(fn (int $id): array => [$id => 0.0]);

        // A closure can cover multiple rental notes. Allocate applied deposits
        // and caja refunds in proportion to each note's original deposit.
        $cierres = $this->scope(CierreDevolucionRenta::query())
            ->whereIn('estatus', ['Pendiente', 'PendienteCaja', 'Procesado'])
            ->get(['id', 'nota_ids', 'deposito_aplicado']);
        $cierresPorId = $cierres->keyBy('id');
        $idsRelacionados = $cierres->flatMap(fn (CierreDevolucionRenta $cierre): array =>
            collect($cierre->nota_ids ?? [])->map(fn ($id): int => (int) $id)->all()
        )->unique()->values();
        $depositosRelacionados = NotasVentaRenta::withoutGlobalScope('sucursal')
            ->whereIn('id', $idsRelacionados)
            ->pluck('deposito', 'id')
            ->map(fn ($deposito): float => (float) $deposito);

        foreach ($cierres as $cierre) {
            $idsCierre = collect($cierre->nota_ids ?? [])->map(fn ($id): int => (int) $id);
            $baseCierre = (float) $idsCierre->sum(fn (int $id): float => $depositosRelacionados[$id] ?? 0.0);
            if ($baseCierre <= 0 || (float) $cierre->deposito_aplicado <= 0) {
                continue;
            }
            foreach ($idsCierre as $id) {
                if ($ajustesPorNota->has($id)) {
                    $proporcion = ($depositosRelacionados[$id] ?? 0.0) / $baseCierre;
                    $ajustesPorNota->put($id, $ajustesPorNota[$id] + (float) $cierre->deposito_aplicado * $proporcion);
                }
            }
        }

        $movimientos = CajaMovimiento::query()
            ->visibleEnCaja()
            ->where('tipo', 'Egreso')
            ->where('fuente', 'Devolución depósito renta')
            ->whereIn('movimentable_type', [NotasVentaRenta::class, DevolucionesRenta::class, CierreDevolucionRenta::class])
            ->get(['importe', 'movimentable_type', 'movimentable_id']);

        $devolucionNotaIds = DevolucionesRenta::withoutGlobalScope('sucursal')
            ->whereIn('id', $movimientos->where('movimentable_type', DevolucionesRenta::class)->pluck('movimentable_id')->unique())
            ->where('estatus', '!=', 'Cancelada')
            ->pluck('documento_origen_id', 'id');

        foreach ($movimientos as $movimiento) {
            $importe = (float) $movimiento->importe;
            if ($movimiento->movimentable_type === NotasVentaRenta::class) {
                $notaId = (int) $movimiento->movimentable_id;
                if ($ajustesPorNota->has($notaId)) {
                    $ajustesPorNota->put($notaId, $ajustesPorNota[$notaId] + $importe);
                }
                continue;
            }

            if ($movimiento->movimentable_type === DevolucionesRenta::class) {
                $notaId = (int) ($devolucionNotaIds[$movimiento->movimentable_id] ?? 0);
                if ($ajustesPorNota->has($notaId)) {
                    $ajustesPorNota->put($notaId, $ajustesPorNota[$notaId] + $importe);
                }
                continue;
            }

            $cierre = $cierresPorId->get((int) $movimiento->movimentable_id);
            if (! $cierre) {
                continue;
            }
            $idsCierre = collect($cierre->nota_ids ?? [])->map(fn ($id): int => (int) $id);
            $baseCierre = (float) $idsCierre->sum(fn (int $id): float => $depositosRelacionados[$id] ?? 0.0);
            if ($baseCierre <= 0) {
                continue;
            }
            foreach ($idsCierre as $id) {
                if ($ajustesPorNota->has($id)) {
                    $proporcion = ($depositosRelacionados[$id] ?? 0.0) / $baseCierre;
                    $ajustesPorNota->put($id, $ajustesPorNota[$id] + $importe * $proporcion);
                }
            }
        }

        return round((float) $notas->sum(fn (NotasVentaRenta $nota): float => max(
            0,
            (float) $nota->deposito - (float) ($ajustesPorNota[$nota->id] ?? 0),
        )), 2);
    }

    private function chartData(Carbon $inicio, Carbon $fin, Collection $sucursales): array
    {
        $labels = [];
        $series = ['global' => ['label' => 'Global', 'color' => 'green', 'fill' => '#298244', 'values' => []]];
        foreach ($sucursales as $branch) {
            $branchColor = count($series) === 1 ? ['brown', '#b7773e'] : ['orange', '#ff9214'];
            $series['branch-'.$branch->id] = ['label' => $branch->nombre, 'color' => $branchColor[0], 'fill' => $branchColor[1], 'values' => []];
        }
        $selected = $this->sucursalId;
        for ($month = $inicio->copy()->startOfMonth(); $month->lte($fin); $month->addMonth()) {
            $monthStart = $month->copy()->max($inicio);
            $monthEnd = $month->copy()->endOfMonth()->min($fin);
            $labels[] = ucfirst($month->locale('es')->translatedFormat('M'));
            $this->sucursalId = null;
            $series['global']['values'][] = $this->ventas($monthStart, $monthEnd) + $this->rentas($monthStart, $monthEnd);
            foreach ($sucursales as $branch) {
                $this->sucursalId = $branch->id;
                $series['branch-'.$branch->id]['values'][] = $this->ventas($monthStart, $monthEnd) + $this->rentas($monthStart, $monthEnd);
            }
        }
        $this->sucursalId = $selected;

        $max = max(1, ...collect($series)->pluck('values')->flatten()->all());
        foreach ($series as &$serie) {
            $serie['heights'] = array_map(
                fn (float|int $value): float => $value > 0 ? max(2, $value / $max * 100) : 0,
                $serie['values']
            );
        }
        unset($serie);

        return compact('labels', 'series', 'max') + ['middle' => $max / 2];
    }

    private function rentasActivas(): Builder
    {
        return $this->scope(RegistroRenta::query())->whereRaw('COALESCE(cantidad_devuelta, 0) < cantidad')->whereHas('notaVentaRenta', fn (Builder $q) => $q->whereIn('estatus', ['Activa', 'Pagada']));
    }

    private function alerts(Carbon $inicio, Carbon $fin, Collection $sucursales): array
    {
        $definitions = [
            'vencidas' => ['Rentas vencidas', 'Rentas activas fuera de fecha', 'red'],
            'stock' => ['Productos sin existencia', 'No hay umbral de stock mínimo configurado', 'yellow'],
            'devoluciones' => ['Pendientes por cerrar', 'Obras o direcciones sin artículos pendientes de devolver', 'purple'],
        ];
        $alerts = [];
        foreach ($definitions as $key => [$label, $detail, $color]) {
            $alerts[$key] = [
                'label' => $label,
                'value' => $this->alertValue($key, $inicio, $fin),
                'detail' => $detail,
                'color' => $color,
                'branches' => $this->branchAlertValues($key, $inicio, $fin, $sucursales),
            ];
        }

        return $alerts;
    }

    private function alertValue(string $key, Carbon $inicio, Carbon $fin): int|float
    {
        return match ($key) {
            'vencidas' => $this->rentasActivas()->whereDate('fecha_vencimiento', '<', now()->toDateString())->count(),
            'madera' => $this->rentasActivas()
                ->whereDate('fecha_vencimiento', '<', now()->toDateString())
                ->whereNotNull('cliente_id')
                ->whereHas('producto', fn (Builder $query) => $query->whereRaw('UPPER(TRIM(linea)) = ?', ['MADERA']))
                ->distinct()
                ->count('cliente_id'),
            'depositos' => $this->depositosPendientes($inicio, $fin),
            'stock' => $this->sucursalId
                ? ExistenciaSucursal::query()->where('sucursal_id', $this->sucursalId)->where('existencia', '<=', 0)->count()
                : Productos::query()->where('existencia', '<=', 0)->count(),
            'devoluciones' => $this->obrasListasParaCerrar(),
        };
    }

    private function branchAlertValues(string $key, Carbon $inicio, Carbon $fin, Collection $sucursales): array
    {
        $selected = $this->sucursalId;
        $values = $sucursales->mapWithKeys(function (Sucursal $branch) use ($key, $inicio, $fin): array {
            $this->sucursalId = $branch->id;

            return [$branch->id => ['name' => $branch->nombre, 'value' => $this->alertValue($key, $inicio, $fin)]];
        })->all();
        $this->sucursalId = $selected;

        return $values;
    }

    private function obrasListasParaCerrar(): int
    {
        $items = $this->scope(RegistroRenta::query())
            ->with('notaVentaRenta:id,direccion_entrega_id')
            ->whereHas('notaVentaRenta', fn (Builder $query) => $query
                ->whereIn('estatus', ['Activa', 'Pagada'])
                ->whereHas('notasEnvio', fn (Builder $envio) => $envio->whereIn('estatus', ['Enviada', 'Entregada'])))
            ->get(['cliente_id', 'nota_venta_renta_id', 'cantidad', 'cantidad_devuelta']);

        $listas = $items
            ->groupBy(fn (RegistroRenta $item): string => $item->cliente_id . '-' . ($item->notaVentaRenta?->direccion_entrega_id ?? 0))
            ->filter(fn (Collection $grupo): bool => $grupo->every(
                fn (RegistroRenta $item): bool => (float) ($item->cantidad_devuelta ?? 0) >= (float) $item->cantidad
            ));

        if ($listas->isEmpty()) {
            return 0;
        }

        $cierres = $this->scope(CierreDevolucionRenta::query())
            ->whereNotIn('estatus', ['Cancelado'])
            ->get(['cliente_id', 'direccion_entrega_id'])
            ->mapWithKeys(fn (CierreDevolucionRenta $cierre): array => [
                $cierre->cliente_id . '-' . $cierre->direccion_entrega_id => true,
            ]);

        return $listas->keys()->reject(fn (string $clave): bool => $cierres->has($clave))->count();
    }

    private function cobrosPendientes(Collection $sucursales): array
    {
        $selected = $this->sucursalId;
        $values = ['hoy' => [], 'anteriores' => []];
        foreach ($values as $pestana => &$pestanaValues) {
            $this->sucursalId = $selected;
            $pestanaValues['value'] = $this->importeNotasPendientes($pestana);
            $pestanaValues['branches'] = [];
            foreach ($sucursales as $branch) {
                $this->sucursalId = $branch->id;
                $pestanaValues['branches'][$branch->id] = [
                    'name' => $branch->nombre,
                    'value' => $this->importeNotasPendientes($pestana),
                ];
            }
        }
        unset($pestanaValues);
        $this->sucursalId = $selected;

        return $values;
    }

    private function importeNotasPendientes(string $pestana): float
    {
        $hoy = now()->toDateString();
        $importe = 0;
        foreach ([NotasVentaRenta::class, NotasVentaVenta::class] as $modelo) {
            $importe += (float) $this->scope($modelo::query())
                ->where('estatus', '!=', 'Cancelada')
                ->where('saldo_pendiente', '>', 0)
                ->where(function (Builder $query) use ($pestana, $hoy): void {
                    if ($pestana === 'hoy') {
                        $query->whereDate('fecha_emision', $hoy)->whereNull('cobro_credito_confirmado_en');
                    } else {
                        $query->whereNotNull('cobro_credito_confirmado_en')->orWhereDate('fecha_emision', '<', $hoy);
                    }
                })
                ->sum('saldo_pendiente');
        }

        return $importe;
    }

    private function annualMetrics(Collection $sucursales): array
    {
        $start = now()->copy()->startOfYear();
        $end = now()->copy()->endOfYear();
        $items = [];
        foreach (['ventas', 'madera', 'equipo', 'depositos', 'pendientes', 'por_devolver'] as $key) {
            $items[$key] = ['value' => $this->metric($key, $start, $end), 'branches' => $this->branchMetric($key, $start, $end, $sucursales)];
        }

        return $items;
    }

    private function movimientosRecientes(): Collection
    {
        return $this->scope(CajaMovimiento::query())->visibleEnCaja()->with('caja.sucursal')->latest('fecha')->limit(6)->get();
    }

    private function scope(Builder $query): Builder
    {
        if (! $this->sucursalId) {
            return $query;
        } $model = $query->getModel();
        if (in_array('sucursal_id', $model->getFillable(), true)) {
            return $query->where($model->getTable().'.sucursal_id', $this->sucursalId);
        } foreach (['caja', 'notaVentaRenta', 'notaOrigen', 'documentoOrigen'] as $relation) {
            if (method_exists($model, $relation)) {
                return $query->whereHas($relation, fn (Builder $q) => $q->where('sucursal_id', $this->sucursalId));
            }
        }

        return $query;
    }

    private function periodoLabel(Carbon $inicio): string
    {
        return $this->periodo === 'hoy' ? $inicio->locale('es')->translatedFormat('d \\d\\e F \\d\\e Y') : ($this->periodo === 'anio' ? $inicio->format('Y') : ucfirst($inicio->locale('es')->translatedFormat('F Y')));
    }

    public static function formatCurrency(float|int|null $value): string
    {
        return '$'.number_format((float) $value, 2, '.', ',');
    }
}
