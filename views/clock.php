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

// Variables pasadas desde el controlador
$activeRecord = $activeRecord ?? null;
$projects = $projects ?? [];
$todayHours = $todayHours ?? 0;
$weekHours = $weekHours ?? 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE - Control de Horas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/yone-style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">YONE Time Tracker</div>
        <ul class="navbar-nav">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="clock.php" class="active">Control de Horas</a></li>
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
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-green">
                <?php 
                echo htmlspecialchars($_SESSION['success_message']);
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-red">
                <?php 
                echo htmlspecialchars($_SESSION['error_message']);
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Panel de control de tiempo -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Registro de Tiempo</h2>
                    </div>
                    <div class="card-body text-center">
                        <!-- Reloj en tiempo real -->
                        <div class="current-time" id="currentTime">00:00:00</div>
                        <p class="text-muted" id="currentDate"></p>

                        <?php if ($activeRecord): ?>
                            <!-- Usuario tiene registro activo -->
                            <div class="alert alert-blue mb-3">
                                <strong>Entrada registrada:</strong> 
                                <?php echo date('H:i:s', strtotime($activeRecord['entry_time'])); ?>
                                <?php if ($activeRecord['project_name']): ?>
                                    <br><strong>Proyecto:</strong> <?php echo htmlspecialchars($activeRecord['project_name']); ?>
                                <?php endif; ?>
                            </div>

                            <!-- Tiempo transcurrido -->
                            <div class="mb-4">
                                <p class="text-muted">Tiempo transcurrido:</p>
                                <div class="stat-value" id="elapsedTime" style="font-size: 2em; color: #33ff33;">00:00:00</div>
                            </div>

                            <!-- Botón de salida -->
                            <form action="../controllers/time.php?action=clock-out" method="POST" class="d-inline">
                                <button type="submit" class="btn btn-danger clock-btn clock-out">
                                    Registrar Salida
                                </button>
                            </form>
                        <?php else: ?>
                            <!-- Usuario no tiene registro activo -->
                            <p class="text-muted mb-3">No tienes un registro activo. Registra tu entrada para comenzar.</p>

                            <!-- Formulario de entrada con proyecto -->
                            <form action="../controllers/time.php?action=clock-in" method="POST">
                                <div class="form-group mb-3">
                                    <label for="project_id">Proyecto (opcional):</label>
                                    <select name="project_id" id="project_id" class="form-control">
                                        <option value="">-- Sin proyecto --</option>
                                        <?php foreach ($projects as $project): ?>
                                            <option value="<?php echo $project['id']; ?>">
                                                <?php echo htmlspecialchars($project['name']); ?>
                                                (<?php echo $project['expected_hours']; ?>h esperadas)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary clock-btn clock-in">
                                    Registrar Entrada
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Panel de asignación de proyecto y estadísticas -->
            <div class="col-md-6 mb-4">
                <!-- Asignar proyecto -->
                <?php if ($activeRecord): ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3 class="card-title">Asignar Proyecto</h3>
                        </div>
                        <div class="card-body">
                            <form action="../controllers/time.php?action=assign-project" method="POST">
                                <div class="form-group">
                                    <label for="assign_project_id">Seleccionar proyecto:</label>
                                    <select name="project_id" id="assign_project_id" class="form-control" required>
                                        <option value="">-- Seleccionar proyecto --</option>
                                        <?php foreach ($projects as $project): ?>
                                            <option value="<?php echo $project['id']; ?>" 
                                                    <?php echo ($activeRecord['project_id'] == $project['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($project['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary mt-2">Asignar Proyecto</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Estadísticas -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-label">Horas Hoy</div>
                        <div class="stat-value"><?php echo number_format($todayHours, 2); ?>h</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Horas Esta Semana</div>
                        <div class="stat-value"><?php echo number_format($weekHours, 2); ?>h</div>
                    </div>
                </div>

                <!-- Últimos registros -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h3 class="card-title">Últimos Registros</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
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
                                    <?php
                                    // Obtener últimos 5 registros
                                    require_once __DIR__ . '/../models/TimeRecord.php';
                                    $timeRecordModel = new TimeRecord();
                                    $recentRecords = array_slice($timeRecordModel->getUserRecords($_SESSION['user_id']), 0, 5);
                                    
                                    if (!empty($recentRecords)):
                                        foreach ($recentRecords as $record):
                                    ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($record['entry_time'])); ?></td>
                                            <td><?php echo date('H:i', strtotime($record['entry_time'])); ?></td>
                                            <td>
                                                <?php if ($record['exit_time']): ?>
                                                    <?php echo date('H:i', strtotime($record['exit_time'])); ?>
                                                <?php else: ?>
                                                    <span class="text-success">En curso</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($record['hours'] > 0): ?>
                                                    <?php echo number_format($record['hours'], 2); ?>h
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($record['project_name']): ?>
                                                    <?php echo htmlspecialchars($record['project_name']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Sin proyecto</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php 
                                        endforeach;
                                    else:
                                    ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No hay registros recientes</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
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
    <script>
        // Actualizar reloj en tiempo real
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('es-ES', { hour12: false });
            document.getElementById('currentTime').textContent = timeString;
            
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            document.getElementById('currentDate').textContent = now.toLocaleDateString('es-ES', options);
        }
        setInterval(updateTime, 1000);
        updateTime();

        // Actualizar tiempo transcurrido si hay registro activo
        <?php if ($activeRecord): ?>
            const entryTime = new Date('<?php echo $activeRecord['entry_time']; ?>');
            
            function updateElapsedTime() {
                const now = new Date();
                const diff = now - entryTime;
                
                const hours = Math.floor(diff / (1000 * 60 * 60));
                const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((diff % (1000 * 60)) / 1000);
                
                const elapsedString = 
                    String(hours).padStart(2, '0') + ':' +
                    String(minutes).padStart(2, '0') + ':' +
                    String(seconds).padStart(2, '0');
                
                document.getElementById('elapsedTime').textContent = elapsedString;
            }
            setInterval(updateElapsedTime, 1000);
            updateElapsedTime();
        <?php endif; ?>
    </script>
</body>
</html>