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
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE - Alertas de Incumplimiento</title>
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
        <h1 class="mb-4">Alertas de Incumplimiento</h1>

        <!-- Resumen de alertas -->
        <div class="stats-grid mb-4">
            <div class="stat-card">
                <div class="stat-label">Empleados < 8h</div>
                <div class="stat-value" style="color: #ff3333;"><?php echo count($under8Hours); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Entradas Tardías</div>
                <div class="stat-value" style="color: #ff6600;"><?php echo count($lateEntries); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Sin Registro Salida</div>
                <div class="stat-value" style="color: #ff3333;"><?php echo count($noExitRecords); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Proyectos Excedidos</div>
                <div class="stat-value" style="color: #ff6600;"><?php echo count($overBudgetProjects); ?></div>
            </div>
        </div>

        <!-- Alerta Roja: Empleados con menos de 8 horas -->
        <?php if (!empty($under8Hours)): ?>
            <div class="card mb-4">
                <div class="card-header alert-red" style="background: #330000; border-left: 4px solid #ff3333;">
                    <h3 class="card-title" style="color: #ff3333; margin: 0;">
                        🔴 Empleados con Menos de 8 Horas (Hoy)
                    </h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Empleado</th>
                                    <th>Horas Trabajadas</th>
                                    <th>Días Registrados</th>
                                    <th>Último Registro</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($under8Hours as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['username']); ?></td>
                                        <td class="text-danger">
                                            <strong><?php echo number_format($record['total_hours'], 2); ?>h</strong>
                                        </td>
                                        <td><?php echo $record['days_worked']; ?> días</td>
                                        <td>
                                            <?php if ($record['last_record']): ?>
                                                <?php echo date('d/m/Y H:i', strtotime($record['last_record'])); ?>
                                            <?php else: ?>
                                                <span class="text-muted">Sin registros</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-admin" style="background: #ff3333;">
                                                Incumplimiento
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Alerta Naranja: Entradas tardías (después de 9:00 AM) -->
        <?php if (!empty($lateEntries)): ?>
            <div class="card mb-4">
                <div class="card-header" style="background: #331a00; border-left: 4px solid #ff6600;">
                    <h3 class="card-title" style="color: #ff6600; margin: 0;">
                        🟠 Entradas Tardías (> 9:00 AM - Hoy)
                    </h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Empleado</th>
                                    <th>Hora de Entrada</th>
                                    <th>Minutos de Retraso</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lateEntries as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['username']); ?></td>
                                        <td class="text-warning">
                                            <strong><?php echo $record['entry_hour']; ?>:<?php echo str_pad($record['entry_minute'], 2, '0', STR_PAD_LEFT); ?></strong>
                                        </td>
                                        <td>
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
            </div>
        <?php endif; ?>

        <!-- Alerta Roja: Sin registro de salida -->
        <?php if (!empty($noExitRecords)): ?>
            <div class="card mb-4">
                <div class="card-header alert-red" style="background: #330000; border-left: 4px solid #ff3333;">
                    <h3 class="card-title" style="color: #ff3333; margin: 0;">
                        🔴 Empleados Sin Registro de Salida
                    </h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Empleado</th>
                                    <th>Hora de Entrada</th>
                                    <th>Horas Transcurridas</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($noExitRecords as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['username']); ?></td>
                                        <td><?php echo date('H:i:s', strtotime($record['entry_time'])); ?></td>
                                        <td class="text-warning">
                                            <strong><?php echo $record['hours_elapsed']; ?> horas</strong>
                                        </td>
                                        <td>
                                            <span class="badge badge-admin" style="background: #ff3333;">
                                                Pendiente Salida
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Alerta Naranja: Proyectos excedidos -->
        <?php if (!empty($overBudgetProjects)): ?>
            <div class="card mb-4">
                <div class="card-header" style="background: #331a00; border-left: 4px solid #ff6600;">
                    <h3 class="card-title" style="color: #ff6600; margin: 0;">
                        🟠 Proyectos que Exceden Horas Esperadas
                    </h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Proyecto</th>
                                    <th>Horas Esperadas</th>
                                    <th>Horas Gastadas</th>
                                    <th>Exceso</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($overBudgetProjects as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['name']); ?></td>
                                        <td><?php echo $record['expected_hours']; ?>h</td>
                                        <td class="text-warning">
                                            <strong><?php echo number_format($record['hours_spent'], 2); ?>h</strong>
                                        </td>
                                        <td class="text-danger">
                                            +<?php echo number_format($record['overage'], 2); ?>h
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Mensaje cuando no hay alertas -->
        <?php 
        $totalAlerts = count($under8Hours) + count($lateEntries) + count($noExitRecords) + count($overBudgetProjects);
        if ($totalAlerts === 0): 
        ?>
            <div class="card">
                <div class="card-header" style="background: #003300; border-left: 4px solid #33ff33;">
                    <h3 class="card-title" style="color: #33ff33; margin: 0;">
                        ✅ Sin Incumplimientos
                    </h3>
                </div>
                <div class="card-body text-center">
                    <p class="text-success">¡No hay alertas de incumplimiento en el sistema!</p>
                    <p class="text-muted">Todos los empleados están cumpliendo con sus horarios y proyectos dentro del presupuesto.</p>
                </div>
            </div>
        <?php endif; ?>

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