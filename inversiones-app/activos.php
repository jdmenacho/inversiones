<?php
require_once 'config/database.php';
require_once 'includes/funciones.php';

$database = new Database();
$db = $database->getConnection();

// Manejar acciones CRUD
$mensaje = '';
$mensaje_tipo = '';

// Manejar el envío del formulario de nuevo activo
if (isset($_POST['accion']) && $_POST['accion'] == 'crear') {
    $tipo = $_POST['tipo'];
    $tipo_activo = $_POST['tipo_activo'];
    $denominacion = $_POST['denominacion'];
    $isin = $_POST['isin'];
    $wkn = $_POST['wkn'];
    $ticker = $_POST['ticker'];
    $coste_anual = $_POST['coste_anual'];
    $reparto_dividendo = $_POST['reparto_dividendo'];
    $moneda = $_POST['moneda'];
    $emisor = $_POST['emisor'];
    $tamano = $_POST['tamano'];
    
    // Validación
    if (empty($tipo) || empty($denominacion)) {
        $mensaje = 'Los campos tipo y denominación son obligatorios.';
        $mensaje_tipo = 'error';
    } else {
        $sql = "INSERT INTO activos (tipo, tipo_activo, denominacion, isin, wkn, ticker, coste_anual, reparto_dividendo, moneda, emisor, tamano, fecha_creacion, fecha_actualizacion) 
                VALUES (:tipo, :tipo_activo, :denominacion, :isin, :wkn, :ticker, :coste_anual, :reparto_dividendo, :moneda, :emisor, :tamano, :fecha_creacion, :fecha_actualizacion)";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':tipo', $tipo);
        $stmt->bindParam(':tipo_activo', $tipo_activo);
        $stmt->bindParam(':denominacion', $denominacion);
        $stmt->bindParam(':isin', $isin);
        $stmt->bindParam(':wkn', $wkn);
        $stmt->bindParam(':ticker', $ticker);
        $stmt->bindParam(':coste_anual', $coste_anual);
        $stmt->bindParam(':reparto_dividendo', $reparto_dividendo);
        $stmt->bindParam(':moneda', $moneda);
        $stmt->bindParam(':emisor', $emisor);
        $stmt->bindParam(':tamano', $tamano);
        $stmt->bindValue(':fecha_creacion', date('d/m/Y'));
        $stmt->bindValue(':fecha_actualizacion', date('d/m/Y'));
        
        if ($stmt->execute()) {
            $mensaje = 'Activo creado correctamente.';
            $mensaje_tipo = 'success';
        } else {
            $mensaje = 'Error al crear el activo.';
            $mensaje_tipo = 'error';
        }
    }
}

// Manejar la actualización de un activo
if (isset($_POST['accion']) && $_POST['accion'] == 'actualizar') {
    $id = $_POST['id'];
    $tipo = $_POST['tipo'];
    $tipo_activo = $_POST['tipo_activo'];
    $denominacion = $_POST['denominacion'];
    $isin = $_POST['isin'];
    $wkn = $_POST['wkn'];
    $ticker = $_POST['ticker'];
    $coste_anual = $_POST['coste_anual'];
    $reparto_dividendo = $_POST['reparto_dividendo'];
    $moneda = $_POST['moneda'];
    $emisor = $_POST['emisor'];
    $tamano = $_POST['tamano'];
    
    // Validación
    if (empty($id) || empty($tipo) || empty($denominacion)) {
        $mensaje = 'Los campos id, tipo y denominación son obligatorios.';
        $mensaje_tipo = 'error';
    } else {
        $sql = "UPDATE activos SET tipo=:tipo, tipo_activo=:tipo_activo, denominacion=:denominacion, isin=:isin, wkn=:wkn, ticker=:ticker, coste_anual=:coste_anual, reparto_dividendo=:reparto_dividendo, moneda=:moneda, emisor=:emisor, tamano=:tamano, fecha_actualizacion=:fecha_actualizacion WHERE id=:id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':tipo', $tipo);
        $stmt->bindParam(':tipo_activo', $tipo_activo);
        $stmt->bindParam(':denominacion', $denominacion);
        $stmt->bindParam(':isin', $isin);
        $stmt->bindParam(':wkn', $wkn);
        $stmt->bindParam(':ticker', $ticker);
        $stmt->bindParam(':coste_anual', $coste_anual);
        $stmt->bindParam(':reparto_dividendo', $reparto_dividendo);
        $stmt->bindParam(':moneda', $moneda);
        $stmt->bindParam(':emisor', $emisor);
        $stmt->bindParam(':tamano', $tamano);
        $stmt->bindValue(':fecha_actualizacion', date('d/m/Y'));
        
        if ($stmt->execute()) {
            $mensaje = 'Activo actualizado correctamente.';
            $mensaje_tipo = 'success';
        } else {
            $mensaje = 'Error al actualizar el activo.';
            $mensaje_tipo = 'error';
        }
    }
}

