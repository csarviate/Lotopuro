<?php
// logout.php - CORREGIDO

// Asegurar que la sesión esté iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está logueado
if (isset($_SESSION['usuario_id'])) {
    // Destruir todas las variables de sesión
    $_SESSION = array();

    // Si se usa cookie de sesión, eliminarla
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // Finalmente, destruir la sesión
    session_destroy();
    
    // Mensaje de confirmación
    session_start();
    $_SESSION['mensaje'] = "Sesión cerrada correctamente";
}

// Redirigir al login
header("Location: login.php");
exit();
?>