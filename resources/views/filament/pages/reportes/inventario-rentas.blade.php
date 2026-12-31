<x-filament-panels::page>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .mc-rentas-filters { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .85rem; align-items: end; }
        .mc-rentas-filter { display: grid; min-width: 0; gap: .35rem; color: #344239; font-size: .78rem; font-weight: 700; }
        .mc-rentas-filter select { box-sizing: border-box; display: block; width: 100%; min-width: 0; height: 2.65rem; border: 1px solid #d7dfd9; border-radius: .55rem; background: #fff; padding: .55rem 2rem .55rem .7rem; color: #26362c; font-size: .85rem; font-weight: 500; }
        .mc-rentas-filter select:disabled { background: #f4f6f4; color: #78827b; cursor: not-allowed; }
        .mc-rentas-summary { display: grid; grid-template-columns: minmax(190px, 1fr) minmax(380px, 1.65fr) minmax(280px, 1.3fr); align-items: center; gap: 1.25rem; }
        .mc-rentas-summary-product { min-width: 0; color: #647067; font-size: .82rem; }
        .mc-rentas-summary-product strong { display: block; margin-top: .25rem; color: #14532d; font-size: 1.15rem; line-height: 1.3; overflow-wrap: anywhere; }
        .mc-rentas-summary-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .65rem; min-width: 0; }
        .mc-rentas-summary-stats > div { display: grid; min-width: 0; min-height: 5.2rem; justify-items: center; align-content: center; gap: .15rem; padding: .65rem .45rem; border: 1px solid #e1e6e2; border-radius: .75rem; text-align: center; }
        .mc-rentas-summary-stats strong { font-size: clamp(1.35rem, 2vw, 1.85rem); line-height: 1.05; white-space: nowrap; }
        .mc-rentas-total { color: #14532d; }
        .mc-rentas-available { color: #047857; }
        .mc-rentas-rented { color: #92400e; }
        .mc-rentas-summary-stats span, .mc-rentas-summary-availability > div:first-child { color: #657168; font-size: .76rem; }
        .mc-rentas-summary-availability { min-width: 0; }
        .mc-rentas-summary-bar { display: flex; width: 100%; height: .8rem; margin-top: .55rem; overflow: hidden; border-radius: 999px; background: #edf0ee; }
        .mc-rentas-summary-bar span { display: block; min-width: 0; height: 100%; }
        .mc-rentas-summary-bar .mc-rentas-available, .mc-rentas-summary-legend .mc-rentas-available { background-color: #059669; }
        .mc-rentas-summary-bar .mc-rentas-rented, .mc-rentas-summary-legend .mc-rentas-rented { background-color: #b45309; }
        .mc-rentas-summary-legend { display: flex; justify-content: space-between; flex-wrap: wrap; gap: .4rem .8rem; margin-top: .5rem; color: #4c5a50; font-size: .75rem; font-weight: 600; }
        .mc-rentas-summary-legend span { display: inline-flex; align-items: center; gap: .35rem; }
        .mc-rentas-summary-legend i { width: .55rem; height: .55rem; border-radius: 999px; }
        @media (max-width: 1100px) {
            .mc-rentas-filters { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .mc-rentas-summary { grid-template-columns: minmax(180px, .8fr) minmax(0, 1.5fr); }
            .mc-rentas-summary-availability { grid-column: 1 / -1; }
        }
        @media (max-width: 680px) {
            .mc-rentas-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .mc-rentas-summary { grid-template-columns: minmax(0, 1fr); }
            .mc-rentas-summary-availability { grid-column: auto; }
        }
        @media (max-width: 440px) {
            .mc-rentas-filters, .mc-rentas-summary-stats { grid-template-columns: minmax(0, 1fr); }
            .mc-rentas-summary-stats > div { min-height: 4.2rem; }
        }
    </style>

    <div class="mc-rentas-inventory space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800"><x-heroicon-o-cube class="h-7 w-7" /></span>
                <div>
                    <h2 class="text-2xl font-bold text-gray-950">Inventario de rentas</h2>
                    <p class="text-sm text-gray-500">Existencia real y disponibilidad por sucursal</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                @if(!auth()->user()?->isConsulta())
                    <a href="{{ \App\Filament\Resources\Inventario\InventarioResource::getUrl('create', ['tipo' => 'ajuste', 'producto_id' => $producto_id, 'sucursal_id' => $sucursal_id]) }}" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700"><x-heroicon-o-wrench-screwdriver class="h-4 w-4" /> Ajuste de inventario</a>
                    <button type="button" wire:click="abrirTransferencia" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700"><x-heroicon-o-arrows-right-left class="h-4 w-4" /> Transferencia</button>
                @endif
                <button type="button" wire:click="abrirKardex" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700"><x-heroicon-o-book-open class="h-4 w-4" /> Kardex</button>
                <x-filament::button wire:click="exportar" color="success" icon="heroicon-o-arrow-down-tray">Exportar</x-filament::button>
            </div>
        </div>

        <div class="mc-rentas-filters rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <label class="mc-rentas-filter"><span>Sucursal</span><select wire:model.live="sucursal_id" @disabled(!auth()->user()?->isAdmin())><option value="">Todas</option>@foreach($this->sucursales as $id => $nombre)<option value="{{ $id }}">{{ $nombre }}</option>@endforeach</select></label>
            <label class="mc-rentas-filter"><span>Producto</span><select wire:model.live="producto_id"><option value="">Todos</option>@foreach($this->productos as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select></label>
            <label class="mc-rentas-filter"><span>Línea</span><select wire:model.live="linea"><option value="">Todas</option>@foreach($this->lineas as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
            <label class="mc-rentas-filter"><span>Grupo</span><select wire:model.live="grupo"><option value="">Todos</option>@foreach($this->grupos as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
            <label class="mc-rentas-filter"><span>Estado</span><select wire:model.live="existencia"><option value="todas">Todos</option><option value="disponibles">Disponibles</option><option value="rentadas">Rentadas</option><option value="sin_existencia">Sin existencia</option></select></label>
        </div>

        @php($resumen = $this->resumenSeleccionado)
        @php($porcentajeDisponible = $resumen['total'] > 0 ? ($resumen['disponible'] / $resumen['total']) * 100 : 0)
        <div wire:key="inventario-rentas-resumen-{{ $producto_id ?? 'todos' }}" class="mc-rentas-summary rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="mc-rentas-summary-product"><div>Producto seleccionado</div><strong>{{ $resumen['nombre'] }}</strong></div>
            <div class="mc-rentas-summary-stats">
                <div><strong class="mc-rentas-total">{{ number_format($resumen['total'], 0) }}</strong><span>Total real</span></div>
                <div><strong class="mc-rentas-available">{{ number_format($resumen['disponible'], 0) }}</strong><span>Disponibles</span></div>
                <div><strong class="mc-rentas-rented">{{ number_format($resumen['rentado'], 0) }}</strong><span>Rentadas</span></div>
            </div>
            <div class="mc-rentas-summary-availability"><div>Disponibilidad del producto</div><div class="mc-rentas-summary-bar" role="img" aria-label="{{ number_format($resumen['disponible'], 0) }} disponibles y {{ number_format($resumen['rentado'], 0) }} rentadas"><span class="mc-rentas-available" style="width: {{ $porcentajeDisponible }}%"></span><span class="mc-rentas-rented" style="width: {{ 100 - $porcentajeDisponible }}%"></span></div><div class="mc-rentas-summary-legend"><span><i class="mc-rentas-available"></i>{{ number_format($resumen['disponible'], 0) }} disponibles</span><span><i class="mc-rentas-rented"></i>{{ number_format($resumen['rentado'], 0) }} rentadas</span></div></div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-stone-700 text-left text-white">
                            <th rowspan="2" class="border-r px-3 py-3">Clave</th><th rowspan="2" class="border-r px-3 py-3">Producto</th>
                            @foreach($this->sucursalesVisibles as $sucursal)<th colspan="3" class="bg-emerald-800 px-3 py-2 text-center">{{ mb_strtoupper($sucursal->nombre) }}</th>@endforeach
                            <th colspan="3" class="bg-emerald-700 px-3 py-2 text-center">CONSOLIDADO</th><th colspan="3" class="bg-amber-100 px-3 py-2 text-center text-stone-800">COSTOS Y VALORACIÓN</th>
                        </tr>
                        <tr class="bg-emerald-900 text-white">
                            @foreach($this->sucursalesVisibles as $sucursal)<th class="px-3 py-2 text-center">Total</th><th class="px-3 py-2 text-center">Disponible</th><th class="px-3 py-2 text-center">Rentado</th>@endforeach
                            <th class="bg-emerald-100 px-3 py-2 text-right text-emerald-950">Total</th><th class="bg-emerald-100 px-3 py-2 text-right text-emerald-950">Disponible</th><th class="bg-emerald-100 px-3 py-2 text-right text-emerald-950">Rentado</th>
                            <th class="bg-amber-50 px-3 py-2 text-right text-stone-800">Costo prom.</th><th class="bg-amber-50 px-3 py-2 text-right text-stone-800">Último costo</th><th class="bg-amber-50 px-3 py-2 text-right text-stone-800">Valor inventario</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($this->items as $row)
                            <tr class="hover:bg-emerald-50/50">
                                <td class="whitespace-nowrap px-3 py-2.5 font-semibold">{{ $row['clave'] }}</td><td class="min-w-52 px-3 py-2.5">{{ $row['descripcion'] }}</td>
                                @foreach($this->sucursalesVisibles as $sucursal)<td class="px-3 py-2.5 text-right">{{ number_format($row['existencias'][$sucursal->id] ?? 0, 0) }}</td><td class="bg-emerald-50 px-3 py-2.5 text-right">{{ number_format($row['disponibles'][$sucursal->id] ?? 0, 0) }}</td><td class="bg-amber-50 px-3 py-2.5 text-right">{{ number_format($row['rentadas'][$sucursal->id] ?? 0, 0) }}</td>@endforeach
                                <td class="bg-emerald-100 px-3 py-2.5 text-right font-bold">{{ number_format($row['total'], 0) }}</td><td class="bg-emerald-50 px-3 py-2.5 text-right font-bold text-emerald-900">{{ number_format($row['disponible'], 0) }}</td><td class="bg-amber-50 px-3 py-2.5 text-right font-bold text-amber-900">{{ number_format($row['rentado'], 0) }}</td>
                                <td class="whitespace-nowrap bg-amber-50 px-3 py-2.5 text-right">${{ number_format($row['costo'], 2) }}</td><td class="whitespace-nowrap bg-amber-50 px-3 py-2.5 text-right">${{ number_format($row['ultimo_costo'], 2) }}</td><td class="whitespace-nowrap bg-amber-100 px-3 py-2.5 text-right font-bold">${{ number_format($row['valor'], 2) }}</td>
                            </tr>
                        @empty<tr><td colspan="{{ 8 + $this->sucursalesVisibles->count() * 3 }}" class="px-4 py-10 text-center text-gray-500">No hay productos que coincidan con los filtros.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 px-4 py-3 text-sm text-gray-600">
                <span>Mostrando {{ $this->items->count() }} de {{ $this->totalProductos }} productos</span>
                <span class="rounded-lg bg-amber-50 px-3 py-2 font-semibold text-stone-800">Valor total: ${{ number_format($this->valorTotalInventario, 2) }}</span>
                <div class="flex items-center gap-3"><button wire:click="irPagina({{ max(1, $pagina - 1) }})" @disabled($pagina <= 1) class="rounded border px-3 py-1 disabled:opacity-40">Anterior</button><span>{{ $pagina }} / {{ $this->totalPaginas }}</span><button wire:click="irPagina({{ min($this->totalPaginas, $pagina + 1) }})" @disabled($pagina >= $this->totalPaginas) class="rounded border px-3 py-1 disabled:opacity-40">Siguiente</button><select wire:model.live="porPagina" class="rounded-lg border-gray-300"><option value="25">25</option><option value="50">50</option><option value="100">100</option></select><span>por página</span></div>
            </div>
        </div>

        @if($transferenciaAbierta)
            <div class="fixed inset-0 z-[100] flex items-center justify-center bg-gray-950/50 p-4"><div class="w-full max-w-xl rounded-xl bg-white p-6 shadow-xl"><div class="mb-4 flex justify-between"><h3 class="text-lg font-bold">Transferencia entre sucursales</h3><button wire:click="$set('transferenciaAbierta', false)">×</button></div><div class="grid gap-3"><label>Producto<select wire:model="productoTransferenciaId" class="w-full rounded-lg border-gray-300"><option value="">Selecciona producto</option>@foreach($this->productos as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select></label><label>Sucursal origen<select wire:model="sucursalOrigenId" class="w-full rounded-lg border-gray-300">@foreach(\App\Models\Sucursal::query()->orderBy('nombre')->get(['id','nombre']) as $sucursal)<option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>@endforeach</select></label><label>Sucursal destino<select wire:model="sucursalDestinoId" class="w-full rounded-lg border-gray-300"><option value="">Selecciona sucursal</option>@foreach(\App\Models\Sucursal::query()->orderBy('nombre')->get(['id','nombre']) as $sucursal)<option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>@endforeach</select></label><label>Cantidad<input type="number" min="1" wire:model="cantidadTransferencia" class="w-full rounded-lg border-gray-300"></label><label>Motivo<input wire:model="motivoTransferencia" class="w-full rounded-lg border-gray-300"></label></div><div class="mt-5 flex justify-end gap-2"><button wire:click="$set('transferenciaAbierta', false)" class="rounded-lg border px-4 py-2">Cancelar</button><button wire:click="transferirInventario" class="rounded-lg bg-emerald-700 px-4 py-2 text-white">Registrar transferencia</button></div></div></div>
        @endif

        @if($kardexAbierto)
            <div class="fixed inset-0 z-[100] flex items-center justify-center bg-gray-950/50 p-4"><div class="w-full max-w-6xl rounded-xl bg-white p-6 shadow-xl"><div class="mb-4 flex justify-between"><h3 class="text-lg font-bold">Kardex de inventario</h3><button wire:click="cerrarKardex">×</button></div><div class="max-h-[65vh] overflow-auto"><table class="w-full text-sm"><thead><tr class="text-left"><th class="p-2">Fecha</th><th class="p-2">Sucursal</th><th class="p-2">Producto</th><th class="p-2">Tipo</th><th class="p-2 text-right">Cantidad</th><th class="p-2">Motivo</th></tr></thead><tbody>@forelse($this->kardex as $movimiento)<tr class="border-t"><td class="p-2">{{ $movimiento->fecha_movimiento?->format('d/m/Y H:i') }}</td><td class="p-2">{{ $movimiento->sucursal?->nombre }}</td><td class="p-2">{{ $movimiento->producto?->clave }} · {{ $movimiento->producto?->descripcion }}</td><td class="p-2">{{ ucfirst($movimiento->tipo) }}</td><td class="p-2 text-right">{{ number_format($movimiento->cantidad, 0) }}</td><td class="p-2">{{ $movimiento->documento_referencia ?: $movimiento->motivo }}</td></tr>@empty<tr><td colspan="6" class="p-5 text-center text-gray-500">No hay movimientos.</td></tr>@endforelse</tbody></table></div><div class="mt-4 text-right"><button wire:click="cerrarKardex" class="rounded-lg border px-4 py-2">Cerrar</button></div></div></div>
        @endif
    </div>
</x-filament-panels::page>