// Manejar la eliminación de un activo
if (isset($_GET['accion']) && $_GET['accion'] == 'eliminar' && isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Verificar si el activo tiene operaciones asociadas
    $sql_check = "SELECT COUNT(*) FROM operaciones WHERE id_activo = :id";
    $stmt_check = $db->prepare($sql_check);
    $stmt_check->bindParam(':id', $id);
    $stmt_check->execute();
    $count = $stmt_check->fetchColumn();
    
    if ($count > 0) {
        $mensaje = 'No se puede eliminar el activo porque tiene operaciones asociadas.';
        $mensaje_tipo = 'error';
    } else {
        $sql = "DELETE FROM activos WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            $mensaje = 'Activo eliminado correctamente.';
            $mensaje_tipo = 'success';
        } else {
            $mensaje = 'Error al eliminar el activo.';
            $mensaje_tipo = 'error';
        }
    }
}

// Obtener activos con paginación y búsqueda
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$registros_por_pagina = 10;
$offset = ($pagina - 1) * $registros_por_pagina;

// Búsqueda
$busqueda = isset($_GET['busqueda']) ? $_GET['busqueda'] : '';
$busqueda_sql = '';
$params = [];

if (!empty($busqueda)) {
    $busqueda_sql = "WHERE denominacion LIKE :busqueda OR ticker LIKE :busqueda OR isin LIKE :busqueda";
    $params[':busqueda'] = '%' . $busqueda . '%';
}

