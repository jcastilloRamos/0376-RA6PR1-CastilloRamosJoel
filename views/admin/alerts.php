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

// Obtener alertas de incumplimiento
$db = Database::getInstance()->getConnection();

try {
    // Alerta 1: Usuarios con menos de 8 horas trabajadas (suma total)
    $queryUnder8Hours = "
        SELECT u.username, COALESCE(SUM(tr.hours), 0) as total_hours,
               COUNT(tr.id) as days_worked,
               MAX(tr.entry_time) as last_record
        FROM users u
        LEFT JOIN time_records tr ON u.id = tr.user_id 
            AND tr.exit_time IS NOT NULL 
            AND DATE(tr.entry_time) = CURDATE()
        WHERE u.role = 'empleado'
        GROUP BY u.id, u.username
        HAVING total_hours < 8 AND days_worked > 0
        ORDER BY total_hours ASC
    ";
    $stmt = $db->query($queryUnder8Hours);
    $under8Hours = $stmt->fetchAll();

    // Alerta 2: Usuarios que entraron después de las 9:00 AM hoy
    $queryLateEntry = "
        SELECT u.username, tr.entry_time,
               HOUR(tr.entry_time) as entry_hour,
               MINUTE(tr.entry_time) as entry_minute
        FROM users u
        JOIN time_records tr ON u.id = tr.user_id
        WHERE u.role = 'empleado'
          AND DATE(tr.entry_time) = CURDATE()
          AND HOUR(tr.entry_time) > 9
        ORDER BY tr.entry_time DESC
    ";
    $stmt = $db->query($queryLateEntry);
    $lateEntries = $stmt->fetchAll();

    // Alerta 3: Usuarios sin registro de salida (aún trabajando)
    $queryNoExit = "
        SELECT u.username, tr.entry_time,
               TIMESTAMPDIFF(HOUR, tr.entry_time, NOW()) as hours_elapsed
        FROM users u
        JOIN time_records tr ON u.id = tr.user_id
        WHERE u.role = 'empleado'
          AND tr.exit_time IS NULL
          AND DATE(tr.entry_time) = CURDATE()
        ORDER BY tr.entry_time ASC
    ";
    $stmt = $db->query($queryNoExit);
    $noExitRecords = $stmt->fetchAll();

    // Alerta 4: Proyectos que exceden horas esperadas
    $queryOverBudget = "
        SELECT p.name, p.expected_hours,
               COALESCE(SUM(tr.hours), 0) as hours_spent,
               (COALESCE(SUM(tr.hours), 0) - p.expected_hours) as overage
        FROM projects p
        LEFT JOIN time_records tr ON p.id = tr.project_id 
            AND tr.exit_time IS NOT NULL
        GROUP BY p.id, p.name, p.expected_hours
        HAVING hours_spent > p.expected_hours
        ORDER BY overage DESC
    ";
    $stmt = $db->query($queryOverBudget);
    $overBudgetProjects = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Error en alertas: " . $e->getMessage());
    $under8Hours = [];
    $lateEntries = [];
    $noExitRecords = [];
    $overBudgetProjects = [];
}

