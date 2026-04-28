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

// Obtener datos de proyectos y horas
$db = Database::getInstance()->getConnection();

try {
    // Obtener todos los proyectos con horas registradas
    $queryProjects = "
        SELECT p.id, p.name, p.expected_hours,
               COALESCE(SUM(tr.hours), 0) as hours_spent,
               COALESCE(SUM(tr.hours), 0) - p.expected_hours as deviation,
               CASE 
                   WHEN p.expected_hours > 0 
                   THEN ROUND(((COALESCE(SUM(tr.hours), 0) - p.expected_hours) / p.expected_hours) * 100, 2)
                   ELSE 0 
               END as deviation_percent,
               COUNT(DISTINCT tr.user_id) as workers_count
        FROM projects p
        LEFT JOIN time_records tr ON p.id = tr.project_id AND tr.exit_time IS NOT NULL
        GROUP BY p.id, p.name, p.expected_hours
        ORDER BY p.name ASC
    ";
    $stmt = $db->query($queryProjects);
    $projects = $stmt->fetchAll();

    // Preparar datos para Chart.js
    $chartLabels = [];
    $chartActualHours = [];
    $chartExpectedHours = [];

    foreach ($projects as $project) {
        $chartLabels[] = $project['name'];
        $chartActualHours[] = (float)$project['hours_spent'];
        $chartExpectedHours[] = (float)$project['expected_hours'];
    }

    // Calcular totales
    $totalExpected = array_sum($chartExpectedHours);
    $totalActual = array_sum($chartActualHours);
    $totalDeviation = $totalActual - $totalExpected;
    $totalDeviationPercent = $totalExpected > 0 ? round(($totalDeviation / $totalExpected) * 100, 2) : 0;

} catch (PDOException $e) {
    error_log("Error en reportes: " . $e->getMessage());
    $projects = [];
    $chartLabels = [];
    $chartActualHours = [];
    $chartExpectedHours = [];
    $totalExpected = 0;
    $totalActual = 0;
    $totalDeviation = 0;
    $totalDeviationPercent = 0;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE - Reportes de Proyectos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/yone-style.css">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">YONE Time Tracker</div>
        <ul class="navbar-nav">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="clock.php">Control de Horas</a></li>
            <li><a href="reports.php" class="active">Reportes</a></li>
            <?php if ($userModel->isAdmin()): ?>
                <li><a href="admin/crud.php">Admin</a></li>
                <li><a href="admin/alerts.php">Alertas</a></li>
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
        <h1 class="mb-4">Reportes de Proyectos</h1>

        <!-- Resumen de métricas -->
        <div class="stats-grid mb-4">
            <div class="stat-card">
                <div class="stat-label">Total Proyectos</div>
                <div class="stat-value"><?php echo count($projects); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Horas Esperadas</div>
                <div class="stat-value"><?php echo number_format($totalExpected, 1); ?>h</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Horas Reales</div>
                <div class="stat-value"><?php echo number_format($totalActual, 1); ?>h</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Desviación Total</div>
                <div class="stat-value" style="color: <?php echo $totalDeviation >= 0 ? '#ff3333' : '#33ff33'; ?>;">
                    <?php echo ($totalDeviation >= 0 ? '+' : '') . number_format($totalDeviation, 1); ?>h
                    <small style="font-size: 0.4em;">
                        (<?php echo ($totalDeviationPercent >= 0 ? '+' : '') . $totalDeviationPercent; ?>%)
                    </small>
                </div>
            </div>
        </div>

        <!-- Gráfico de Barras -->
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="card-title">Horas Reales vs Horas Esperadas por Proyecto</h2>
            </div>
            <div class="card-body">
                <canvas id="projectsChart" height="100"></canvas>
            </div>
        </div>

        <!-- Tabla de Proyectos -->
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="card-title">Detalle de Proyectos</h2>
            </div>
            <div class="card-body">
                <?php if (!empty($projects)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Proyecto</th>
                                    <th>Horas Esperadas</th>
                                    <th>Horas Reales</th>
                                    <th>Desviación (h)</th>
                                    <th>Desviación (%)</th>
                                    <th>Trabajadores</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($projects as $project): ?>
                                    <?php
                                    $deviation = (float)$project['deviation'];
                                    $deviationPercent = (float)$project['deviation_percent'];
                                    $statusClass = '';
                                    $statusText = '';
                                    
                                    if ($deviation > 0) {
                                        $statusClass = 'text-danger';
                                        $statusText = 'Excedido';
                                    } elseif ($deviation < 0) {
                                        $statusClass = 'text-success';
                                        $statusText = 'Dentro del presupuesto';
                                    } else {
                                        $statusClass = 'text-warning';
                                        $statusText = 'Exacto';
                                    }
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($project['name']); ?></strong>
                                        </td>
                                        <td><?php echo number_format($project['expected_hours'], 1); ?>h</td>
                                        <td class="<?php echo $deviation > 0 ? 'text-danger' : ''; ?>">
                                            <strong><?php echo number_format($project['hours_spent'], 2); ?>h</strong>
                                        </td>
                                        <td class="<?php echo $statusClass; ?>">
                                            <?php echo ($deviation >= 0 ? '+' : '') . number_format($deviation, 2); ?>h
                                        </td>
                                        <td class="<?php echo $statusClass; ?>">
                                            <?php echo ($deviationPercent >= 0 ? '+' : '') . number_format($deviationPercent, 2); ?>%
                                        </td>
                                        <td><?php echo $project['workers_count']; ?> personas</td>
                                        <td>
                                            <span class="badge <?php echo $deviation > 0 ? 'badge-admin' : 'badge-empleado'; ?>" 
                                                  style="background: <?php echo $deviation > 0 ? '#ff3333' : '#333'; ?>;">
                                                <?php echo $statusText; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr style="background: #1a1a1a; font-weight: bold;">
                                    <td>TOTAL</td>
                                    <td><?php echo number_format($totalExpected, 1); ?>h</td>
                                    <td><?php echo number_format($totalActual, 1); ?>h</td>
                                    <td class="<?php echo $totalDeviation >= 0 ? 'text-danger' : 'text-success'; ?>">
                                        <?php echo ($totalDeviation >= 0 ? '+' : '') . number_format($totalDeviation, 1); ?>h
                                    </td>
                                    <td class="<?php echo $totalDeviation >= 0 ? 'text-danger' : 'text-success'; ?>">
                                        <?php echo ($totalDeviationPercent >= 0 ? '+' : '') . $totalDeviationPercent; ?>%
                                    </td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No hay proyectos registrados en el sistema.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-3">
            <a href="dashboard.php" class="btn btn-secondary">Volver al Dashboard</a>
            <?php if ($userModel->isAdmin()): ?>
                <a href="admin/crud.php" class="btn btn-secondary">Panel de Administración</a>
            <?php endif; ?>
        </div>
    </div>

    <footer class="footer">
        <p class="mb-0">&copy; 2024 YONE Time Tracker. Todos los derechos reservados.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/charts.js"></script>
    <script>
        // Datos para el gráfico
        const chartData = {
            labels: <?php echo json_encode($chartLabels); ?>,
            datasets: [
                {
                    label: 'Horas Reales',
                    data: <?php echo json_encode($chartActualHours); ?>,
                    backgroundColor: 'rgba(255, 51, 51, 0.8)',
                    borderColor: 'rgba(255, 51, 51, 1)',
                    borderWidth: 2
                },
                {
                    label: 'Horas Esperadas',
                    data: <?php echo json_encode($chartExpectedHours); ?>,
                    backgroundColor: 'rgba(51, 255, 51, 0.8)',
                    borderColor: 'rgba(51, 255, 51, 1)',
                    borderWidth: 2
                }
            ]
        };

        // Configurar y renderizar gráfico
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('projectsChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: chartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Comparativa de Horas por Proyecto',
                            color: '#ff3333',
                            font: {
                                size: 16,
                                weight: 'bold'
                            }
                        },
                        legend: {
                            labels: {
                                color: '#f0f0f0'
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            },
                            ticks: {
                                color: '#f0f0f0',
                                callback: function(value) {
                                    return value + 'h';
                                }
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            },
                            ticks: {
                                color: '#f0f0f0'
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>