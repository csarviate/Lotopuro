<?php
// Incluir config para usar la sesión del panel de administración
require_once 'config.php';

// Verificar si hay sesión de administración activa
$admin_logueado = false;
if (isset($_SESSION['usuario_id']) && isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] == 'admin') {
    $admin_logueado = true;
}

// Sistema para mostrar/ocultar login básico (mantener compatibilidad)
$mostrarLogin = false;
if (isset($_GET['mostrar_login'])) {
    $mostrarLogin = true;
}
// Obtener el costo de envío
$costo_envio_por_km = 10;
if ($conn) {
    $sql_envio = "SELECT valor FROM configuraciones WHERE clave = 'costo_envio_por_km'";
    $result_envio = $conn->query($sql_envio);
    if ($result_envio && $result_envio->num_rows > 0) {
        $row = $result_envio->fetch_assoc();
        $costo_envio_por_km = floatval($row['valor']);
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Carrito - Prueba</title>
    <link rel="preload" href="css/normalize.css" as="style">
    <link rel="stylesheet" href="css/normalize.css">
    <link rel="preload" href="css/skeleton.css" as="style">
    <link rel="stylesheet" href="css/skeleton.css">
    <link rel="preload" href="css/custom.css" as="style">
    <link rel="stylesheet" href="css/custom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Estilos para el login flotante */
        .login-toggle {
            position: fixed;
            top: 20px;
            right: 100px;
            z-index: 1001;
        }
        
        .login-toggle a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            background: linear-gradient(to right, #741d51 0%, #e44e52 100%);
            border-radius: 50%;
            color: white;
            font-size: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .login-toggle a:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }
        
        .login-toggle a.admin-active {
            background: #28a745;
        }
        
        .login-toggle a.admin-active:hover {
            background: #218838;
        }
        
        /* Estilos para el modal de login básico */
        .login-modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
        }
        
        .login-modal-content {
            background-color: #fff;
            margin: 100px auto;
            padding: 30px;
            width: 90%;
            max-width: 400px;
            border-radius: 15px;
            position: relative;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }
        
        .login-modal-content h3 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid #f0f0f0;
        }
        
        .close-login-modal {
            position: absolute;
            right: 20px;
            top: 15px;
            font-size: 28px;
            font-weight: 300;
            color: #999;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .close-login-modal:hover {
            color: #e44e52;
        }
        
        /* Admin panel flotante */
        .admin-panel-floating {
            position: fixed;
            top: 20px;
            right: 160px;
            background: white;
            padding: 10px 15px;
            border-radius: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            z-index: 1001;
            display: none;
            align-items: center;
            gap: 10px;
            animation: slideInRight 0.3s ease forwards;
        }
        
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        .admin-panel-floating span {
            font-weight: 500;
            color: #333;
        }
        
        .admin-panel-floating a {
            background: #741d51;
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            text-decoration: none;
            font-size: 12px;
            transition: background 0.3s;
        }
        
        .admin-panel-floating a:hover {
            background: #e44e52;
        }
        
        .admin-panel-floating a.logout-btn {
            background: #dc3545;
        }
        
        .admin-panel-floating a.logout-btn:hover {
            background: #c82333;
        }
    </style>
</head>

