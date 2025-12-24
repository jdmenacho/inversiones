<?php
require_once 'config/database.php';
require_once 'includes/funciones.php';

$database = new Database();
$db = $database->getConnection();

// Manejar el envío del formulario
$mensaje = '';
$mensaje_tipo = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_activo = $_POST['id_activo'];
    $fecha_operacion = $_POST['fecha_operacion'];
    $tipo_operacion = $_POST['tipo_operacion'];
    $importe_transaccion = $_POST['importe_transaccion'];
    $importe_total = $_POST['importe_total'];
    $comision_broker = $_POST['comision_broker'];
    $nombre_broker = $_POST['nombre_broker'];
    $precio_activo_transaccion = $_POST['precio_activo_transaccion'];
    $numero_acciones_transaccion = $_POST['numero_acciones_transaccion'];
    $estrategia = $_POST['estrategia'];
    
    // Validación básica
    if (empty($id_activo) || empty($fecha_operacion) || empty($tipo_operacion) || 
        empty($importe_transaccion) || empty($importe_total) || empty($nombre_broker) || 
        empty($precio_activo_transaccion) || empty($numero_acciones_transaccion)) {
        $mensaje = 'Todos los campos obligatorios deben estar completados.';
        $mensaje_tipo = 'error';
    } else {
        // Preparar la consulta SQL
        $sql = "INSERT INTO operaciones (id_activo, fecha_operacion, tipo_operacion, importe_transaccion, `importe total`, comision_broker, nombre_broker, precio_activo_transaccion, numero_acciones_transaccion) 
                VALUES (:id_activo, :fecha_operacion, :tipo_operacion, :importe_transaccion, :importe_total, :comision_broker, :nombre_broker, :precio_activo_transaccion, :numero_acciones_transaccion)";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id_activo', $id_activo);
        $stmt->bindParam(':fecha_operacion', $fecha_operacion);
        $stmt->bindParam(':tipo_operacion', $tipo_operacion);
        $stmt->bindParam(':importe_transaccion', $importe_transaccion);
        $stmt->bindParam(':importe_total', $importe_total);
        $stmt->bindParam(':comision_broker', $comision_broker);
        $stmt->bindParam(':nombre_broker', $nombre_broker);
        $stmt->bindParam(':precio_activo_transaccion', $precio_activo_transaccion);
        $stmt->bindParam(':numero_acciones_transaccion', $numero_acciones_transaccion);
        
        if ($stmt->execute()) {
            $mensaje = 'Operación registrada correctamente.';
            $mensaje_tipo = 'success';
        } else {
            $mensaje = 'Error al registrar la operación.';
            $mensaje_tipo = 'error';
        }
    }
}

// Obtener activos para el dropdown
$sql_activos = "SELECT id, denominacion, ticker FROM activos ORDER BY denominacion";
$stmt_activos = $db->prepare($sql_activos);
$stmt_activos->execute();
$activos = $stmt_activos->fetchAll(PDO::FETCH_ASSOC);

// Obtener brokers para el dropdown
$sql_brokers = "SELECT id, nombre FROM broker ORDER BY nombre";
$stmt_brokers = $db->prepare($sql_brokers);
$stmt_brokers->execute();
$brokers = $stmt_brokers->fetchAll(PDO::FETCH_ASSOC);

$titulo_pagina = "Gestión de Operaciones";
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h1><i class="fas fa-exchange-alt"></i> Gestión de Operaciones</h1>
        <p class="text-muted">Registrar nuevas operaciones de compra/venta</p>
    </div>
</div>

