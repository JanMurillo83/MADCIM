<?php

namespace App\Support;

class RolePermissions
{
    public const ROLE_ADMIN = 'Administrador';
    public const ROLE_CONSULTAS = 'Consultas';
    public const ROLE_SUPERVISOR = 'Supervisor';
    public const ROLE_CAJERO = 'Cajero';
    public const ROLE_VENDEDOR = 'Vendedor';
    public const ROLE_ALMACEN = 'Almacen';
    public const ROLE_ENTREGAS = 'Entregas';
    public const ROLE_EMPLEADO = 'Empleado';
    public const ROLE_RH = 'Recursos Humanos';
    public const ROLE_NOMINA = 'Nómina';
    public const ROLE_GERENCIA = 'Gerencia';

    public const ADMIN_ONLY_RESOURCES = [
        'App\\Filament\\Resources\\Usuarios\\UsuariosResource',
        'App\\Filament\\Resources\\Sucursales\\SucursalesResource',
        'App\\Filament\\Resources\\Configuracion\\ConfiguracionResource',
    ];

    public const RESOURCES = [
        'App\\Filament\\Resources\\Usuarios\\UsuariosResource' => [self::ROLE_ADMIN],
        'App\\Filament\\Resources\\Sucursales\\SucursalesResource' => [self::ROLE_ADMIN],
        'App\\Filament\\Resources\\Configuracion\\ConfiguracionResource' => [self::ROLE_ADMIN],

        'App\\Filament\\Resources\\Clientes\\ClientesResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_VENDEDOR],
        'App\\Filament\\Resources\\ClienteDireccionEntregas\\ClienteDireccionEntregaResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_VENDEDOR],
        'App\\Filament\\Resources\\Cotizaciones\\CotizacionesResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_VENDEDOR],

        'App\\Filament\\Resources\\NotasVentaRenta\\NotasVentaRentaResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_VENDEDOR],
        'App\\Filament\\Resources\\NotasVentaVenta\\NotasVentaVentaResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_VENDEDOR],
        'App\\Filament\\Resources\\FacturasCfdi\\FacturasCfdiResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_VENDEDOR, self::ROLE_CAJERO],
        'App\\Filament\\Resources\\Pagos\\PagosResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_CAJERO],
        'App\\Filament\\Resources\\Cajas\\CajasResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_CAJERO],
        'App\\Filament\\Resources\\CajaMovimientos\\CajaMovimientosResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_CAJERO],

        'App\\Filament\\Resources\\Productos\\ProductosResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN],
        'App\\Filament\\Resources\\Inventario\\InventarioResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Resources\\Embarques\\EmbarquesResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN, self::ROLE_ENTREGAS],
        'App\\Filament\\Resources\\NotasEnvio\\NotasEnvioResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN, self::ROLE_ENTREGAS],
        'App\\Filament\\Resources\\NotasDevolucionRenta\\NotasDevolucionRentaResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN, self::ROLE_ENTREGAS],
        'App\\Filament\\Resources\\ItemsEnRenta\\ItemsEnRentaResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN, self::ROLE_ENTREGAS],
        'App\\Filament\\Resources\\NotasRentadas\\NotasRentadasResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN, self::ROLE_ENTREGAS],

        'App\\Filament\\Resources\\DevolucionesRenta\\DevolucionesRentaResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_VENDEDOR],
        'App\\Filament\\Resources\\DevolucionesVenta\\DevolucionesVentaResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_VENDEDOR],

        'App\\Filament\\Resources\\Proveedores\\ProveedoresResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN],
        'App\\Filament\\Resources\\RequisicionesCompra\\RequisicionesCompraResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN],
        'App\\Filament\\Resources\\OrdenesCompra\\OrdenesCompraResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN],
        'App\\Filament\\Resources\\RecepcionesCompra\\RecepcionesCompraResource' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN],