<body>
    <!-- Botón flotante para iniciar sesión -->
    <div class="login-toggle">
        <?php if ($admin_logueado): ?>
            <a href="admin/dashboard.php" class="admin-active" title="Ir al Panel de Administración">
                <i class="fas fa-cogs"></i>
            </a>
        <?php else: ?>
            <a href="#" onclick="showLoginModal()" title="Iniciar Sesión">
                <i class="fas fa-sign-in-alt"></i>
            </a>
        <?php endif; ?>
    </div>
    
    <!-- Panel flotante para admin logueado -->
    <?php if ($admin_logueado): ?>
    <div class="admin-panel-floating" id="adminFloatingPanel">
        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['usuario_username']); ?></span>
        <a href="admin/dashboard.php"><i class="fas fa-cogs"></i> Panel</a>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Salir</a>
    </div>
    <?php endif; ?>
    
    <!-- Modal de Login Básico -->
    <div id="loginModal" class="login-modal">
        <div class="login-modal-content">
            <span class="close-login-modal" onclick="hideLoginModal()">&times;</span>
            <h3>Acceso al Panel Admin</h3>
            
            <div style="text-align: center; margin-bottom: 20px;">
                <i class="fas fa-lock" style="font-size: 48px; color: #741d51; margin-bottom: 15px;"></i>
                <p>Accede al panel de administración para gestionar tu tienda</p>
            </div>
            
            <div style="text-align: center;">
                <a href="login.php" class="button button-primary" style="padding: 15px 30px; font-size: 16px;">
                    <i class="fas fa-sign-in-alt"></i> Ir al Login
                </a>
                
                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <p><strong>Credenciales por defecto:</strong></p>
                    <p>Usuario: <code>admin</code></p>
                    <p>Contraseña: <code>admin123</code></p>
                    <small style="color: #666; display: block; margin-top: 10px;">
                        <i class="fas fa-exclamation-triangle"></i> Cambia estas credenciales después del primer acceso
                    </small>
                </div>
            </div>
            
            <div style="margin-top: 20px; text-align: center;">
                <a href="index.php" class="button" style="padding: 10px 20px;">
                    <i class="fas fa-arrow-left"></i> Volver a la tienda
                </a>
            </div>
        </div>
    </div>

    <!-- Resto del código de la tienda (sin cambios) -->
    <div class="whatsapp-float">
        <a href="https://wa.me/+573214801805" target="_blank" id="whatsapp-contact">
            <i class="fab fa-whatsapp"></i>
        </a>
    </div>

    <header id="header" class="header">
        <div class="container">
            <div class="row">
                <div class="four columns">
                    <h1>Prueba</h1>
                    <p>Agrega y quita elementos del carrito</p>
                </div>
                <div class="four columns">
                    <div class="search-container">
                        <input type="text" id="buscador" class="u-full-width" placeholder="Buscar cursos...">
                        <i class="fas fa-search search-icon"></i>
                    </div>
                    <div class="store-info">
                        <div class="status-open">
                            <i class="fas fa-store"></i>
                            <span>Abierto ahora</span>
                        </div>
                        <p class="schedule">Horario: 9am - 8pm</p>
                    </div>
                </div>
                <div class="four columns u-pull-right">
                    <ul>
                        <li class="submenu">
                            <img src="img/cart.png" id="img-carrito" alt="carrito">
                            <span id="cart-count">0</span>
                            <div id="carrito">
                                <table id="lista-carrito" class="u-full-width">
                                    <thead>
                                        <tr>
                                            <th>Imagen</th>
                                            <th>Nombre</th>
                                            <th>Precio</th>
                                            <th>Cantidad</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                                
                                <div class="cart-summary">
                                    <div class="delivery-options">
                                        <label class="delivery-label">
                                            <input type="radio" name="delivery" value="pickup" checked>
                                            <span>Recoger en tienda</span>
                                        </label>
                                        <label class="delivery-label">
                                            <input type="radio" name="delivery" value="home">
                                            <span>Envío a domicilio</span>
                                        </label>
                                        <div id="distance-container" style="display: none;">
                                            <label for="distance">Distancia (km):</label>
                                            <input type="number" id="distance" min="1" max="50" value="5">
                                            <small>+$<span id="delivery-cost">10</span> por km</small>
                                        </div>
                                    </div>
                                    
                                    <div class="cart-totals">
                                        <div class="row">
                                            <div class="six columns">
                                                <p>Subtotal:</p>
                                            </div>
                                            <div class="six columns text-right">
                                                <p>$<span id="subtotal">0</span></p>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="six columns">
                                                <p>Envío:</p>
                                            </div>
                                            <div class="six columns text-right">
                                                <p>$<span id="shipping">0</span></p>
                                            </div>
                                        </div>
                                        <div class="row total-row">
                                            <div class="six columns">
                                                <p><strong>Total:</strong></p>
                                            </div>
                                            <div class="six columns text-right">
                                                <p><strong>$<span id="total">0</span></strong></p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <a href="#" id="vaciar-carrito" class="button u-full-width">Vaciar Carrito</a>
                                    <a href="#" id="pagar" class="button button-primary u-full-width">Proceder al Pago</a>
                                    <a href="#" id="whatsapp-order" class="button whatsapp-button u-full-width">
                                        <i class="fab fa-whatsapp"></i> Enviar pedido por WhatsApp
                                    </a>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </header>

    <div id="hero">
        <div class="container">
            <div class="row">
                <div class="six columns">
                    <div class="contenido-hero">
                        <h2>Aprende algo nuevo</h2>
                        <p>Todos los cursos a $15</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="barra">
        <div class="container">
            <div class="row">
                <div class="four columns icono icono1">
                    <p>20,000 Cursos en línea <br>
                        Explora los temas más recientes</p>
                </div>
                <div class="four columns icono icono2">
                    <p>Instructores Expertos <br>
                        Aprende con distintos estilos</p>
                </div>
                <div class="four columns icono icono3">
                    <p>Acceso de por vida <br>
                        Aprende a tu ritmo</p>
                </div>
            </div>
        </div>
    </div>

    <div class="categories-bar">
        <div class="container">
            <div class="row">
                <div class="twelve columns">
                    <div class="categories">
                        <button class="category-btn active" data-category="all">Todos</button>
                        <button class="category-btn" data-category="tecnologia">Tecnología</button>
                        <button class="category-btn" data-category="cocina">Cocina</button>
                        <button class="category-btn" data-category="musica">Música</button>
                        <button class="category-btn" data-category="hogar">Hogar</button>
                        <button class="category-btn" data-category="jardineria">Jardinería</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="lista-cursos" class="container">
        <h1 id="encabezado" class="encabezado">Cursos En Línea</h1>
        
        <!-- Tecnología -->
        <div class="category-section" data-category="tecnologia">
            <h3 class="category-title">Tecnología</h3>
            <div class="row">
                <div class="four columns">
                    <div class="card" style="height: 100%;">
                        <img src="img/curso1.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>HTML5, CSS3, JS</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="1" data-name="HTML5, CSS3, JS" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
                <div class="four columns">
                    <div class="card">
                        <img src="img/curso1.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>Diseño Web</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="6" data-name="Diseño Web" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
                <div class="four columns">
                    <div class="card">
                        <img src="img/curso1.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>JavaScript Moderno</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="11" data-name="JavaScript Moderno" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cocina -->
        <div class="category-section" data-category="cocina">
            <h3 class="category-title">Cocina</h3>
            <div class="row">
                <div class="four columns">
                    <div class="card">
                        <img src="img/curso2.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>Comida Vegetariana</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="2" data-name="Comida Vegetariana" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
                <div class="four columns">
                    <div class="card">
                        <img src="img/curso2.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>Comida Mexicana</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="7" data-name="Comida Mexicana" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
                <div class="four columns">
                    <div class="card">
                        <img src="img/curso2.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>Comida Natural</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="12" data-name="Comida Natural" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Música -->
        <div class="category-section" data-category="musica">
            <h3 class="category-title">Música</h3>
            <div class="row">
                <div class="four columns">
                    <div class="card">
                        <img src="img/curso3.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>Curso Guitarra</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="3" data-name="Curso Guitarra" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
                <div class="four columns">
                    <div class="card">
                        <img src="img/curso3.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>Estudio Musical</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="8" data-name="Estudio Musical" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hogar y Jardinería -->
        <div class="category-section" data-category="hogar">
            <h3 class="category-title">Hogar</h3>
            <div class="row">
                <div class="four columns">
                    <div class="card">
                        <img src="img/curso5.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>Decora tu hogar</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="5" data-name="Decora tu hogar" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
                <div class="four columns">
                    <div class="card">
                        <img src="img/curso5.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>Prepara Galletas</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="10" data-name="Prepara Galletas" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="category-section" data-category="jardineria">
            <h3 class="category-title">Jardinería</h3>
            <div class="row">
                <div class="four columns">
                    <div class="card">
                        <img src="img/curso4.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>Huerto en casa</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="4" data-name="Huerto en casa" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
                <div class="four columns">
                    <div class="card">
                        <img src="img/curso4.jpg" class="imagen-curso u-full-width">
                        <div class="info-card">
                            <h4>Cosecha Verduras</h4>
                            <p>Lestradamus</p>
                            <img src="img/estrellas.png">
                            <p class="precio">$200 <span class="u-pull-right">$15</span></p>
                            <a href="#" class="u-full-width button-primary button input agregar-carrito" data-id="9" data-name="Cosecha Verduras" data-price="15">Agregar Al Carrito</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Resto del código de la tienda (modal de pago y footer) -->
    <div id="payment-modal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Confirmar Pedido</h3>
            <div class="payment-methods">
                <!-- Instrucciones de Transferencia -->
                <div class="row">
                    <div class="twelve columns">
                        <div class="payment-instructions">
                            <div class="transferencia-header">
                                <i class="fas fa-university"></i>
                                <h4>Transferencia Bancaria</h4>
                            </div>
                            
                            <div class="bank-details">
                                <p><strong>Datos para la transferencia:</strong></p>
                                <div class="bank-info">
                                    <div class="info-item">
                                        <i class="fas fa-building"></i>
                                        <div>
                                            <p class="label">Banco:</p>
                                            <p class="value">BBVA</p>
                                        </div>
                                    </div>
                                    <div class="info-item">
                                        <i class="fas fa-credit-card"></i>
                                        <div>
                                            <p class="label">Cuenta:</p>
                                            <p class="value">1234-5678-9012</p>
                                        </div>
                                    </div>
                                    <div class="info-item">
                                        <i class="fas fa-user"></i>
                                        <div>
                                            <p class="label">Titular:</p>
                                            <p class="value">Tu Empresa S.A.</p>
                                        </div>
                                    </div>
                                    <div class="info-item">
                                        <i class="fas fa-money-bill-wave"></i>
                                        <div>
                                            <p class="label">Monto a transferir:</p>
                                            <p class="value amount">$<span id="transfer-amount">0</span></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="transfer-instructions">
                                <p><strong>Instrucciones:</strong></p>
                                <ol>
                                    <li>Realiza la transferencia por el monto exacto indicado</li>
                                    <li>Toma una foto o captura del comprobante</li>
                                    <li>Haz clic en "Confirmar y Enviar por WhatsApp"</li>
                                    <li>Adjunta el comprobante en el chat de WhatsApp</li>
                                    <li>Tu pedido se procesará en 1-2 horas hábiles</li>
                                </ol>
                            </div>
                            
                            <div class="confirmation-buttons">
                                <button class="button u-full-width" id="cancelar-pedido">
                                    <i class="fas fa-times"></i> Cancelar
                                </button>
                                <button class="button button-primary u-full-width" id="confirmar-whatsapp">
                                    <i class="fab fa-whatsapp"></i> Confirmar y Enviar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer id="footer" class="footer">
        <div class="container">
            <div class="row">
                <div class="four columns">
                    <div class="contact-info">
                        <h5>Contacto</h5>
                        <p><i class="fas fa-phone"></i> (321) 480-1805</p>
                        <p><i class="fab fa-whatsapp"></i> WhatsApp: +573214801805</p>
                        <p><i class="fas fa-envelope"></i> info@uxion.com.co</p>
                    </div>
                </div>
                <div class="four columns">
                    <nav id="principal" class="menu">
                        <a class="enlace" href="#">Para tu Negocio</a>
                        <a class="enlace" href="#">Conviertete en Instructor</a>
                        <a class="enlace" href="#">Aplicaciones Móviles</a>
                        <a class="enlace" href="#">Soporte</a>
                        <a class="enlace" href="#">Temas</a>
                    </nav>
                </div>
                <div class="four columns">
                    <nav id="secundaria" class="menu">
                        <a class="enlace" href="#">¿Quienes Somos?</a>
                        <a class="enlace" href="#">Empleo</a>
                        <a class="enlace" href="#">Blog</a>
                    </nav>
                </div>
            </div>
        </div>
    </footer>

    <script src="js/app.js"></script>
    <script>
        // Script para el modal de login
        function showLoginModal() {
            document.getElementById('loginModal').style.display = 'block';
        }
        
        function hideLoginModal() {
            document.getElementById('loginModal').style.display = 'none';
        }
        
        // Mostrar panel flotante para admin
        <?php if ($admin_logueado): ?>
        setTimeout(() => {
            document.getElementById('adminFloatingPanel').style.display = 'flex';
        }, 1000);
        <?php endif; ?>
        
        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            const loginModal = document.getElementById('loginModal');
            if (event.target == loginModal) {
                hideLoginModal();
            }
        }
        
        // Script para el carrito (mantener el que ya tienes en app.js)
        document.addEventListener('DOMContentLoaded', function() {
            // Tu código existente del carrito aquí
            // ... (mantén todo el código del carrito que ya tienes) ...
            
            // Solo como ejemplo - reemplaza con tu código real
            let carrito = [];
            
            // Resto del código del carrito...
        });
    </script>
</body>
</html>