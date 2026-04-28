<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';

$userModel = new User();

// Verificar autenticación
if (!$userModel->isLoggedIn()) {
    header("Location: ../controllers/auth.php?action=login");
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
    <title>YONE - Registrar Tiempo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/yone-style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">YONE Time Tracker</div>
        <ul class="navbar-nav">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="clock.php" class="active">Registrar Tiempo</a></li>
            <li><a href="reports.php">Reportes</a></li>
            <?php if ($userModel->isAdmin()): ?>
                <li><a href="admin/crud.php">Admin</a></li>
            <?php endif; ?>
        </ul>
        <div class="user-info">
            <span class="user-badge badge badge-<?php echo $role; ?>">
                <?php echo ucfirst($role); ?>
            </span>
            <span><?php echo $username; ?></span>
            <a href="../logout.php" class="btn btn-sm btn-secondary">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Registrar Entrada/Salida</h2>
            </div>
            <div class="card-body text-center">
                <p class="text-muted">Funcionalidad de registro de tiempo - Próximamente</p>
                <div class="current-time" id="currentTime">00:00:00</div>
                <button class="btn btn-primary clock-btn clock-in" disabled>
                    Registrar Entrada
                </button>
            </div>
        </div>
        <div class="mt-3">
            <a href="dashboard.php" class="btn btn-secondary">Volver al Dashboard</a>
        </div>
    </div>

    <footer class="footer">
        <p class="mb-0">&copy; 2024 YONE Time Tracker. Todos los derechos reservados.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('es-ES', { hour12: false });
            document.getElementById('currentTime').textContent = timeString;
        }
        setInterval(updateTime, 1000);
        updateTime();
    </script>
</body>
</html>