$totalAlerts = count($under8Hours) + count($lateEntries) + count($noExitRecords) + count($overBudgetProjects);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE | Alertas de Incumplimiento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/yone-nike.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        .counter-number {
            font-variant-numeric: tabular-nums;
        }
        
        .float-animation {
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        
        .stat-card {
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
        }
        
        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        
        .alert-card-danger {
            border-left: 4px solid #ff1744 !important;
            background: linear-gradient(90deg, rgba(255,23,68,0.05), transparent) !important;
        }
        
        .alert-card-warning {
            border-left: 4px solid #ffab00 !important;
            background: linear-gradient(90deg, rgba(255,171,0,0.05), transparent) !important;
        }
        
        .alert-card-success {
            border-left: 4px solid #00e676 !important;
            background: linear-gradient(90deg, rgba(0,230,118,0.05), transparent) !important;
        }
    </style>
</head>
<body>

<div class="bg-grid"></div>
<div class="particles" id="particles"></div>

<nav class="navbar">
    <div class="container-fluid">
        <div class="d-flex align-items-center">
            <span class="navbar-brand"><i class="fas fa-clock me-2"></i>YONE</span>
            <div class="navbar-nav ms-4">
                <a href="../dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
                <a href="../clock.php" class="nav-link"><i class="fas fa-stopwatch"></i> Control</a>
                <a href="../reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reportes</a>
                <a href="crud.php" class="nav-link"><i class="fas fa-cog"></i> Admin</a>
                <a href="alerts.php" class="nav-link active"><i class="fas fa-bell"></i> Alertas</a>
           </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="position-relative">
                <a href="alerts.php" class="text-decoration-none">
                    <i class="fas fa-bell text-muted fs-5"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                        <?php echo $totalAlerts; ?>
                    </span>
                </a>
            </div>
            <span class="badge badge-primary"><i class="fas fa-user me-1"></i> <?php echo $username; ?></span>
            <a href="../../logout.php" class="btn btn-outline btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i> Salir
            </a>
        </div>
    </div>
</nav>

<div class="container py-4">

    <!-- Cabecera Principal -->
    <div class="glass-card p-5 mb-4 animate-fadeInUp gradient-border glow-effect">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="display-4 mb-2 glow-primary"><i class="fas fa-bell me-3"></i>Alertas de Incumplimiento</h1>
                <p class="text-secondary fs-5">Monitorización en tiempo real de incidencias del sistema.</p>
            </div>
            <div class="col-md-4 text-end">
                <div class="badge badge-lg <?php echo $totalAlerts > 0 ? 'bg-danger' : 'bg-success'; ?> fs-6 px-4 py-2">
                    <i class="fas fa-<?php echo $totalAlerts > 0 ? 'exclamation-triangle' : 'check-circle'; ?> me-2"></i>
                    <?php echo $totalAlerts; ?> Alertas activas
                </div>
            </div>
        </div>
    </div>

    <!-- Tarjetas Resumen -->
    <div class="row mb-4 g-4">
        <div class="col-md-3">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.2s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Empleados < 8h</div>
                        <div class="stat-value counter-number" style="color: #ff5274; text-shadow: 0 0 25px rgba(255,23,68,0.5);"><?php echo count($under8Hours); ?></div>
                    </div>
                    <div class="stat-icon danger float-animation">
                        <i class="fas fa-hourglass-end"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.25s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Entradas Tardías</div>
                        <div class="stat-value counter-number" style="color: #ffab00; text-shadow: 0 0 25px rgba(255,171,0,0.5);"><?php echo count($lateEntries); ?></div>
                    </div>
                    <div class="stat-icon warning float-animation" style="animation-delay: 0.3s;">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.3s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Sin Registro Salida</div>
                        <div class="stat-value counter-number" style="color: #ff5274; text-shadow: 0 0 25px rgba(255,23,68,0.5);"><?php echo count($noExitRecords); ?></div>
                    </div>
                    <div class="stat-icon danger float-animation" style="animation-delay: 0.6s;">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.35s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Proyectos Excedidos</div>
                        <div class="stat-value counter-number" style="color: #ffab00; text-shadow: 0 0 25px rgba(255,171,0,0.5);"><?php echo count($overBudgetProjects); ?></div>
                    </div>
                    <div class="stat-icon warning float-animation" style="animation-delay: 0.9s;">
                        <i class="fas fa-folder"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alerta Roja: Empleados con menos de 8 horas -->
    <?php if (!empty($under8Hours)): ?>
        <div class="glass-card p-4 mb-4 animate-fadeInUp alert-card-danger">
            <h4 class="mb-4 text-danger"><i class="fas fa-exclamation-triangle me-2"></i> 🔴 Empleados con Menos de 8 Horas (Hoy)</h4>
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>Empleado</th>
                            <th class="text-center">Horas Trabajadas</th>
                            <th class="text-center">Días Registrados</th>
                            <th>Último Registro</th>
                            <th class="text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($under8Hours as $record): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($record['username']); ?></strong></td>
                                <td class="text-center text-danger"><strong><?php echo number_format($record['total_hours'], 2); ?>h</strong></td>
                                <td class="text-center"><?php echo $record['days_worked']; ?> días</td>
                                <td><?php echo $record['last_record'] ? date('d/m/Y H:i', strtotime($record['last_record'])) : '<span class="text-muted">Sin registros</span>'; ?></td>
                                <td class="text-center"><span class="badge bg-danger">Incumplimiento</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Alerta Naranja: Entradas tardías -->
    <?php if (!empty($lateEntries)): ?>
        <div class="glass-card p-4 mb-4 animate-fadeInUp alert-card-warning" style="animation-delay: 0.1s;">
            <h4 class="mb-4 text-warning"><i class="fas fa-clock me-2"></i> 🟠 Entradas Tardías (> 9:00 AM - Hoy)</h4>
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>Empleado</th>
                            <th class="text-center">Hora de Entrada</th>
                            <th class="text-center">Minutos de Retraso</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lateEntries as $record): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($record['username']); ?></strong></td>
                                <td class="text-center text-warning"><strong><?php echo $record['entry_hour']; ?>:<?php echo str_pad($record['entry_minute'], 2, '0', STR_PAD_LEFT); ?></strong></td>
                                <td class="text-center">
                                    <?php 
                                    $minutesLate = ($record['entry_hour'] - 9) * 60 + $record['entry_minute'];
                                    echo $minutesLate . ' minutos';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Alerta Roja: Sin registro de salida -->
    <?php if (!empty($noExitRecords)): ?>
        <div class="glass-card p-4 mb-4 animate-fadeInUp alert-card-danger" style="animation-delay: 0.2s;">
            <h4 class="mb-4 text-danger"><i class="fas fa-sign-out-alt me-2"></i> 🔴 Empleados Sin Registro de Salida</h4>
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>Empleado</th>
                            <th class="text-center">Hora de Entrada</th>
                            <th class="text-center">Horas Transcurridas</th>
                            <th class="text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($noExitRecords as $record): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($record['username']); ?></strong></td>
                                <td class="text-center"><?php echo date('H:i:s', strtotime($record['entry_time'])); ?></td>
                                <td class="text-center text-warning"><strong><?php echo $record['hours_elapsed']; ?> horas</strong></td>
                                <td class="text-center"><span class="badge bg-warning">Pendiente Salida</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Alerta Naranja: Proyectos excedidos -->
    <?php if (!empty($overBudgetProjects)): ?>
        <div class="glass-card p-4 mb-4 animate-fadeInUp alert-card-warning" style="animation-delay: 0.3s;">
            <h4 class="mb-4 text-warning"><i class="fas fa-folder me-2"></i> 🟠 Proyectos que Exceden Horas Esperadas</h4>
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>Proyecto</th>
                            <th class="text-center">Horas Esperadas</th>
                            <th class="text-center">Horas Gastadas</th>
                            <th class="text-center">Exceso</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($overBudgetProjects as $record): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($record['name']); ?></strong></td>
                                <td class="text-center"><?php echo $record['expected_hours']; ?>h</td>
                                <td class="text-center text-warning"><strong><?php echo number_format($record['hours_spent'], 2); ?>h</strong></td>
                                <td class="text-center text-danger">+<?php echo number_format($record['overage'], 2); ?>h</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Mensaje cuando no hay alertas -->
    <?php if ($totalAlerts === 0): ?>
        <div class="glass-card p-5 animate-fadeInUp alert-card-success">
            <div class="text-center">
                <i class="fas fa-check-circle fa-5x mb-4 text-success opacity-75"></i>
                <h3 class="text-success mb-3">✅ Sin Incumplimientos</h3>
                <p class="text-muted">¡No hay alertas de incumplimiento en el sistema!</p>
                <p class="text-secondary">Todos los empleados están cumpliendo con sus horarios y proyectos dentro del presupuesto.</p>
            </div>
        </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Crear partículas
function createParticles() {
    const container = document.getElementById('particles');
    for(let i = 0; i < 20; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.top = Math.random() * 100 + '%';
        particle.style.animationDelay = Math.random() * 10 + 's';
        particle.style.width = (Math.random() * 4 + 2) + 'px';
        particle.style.height = particle.style.width;
        container.appendChild(particle);
    }
}
createParticles();
</script>

</body>
</html>