        'App\\Filament\\Resources\\Empleados\\EmpleadoResource' => [
            self::ROLE_ADMIN,
            self::ROLE_SUPERVISOR,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\Horarios\\HorarioResource' => [
            self::ROLE_ADMIN,
            self::ROLE_SUPERVISOR,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\Checadas\\ChecadaResource' => [
            self::ROLE_ADMIN,
            self::ROLE_SUPERVISOR,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\Incidencias\\IncidenciaResource' => [
            self::ROLE_ADMIN,
            self::ROLE_SUPERVISOR,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\Contratos\\ContratoResource' => [
            self::ROLE_ADMIN,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\DocumentoEmpleados\\DocumentoEmpleadoResource' => [
            self::ROLE_ADMIN,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\HistorialSalarial\\HistorialSalarialResource' => [
            self::ROLE_ADMIN,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\MovimientosLaborales\\MovimientosLaboralesResource' => [
            self::ROLE_ADMIN,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\SaldoVacaciones\\SaldoVacacionesResource' => [
            self::ROLE_ADMIN,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\SolicitudesVacaciones\\SolicitudesVacacionesResource' => [
            self::ROLE_ADMIN,
            self::ROLE_SUPERVISOR,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\BajasEmpleados\\BajasEmpleadosResource' => [
            self::ROLE_ADMIN,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\PeriodosNomina\\PeriodosNominaResource' => [
            self::ROLE_ADMIN,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\ConceptosNomina\\ConceptosNominaResource' => [
            self::ROLE_ADMIN,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\DispositivosBiometricos\\DispositivoBiometricoResource' => [
            self::ROLE_ADMIN,
            self::ROLE_RH,
            self::ROLE_NOMINA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Resources\\VinculacionesBiometricas\\VinculacionBiometricaResource' => [
            self::ROLE_ADMIN,
            self::ROLE_RH,
            self::ROLE_NOMINA,
        ],
    ];

    public const PAGES = [
        'App\\Filament\\Clusters\\RecursosHumanos\\Pages\\EscritorioAsistencia' => [
            self::ROLE_ADMIN,
            self::ROLE_SUPERVISOR,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Pages\\ReporteAsistencia' => [
            self::ROLE_ADMIN,
            self::ROLE_SUPERVISOR,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Clusters\\RecursosHumanos\\Pages\\AlertasExpediente' => [
            self::ROLE_ADMIN,
            self::ROLE_SUPERVISOR,
            self::ROLE_RH,
            self::ROLE_NOMINA,
            self::ROLE_GERENCIA,
        ],
        'App\\Filament\\Pages\\CobrosPendientes' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_CAJERO],
        'App\\Filament\\Pages\\AyudaPage' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_VENDEDOR],
        'App\\Filament\\Pages\\ActualizarPreciosMadera' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\ConsultaItemsRentadosPorDireccion' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN, self::ROLE_ENTREGAS],
        'App\\Filament\\Pages\\ConsultaDevoluciones' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_VENDEDOR, self::ROLE_ALMACEN, self::ROLE_ENTREGAS],
        'App\\Filament\\Pages\\CierresDevolucionRenta' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_VENDEDOR, self::ROLE_ALMACEN, self::ROLE_ENTREGAS],
        'App\\Filament\\Pages\\DetalleCliente' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR, self::ROLE_ALMACEN, self::ROLE_ENTREGAS],

        'App\\Filament\\Pages\\Reportes\\CentroReportes' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\ReporteDiario' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\CajaDiaria' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\CortesCaja' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\ControlDepositos' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\CuentasPorCobrar' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\DetallePorCliente' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\Inventario' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\ExistenciaPorSucursal' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\InventarioRentas' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\ProductosMasRentados' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\RentasActivasVencidas' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\VentasPorLinea' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\RentasPorLinea' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\VentasPorPeriodo' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\ComprasPorPeriodo' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\OrdenesCompraPorEstatus' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\RecepcionesPorProveedor' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\ReporteConcentrado' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
        'App\\Filament\\Pages\\Reportes\\ConcentradoHistorico' => [self::ROLE_ADMIN, self::ROLE_SUPERVISOR],
    ];

    public const CONSULTA_PAGES = [
        'App\\Filament\\Pages\\Reportes\\CentroReportes',
        'App\\Filament\\Pages\\Reportes\\ReporteDiario',
        'App\\Filament\\Pages\\Reportes\\CajaDiaria',
        'App\\Filament\\Pages\\Reportes\\CortesCaja',
        'App\\Filament\\Pages\\Reportes\\CuentasPorCobrar',
        'App\\Filament\\Pages\\Reportes\\DetallePorCliente',
        'App\\Filament\\Pages\\Reportes\\ProductosMasRentados',
        'App\\Filament\\Pages\\Reportes\\RentasActivasVencidas',
        'App\\Filament\\Pages\\Reportes\\VentasPorLinea',
        'App\\Filament\\Pages\\Reportes\\RentasPorLinea',
        'App\\Filament\\Pages\\Reportes\\VentasPorPeriodo',
        'App\\Filament\\Pages\\Reportes\\ComprasPorPeriodo',
        'App\\Filament\\Pages\\Reportes\\OrdenesCompraPorEstatus',
        'App\\Filament\\Pages\\Reportes\\RecepcionesPorProveedor',
        'App\\Filament\\Pages\\Reportes\\ReporteConcentrado',
        'App\\Filament\\Pages\\Reportes\\ConcentradoHistorico',
        'App\\Filament\\Pages\\Reportes\\InventarioRentas',
    ];

    public static function canAccessResource(string $class, ?string $role): bool
    {
        if ($role === self::ROLE_CONSULTAS) {
            return false;
        }

        if ($role === self::ROLE_ADMIN) {
            return true;
        }

        if ($role === self::ROLE_SUPERVISOR) {
            return !in_array($class, self::ADMIN_ONLY_RESOURCES, true);
        }

        $allowed = self::RESOURCES[$class] ?? null;
        if ($allowed === null) {
            return false;
        }

        return in_array($role, $allowed, true);
    }

    public static function canAccessPage(string $class, ?string $role): bool
    {
        if ($role === self::ROLE_CONSULTAS) {
            return in_array($class, self::CONSULTA_PAGES, true);
        }

        if ($role === self::ROLE_ADMIN) {
            return true;
        }

        if ($role === self::ROLE_SUPERVISOR) {
            return true;
        }

        $allowed = self::PAGES[$class] ?? null;
        if ($allowed === null) {
            return false;
        }

        return in_array($role, $allowed, true);
    }

    public static function canViewAllBranches(?string $role): bool
    {
        return in_array($role, [self::ROLE_ADMIN, self::ROLE_CONSULTAS], true);
    }
}
