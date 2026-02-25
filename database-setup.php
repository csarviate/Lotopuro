<?php
// database-setup.php - CREAR BD AUTOMÁTICAMENTE
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'uxion';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Configurar Base de Datos</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn-success { background: #28a745; }
        .btn-danger { background: #dc3545; }
    </style>
</head>
<body>
    <h1>Configuración de Base de Datos</h1>";

// Crear conexión sin base de datos
$conn = new mysqli($host, $user, $pass);

// Crear base de datos
if ($conn->query("CREATE DATABASE IF NOT EXISTS $dbname") === TRUE) {
    echo "<div class='success'>✅ Base de datos '$dbname' creada</div>";
    $conn->select_db($dbname);
    
    // Tabla usuarios
    $sql = "CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100),
        rol ENUM('admin', 'usuario') DEFAULT 'usuario',
        fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "<div class='success'>✅ Tabla 'usuarios' creada</div>";
        
        // Insertar admin por defecto
        $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT IGNORE INTO usuarios (username, password, rol) VALUES ('admin', '$password_hash', 'admin')");
        echo "<div class='success'>✅ Usuario admin creado (usuario: admin, contraseña: admin123)</div>";
    }
    
    // Tabla categorías
    $sql = "CREATE TABLE IF NOT EXISTS categorias (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        descripcion TEXT,
        estado TINYINT DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "<div class='success'>✅ Tabla 'categorias' creada</div>";
        
        // Insertar categorías de ejemplo
        $categorias = ['Tecnología', 'Cocina', 'Música', 'Hogar', 'Jardinería'];
        foreach ($categorias as $cat) {
            $conn->query("INSERT IGNORE INTO categorias (nombre) VALUES ('$cat')");
        }
        echo "<div class='success'>✅ Categorías de ejemplo insertadas</div>";
    }
    
    // Tabla productos
    $sql = "CREATE TABLE IF NOT EXISTS productos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        categoria_id INT,
        nombre VARCHAR(200) NOT NULL,
        descripcion TEXT,
        instructor VARCHAR(100),
        precio_original DECIMAL(10,2),
        precio_actual DECIMAL(10,2),
        imagen VARCHAR(500) DEFAULT 'img/curso1.jpg',
        estrellas INT DEFAULT 5,
        estado TINYINT DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (categoria_id) REFERENCES categorias(id)
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "<div class='success'>✅ Tabla 'productos' creada</div>";
        
        // Insertar productos de ejemplo
        $productos = [
            [1, 'HTML5, CSS3, JS', 'Aprende desarrollo web', 'Lestradamus', 200, 15, 'img/curso1.jpg', 5],
            [2, 'Comida Vegetariana', 'Cocina saludable', 'Lestradamus', 150, 12, 'img/curso2.jpg', 4],
            [3, 'Curso Guitarra', 'Aprende guitarra desde cero', 'Lestradamus', 180, 15, 'img/curso3.jpg', 5],
            [4, 'Huerto en casa', 'Cultiva tus vegetales', 'Lestradamus', 120, 10, 'img/curso4.jpg', 4],
            [5, 'Decora tu hogar', 'Decoración moderna', 'Lestradamus', 100, 8, 'img/curso5.jpg', 5]
        ];
        
        foreach ($productos as $prod) {
            list($cat_id, $nombre, $desc, $inst, $orig, $actual, $img, $est) = $prod;
            $conn->query("INSERT IGNORE INTO productos (categoria_id, nombre, descripcion, instructor, precio_original, precio_actual, imagen, estrellas) 
                         VALUES ($cat_id, '$nombre', '$desc', '$inst', $orig, $actual, '$img', $est)");
        }
        echo "<div class='success'>✅ Productos de ejemplo insertados</div>";
    }
    
    // Tabla configuraciones
    $sql = "CREATE TABLE IF NOT EXISTS configuraciones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        clave VARCHAR(100) UNIQUE NOT NULL,
        valor TEXT,
        tipo ENUM('texto', 'numero', 'boolean') DEFAULT 'texto',
        descripcion TEXT
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "<div class='success'>✅ Tabla 'configuraciones' creada</div>";
        
        // Insertar configuraciones por defecto
        $configs = [
            ['nombre_empresa', 'Lestradamus', 'texto', 'Nombre de la empresa'],
            ['costo_envio_por_km', '10', 'numero', 'Costo de envío por kilómetro'],
            ['horario_apertura', '9:00', 'texto', 'Hora de apertura'],
            ['horario_cierre', '20:00', 'texto', 'Hora de cierre'],
            ['telefono_contacto', '(321) 480-1805', 'texto', 'Teléfono de contacto'],
            ['whatsapp_contacto', '3214801805', 'texto', 'WhatsApp de contacto'],
            ['email_contacto', 'info@lestradamus.com', 'texto', 'Email de contacto'],
            ['direccion_tienda', 'Av. Principal #123, Ciudad, País', 'texto', 'Dirección de la tienda'],
            ['dias_apertura', 'Lunes a Viernes', 'texto', 'Días de apertura']
        ];
        
        foreach ($configs as $config) {
            list($clave, $valor, $tipo, $desc) = $config;
            $conn->query("INSERT IGNORE INTO configuraciones (clave, valor, tipo, descripcion) 
                         VALUES ('$clave', '$valor', '$tipo', '$desc')");
        }
        echo "<div class='success'>✅ Configuraciones por defecto insertadas</div>";
    }
    
    echo "<div class='info'><h2>✅ Configuración completada exitosamente</h2></div>";
    
} else {
    echo "<div class='error'>❌ Error creando base de datos: " . $conn->error . "</div>";
}

$conn->close();

echo "
    <div style='margin-top: 30px;'>
        <a href='index.php' class='btn btn-success'>Ir a la tienda</a>
        <a href='login.php' class='btn'>Iniciar sesión como admin</a>
        <a href='admin/dashboard.php' class='btn'>Ir al panel de administración</a>
    </div>
</body>
</html>";
?>