<?php if ($mensaje): ?>
    <div class="alert alert-<?php echo $mensaje_tipo === 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($mensaje); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Nueva Operación</h5>
            </div>
            <div class="card-body">
                <form id="operacionForm" method="POST" action="">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="id_activo" class="form-label">Activo *</label>
                                <select class="form-select" id="id_activo" name="id_activo" required>
                                    <option value="">Seleccionar activo</option>
                                    <?php foreach ($activos as $activo): ?>
                                        <option value="<?php echo $activo['id']; ?>">
                                            <?php echo htmlspecialchars($activo['denominacion']); ?> (<?php echo htmlspecialchars($activo['ticker']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="mt-2">
                                    <a href="activos.php" class="btn btn-outline-primary btn-sm">Añadir nuevo activo</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="fecha_operacion" class="form-label">Fecha Operación *</label>
                                <input type="date" class="form-control" id="fecha_operacion" name="fecha_operacion" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tipo_operacion" class="form-label">Tipo Operación *</label>
                                <select class="form-select" id="tipo_operacion" name="tipo_operacion" required>
                                    <option value="">Seleccionar tipo</option>
                                    <option value="compra">Compra</option>
                                    <option value="venta">Venta</option>
                                    <option value="pago intereses">Pago Intereses</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nombre_broker" class="form-label">Nombre del Broker *</label>
                                <select class="form-select" id="nombre_broker" name="nombre_broker" required>
                                    <option value="">Seleccionar broker</option>
                                    <?php foreach ($brokers as $broker): ?>
                                        <option value="<?php echo htmlspecialchars($broker['nombre']); ?>">
                                            <?php echo htmlspecialchars($broker['nombre']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="precio_activo_transaccion" class="form-label">Precio por Unidad (€) *</label>
                                <input type="number" step="0.0001" class="form-control" id="precio_activo_transaccion" name="precio_activo_transaccion" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="numero_acciones_transaccion" class="form-label">Número de Unidades *</label>
                                <input type="number" step="0.000001" class="form-control" id="numero_acciones_transaccion" name="numero_acciones_transaccion" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="importe_transaccion" class="form-label">Importe Transacción (€) *</label>
                                <input type="number" step="0.0001" class="form-control" id="importe_transaccion" name="importe_transaccion" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="comision_broker" class="form-label">Comisión Broker (€)</label>
                                <input type="number" step="0.01" class="form-control" id="comision_broker" name="comision_broker" value="0.00">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="importe_total" class="form-label">Importe Total (€) *</label>
                                <input type="number" step="0.01" class="form-control" id="importe_total" name="importe_total" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="estrategia" class="form-label">Estrategia</label>
                        <select class="form-select" id="estrategia" name="estrategia">
                            <option value="">Seleccionar estrategia</option>
                            <option value="largo plazo">Largo Plazo</option>
                            <option value="trading intradia">Trading Intradía</option>
                            <option value="swing trading">Swing Trading</option>
                        </select>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">Registrar Operación</button>
                        <button type="reset" class="btn btn-secondary">Limpiar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Instrucciones</h5>
            </div>
            <div class="card-body">
                <p>Complete todos los campos obligatorios marcados con <span class="text-danger">*</span>.</p>
                <p>El importe total debe incluir comisiones.</p>
                <p>Para operaciones de venta, asegúrese de tener suficientes unidades disponibles.</p>
                <p>Si no encuentra el activo que desea operar, puede añadirlo desde el formulario de activos.</p>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list"></i> Últimas Operaciones</h5>
            </div>
            <div class="card-body">
                <?php
                $sql_ultimas = "SELECT o.*, a.denominacion 
                               FROM operaciones o 
                               JOIN activos a ON o.id_activo = a.id 
                               ORDER BY STR_TO_DATE(o.fecha_operacion, '%d/%m/%Y') DESC 
                               LIMIT 5";
                $stmt_ultimas = $db->prepare($sql_ultimas);
                $stmt_ultimas->execute();
                $ultimas_operaciones = $stmt_ultimas->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <?php if (count($ultimas_operaciones) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Activo</th>
                                    <th>Tipo</th>
                                    <th>Importe</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimas_operaciones as $op): ?>
                                    <tr>
                                        <td><?php echo $op['fecha_operacion']; ?></td>
                                        <td><?php echo htmlspecialchars($op['denominacion']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $op['tipo_operacion'] === 'compra' ? 'bg-success' : 'bg-danger'; ?>">
                                                <?php echo ucfirst($op['tipo_operacion']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo number_format($op['importe total'], 2, ',', '.'); ?> €</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No hay operaciones registradas aún.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>