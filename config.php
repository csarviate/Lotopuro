<?php
// config.php - VERSIÓN FINAL CORREGIDA

// Verificar si la sesión NO está activa antes de iniciarla
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('America/Bogota');

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'uxion');

// Variable global de conexión
global $conn;

// Intentar conexión SOLO si estamos en un archivo que lo necesita
$conn = null;
$configuraciones = [];

// Solo intentar conectar si no estamos en database-setup.php
if (basename($_SERVER['PHP_SELF']) !== 'database-setup.php') {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            // Si no existe la base de datos
            if ($conn->connect_errno == 1049) {
                // Configuraciones por defecto sin BD
                $configuraciones = obtenerConfiguracionesDefault();
            } else {
                // Error de conexión
                $conn = null;
                $configuraciones = obtenerConfiguracionesDefault();
            }
        } else {
            // Conexión exitosa
            $conn->set_charset("utf8");
            $configuraciones = obtenerConfiguracionesBD($conn);
        }
        
    } catch (Exception $e) {
        $conn = null;
        $configuraciones = obtenerConfiguracionesDefault();
    }
}

// Función para obtener configuraciones desde BD
function obtenerConfiguracionesBD($conn) {
    $configs = [];
    
    if ($conn && !$conn->connect_error) {
        $sql = "SELECT clave, valor FROM configuraciones";
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $configs[$row['clave']] = ['valor' => $row['valor']];
            }
        }
    }
    
    // Si no hay configuraciones en BD, usar por defecto
    if (empty($configs)) {
        $configs = obtenerConfiguracionesDefault();
    }
    
    return $configs;
}

// Función para configuraciones por defecto
function obtenerConfiguracionesDefault() {
    return [
        'nombre_empresa' => ['valor' => 'Lestradamus'],
        'costo_envio_por_km' => ['valor' => '10'],
        'horario_apertura' => ['valor' => '9:00'],
        'horario_cierre' => ['valor' => '23:20'],
        'telefono_contacto' => ['valor' => '(321) 480-1805'],
        'whatsapp_contacto' => ['valor' => '3214801805'],
        'email_contacto' => ['valor' => 'info@lestradamus.com'],
        'direccion_tienda' => ['valor' => 'Av. Principal #123, Ciudad, País'],
        'dias_apertura' => ['valor' => 'Lunes a Viernes']
    ];
}
?>