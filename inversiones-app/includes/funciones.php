<?php
// Calcular posición de un activo
function calcularPosicionActivo($id_activo, $conn) {
    $sql = "SELECT 
                tipo_operacion,
                numero_acciones_transaccion,
                precio_activo_transaccion,
                `importe total`
            FROM operaciones 
            WHERE id_activo = :id_activo
            AND tipo_operacion = 'compra'
            ORDER BY STR_TO_DATE(fecha_operacion, '%d/%m/%Y')";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id_activo', $id_activo);
    $stmt->execute();
    
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $posicion = [
        'unidades_compradas' => 0,
        'unidades_vendidas' => 0,
        'importe_compras' => 0,
        'importe_ventas' => 0
    ];
    
    // Calcular totales para compras
    foreach ($resultados as $row) {
        $posicion['unidades_compradas'] += $row['numero_acciones_transaccion'];
        $posicion['importe_compras'] += $row['importe total'];
    }
    
    // Calcular totales para ventas
    $sql_ventas = "SELECT 
                SUM(numero_acciones_transaccion) as unidades_vendidas,
                SUM(`importe total`) as importe_ventas
            FROM operaciones 
            WHERE id_activo = :id_activo
            AND tipo_operacion = 'venta'";
    
    $stmt_ventas = $conn->prepare($sql_ventas);
    $stmt_ventas->bindParam(':id_activo', $id_activo);
    $stmt_ventas->execute();
    
    $ventas = $stmt_ventas->fetch(PDO::FETCH_ASSOC);
    
    if ($ventas && $ventas['unidades_vendidas']) {
        $posicion['unidades_vendidas'] = $ventas['unidades_vendidas'];
        $posicion['importe_ventas'] = $ventas['importe_ventas'];
    }
    
    $posicion['unidades_actuales'] = $posicion['unidades_compradas'] - $posicion['unidades_vendidas'];
    $posicion['inversion_neta'] = $posicion['importe_compras'] - $posicion['importe_ventas'];
    
    // Calcular precio medio ponderado solo para compras
    if ($posicion['unidades_compradas'] > 0) {
        $sql_precio_medio = "SELECT 
                    SUM(numero_acciones_transaccion * precio_activo_transaccion) / SUM(numero_acciones_transaccion) as precio_medio
                FROM operaciones 
                WHERE id_activo = :id_activo
                AND tipo_operacion = 'compra'";
        
        $stmt_precio = $conn->prepare($sql_precio_medio);
        $stmt_precio->bindParam(':id_activo', $id_activo);
        $stmt_precio->execute();
        
        $precio_result = $stmt_precio->fetch(PDO::FETCH_ASSOC);
        $posicion['precio_medio'] = $precio_result['precio_medio'] ? $precio_result['precio_medio'] : 0;
    } else {
        $posicion['precio_medio'] = 0;
    }
    
    return $posicion;
}

// Obtener último precio de un activo
function getUltimoPrecio($id_activo, $conn) {
    $sql = "SELECT precio_activo_transaccion 
            FROM operaciones 
            WHERE id_activo = :id_activo 
            ORDER BY STR_TO_DATE(fecha_operacion, '%d/%m/%Y') DESC 
            LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id_activo', $id_activo);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['precio_activo_transaccion'] : 0;
}

// Calcular rentabilidad de un activo
function calcularRentabilidad($unidades, $precio_medio, $precio_actual) {
    if ($precio_medio == 0) {
        return 0;
    }
    
    $inversion = $unidades * $precio_medio;
    $valor_actual = $unidades * $precio_actual;
    $ganancia = $valor_actual - $inversion;
    $rentabilidad = ($ganancia / $inversion) * 100;
    
    return $rentabilidad;
}

// Obtener todas las operaciones de un activo ordenadas por fecha
function getOperacionesPorActivo($id_activo, $conn) {
    $sql = "SELECT o.*, a.denominacion, a.ticker
            FROM operaciones o
            JOIN activos a ON o.id_activo = a.id
            WHERE o.id_activo = :id_activo
            ORDER BY STR_TO_DATE(o.fecha_operacion, '%d/%m/%Y') DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':id_activo', $id_activo);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Calcular estadísticas generales de la cartera
function calcularEstadisticasCartera($conn) {
    $sql = "SELECT 
                a.tipo,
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
            GROUP BY a.tipo
            HAVING unidades_actuales > 0";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>