// Contar total de registros
$sql_count = "SELECT COUNT(*) FROM activos " . $busqueda_sql;
$stmt_count = $db->prepare($sql_count);
if (!empty($params)) {
    foreach ($params as $key => $value) {
        $stmt_count->bindParam($key, $value);
    }
}
$stmt_count->execute();
$total_registros = $stmt_count->fetchColumn();
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Obtener activos
$sql = "SELECT * FROM activos " . $busqueda_sql . " ORDER BY denominacion LIMIT :limit OFFSET :offset";
$stmt = $db->prepare($sql);
if (!empty($params)) {
    foreach ($params as $key => $value) {
        $stmt->bindParam($key, $value);
    }
}
$stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$activos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$titulo_pagina = "Gestión de Activos";
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h1><i class="fas fa-coins"></i> Gestión de Activos</h1>
        <p class="text-muted">Administrar tus activos financieros</p>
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
        <!-- Formulario para añadir nuevo activo -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Añadir Nuevo Activo</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="accion" value="crear">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tipo" class="form-label">Tipo *</label>
                                <select class="form-select" id="tipo" name="tipo" required>
                                    <option value="">Seleccionar tipo</option>
                                    <option value="etf">ETF</option>
                                    <option value="Criptomoneda">Criptomoneda</option>
                                    <option value="cuenta remunerada">Cuenta Remunerada</option>
                                    <option value="accion">Acción</option>
                                    <option value="bono">Bono</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tipo_activo" class="form-label">Tipo de Activo</label>
                                <input type="text" class="form-control" id="tipo_activo" name="tipo_activo">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="denominacion" class="form-label">Denominación *</label>
                                <input type="text" class="form-control" id="denominacion" name="denominacion" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="ticker" class="form-label">Ticker</label>
                                <input type="text" class="form-control" id="ticker" name="ticker">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="isin" class="form-label">ISIN</label>
                                <input type="text" class="form-control" id="isin" name="isin">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="wkn" class="form-label">WKN</label>
                                <input type="text" class="form-control" id="wkn" name="wkn">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="emisor" class="form-label">Emisor</label>
                                <input type="text" class="form-control" id="emisor" name="emisor">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="moneda" class="form-label">Moneda</label>
                                <select class="form-select" id="moneda" name="moneda">
                                    <option value="euro">Euro (€)</option>
                                    <option value="usd">Dólar (USD)</option>
                                    <option value="digital">Digital</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="coste_anual" class="form-label">Coste Anual (%)</label>
                                <input type="number" step="0.0001" class="form-control" id="coste_anual" name="coste_anual">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="reparto_dividendo" class="form-label">Reparto Dividendo</label>
                                <select class="form-select" id="reparto_dividendo" name="reparto_dividendo">
                                    <option value="">Seleccionar opción</option>
                                    <option value="acc">Accumulating (Acc)</option>
                                    <option value="dist">Distributing (Dist)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="tamano" class="form-label">Tamaño</label>
                        <input type="text" class="form-control" id="tamano" name="tamano">
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">Añadir Activo</button>
                        <button type="reset" class="btn btn-secondary">Limpiar</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Listado de activos -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list"></i> Listado de Activos</h5>
            </div>
            <div class="card-body">
                <!-- Barra de búsqueda -->
                <div class="row mb-3">
                    <div class="col-md-8">
                        <form method="GET" action="">
                            <div class="input-group">
                                <input type="text" class="form-control" name="busqueda" placeholder="Buscar por denominación, ticker o ISIN..." value="<?php echo htmlspecialchars($busqueda); ?>">
                                <button class="btn btn-outline-secondary" type="submit">Buscar</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-4">
                        <div class="d-grid">
                            <a href="activos.php" class="btn btn-secondary">Limpiar Búsqueda</a>
                        </div>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Denominación</th>
                                <th>Ticker</th>
                                <th>Tipo</th>
                                <th>Moneda</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activos as $activo): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($activo['denominacion']); ?></td>
                                    <td><?php echo htmlspecialchars($activo['ticker']); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo ucfirst($activo['tipo']); ?></span></td>
                                    <td><?php echo htmlspecialchars($activo['moneda']); ?></td>
                                    <td>
                                        <a href="activo.php?id=<?php echo $activo['id']; ?>" class="btn btn-sm btn-info">Ver</a>
                                        <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editarModal" 
                                                data-id="<?php echo $activo['id']; ?>"
                                                data-tipo="<?php echo $activo['tipo']; ?>"
                                                data-tipo_activo="<?php echo $activo['tipo_activo']; ?>"
                                                data-denominacion="<?php echo $activo['denominacion']; ?>"
                                                data-isin="<?php echo $activo['isin']; ?>"
                                                data-wkn="<?php echo $activo['wkn']; ?>"
                                                data-ticker="<?php echo $activo['ticker']; ?>"
                                                data-coste_anual="<?php echo $activo['coste_anual']; ?>"
                                                data-reparto_dividendo="<?php echo $activo['reparto_dividendo']; ?>"
                                                data-moneda="<?php echo $activo['moneda']; ?>"
                                                data-emisor="<?php echo $activo['emisor']; ?>"
                                                data-tamano="<?php echo $activo['tamano']; ?>">
                                            Editar
                                        </button>
                                        <a href="?accion=eliminar&id=<?php echo $activo['id']; ?>" class="btn btn-sm btn-danger btn-delete">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Paginación -->
                <?php if ($total_paginas > 1): ?>
                    <nav aria-label="Navegación de páginas">
                        <ul class="pagination justify-content-center">
                            <?php if ($pagina > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?pagina=<?php echo $pagina - 1; ?>&busqueda=<?php echo urlencode($busqueda); ?>">Anterior</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                                <li class="page-item <?php echo $i == $pagina ? 'active' : ''; ?>">
                                    <a class="page-link" href="?pagina=<?php echo $i; ?>&busqueda=<?php echo urlencode($busqueda); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($pagina < $total_paginas): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?pagina=<?php echo $pagina + 1; ?>&busqueda=<?php echo urlencode($busqueda); ?>">Siguiente</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Instrucciones</h5>
            </div>
            <div class="card-body">
                <p>Utilice este formulario para añadir nuevos activos a su cartera.</p>
                <p>Los campos marcados con <span class="text-danger">*</span> son obligatorios.</p>
                <p>Puede buscar activos existentes por denominación, ticker o ISIN.</p>
                <p>Los activos con operaciones asociadas no pueden ser eliminados.</p>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Estadísticas</h5>
            </div>
            <div class="card-body">
                <p><strong>Total de activos:</strong> <?php echo $total_registros; ?></p>
                <p><strong>Tipos de activos:</strong></p>
                <?php
                $sql_stats = "SELECT tipo, COUNT(*) as cantidad FROM activos GROUP BY tipo";
                $stmt_stats = $db->prepare($sql_stats);
                $stmt_stats->execute();
                $stats = $stmt_stats->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <ul class="list-group">
                    <?php foreach ($stats as $stat): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?php echo ucfirst($stat['tipo']); ?>
                            <span class="badge bg-primary rounded-pill"><?php echo $stat['cantidad']; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Modal para editar activo -->
<div class="modal fade" id="editarModal" tabindex="-1" aria-labelledby="editarModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editarModalLabel">Editar Activo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_tipo" class="form-label">Tipo *</label>
                        <select class="form-select" id="edit_tipo" name="tipo" required>
                            <option value="etf">ETF</option>
                            <option value="Criptomoneda">Criptomoneda</option>
                            <option value="cuenta remunerada">Cuenta Remunerada</option>
                            <option value="accion">Acción</option>
                            <option value="bono">Bono</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_tipo_activo" class="form-label">Tipo de Activo</label>
                        <input type="text" class="form-control" id="edit_tipo_activo" name="tipo_activo">
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_denominacion" class="form-label">Denominación *</label>
                        <input type="text" class="form-control" id="edit_denominacion" name="denominacion" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_ticker" class="form-label">Ticker</label>
                        <input type="text" class="form-control" id="edit_ticker" name="ticker">
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_isin" class="form-label">ISIN</label>
                        <input type="text" class="form-control" id="edit_isin" name="isin">
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_wkn" class="form-label">WKN</label>
                        <input type="text" class="form-control" id="edit_wkn" name="wkn">
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_emisor" class="form-label">Emisor</label>
                        <input type="text" class="form-control" id="edit_emisor" name="emisor">
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_moneda" class="form-label">Moneda</label>
                        <select class="form-select" id="edit_moneda" name="moneda">
                            <option value="euro">Euro (€)</option>
                            <option value="usd">Dólar (USD)</option>
                            <option value="digital">Digital</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_coste_anual" class="form-label">Coste Anual (%)</label>
                        <input type="number" step="0.0001" class="form-control" id="edit_coste_anual" name="coste_anual">
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_reparto_dividendo" class="form-label">Reparto Dividendo</label>
                        <select class="form-select" id="edit_reparto_dividendo" name="reparto_dividendo">
                            <option value="">Seleccionar opción</option>
                            <option value="acc">Accumulating (Acc)</option>
                            <option value="dist">Distributing (Dist)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_tamano" class="form-label">Tamaño</label>
                        <input type="text" class="form-control" id="edit_tamano" name="tamano">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-primary">Actualizar Activo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Rellenar el modal con los datos del activo seleccionado
    $('#editarModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget); // Botón que activó el modal
        var id = button.data('id');
        var tipo = button.data('tipo');
        var tipo_activo = button.data('tipo_activo');
        var denominacion = button.data('denominacion');
        var isin = button.data('isin');
        var wkn = button.data('wkn');
        var ticker = button.data('ticker');
        var coste_anual = button.data('coste_anual');
        var reparto_dividendo = button.data('reparto_dividendo');
        var moneda = button.data('moneda');
        var emisor = button.data('emisor');
        var tamano = button.data('tamano');
        
        var modal = $(this);
        modal.find('#edit_id').val(id);
        modal.find('#edit_tipo').val(tipo);
        modal.find('#edit_tipo_activo').val(tipo_activo);
        modal.find('#edit_denominacion').val(denominacion);
        modal.find('#edit_isin').val(isin);
        modal.find('#edit_wkn').val(wkn);
        modal.find('#edit_ticker').val(ticker);
        modal.find('#edit_coste_anual').val(coste_anual);
        modal.find('#edit_reparto_dividendo').val(reparto_dividendo);
        modal.find('#edit_moneda').val(moneda);
        modal.find('#edit_emisor').val(emisor);
        modal.find('#edit_tamano').val(tamano);
    });
});
</script>

<?php include 'includes/footer.php'; ?>