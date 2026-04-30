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
    <title>YONE | Reportes de Proyectos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght{300,400,500,600,700,800}&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/yone-nike.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
                <a href="clock.php" class="nav-link"><i class="fas fa-stopwatch"></i> Control</a>
                <a href="reports.php" class="nav-link active"><i class="fas fa-chart-bar"></i> Reportes</a>
                <?php if($role == 'admin'): ?>
                <a href="admin/crud.php" class="nav-link"><i class="fas fa-cog"></i> Admin</a>
                <?php endif; ?>
           </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="position-relative">
                <i class="fas fa-bell text-muted fs-5"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">3</span>
            </div>
            <span class="badge badge-primary"><i class="fas fa-user me-1"></i> <?php echo $username; ?></span>
            <a href="../logout.php" class="btn btn-outline btn-sm">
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
                <h1 class="display-4 mb-2 glow-primary"><i class="fas fa-chart-bar me-3"></i>Reportes de Proyectos</h1>
                <p class="text-secondary fs-5">Análisis detallado de horas trabajadas y rendimiento de proyectos.</p>
            </div>
            <div class="col-md-4 text-end">
                <div class="badge badge-lg <?php echo $totalDeviation >= 0 ? 'bg-danger' : 'bg-success'; ?> fs-6 px-4 py-2">
                    <i class="fas fa-<?php echo $totalDeviation >= 0 ? 'exclamation-triangle' : 'check-circle'; ?> me-2"></i>
                    Desviación: <?php echo ($totalDeviation >= 0 ? '+' : '') . number_format($totalDeviationPercent, 1); ?>%
                </div>
            </div>
        </div>
    </div>

    <!-- Tarjetas Estadísticas -->
    <div class="row mb-4 g-4">
        <div class="col-md-3">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.2s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Total Proyectos</div>
                        <div class="stat-value glow-primary counter-number"><?php echo count($projects); ?></div>
                    </div>
                    <div class="stat-icon primary float-animation">
                        <i class="fas fa-folder"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.25s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Horas Esperadas</div>
                        <div class="stat-value glow-success counter-number"><?php echo number_format($totalExpected, 1); ?>h</div>
                    </div>
                    <div class="stat-icon success float-animation" style="animation-delay: 0.3s;">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.3s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Horas Reales</div>
                        <div class="stat-value counter-number" style="color: var(--info); text-shadow: 0 0 25px rgba(41,121,255,0.5);"><?php echo number_format($totalActual, 1); ?>h</div>
                    </div>
                    <div class="stat-icon info float-animation" style="animation-delay: 0.6s;">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.35s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Desviación Total</div>
                        <div class="stat-value counter-number" style="color: <?php echo $totalDeviation >= 0 ? '#ff5274' : '#00e676'; ?>; text-shadow: 0 0 25px <?php echo $totalDeviation >= 0 ? 'rgba(255,23,68,0.5)' : 'rgba(0,230,118,0.5)'; ?>;">
                            <?php echo ($totalDeviation >= 0 ? '+' : '') . number_format($totalDeviation, 1); ?>h
                        </div>
                    </div>
                    <div class="stat-icon <?php echo $totalDeviation >= 0 ? 'danger' : 'success'; ?> float-animation" style="animation-delay: 0.9s;">
                        <i class="fas fa-<?php echo $totalDeviation >= 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráfico Comparativa -->
    <div class="glass-card p-4 mb-4 animate-fadeInUp" style="animation-delay: 0.5s;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4><i class="fas fa-chart-bar me-2"></i> Horas Reales vs Horas Esperadas por Proyecto</h4>
        </div>
        <canvas id="projectsChart" height="120"></canvas>
    </div>

    <!-- Tabla Detalle Proyectos -->
    <div class="glass-card p-4 animate-fadeInUp" style="animation-delay: 0.7s;">
        <h4 class="mb-4"><i class="fas fa-table me-2"></i> Detalle de Proyectos</h4>
        
        <?php if (!empty($projects)): ?>
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>Proyecto</th>
                            <th class="text-center">Horas Esperadas</th>
                            <th class="text-center">Horas Reales</th>
                            <th class="text-center">Desviación (h)</th>
                            <th class="text-center">Desviación (%)</th>
                            <th class="text-center">Trabajadores</th>
                            <th class="text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $project): ?>
                            <?php
                            $deviation = (float)$project['deviation'];
                            $deviationPercent = (float)$project['deviation_percent'];
                            $statusColor = $deviation > 0 ? 'danger' : ($deviation < 0 ? 'success' : 'warning');
                            $statusText = $deviation > 0 ? 'Excedido' : ($deviation < 0 ? 'Dentro presupuesto' : 'Exacto');
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($project['name']); ?></strong></td>
                                <td class="text-center"><?php echo number_format($project['expected_hours'], 1); ?>h</td>
                                <td class="text-center <?php echo $deviation > 0 ? 'text-danger' : ''; ?>"><strong><?php echo number_format($project['hours_spent'], 2); ?>h</strong></td>
                                <td class="text-center text-<?php echo $statusColor; ?>"><?php echo ($deviation >= 0 ? '+' : '') . number_format($deviation, 2); ?>h</td>
                                <td class="text-center text-<?php echo $statusColor; ?>"><?php echo ($deviationPercent >= 0 ? '+' : '') . number_format($deviationPercent, 2); ?>%</td>
                                <td class="text-center"><span class="badge badge-info"><?php echo $project['workers_count']; ?> <i class="fas fa-users ms-1"></i></span></td>
                                <td class="text-center">
                                    <span class="badge bg-<?php echo $statusColor; ?>">
                                        <i class="fas fa-<?php echo $deviation > 0 ? 'exclamation-triangle' : ($deviation < 0 ? 'check-circle' : 'minus-circle'); ?> me-1"></i>
                                        <?php echo $statusText; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-active fw-bold">
                            <td><strong>TOTAL GENERAL</strong></td>
                            <td class="text-center"><?php echo number_format($totalExpected, 1); ?>h</td>
                            <td class="text-center"><?php echo number_format($totalActual, 1); ?>h</td>
                            <td class="text-center <?php echo $totalDeviation >= 0 ? 'text-danger' : 'text-success'; ?>"><?php echo ($totalDeviation >= 0 ? '+' : '') . number_format($totalDeviation, 1); ?>h</td>
                            <td class="text-center <?php echo $totalDeviation >= 0 ? 'text-danger' : 'text-success'; ?>"><?php echo ($totalDeviationPercent >= 0 ? '+' : '') . $totalDeviationPercent; ?>%</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                <p class="mb-0">No hay proyectos registrados en el sistema.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
