// Scripts JavaScript para la aplicación de gestión de inversiones

$(document).ready(function() {
    // Actualizar rentabilidad cuando se cambia el precio actual
    $('.precio-actual-input').on('input', function() {
        var row = $(this).closest('tr');
        var unidades = parseFloat(row.find('.unidades-actuales').text().replace(/,/g, ''));
        var precioMedio = parseFloat(row.find('.precio-medio').text().replace(/,/g, ''));
        var precioActual = parseFloat($(this).val());
        
        if (!isNaN(unidades) && !isNaN(precioMedio) && !isNaN(precioActual)) {
            var inversion = unidades * precioMedio;
            var valorActual = unidades * precioActual;
            var ganancia = valorActual - inversion;
            var rentabilidad = (ganancia / inversion) * 100;
            
            row.find('.valor-actual').text(valorActual.toFixed(2) + ' €');
            row.find('.rentabilidad').text(rentabilidad.toFixed(2) + '%');
            
            // Actualizar clase CSS según la rentabilidad
            var rentabilidadCell = row.find('.rentabilidad');
            rentabilidadCell.removeClass('rentabilidad-positive rentabilidad-negative');
            if (rentabilidad >= 0) {
                rentabilidadCell.addClass('rentabilidad-positive');
            } else {
                rentabilidadCell.addClass('rentabilidad-negative');
            }
        }
    });
    
    // Confirmación para operaciones importantes
    $('.btn-delete').on('click', function(e) {
        if (!confirm('¿Estás seguro de que deseas eliminar este elemento?')) {
            e.preventDefault();
        }
    });
    
    // Validación de formularios
    $('#operacionForm').on('submit', function(e) {
        var tipoOperacion = $('#tipo_operacion').val();
        var unidades = parseFloat($('#numero_acciones_transaccion').val());
        var precio = parseFloat($('#precio_activo_transaccion').val());
        
        if (isNaN(unidades) || unidades <= 0) {
            alert('El número de unidades debe ser mayor que cero.');
            e.preventDefault();
            return false;
        }
        
        if (isNaN(precio) || precio <= 0) {
            alert('El precio por unidad debe ser mayor que cero.');
            e.preventDefault();
            return false;
        }
    });
    
    // Filtrado de activos en el dashboard
    $('#filtro-tipo').on('change', function() {
        var selectedType = $(this).val();
        if (selectedType === '') {
            $('.asset-row').show();
        } else {
            $('.asset-row').each(function() {
                if ($(this).data('tipo') === selectedType) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }
    });
    
    // Actualizar totales en tiempo real en el formulario de operaciones
    $('#importe_transaccion, #numero_acciones_transaccion, #precio_activo_transaccion').on('input', function() {
        var importe = parseFloat($('#importe_transaccion').val()) || 0;
        var unidades = parseFloat($('#numero_acciones_transaccion').val()) || 0;
        var precio = parseFloat($('#precio_activo_transaccion').val()) || 0;
        
        // Calcular automáticamente el campo que falta si se introducen los otros dos
        if (importe === 0 && unidades !== 0 && precio !== 0) {
            $('#importe_transaccion').val((unidades * precio).toFixed(4));
        } else if (unidades === 0 && importe !== 0 && precio !== 0) {
            $('#numero_acciones_transaccion').val((importe / precio).toFixed(6));
        } else if (precio === 0 && importe !== 0 && unidades !== 0) {
            $('#precio_activo_transaccion').val((importe / unidades).toFixed(6));
        }
    });
});