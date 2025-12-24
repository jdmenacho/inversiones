<?php
require_once 'config/database.php';
require_once 'includes/funciones.php';

$database = new Database();
$db = $database->getConnection();

// Consulta para obtener la cartera de activos
$sql = "SELECT 
    a.id,
    a.denominacion,
    a.ticker,
    a.tipo,
    a.moneda,
    SUM(CASE WHEN o.tipo_operacion = 'compra' THEN o.numero_acciones_transaccion ELSE 0 END) as unidades_compradas,
    SUM(CASE WHEN o.tipo_operacion = 'venta' THEN o.numero_acciones_transaccion ELSE 0 END) as unidades_vendidas,
    (SUM(CASE WHEN o.tipo_operacion = 'compra' THEN o.numero_acciones_transaccion ELSE 0 END) - 
     SUM(CASE WHEN o.tipo_operacion = 'venta' THEN o.numero_acciones_transaccion ELSE 0 END)) as unidades_actuales,
    SUM(CASE WHEN o.tipo_operacion = 'compra' THEN o.`importe total` ELSE 0 END) as importe_compras,
    SUM(CASE WHEN o.tipo_operacion = 'venta' THEN o.`importe total` ELSE 0 END) as importe_ventas,
    (SUM(CASE WHEN o.tipo_operacion = 'compra' THEN o.`importe total` ELSE 0 END) - 
     SUM(CASE WHEN o.tipo_operacion = 'venta' THEN o.`importe total` ELSE 0 END)) as inversion_neta
FROM activos a
LEFT JOIN operaciones o ON a.id = o.id_activo
GROUP BY a.id, a.denominacion, a.ticker, a.tipo, a.moneda
HAVING unidades_actuales > 0
ORDER BY a.denominacion";

$stmt = $db->prepare($sql);
$stmt->execute();
$activos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcular totales generales
$total_invertido = 0;
$total_valor_actual = 0;
$total_ganancia_perdida = 0;

foreach ($activos as $activo) {
    $total_invertido += $activo['inversion_neta'];
    
    // Para el valor actual, necesitamos el precio actual que el usuario introducirá manualmente
    // Por ahora, usaremos el último precio conocido para cálculos generales
    $ultimo_precio = getUltimoPrecio($activo['id'], $db);
    $valor_actual = $activo['unidades_actuales'] * $ultimo_precio;
    $total_valor_actual += $valor_actual;
    
    $ganancia_perdida = $valor_actual - $activo['inversion_neta'];
    $total_ganancia_perdida += $ganancia_perdida;
}

$titulo_pagina = "Dashboard - Cartera de Inversiones";
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h1><i class="fas fa-chart-line"></i> Dashboard de Cartera</h1>
        <p class="text-muted">Resumen de tu cartera de inversiones</p>
    </div>
</div>

<!-- Estadísticas generales -->
<div class="dashboard-stats">
    <div class="card summary-card bg-primary text-white">
        <div class="card-body">
            <div class="label">Total Invertido</div>
            <div class="value"><?php echo number_format($total_invertido, 2, ',', '.'); ?> €</div>
        </div>
    </div>
    
    <div class="card summary-card bg-success text-white">
        <div class="card-body">
            <div class="label">Valor Actual Estimado</div>
            <div class="value"><?php echo number_format($total_valor_actual, 2, ',', '.'); ?> €</div>
        </div>
    </div>
    
    <div class="card summary-card <?php echo $total_ganancia_perdida >= 0 ? 'bg-success' : 'bg-danger'; ?> text-white">
        <div class="card-body">
            <div class="label">Ganancia/Perdida Total</div>
            <div class="value"><?php echo number_format($total_ganancia_perdida, 2, ',', '.'); ?> € (<?php echo number_format(($total_ganancia_perdida / ($total_invertido > 0 ? $total_invertido : 1)) * 100, 2); ?>%)</div>
        </div>
    </div>
</div>

<!-- Filtros -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-filter"></i> Filtros</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <label for="filtro-tipo" class="form-label">Tipo de Activo</label>
                <select id="filtro-tipo" class="form-select">
                    <option value="">Todos los tipos</option>
                    <option value="etf">ETF</option>
                    <option value="Criptomoneda">Criptomoneda</option>
                    <option value="cuenta remunerada">Cuenta Remunerada</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filtro-operacion" class="form-label">Tipo de Operación</label>
                <select id="filtro-operacion" class="form-select">
                    <option value="">Todas las operaciones</option>
                    <option value="compra">Compra</option>
                    <option value="venta">Venta</option>
                </select>
            </div>
            <div class="col-md-6">
                <label for="buscador" class="form-label">Buscar Activo</label>
                <input type="text" id="buscador" class="form-control" placeholder="Buscar por denominación, ticker...">
            </div>
        </div>
    </div>
</div>

<!-- Tabla de activos -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-list"></i> Activos en Cartera</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover asset-table">
                <thead class="table-light">
                    <tr>
                        <th>Denominación</th>
                        <th>Ticker</th>
                        <th>Tipo</th>
                        <th>Unidades</th>
                        <th>Precio Medio (€)</th>
                        <th>Inversión Total (€)</th>
                        <th>Valor Actual (€)</th>
                        <th>Precio Actual (€)</th>
                        <th>Rentabilidad (%)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activos as $activo): ?>
                        <tr class="asset-row" data-tipo="<?php echo $activo['tipo']; ?>">
                            <td>
                                <a href="activo.php?id=<?php echo $activo['id']; ?>">
                                    <?php echo htmlspecialchars($activo['denominacion']); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($activo['ticker']); ?></td>
                            <td>
                                <span class="badge bg-secondary"><?php echo ucfirst($activo['tipo']); ?></span>
                            </td>
                            <td class="unidades-actuales"><?php echo number_format($activo['unidades_actuales'], 6, ',', '.'); ?></td>
                            <td class="precio-medio"><?php echo number_format($activo['inversion_neta'] / ($activo['unidades_compradas'] > 0 ? $activo['unidades_compradas'] : 1), 4, ',', '.'); ?></td>
                            <td><?php echo number_format($activo['inversion_neta'], 2, ',', '.'); ?></td>
                            <td class="valor-actual"><?php echo number_format($activo['unidades_actuales'] * getUltimoPrecio($activo['id'], $db), 2, ',', '.'); ?> €</td>
                            <td>
                                <input type="number" step="0.0001" class="form-control form-control-sm precio-actual-input" placeholder="Introducir precio">
                            </td>
                            <td class="rentabilidad">
                                <?php 
                                $precio_medio = $activo['inversion_neta'] / ($activo['unidades_compradas'] > 0 ? $activo['unidades_compradas'] : 1);
                                $ultimo_precio = getUltimoPrecio($activo['id'], $db);
                                $rentabilidad = calcularRentabilidad($activo['unidades_actuales'], $precio_medio, $ultimo_precio);
                                echo number_format($rentabilidad, 2) . '%';
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>