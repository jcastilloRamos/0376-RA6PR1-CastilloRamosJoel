<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../models/User.php';

$userModel = new User();

// Verificar autenticación
if (!$userModel->isLoggedIn()) {
    header("Location: ../../controllers/auth.php?action=login");
    exit();
}

// Verificar permisos de administrador
if (!$userModel->isAdmin()) {
    header("Location: ../dashboard.php");
    exit();
}

$currentUser = $userModel->getCurrentUser();
$username = htmlspecialchars($currentUser['username']);
$role = htmlspecialchars($currentUser['role']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE - Alertas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/yone-style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">YONE Time Tracker - Admin</div>
        <ul class="navbar-nav">
            <li><a href="../dashboard.php">Dashboard</a></li>
            <li><a href="crud.php">Admin</a></li>
            <li><a href="alerts.php" class="active">Alertas</a></li>
        </ul>
        <div class="user-info">
            <span class="user-badge badge badge-admin">Admin</span>
            <span><?php echo $username; ?></span>
            <a href="../../logout.php" class="btn btn-sm btn-secondary">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Alertas del Sistema</h2>
            </div>
            <div class="card-body">
                <p class="text-muted">Sistema de alertas - Próximamente</p>
                
                <div class="alert alert-red">
                    <strong>Alerta de Ejemplo:</strong> Usuario con horas excesivas detectado.
                </div>
                
                <div class="alert alert-yellow">
                    <strong>Advertencia:</strong> Proyecto cerca de completar horas esperadas.
                </div>
                
                <div class="alert alert-blue">
                    <strong>Información:</strong> Nuevo usuario registrado hoy.
                </div>
            </div>
        </div>
        <div class="mt-3">
            <a href="crud.php" class="btn btn-secondary">Volver a Administración</a>
            <a href="../dashboard.php" class="btn btn-secondary">Ir al Dashboard</a>
        </div>
    </div>

    <footer class="footer">
        <p class="mb-0">&copy; 2024 YONE Time Tracker. Todos los derechos reservados.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>