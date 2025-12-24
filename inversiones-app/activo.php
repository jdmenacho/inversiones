<?php
require_once 'config/database.php';
require_once 'includes/funciones.php';

$database = new Database();
$db = $database->getConnection();

// Obtener el ID del activo de la URL
$id_activo = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_activo <= 0) {
    header('Location: index.php');
    exit();
}

// Obtener información del activo
$sql_activo = "SELECT * FROM activos WHERE id = :id";
$stmt_activo = $db->prepare($sql_activo);
$stmt_activo->bindParam(':id', $id_activo);
$stmt_activo->execute();
$activo = $stmt_activo->fetch(PDO::FETCH_ASSOC);

if (!$activo) {
    header('Location: index.php');
    exit();
}

// Obtener operaciones del activo
$operaciones = getOperacionesPorActivo($id_activo, $db);

// Calcular posición del activo
$posicion = calcularPosicionActivo($id_activo, $db);

$titulo_pagina = "Detalle de Activo - " . $activo['denominacion'];
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h1><i class="fas fa-chart-pie"></i> Detalle de Activo</h1>
        <p class="text-muted"><?php echo htmlspecialchars($activo['denominacion']); ?></p>
    </div>
</div>

<!-- Información del activo -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Información del Activo</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <th>Denominación:</th>
                        <td><?php echo htmlspecialchars($activo['denominacion']); ?></td>
                    </tr>
                    <tr>
                        <th>Ticker:</th>
                        <td><?php echo htmlspecialchars($activo['ticker']); ?></td>
                    </tr>
                    <tr>
                        <th>ISIN:</th>
                        <td><?php echo htmlspecialchars($activo['isin']); ?></td>
                    </tr>
                    <tr>
                        <th>Tipo:</th>
                        <td><span class="badge bg-secondary"><?php echo ucfirst($activo['tipo']); ?></span></td>
                    </tr>
                    <tr>
                        <th>Tipo de Activo:</th>
                        <td><?php echo htmlspecialchars($activo['tipo_activo']); ?></td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <th>Emisor:</th>
                        <td><?php echo htmlspecialchars($activo['emisor']); ?></td>
                    </tr>
                    <tr>
                        <th>Moneda:</th>
                        <td><?php echo htmlspecialchars($activo['moneda']); ?></td>
                    </tr>
                    <tr>
                        <th>Coste Anual:</th>
                        <td><?php echo $activo['coste_anual'] ? $activo['coste_anual'] . '%' : 'N/A'; ?></td>
                    </tr>
                    <tr>
                        <th>Dividendo:</th>
                        <td><?php echo htmlspecialchars($activo['reparto_dividendo']); ?></td>
                    </tr>
                    <tr>
                        <th>Tamaño:</th>
                        <td><?php echo htmlspecialchars($activo['tamano']); ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Estadísticas del activo -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-calculator"></i> Estadísticas del Activo</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <div class="summary-card bg-primary text-white">
                    <div class="label">Unidades Totales</div>
                    <div class="value"><?php echo number_format($posicion['unidades_actuales'], 6, ',', '.'); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="summary-card bg-info text-white">
                    <div class="label">Precio Medio Compra (€)</div>
                    <div class="value"><?php echo number_format($posicion['precio_medio'], 4, ',', '.'); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="summary-card bg-warning text-dark">
                    <div class="label">Inversión Total (€)</div>
                    <div class="value"><?php echo number_format($posicion['inversion_neta'], 2, ',', '.'); ?></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="summary-card bg-success text-white">
                    <div class="label">Valor Actual (€)</div>
                    <div class="value">
                        <input type="number" step="0.0001" id="precio-actual" class="form-control form-control-sm" placeholder="Introducir precio">
                        <span id="valor-actual"><?php echo number_format($posicion['unidades_actuales'] * getUltimoPrecio($id_activo, $db), 2, ',', '.'); ?> €</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-md-3">
                <div class="summary-card bg-success text-white">
                    <div class="label">Rentabilidad (%)</div>
                    <div class="value" id="rentabilidad">
                        <?php 
                        $rentabilidad = calcularRentabilidad($posicion['unidades_actuales'], $posicion['precio_medio'], getUltimoPrecio($id_activo, $db));
                        echo number_format($rentabilidad, 2) . '%';
                        ?>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="summary-card <?php echo ($posicion['unidades_actuales'] * getUltimoPrecio($id_activo, $db) - $posicion['inversion_neta']) >= 0 ? 'bg-success' : 'bg-danger'; ?> text-white">
                    <div class="label">Ganancia/Perdida (€)</div>
                    <div class="value">
                        <?php 
                        $ganancia_perdida = ($posicion['unidades_actuales'] * getUltimoPrecio($id_activo, $db)) - $posicion['inversion_neta'];
                        echo number_format($ganancia_perdida, 2, ',', '.') . ' €';
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Operaciones del activo -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-exchange-alt"></i> Historial de Operaciones</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo Operación</th>
                        <th>Precio Unitario (€)</th>
                        <th>Nº Acciones/Unidades</th>
                        <th>Importe Total (€)</th>
                        <th>Comisión Broker (€)</th>
                        <th>Broker</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($operaciones as $op): ?>
                        <tr>
                            <td><?php echo $op['fecha_operacion']; ?></td>
                            <td>
                                <span class="badge <?php echo $op['tipo_operacion'] === 'compra' ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo ucfirst($op['tipo_operacion']); ?>
                                </span>
                            </td>
                            <td><?php echo $op['precio_activo_transaccion'] ? number_format($op['precio_activo_transaccion'], 4, ',', '.') : 'N/A'; ?></td>
                            <td><?php echo $op['numero_acciones_transaccion'] ? number_format($op['numero_acciones_transaccion'], 6, ',', '.') : 'N/A'; ?></td>
                            <td><?php echo number_format($op['importe total'], 2, ',', '.'); ?></td>
                            <td><?php echo number_format($op['comision_broker'], 2, ',', '.'); ?></td>
                            <td><?php echo htmlspecialchars($op['nombre_broker']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#precio-actual').on('input', function() {
        var precioActual = parseFloat($(this).val());
        var unidades = <?php echo $posicion['unidades_actuales']; ?>;
        var precioMedio = <?php echo $posicion['precio_medio']; ?>;
        
        if (!isNaN(precioActual)) {
            var valorActual = unidades * precioActual;
            var rentabilidad = ((valorActual - (unidades * precioMedio)) / (unidades * precioMedio)) * 100;
            var gananciaPerdida = valorActual - (unidades * precioMedio);
            
            $('#valor-actual').text(valorActual.toFixed(2) + ' €');
            $('#rentabilidad').text(rentabilidad.toFixed(2) + '%');
            
            // Actualizar color del ganancia/perdida
            var gananciaPerdidaCard = $('.summary-card').eq(5);
            gananciaPerdidaCard.removeClass('bg-success bg-danger');
            if (gananciaPerdida >= 0) {
                gananciaPerdidaCard.addClass('bg-success');
            } else {
                gananciaPerdidaCard.addClass('bg-danger');
            }
            gananciaPerdidaCard.find('.value').html(gananciaPerdida.toFixed(2) + ' €');
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>