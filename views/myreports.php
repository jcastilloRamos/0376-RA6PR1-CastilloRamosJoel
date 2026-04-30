<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/TimeRecord.php';
require_once __DIR__ . '/../models/Project.php';

$userModel = new User();
$timeRecordModel = new TimeRecord();
$projectModel = new Project();

// Verificar autenticación
if (!$userModel->isLoggedIn()) {
    header("Location: ../controllers/auth.php?action=login");
    exit();
}

$currentUser = $userModel->getCurrentUser();
$username = htmlspecialchars($currentUser['username']);
$role = htmlspecialchars($currentUser['role']);
$userId = $_SESSION['user_id'];

// Obtener estadísticas
$todayHours = $timeRecordModel->getTodayHours($userId);
$weekHours = $timeRecordModel->getWeekTotalHours($userId);
$monthHours = $timeRecordModel->getMonthTotalHours($userId);
$weekDaysHours = $timeRecordModel->getWeekDaysHours($userId);

// Obtener horas por proyecto
$allProjects = $projectModel->getAll();
$projectHoursData = [];
$projectLabels = [];

foreach ($allProjects as $project) {
    $hours = $projectModel->getUserHours($project['id'], $userId);
    if ($hours > 0) {
        $projectLabels[] = $project['name'];
        $projectHoursData[] = $hours;
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE | Mis Reportes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght{300,400,500,600,700,800}&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/yone-nike.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { font-family: 'Inter', sans-serif; }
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
                <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Inicio</a>
                <a href="clock.php" class="nav-link"><i class="fas fa-stopwatch"></i> Control</a>
                <a href="myhours.php" class="nav-link"><i class="fas fa-clock"></i> Mis Horas</a>
                <a href="myprojects.php" class="nav-link"><i class="fas fa-folder"></i> Mis Proyectos</a>
                <a href="myreports.php" class="nav-link active"><i class="fas fa-chart-bar"></i> Mis Reportes</a>
                <a href="incidents.php" class="nav-link"><i class="fas fa-exclamation-triangle"></i> Incidencias</a>
                <a href="profile.php" class="nav-link"><i class="fas fa-user"></i> Mi Perfil</a>
                <?php if($role == 'admin'): ?>
                <a href="admin/crud.php" class="nav-link"><i class="fas fa-cog"></i> Admin</a>
                <?php endif; ?>
           </div>
        </div>
        <div class="d-flex align-items-center gap-3">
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
                <h1 class="display-4 mb-2 glow-primary"><i class="fas fa-chart-bar me-3"></i>Mis Reportes</h1>
                <p class="text-secondary fs-5">Estadísticas y análisis personal de horas trabajadas.</p>
            </div>
        </div>
    </div>

    <!-- Tarjetas Estadísticas -->
    <div class="row mb-4 g-4">
        <div class="col-md-4">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.2s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Horas Hoy</div>
                        <div class="stat-value glow-primary counter-number"><?php echo number_format($todayHours, 1); ?>h</div>
                    </div>
                    <div class="stat-icon primary float-animation">
                        <i class="fas fa-fire"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.25s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Esta Semana</div>
                        <div class="stat-value glow-success counter-number"><?php echo number_format($weekHours, 1); ?>h</div>
                    </div>
                    <div class="stat-icon success float-animation" style="animation-delay: 0.3s;">
                        <i class="fas fa-calendar-week"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.3s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Este Mes</div>
                        <div class="stat-value counter-number" style="color: var(--info); text-shadow: 0 0 25px rgba(41,121,255,0.5);"><?php echo number_format($monthHours, 1); ?>h</div>
                    </div>
                    <div class="stat-icon info float-animation" style="animation-delay: 0.6s;">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráficos -->
    <div class="row mb-4 g-4">
        <div class="col-md-6">
            <div class="glass-card p-4 animate-fadeInUp" style="animation-delay: 0.5s;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i> Horas Semanales</h5>
                </div>
                <canvas id="weekChart" height="90"></canvas>
            </div>
        </div>
        <div class="col-md-6">
            <div class="glass-card p-4 animate-fadeInUp" style="animation-delay: 0.6s;">
                <h5 class="mb-3"><i class="fas fa-chart-pie me-2"></i> Horas por Proyecto</h5>
                <canvas id="pieChart" height="120"></canvas>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Gráfico Semanal
    const weekCtx = document.getElementById('weekChart').getContext('2d');
    const gradient = weekCtx.createLinearGradient(0, 0, 0, 180);
    gradient.addColorStop(0, 'rgba(255, 23, 68, 0.9)');
    gradient.addColorStop(1, 'rgba(255, 23, 68, 0.1)');

    new Chart(weekCtx, {
        type: 'bar',
        data: {
            labels: ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'],
            datasets: [{
                label: 'Horas Trabajadas',
                data: <?php echo json_encode($weekDaysHours); ?>,
                backgroundColor: gradient,
                borderColor: '#ff1744',
                borderWidth: 2,
                borderRadius: 10,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            maxHeight: 90,
            plugins: {
                legend: { labels: { color: '#eee', font: { family: 'Inter' } } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(255,255,255,0.05)' },
                    ticks: { color: '#aaa', font: { family: 'Inter' } }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#aaa', font: { family: 'Inter' } }
                }
            },
            animation: {
                duration: 2000,
                easing: 'easeOutQuart'
            }
        }
    });

    // Gráfico Dona
    const pieCtx = document.getElementById('pieChart').getContext('2d');
    new Chart(pieCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($projectLabels); ?>,
            datasets: [{
                data: <?php echo json_encode($projectHoursData); ?>,
                backgroundColor: ['#ff1744','#ff5274','#2979ff','#00e676','#ffab00','#aa00ff'],
                borderWidth: 0,
                hoverOffset: 12
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            maxHeight: 120,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: '#eee', padding: 18, font: { family: 'Inter' }, usePointStyle: true }
                }
            },
            cutout: '70%',
            animation: {
                animateRotate: true,
                animateScale: true,
                duration: 2000,
                easing: 'easeOutElastic'
            }
        }
    });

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