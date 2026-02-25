<?php
// admin/dashboard.php - VERSIÓN CORREGIDA
require_once '../config.php';

// Obtener URL base
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$domainName = $_SERVER['HTTP_HOST'];
$folder = dirname(dirname($_SERVER['PHP_SELF'])); // Subir dos niveles desde admin/
if ($folder == '/') {
    $base_url = $protocol . $domainName . '/';
} else {
    $base_url = $protocol . $domainName . $folder . '/';
}

// Verificar sesión y rol
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] !== 'admin') {
    header("Location: " . $base_url . "login.php");
    exit();
}

// Conectar a la base de datos uxion
$conn_uxion = new mysqli(DB_HOST, DB_USER, DB_PASS, "uxion");
if ($conn_uxion->connect_error) {
    die("Error de conexión a uxion: " . $conn_uxion->connect_error);
}

// Manejar acciones del formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_config':
                if (isset($_POST['clave']) && is_array($_POST['clave']) && isset($_POST['valor']) && is_array($_POST['valor'])) {
                    for ($i = 0; $i < count($_POST['clave']); $i++) {
                        $clave = $_POST['clave'][$i];
                        $valor = $_POST['valor'][$i];
                        
                        $sql = "UPDATE configuraciones SET valor = ? WHERE clave = ?";
                        $stmt = $conn_uxion->prepare($sql);
                        $stmt->bind_param("ss", $valor, $clave);
                        $stmt->execute();
                    }
                    $_SESSION['mensaje'] = "Configuraciones actualizadas correctamente";
                }
                break;
                
            case 'add_product':
                $nombre = $_POST['nombre'];
                $categoria_id = $_POST['categoria_id'];
                $descripcion = $_POST['descripcion'];
                $precio_original = $_POST['precio_original'];
                $precio_actual = $_POST['precio_actual'];
                $imagen = $_POST['imagen'];
                $estrellas = $_POST['estrellas'];
                $instructor = $_POST['instructor'];
                
                $sql = "INSERT INTO productos (categoria_id, nombre, descripcion, instructor, precio_original, precio_actual, imagen, estrellas) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isssdddi", $categoria_id, $nombre, $descripcion, $instructor, $precio_original, $precio_actual, $imagen, $estrellas);
                $stmt->execute();
                
                $_SESSION['mensaje'] = "Producto agregado correctamente";
                break;
                
            case 'update_product':
                $id = $_POST['id'];
                $nombre = $_POST['nombre'];
                $categoria_id = $_POST['categoria_id'];
                $descripcion = $_POST['descripcion'];
                $precio_original = $_POST['precio_original'];
                $precio_actual = $_POST['precio_actual'];
                $imagen = $_POST['imagen'];
                $estrellas = $_POST['estrellas'];
                $instructor = $_POST['instructor'];
                $estado = isset($_POST['estado']) ? $_POST['estado'] : 1;
                
                $sql = "UPDATE productos SET 
                        categoria_id = ?, nombre = ?, descripcion = ?, instructor = ?, 
                        precio_original = ?, precio_actual = ?, imagen = ?, 
                        estrellas = ?, estado = ? 
                        WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isssdddsii", $categoria_id, $nombre, $descripcion, $instructor, 
                                $precio_original, $precio_actual, $imagen, $estrellas, $estado, $id);
                $stmt->execute();
                
                $_SESSION['mensaje'] = "Producto actualizado correctamente";
                break;
                
            case 'add_category':
                $nombre = $_POST['nombre'];
                $descripcion = $_POST['descripcion'];
                
                $sql = "INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $nombre, $descripcion);
                $stmt->execute();
                
                $_SESSION['mensaje'] = "Categoría agregada correctamente";
                break;
                
            case 'delete_product':
                $id = $_POST['id'];
                $sql = "DELETE FROM productos WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $_SESSION['mensaje'] = "Producto eliminado correctamente";
                break;
                
            case 'upload_image':
                if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = '../uploads/';
                    
                    // Crear carpeta si no existe
                    if (!is_dir($uploadDir)) {
                        if (!mkdir($uploadDir, 0755, true)) {
                            echo json_encode(['success' => false, 'error' => 'No se pudo crear la carpeta uploads']);
                            exit();
                        }
                    }
                    
                    // Verificar si la carpeta tiene permisos de escritura
                    if (!is_writable($uploadDir)) {
                        echo json_encode(['success' => false, 'error' => 'La carpeta uploads no tiene permisos de escritura']);
                        exit();
                    }
                    
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                    $fileType = mime_content_type($_FILES['imagen']['tmp_name']);
                    
                    if (!in_array($fileType, $allowedTypes)) {
                        echo json_encode(['success' => false, 'error' => "Solo se permiten imágenes JPG, PNG, GIF o WebP. Tipo recibido: $fileType"]);
                        exit();
                    }
                    
                    if ($_FILES['imagen']['size'] > 10 * 1024 * 1024) {
                        echo json_encode(['success' => false, 'error' => 'La imagen es demasiado grande (máx 10MB)']);
                        exit();
                    }
                    
                    $extension = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
                    $fileName = uniqid('product_', true) . '.' . $extension;
                    $targetFile = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $targetFile)) {
                        echo json_encode(['success' => true, 'filepath' => 'uploads/' . $fileName]);
                        exit();
                    } else {
                        echo json_encode(['success' => false, 'error' => 'Error al subir la imagen']);
                        exit();
                    }
                } else {
                    echo json_encode(['success' => false, 'error' => 'No se recibió imagen o error en subida']);
                    exit();
                }
                break;
        }
    }
}

