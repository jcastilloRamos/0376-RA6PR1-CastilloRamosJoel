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
    <title>YONE - Reportes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/yone-style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">YONE Time Tracker</div>
        <ul class="navbar-nav">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="clock.php">Registrar Tiempo</a></li>
            <li><a href="reports.php" class="active">Reportes</a></li>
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
                <h2 class="card-title">Reportes de Tiempo</h2>
            </div>
            <div class="card-body">
                <p class="text-muted">Funcionalidad de reportes - Próximamente</p>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Entrada</th>
                                <th>Salida</th>
                                <th>Horas</th>
                                <th>Proyecto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="5" class="text-center text-muted">No hay registros disponibles</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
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
</body>
</html>