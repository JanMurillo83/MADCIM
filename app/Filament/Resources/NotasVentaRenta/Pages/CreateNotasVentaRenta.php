<?php

namespace App\Filament\Resources\NotasVentaRenta\Pages;

use App\Enums\TipoNotaRenta;
use App\Filament\Resources\NotasVentaRenta\NotasVentaRentaResource;
use App\Models\Clientes;
use App\Models\Productos;
use App\Services\RentaMaderaM2Service;
use App\Services\PrecioRentaProductoService;
use App\Support\Impuestos;
use Carbon\Carbon;
use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class CreateNotasVentaRenta extends CreateRecord
{
    protected static string $resource = NotasVentaRentaResource::class;

    public const SESSION_PARTIDAS_COTIZADOR = 'cotizador_nota_renta_partidas';
    public const SESSION_PARTIDAS_COTIZACION = 'cotizacion_partidas_renta';

    public ?string $notaGuardadaFolio = null;

    public function mount(): void
    {
        parent::mount();

        $partidas = session()->pull(self::SESSION_PARTIDAS_COTIZACION)
            ?? session()->pull(self::SESSION_PARTIDAS_COTIZADOR);
        $cotizacionId = session()->pull('cotizacion_origen_id');
        $encabezadoCotizacion = session()->pull('cotizacion_encabezado', []);
        if ($cotizacionId) {
            $this->data['documento_origen_id'] = $cotizacionId;
        }
        if (!is_array($partidas) || $partidas === []) {
            return;
        }

        $subtotal = array_sum(array_column($partidas, 'subtotal'));
        $impuestos = array_sum(array_column($partidas, 'impuestos'));
        $deposito = array_sum(array_column($partidas, 'deposito'));
        $total = round($subtotal + $impuestos + $deposito, 2);

        $this->data = array_replace($this->data ?? [], $encabezadoCotizacion, [
            'tipo_nota_renta' => 'equipo',
            'tipo_renta' => 'dia',
            'duracion_renta' => 1,
            'dias_renta' => 1,
            'partidas' => $partidas,
            'subtotal' => $subtotal,
            'impuestos_total' => $impuestos,
            'deposito' => $deposito,
            'total' => $total,
            'saldo_pendiente' => $total,
        ]);

        $this->form->fill($this->data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cancelar_captura')
                ->label('Cancelar')
                ->icon('fas-ban')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Cancelar captura')
                ->modalDescription('¿Deseas cancelar la captura y regresar al listado? Se perderán los datos no guardados.')
                ->modalSubmitActionLabel('Sí, cancelar')
                ->action(fn () => $this->cancelarCaptura()),
            Action::make('guardar')
                ->label('Guardar')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Confirmar nota de renta')
                ->modalDescription(fn () => $this->buildRentaPeriodoDescription())
                ->modalSubmitActionLabel('Guardar')
                ->modalCancelActionLabel('Revisar')
                ->action(fn () => $this->guardarCaptura()),
        ];
    }

    public function guardarCaptura(array $data = []): void
    {
        try {
            $this->create();
        } catch (ValidationException $exception) {
            $mensaje = collect($exception->errors())
                ->flatten()
                ->filter()
                ->implode(' ');

            Notification::make()
                ->danger()
                ->title('No se pudo guardar la nota')
                ->body($mensaje ?: 'Revise los datos capturados e intente nuevamente.')
                ->persistent()
                ->send();
        }
    }

    public function cancelarCaptura(): void
    {
        $this->unmountAction(true);
        $this->redirect($this->getResource()::getUrl('index'), navigate: false);
    }

    public function notaGuardadaAction(): Action
    {
        return Action::make('notaGuardada')
            ->modalHeading('Nota guardada')
            ->modalDescription(fn (): HtmlString => new HtmlString(
                '<div class="space-y-2">'
                . '<p>Folio guardado: <strong>' . e($this->notaGuardadaFolio ?? '-') . '</strong></p>'
                . '<p>Pasar a pagar a Caja.</p>'
                . '</div>'
            ))
            ->modalSubmitActionLabel('OK')
            ->modalCancelAction(false)
            ->modalCloseButton(false)
            ->action(function (): void {
                $this->limpiarCaptura();
            });
    }

    public function limpiarCaptura(): void
    {
        $this->record = null;
        $this->form->model($this->getResource()::getModel());
        $this->fillForm();
        $this->notaGuardadaFolio = null;
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->hidden();
    }

    protected function getCancelFormAction(): \Filament\Actions\Action
    {
        return parent::getCancelFormAction()->hidden();
    }

    public function buildRentaPeriodoDescription(): HtmlString
    {
        $data = $this->form->getRawState();
        $fechaEmision = $data['fecha_emision'] ?? Carbon::now()->toDateString();
        $numero = static fn (mixed $value): float => (float) str_replace([',', '$', ' '], '', (string) ($value ?? 0));
        $subtotal = $numero($data['subtotal'] ?? 0);
        $impuestos = $numero($data['impuestos_total'] ?? 0);
        $deposito = $numero($data['deposito'] ?? 0);
        $totalCalculado = round($subtotal + $impuestos + $deposito, 2);

        if ($totalCalculado <= 0) {
            $totalCalculado = $numero($data['total'] ?? 0);
        }

        if ($totalCalculado <= 0) {
            $totalCalculado = collect($data['partidas'] ?? [])->sum(
                fn (array $partida): float => $numero($partida['total'] ?? 0) + $numero($partida['deposito'] ?? 0),
            );
        }

        $total = number_format($totalCalculado, 2);
        $tipos = collect($data['partidas'] ?? [])
            ->map(fn ($partida) => TipoNotaRenta::tryFrom($partida['tipo_nota_renta'] ?? 'equipo'))
            ->filter()
            ->unique()
            ->map(fn (TipoNotaRenta $tipo) => $tipo->label())
            ->implode(', ');
        $fechaVencimiento = collect($data['partidas'] ?? [])
            ->map(function (array $partida) use ($fechaEmision): Carbon {
                $tipo = TipoNotaRenta::tryFrom($partida['tipo_nota_renta'] ?? 'equipo') ?? TipoNotaRenta::Equipo;
                $dias = $tipo->esMadera()
                    ? min(30, max(1, (int) ($partida['dias_renta'] ?? 25)))
                    : $this->calcularDiasRentaEquipo($partida);
                return Carbon::parse($fechaEmision)->addDays($dias);
            })
            ->sort()
            ->last()?->toDateString() ?? Carbon::parse($fechaEmision)->toDateString();

        return new HtmlString(
            '<p class="mb-2">Por favor revise las partidas de renta antes de guardar:</p>'
            . '<ul class="list-disc pl-5 space-y-1">'
            . "<li><strong>Tipos de renta:</strong> {$tipos}</li>"
            . "<li><strong>Fecha de vencimiento:</strong> {$fechaVencimiento}</li>"
            . '<li><strong>Total de la nota:</strong> $' . $total . '</li>'
            . '<li><strong>Pago:</strong> se realizará posteriormente en Caja.</li>'
            . '</ul>'
        );
    }

    private function calcularDiasRentaEquipo(array $data): int
    {
        $duracion = max(1, (int) ($data['duracion_renta'] ?? 1));

        return match ($data['tipo_renta'] ?? 'dia') {
            'semana' => $duracion * 7,
            'mes' => $duracion * 30,
            default => $duracion,
        };
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $partidasCapturadas = $this->form->getRawState()['partidas'] ?? [];
        if (is_array($partidasCapturadas) && $partidasCapturadas !== []) {
            $data['partidas'] = $partidasCapturadas;
        }

        $cliente = Clientes::find($data['cliente_id'] ?? null);
        $condicionPago = $data['condicion_pago'] ?? 'contado';

        try {
            $cliente?->validarCreacionNota($condicionPago, requiereFolioIne: true);
        } catch (DomainException $exception) {
            throw ValidationException::withMessages([
                'cliente_id' => $exception->getMessage(),
            ]);
        }

        $fechaEmision = Carbon::parse($data['fecha_emision'] ?? now());
        $data['fecha_vencimiento_pago'] = $condicionPago === 'credito'
            ? $fechaEmision->copy()->addDays(max(1, (int) ($cliente?->dias_credito ?? 0)))->toDateString()
            : null;

        $partidas = [];
        $subtotal = 0.0;
        $impuestos = 0.0;
        $deposito = 0.0;
        $vencimientoMaximo = $fechaEmision->copy();

        foreach ($data['partidas'] ?? [] as $partida) {
            $tipo = TipoNotaRenta::tryFrom($partida['tipo_nota_renta'] ?? $data['tipo_nota_renta'] ?? 'equipo')
                ?? TipoNotaRenta::Equipo;
            $cantidad = $tipo === TipoNotaRenta::Equipo
                ? max(1.0, (float) ($partida['cantidad'] ?? 1))
                : max(0.0, (float) ($partida['cantidad'] ?? 0));
            $tipoRenta = $partida['tipo_renta'] ?? 'dia';
            $duracion = max(1, (int) ($partida['duracion_renta'] ?? 1));
            $dias = $tipo->esMadera()
                ? min(30, max(1, (int) ($partida['dias_renta'] ?? 25)))
                : match ($tipoRenta) {
                    'semana' => $duracion * 7,
                    'mes' => $duracion * 30,
                    default => $duracion,
                };

            $productoId = $partida['item'] ?? null;
            if ($tipo->esMaderaM2()) {
                $productoId = RentaMaderaM2Service::productoRentaM2Id($tipo);
            }
            $producto = Productos::find($productoId);
            if (!$producto) {
                continue;
            }

            if ($tipo->esMaderaM2()) {
                $metros = max(0.0, (float) ($partida['metros_m2'] ?? 0));
                $calculo = RentaMaderaM2Service::calcular($tipo, $metros);
                $partida['item'] = $producto->id;
                $partida['descripcion'] = $producto->descripcion . ' - ' . $metros . ' M2';
                $partida['cantidad'] = 1;
                $partida['valor_unitario'] = $calculo['precio_renta_m2'];
                $partida['subtotal'] = $calculo['subtotal_renta'];
                $partida['impuestos'] = $calculo['iva_renta'];
                $partida['total'] = $calculo['total_renta'];
                $partida['deposito'] = $calculo['deposito'];
            } else {
                $precioBase = PrecioRentaProductoService::resolver($producto, $tipoRenta, $tipo);
                $valorUnitario = $precioBase;
                $totalConIva = round($cantidad * $valorUnitario * ($tipo === TipoNotaRenta::Equipo ? $duracion : 1), 2);
                $desglose = Impuestos::desglosarIvaIncluido($totalConIva);
                $partida['valor_unitario'] = $valorUnitario;
                $partida['subtotal'] = $desglose['subtotal'];
                $partida['impuestos'] = $desglose['iva'];
                $partida['total'] = $totalConIva;
                $partida['deposito'] = $tipo->esMadera() ? round($totalConIva * 0.50, 2) : 0;
            }

            $partida['tipo_nota_renta'] = $tipo->value;
            $partida['tipo_renta'] = $tipo->esMadera() ? 'dia' : $tipoRenta;
            $partida['duracion_renta'] = $duracion;
            $partida['dias_renta'] = $dias;
            $partida['fecha_vencimiento'] = $fechaEmision->copy()->addDays($dias)->toDateString();
            $partida['metros_m2'] = $partida['metros_m2'] ?? null;
            $partida['deposito'] = (float) ($partida['deposito'] ?? 0);
            $partidas[] = $partida;
            $subtotal += (float) $partida['subtotal'];
            $impuestos += (float) $partida['impuestos'];
            $deposito += (float) $partida['deposito'];
            $vencimientoPartida = $fechaEmision->copy()->addDays($dias);
            if ($vencimientoPartida->greaterThan($vencimientoMaximo)) {
                $vencimientoMaximo = $vencimientoPartida;
            }
        }

        $data['partidas'] = $partidas;
        $data['subtotal'] = round($subtotal, 2);
        $data['impuestos_total'] = round($impuestos, 2);
        $data['deposito'] = round($deposito, 2);
        $data['total'] = round($subtotal + $impuestos + $deposito, 2);
        $data['saldo_pendiente'] = $data['total'];
        $data['fecha_vencimiento'] = $vencimientoMaximo->toDateString();
        $data['dias_renta'] = max(1, $fechaEmision->diffInDays($vencimientoMaximo, true));

        return $data;
    }

    private function prepareM2Partidas(array $data, TipoNotaRenta $tipoNotaRenta): array
    {
        $metros = (float) ($data['metros_m2'] ?? 0);
        $calculo = RentaMaderaM2Service::calcular($tipoNotaRenta, $metros);
        $productoId = RentaMaderaM2Service::productoRentaM2Id($tipoNotaRenta);
        $producto = Productos::find($productoId);

        if (!$producto) {
            return $data;
        }

        $subtotal = $calculo['subtotal_renta'];
        $iva = $calculo['iva_renta'];
        $totalConIva = $calculo['total_renta'];

        $data['partidas'] = [
            [
                'item' => $producto->id,
                'descripcion' => $producto->descripcion . ' - ' . $metros . ' M2',
                'cantidad' => 1,
                'valor_unitario' => $calculo['precio_renta_m2'],
                'subtotal' => $subtotal,
                'impuestos' => $iva,
                'total' => $totalConIva,
            ],
        ];

        // Asegurar que los totales coincidan
        $data['subtotal'] = $subtotal;
        $data['impuestos_total'] = $iva;
        $data['deposito'] = $calculo['deposito'];
        $data['total'] = $calculo['total'];
        $data['saldo_pendiente'] = $calculo['total'];

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->record;

        $record->load('partidas');
        $subtotal = (float) $record->partidas->sum('subtotal');
        $impuestos = (float) $record->partidas->sum('impuestos');
        $deposito = (float) $record->partidas->sum('deposito');
        $total = round($subtotal + $impuestos + $deposito, 2);

        $record->forceFill([
            'subtotal' => round($subtotal, 2),
            'impuestos_total' => round($impuestos, 2),
            'deposito' => round($deposito, 2),
            'total' => $total,
            'saldo_pendiente' => $total,
        ])->saveQuietly();

        if ($record->documento_origen_id) {
            \App\Models\Cotizaciones::whereKey($record->documento_origen_id)
                ->where('estatus', 'Activa')
                ->update(['estatus' => 'Convertida']);
        }

        $this->notaGuardadaFolio = trim(($record->serie ?? '') . '-' . ($record->folio ?? $record->id), '-');
        $this->unmountAction(cancelParentActions: false);
        $this->mountAction('notaGuardada');
        $this->halt();
    }

    // Los registros de renta se crean desde las Notas de Envío

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreateAnotherFormAction(): \Filament\Actions\Action
    {
        return parent::getCreateAnotherFormAction()->hidden();
    }
}