// Datos para el gráfico
const chartData = {
    labels: <?php echo json_encode($chartLabels); ?>,
    datasets: [
        {
            label: 'Horas Reales',
            data: <?php echo json_encode($chartActualHours); ?>,
            backgroundColor: 'rgba(255, 23, 68, 0.8)',
            borderColor: '#ff1744',
            borderWidth: 2,
            borderRadius: 8
        },
        {
            label: 'Horas Esperadas',
            data: <?php echo json_encode($chartExpectedHours); ?>,
            backgroundColor: 'rgba(0, 230, 118, 0.8)',
            borderColor: '#00e676',
            borderWidth: 2,
            borderRadius: 8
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
            maxHeight: 120,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        color: '#ffffff',
                        font: {
                            size: 14,
                            weight: '500'
                        },
                        padding: 20
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.9)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    borderColor: 'rgba(255,255,255,0.1)',
                    borderWidth: 1,
                    padding: 12,
                    displayColors: true,
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' + context.raw + ' h';
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        color: 'rgba(255,255,255,0.05)'
                    },
                    ticks: {
                        color: '#cccccc',
                        font: {
                            size: 12
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(255,255,255,0.05)'
                    },
                    ticks: {
                        color: '#cccccc',
                        font: {
                            size: 12
                        },
                        callback: function(value) {
                            return value + ' h';
                        }
                    }
                }
            },
            animation: {
                duration: 1500,
                easing: 'easeOutQuart'
            }
        }
    });
});
</script>

</body>
</html>
