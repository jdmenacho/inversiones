# Aplicación de Gestión de Carteras de Inversión

## Descripción
Aplicación web completa para la gestión de carteras de inversión, desarrollada en PHP con MariaDB como base de datos. Permite gestionar activos financieros (ETFs, criptomonedas, cuentas remuneradas, etc.) y realizar un seguimiento detallado de operaciones de compra/venta.

## Características

### Dashboard Principal
- Vista resumen de toda la cartera con estadísticas clave
- Tabla con lista de activos en cartera
- Filtros por tipo de activo y tipo de operación
- Resumen general con totales invertidos y valor actual

### Gestión de Activos
- CRUD completo para activos financieros
- Búsqueda y paginación
- Soporte para diferentes tipos de activos (ETFs, criptomonedas, cuentas remuneradas)

### Gestión de Operaciones
- Registro de operaciones de compra/venta
- Validación de datos y comprobación de unidades disponibles
- Integración con brokers

### Vista Detalle de Activo
- Información completa del activo
- Historial de operaciones
- Cálculo de rentabilidad en tiempo real

## Tecnologías Utilizadas

- **Backend**: PHP 8.3+
- **Base de datos**: MariaDB 11.5.2
- **Frontend**: HTML5, CSS3, JavaScript (jQuery)
- **Framework CSS**: Bootstrap 5
- **Conexión BD**: PDO con prepared statements

## Requisitos del Sistema

- Servidor web (Apache/Nginx)
- PHP 8.3+
- MariaDB 11.5.2
- Extensiones PHP: PDO, PDO_MySQL

## Configuración

1. Copiar los archivos a tu directorio web
2. Crear la base de datos `inversiones` en MariaDB
3. Importar la estructura de la base de datos (archivo `sql/estructura_db.sql`)
4. Configurar los parámetros de conexión en `config/database.php` si es necesario

## Estructura de Archivos

```
/inversiones-app/
├── index.php              # Dashboard principal
├── activo.php             # Detalle de activo
├── operaciones.php        # Gestión de operaciones
├── activos.php            # Gestión de activos
├── config/
│   └── database.php       # Configuración conexión BD
├── includes/
│   ├── header.php         # Cabecera común
│   ├── footer.php         # Pie común
│   └── funciones.php      # Funciones auxiliares
├── css/
│   └── styles.css         # Estilos principales
├── js/
│   └── scripts.js         # JavaScript común
└── sql/
    └── estructura_db.sql  # Estructura de la base de datos
```

## Base de Datos

La aplicación utiliza las siguientes tablas:

- `activos`: Información sobre los activos financieros
- `operaciones`: Registro de operaciones de compra/venta
- `broker`: Información sobre los brokers utilizados

## Seguridad

- Uso de prepared statements para prevenir inyección SQL
- Validación y sanitización de inputs
- Manejo seguro de errores

## Funcionalidades Avanzadas

- Cálculo de precio medio ponderado
- Cálculo de rentabilidad en tiempo real
- Soporte para diferentes tipos de activos y divisas
- Interfaz responsiva y amigable

## Cálculos Financieros

- Unidades en cartera = Σ(compras) - Σ(ventas)
- Precio medio ponderado = Σ(precio × unidades) / Σ(unidades) para compras
- Inversión total = Σ(importe_total para compras) - Σ(importe_total para ventas)
- Valor actual = unidades × último_precio_conocido
- Ganancia/Perdida = valor_actual - inversión_total