// Obtener datos para mostrar desde ambas bases de datos
$sql_productos = "SELECT p.*, c.nombre as categoria_nombre 
                 FROM productos p 
                 LEFT JOIN categorias c ON p.categoria_id = c.id 
                 ORDER BY p.id DESC";
$productos = $conn->query($sql_productos);

$categorias = $conn->query("SELECT * FROM categorias ORDER BY nombre");

// Obtener configuraciones de uxion
$configs = $conn_uxion->query("SELECT * FROM configuraciones ORDER BY clave");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración</title>
    <link rel="stylesheet" href="<?php echo $base_url; ?>css/normalize.css">
    <link rel="stylesheet" href="<?php echo $base_url; ?>css/skeleton.css">
    <link rel="stylesheet" href="<?php echo $base_url; ?>css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-container { display: flex; min-height: 100vh; }
        .admin-sidebar { width: 250px; background: linear-gradient(to bottom, #741d51 0%, #e44e52 100%); color: white; position: fixed; height: 100vh; }
        .admin-content { flex: 1; padding: 20px; background: #f5f5f5; margin-left: 250px; }
        .admin-logo { text-align: center; padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .admin-menu { list-style: none; padding: 0; }
        .admin-menu a { display: block; padding: 15px 20px; color: white; text-decoration: none; border-left: 4px solid transparent; }
        .admin-menu a:hover { background: rgba(255,255,255,0.1); border-left-color: white; }
        .admin-menu a.active { background: rgba(255,255,255,0.2); border-left-color: white; }
        .admin-section { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th, .admin-table td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; }
        .admin-table th { background: #f8f9fa; font-weight: 600; }
        .form-group { margin-bottom: 15px; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; }
        .btn-primary { background: linear-gradient(to right, #741d51 0%, #e44e52 100%); color: white; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .btn-success { background: #28a745; color: white; }
        .btn-warning { background: #ffc107; color: black; }
        .btn-danger { background: #dc3545; color: white; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .product-image { width: 80px; height: 80px; object-fit: cover; border-radius: 5px; }
        .status-active { color: #28a745; font-weight: bold; }
        .status-inactive { color: #dc3545; font-weight: bold; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: white; margin: 5% auto; padding: 30px; border-radius: 10px; width: 80%; max-width: 600px; }
        .close-modal { float: right; font-size: 28px; cursor: pointer; }
        .image-preview { max-width: 200px; max-height: 200px; margin: 10px 0; }
        .image-upload-container { border: 2px dashed #ddd; padding: 20px; text-align: center; border-radius: 5px; cursor: pointer; }
        .image-upload-container:hover { border-color: #741d51; }
        .badge { padding: 3px 8px; border-radius: 10px; font-size: 12px; font-weight: bold; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-sidebar">
            <div class="admin-logo">
                <h4><i class="fas fa-cogs"></i> Panel Admin</h4>
                <p><?php echo htmlspecialchars($_SESSION['usuario_username']); ?></p>
            </div>
            <ul class="admin-menu">
                <li><a href="#" class="active" data-tab="dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="#" data-tab="productos"><i class="fas fa-shopping-cart"></i> Productos</a></li>
                <li><a href="#" data-tab="categorias"><i class="fas fa-tags"></i> Categorías</a></li>
                <li><a href="#" data-tab="configuraciones"><i class="fas fa-cog"></i> Configuraciones</a></li>
                <li><a href="<?php echo $base_url; ?>index.php" target="_blank" id="ver-tienda-btn"><i class="fas fa-external-link-alt"></i> Ver Tienda</a></li>
                <li><a href="<?php echo $base_url; ?>logout.php" id="cerrar-sesion-btn"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </div>

        <div class="admin-content">
            <h1>Panel de Administración</h1>
            
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="admin-section" style="background: #d4edda; color: #155724; padding: 15px;">
                    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="admin-section" style="background: #f8d7da; color: #721c24; padding: 15px;">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div id="dashboard" class="tab-content active">
                <div class="admin-section">
                    <h2><i class="fas fa-tachometer-alt"></i> Dashboard</h2>
                    <div class="row">
                        <div class="three columns">
                            <div style="background: #e3f2fd; padding: 20px; border-radius: 5px; text-align: center;">
                                <h3><?php echo $productos->num_rows; ?></h3>
                                <p>Productos Totales</p>
                            </div>
                        </div>
                        <div class="three columns">
                            <div style="background: #e8f5e9; padding: 20px; border-radius: 5px; text-align: center;">
                                <h3><?php echo $categorias->num_rows; ?></h3>
                                <p>Categorías</p>
                            </div>
                        </div>
                        <div class="three columns">
                            <div style="background: #fff3e0; padding: 20px; border-radius: 5px; text-align: center;">
                                <h3><?php echo $configs->num_rows; ?></h3>
                                <p>Configuraciones</p>
                            </div>
                        </div>
                        <div class="three columns">
                            <div style="background: #f3e5f5; padding: 20px; border-radius: 5px; text-align: center;">
                                <h3>0</h3>
                                <p>Pedidos Hoy</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row" style="margin-top: 30px;">
                        <div class="six columns">
                            <h4>Productos Recientes</h4>
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Precio</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $productos_recientes = $conn->query("SELECT * FROM productos ORDER BY id DESC LIMIT 5");
                                    while($prod = $productos_recientes->fetch_assoc()): 
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($prod['nombre']); ?></td>
                                        <td>$<?php echo number_format($prod['precio_actual'], 2); ?></td>
                                        <td>
                                            <?php if($prod['estado'] == 1): ?>
                                                <span class="badge badge-success">Activo</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Inactivo</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="six columns">
                            <h4>Configuraciones Importantes</h4>
                            <table class="admin-table">
                                <tbody>
                                    <?php 
                                    // Resetear el puntero de resultados
                                    $configs->data_seek(0);
                                    while($config = $configs->fetch_assoc()): 
                                    ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($config['clave']); ?>:</strong></td>
                                        <td><?php echo htmlspecialchars($config['valor']); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pestaña de Productos -->
            <div id="productos" class="tab-content">
                <div class="admin-section">
                    <h2><i class="fas fa-shopping-cart"></i> Gestión de Productos</h2>
                    
                    <div style="margin-bottom: 20px;">
                        <button class="btn btn-primary" onclick="openProductModal()">
                            <i class="fas fa-plus"></i> Agregar Nuevo Producto
                        </button>
                    </div>
                    
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Imagen</th>
                                <th>Nombre</th>
                                <th>Categoría</th>
                                <th>Precio</th>
                                <th>Estrellas</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($producto = $productos->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $producto['id']; ?></td>
                                <td>
                                    <img src="<?php echo $base_url . htmlspecialchars($producto['imagen']); ?>" 
                                         class="product-image" 
                                         onerror="this.src='<?php echo $base_url; ?>img/curso1.jpg'">
                                </td>
                                <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($producto['categoria_nombre']); ?></td>
                                <td>$<?php echo number_format($producto['precio_actual'], 2); ?></td>
                                <td><?php echo str_repeat('⭐', $producto['estrellas']); ?></td>
                                <td>
                                    <?php if($producto['estado'] == 1): ?>
                                        <span class="status-active">Activo</span>
                                    <?php else: ?>
                                        <span class="status-inactive">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editProduct(<?php echo $producto['id']; ?>)">
                                        <i class="fas fa-edit"></i> Editar
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteProduct(<?php echo $producto['id']; ?>)">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pestaña de Categorías -->
            <div id="categorias" class="tab-content">
                <div class="admin-section">
                    <h2><i class="fas fa-tags"></i> Gestión de Categorías</h2>
                    
                    <div class="row">
                        <div class="six columns">
                            <h4>Agregar Nueva Categoría</h4>
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="add_category">
                                <div class="form-group">
                                    <label>Nombre de la Categoría</label>
                                    <input type="text" name="nombre" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label>Descripción</label>
                                    <textarea name="descripcion" class="form-control" rows="3"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Categoría
                                </button>
                            </form>
                        </div>
                        <div class="six columns">
                            <h4>Categorías Existentes</h4>
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Descripción</th>
                                        <th>Fecha Creación</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $categorias_lista = $conn->query("SELECT * FROM categorias ORDER BY id DESC");
                                    while($categoria = $categorias_lista->fetch_assoc()): 
                                    ?>
                                    <tr>
                                        <td><?php echo $categoria['id']; ?></td>
                                        <td><?php echo htmlspecialchars($categoria['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($categoria['descripcion']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($categoria['fecha_creacion'])); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pestaña de Configuraciones -->
            <div id="configuraciones" class="tab-content">
                <div class="admin-section">
                    <h2><i class="fas fa-cog"></i> Configuraciones del Sistema</h2>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_config">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Clave</th>
                                    <th>Valor</th>
                                    <th>Descripción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                // Volver a obtener las configuraciones para el formulario
                                $configs_form = $conn_uxion->query("SELECT * FROM configuraciones ORDER BY clave");
                                while($config = $configs_form->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($config['clave']); ?></strong>
                                        <input type="hidden" name="clave[]" value="<?php echo $config['clave']; ?>">
                                    </td>
                                    <td>
                                        <?php if($config['tipo'] == 'numero'): ?>
                                            <input type="number" name="valor[]" class="form-control" 
                                                   value="<?php echo htmlspecialchars($config['valor']); ?>"
                                                   step="0.01" min="0">
                                        <?php elseif($config['tipo'] == 'boolean'): ?>
                                            <select name="valor[]" class="form-control">
                                                <option value="1" <?php echo $config['valor'] == '1' ? 'selected' : ''; ?>>Sí</option>
                                                <option value="0" <?php echo $config['valor'] == '0' ? 'selected' : ''; ?>>No</option>
                                            </select>
                                        <?php elseif($config['tipo'] == 'horario'): ?>
                                            <input type="time" name="valor[]" class="form-control" 
                                                   value="<?php echo htmlspecialchars($config['valor']); ?>">
                                        <?php else: ?>
                                            <input type="text" name="valor[]" class="form-control" 
                                                   value="<?php echo htmlspecialchars($config['valor']); ?>">
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($config['descripcion']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Configuraciones
                        </button>
                    </form>
                    
                    <div style="margin-top: 30px; background: #f8f9fa; padding: 20px; border-radius: 5px;">
                        <h4><i class="fas fa-info-circle"></i> Información de Configuraciones</h4>
                        <ul>
                            <li><strong>costo_envio_por_km:</strong> Costo de envío por kilómetro (en pesos)</li>
                            <li><strong>horario_apertura/cierre:</strong> Horario de atención (formato 24h)</li>
                            <li><strong>telefono_contacto:</strong> Teléfono de contacto visible</li>
                            <li><strong>whatsapp_contacto:</strong> Número para WhatsApp (sin +)</li>
                            <li><strong>email_contacto:</strong> Correo electrónico de contacto</li>
                            <li><strong>direccion_tienda:</strong> Dirección para recoger pedidos</li>
                            <li><strong>dias_apertura:</strong> Días de atención</li>
                            <li><strong>logo_empresa:</strong> Ruta del logo de la empresa</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Productos -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeProductModal()">&times;</span>
            <h3 id="modalTitle">Agregar Producto</h3>
            
            <form id="productForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="add_product">
                <input type="hidden" name="id" id="productId">
                
                <div class="row">
                    <div class="six columns">
                        <div class="form-group">
                            <label>Nombre del Producto *</label>
                            <input type="text" name="nombre" id="productNombre" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Categoría *</label>
                            <select name="categoria_id" id="productCategoria" class="form-control" required>
                                <option value="">Seleccionar categoría</option>
                                <?php 
                                $categorias_select = $conn->query("SELECT * FROM categorias ORDER BY nombre");
                                while($cat = $categorias_select->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nombre']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Precio Original</label>
                            <input type="number" name="precio_original" id="productPrecioOriginal" 
                                   class="form-control" step="0.01" min="0">
                        </div>
                        
                        <div class="form-group">
                            <label>Precio Actual *</label>
                            <input type="number" name="precio_actual" id="productPrecioActual" 
                                   class="form-control" step="0.01" min="0" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Instructor</label>
                            <input type="text" name="instructor" id="productInstructor" class="form-control">
                        </div>
                    </div>
                    
                    <div class="six columns">
                        <div class="form-group">
                            <label>Imagen del Producto</label>
                            <div class="image-upload-container" onclick="document.getElementById('fileInput').click()">
                                <i class="fas fa-cloud-upload-alt" style="font-size: 48px; color: #741d51;"></i>
                                <p id="imageText">Haz clic para subir una imagen</p>
                                <img id="imagePreview" class="image-preview" style="display: none;">
                            </div>
                            <input type="hidden" name="imagen" id="productImagen">
                            <input type="file" id="fileInput" style="display: none;" accept="image/*" onchange="uploadImage()">
                            <small>Formatos: JPG, PNG, GIF, WebP. Máx: 10MB</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Estrellas (1-5)</label>
                            <select name="estrellas" id="productEstrellas" class="form-control">
                                <option value="5">★★★★★ (5)</option>
                                <option value="4">★★★★☆ (4)</option>
                                <option value="3">★★★☆☆ (3)</option>
                                <option value="2">★★☆☆☆ (2)</option>
                                <option value="1">★☆☆☆☆ (1)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Estado</label>
                            <select name="estado" id="productEstado" class="form-control">
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Descripción</label>
                    <textarea name="descripcion" id="productDescripcion" class="form-control" rows="4"></textarea>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Producto
                    </button>
                    <button type="button" class="btn" onclick="closeProductModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Navegación entre pestañas - CORREGIDO
        document.querySelectorAll('.admin-menu a').forEach(link => {
            link.addEventListener('click', function(e) {
                // Solo prevenir el comportamiento por defecto si no es un enlace externo
                if (this.getAttribute('href') === '#' || 
                    this.getAttribute('data-tab')) {
                    e.preventDefault();
                    
                    const tab = this.getAttribute('data-tab');
                    if (tab) {
                        document.querySelectorAll('.admin-menu a').forEach(a => a.classList.remove('active'));
                        document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
                        
                        this.classList.add('active');
                        document.getElementById(tab).classList.add('active');
                    }
                }
                // Los enlaces externos (Ver Tienda, Cerrar Sesión) se manejan normalmente
            });
        });

        // Funciones para el modal de productos
        function openProductModal(productId = null) {
            const modal = document.getElementById('productModal');
            const title = document.getElementById('modalTitle');
            const form = document.getElementById('productForm');
            
            if (productId) {
                title.textContent = 'Editar Producto';
                document.getElementById('formAction').value = 'update_product';
                loadProductData(productId);
            } else {
                title.textContent = 'Agregar Producto';
                document.getElementById('formAction').value = 'add_product';
                form.reset();
                document.getElementById('imagePreview').style.display = 'none';
                document.getElementById('imageText').textContent = 'Haz clic para subir una imagen';
                document.getElementById('productImagen').value = '';
                document.getElementById('productEstado').value = '1';
                document.getElementById('productEstrellas').value = '5';
            }
            
            modal.style.display = 'block';
        }

        function closeProductModal() {
            document.getElementById('productModal').style.display = 'none';
        }

        function loadProductData(productId) {
            fetch(`<?php echo $base_url; ?>api/get_product.php?id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const product = data.product;
                        document.getElementById('productId').value = product.id;
                        document.getElementById('productNombre').value = product.nombre;
                        document.getElementById('productCategoria').value = product.categoria_id;
                        document.getElementById('productDescripcion').value = product.descripcion;
                        document.getElementById('productInstructor').value = product.instructor;
                        document.getElementById('productPrecioOriginal').value = product.precio_original;
                        document.getElementById('productPrecioActual').value = product.precio_actual;
                        document.getElementById('productEstrellas').value = product.estrellas;
                        document.getElementById('productEstado').value = product.estado;
                        
                        if (product.imagen) {
                            document.getElementById('productImagen').value = product.imagen;
                            document.getElementById('imagePreview').src = `<?php echo $base_url; ?>${product.imagen}`;
                            document.getElementById('imagePreview').style.display = 'block';
                            document.getElementById('imageText').textContent = 'Imagen actual';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos del producto');
                });
        }

        function editProduct(productId) {
            openProductModal(productId);
        }

        function deleteProduct(productId) {
            if (confirm('¿Estás seguro de que quieres eliminar este producto?')) {
                const formData = new FormData();
                formData.append('action', 'delete_product');
                formData.append('id', productId);
                
                fetch('', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (response.ok) {
                        location.reload();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al eliminar el producto');
                });
            }
        }

        // Subir imagen
        function uploadImage() {
            const fileInput = document.getElementById('fileInput');
            const file = fileInput.files[0];
            
            if (!file) return;
            
            const formData = new FormData();
            formData.append('action', 'upload_image');
            formData.append('imagen', file);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('productImagen').value = data.filepath;
                    document.getElementById('imagePreview').src = `<?php echo $base_url; ?>${data.filepath}`;
                    document.getElementById('imagePreview').style.display = 'block';
                    document.getElementById('imageText').textContent = 'Imagen subida correctamente';
                } else {
                    alert(data.error || 'Error al subir la imagen');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al subir la imagen');
            });
        }

        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            const modal = document.getElementById('productModal');
            if (event.target == modal) {
                closeProductModal();
            }
        }
        
        // Manejar botón de cerrar sesión
        document.getElementById('cerrar-sesion-btn').addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('¿Estás seguro de que quieres cerrar sesión?')) {
                window.location.href = this.href;
            }
        });
        
        // Manejar botón de ver tienda
        document.getElementById('ver-tienda-btn').addEventListener('click', function(e) {
            // No prevenir comportamiento por defecto, ya que tiene target="_blank"
            // Solo asegurar que se abra en nueva pestaña
            window.open(this.href, '_blank');
        });
        
    </script>
</body>
</html>