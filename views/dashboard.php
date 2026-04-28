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
    <title>YONE - Dashboard</title>
    <!-- Bootstrap CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- YONE Custom CSS -->
    <link rel="stylesheet" href="/0376-RA6PR1-CastilloRamosJoel/assets/css/yone-style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar-brand">YONE Time Tracker</div>
        <ul class="navbar-nav">
            <li><a href="dashboard.php" class="active">Dashboard</a></li>
            <?php if ($userModel->isAdmin()): ?>
                <li><a href="admin/crud.php">Admin</a></li>
            <?php endif; ?>
        </ul>
        <div class="user-info">
            <span class="user-badge badge badge-<?php echo $role; ?>">
                <?php echo ucfirst($role); ?>
            </span>
            <span><?php echo $username; ?></span>
            <a href="/0376-RA6PR1-CastilloRamosJoel/logout.php" class="btn btn-sm btn-secondary">Cerrar Sesión</a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-green">
                <?php 
                echo htmlspecialchars($_SESSION['success_message']);
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Bienvenido, <?php echo $username; ?></h2>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h3>Información de Cuenta</h3>
                        <table class="table">
                            <tr>
                                <th>Usuario:</th>
                                <td><?php echo $username; ?></td>
                            </tr>
                            <tr>
                                <th>Rol:</th>
                                <td>
                                    <span class="badge badge-<?php echo $role; ?>">
                                        <?php echo ucfirst($role); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Fecha de Registro:</th>
                                <td><?php echo date('d/m/Y H:i', strtotime($currentUser['created_at'])); ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h3>Acciones Rápidas</h3>
                        <div class="d-grid gap-2">
                            <a href="clock.php" class="btn btn-primary">
                                Registrar Entrada/Salida
                            </a>
                            <a href="reports.php" class="btn btn-secondary">
                                Ver Reportes
                            </a>
                            <?php if ($userModel->isAdmin()): ?>
                                <a href="admin/crud.php" class="btn btn-danger">
                                    Panel de Administrador
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid mt-4">
            <div class="stat-card">
                <div class="stat-label">Horas Esta Semana</div>
                <div class="stat-value">0.0</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Días Trabajados</div>
                <div class="stat-value">0</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Proyectos Activos</div>
                <div class="stat-value">0</div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <p class="mb-0">&copy; 2024 YONE Time Tracker. Todos los derechos reservados.</p>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>