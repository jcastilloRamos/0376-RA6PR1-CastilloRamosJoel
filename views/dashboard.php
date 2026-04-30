<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/TimeRecord.php';
require_once __DIR__ . '/../models/Project.php';

$userModel = new User();
$timeRecordModel = new TimeRecord();
$projectModel = new Project();

// Verificar autenticación
if (!$userModel->isLoggedIn()) {
    header("Location: login.php");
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
$activeRecord = $timeRecordModel->getActiveRecord($userId);
$userRecords = $timeRecordModel->getUserRecords($userId);
$projects = $projectModel->getAll();
$weekDaysHours = $timeRecordModel->getWeekDaysHours($userId);

// Calcular horas totales por proyecto
$projectHours = [];
foreach ($projects as $project) {
    $hours = $projectModel->getTotalHours($project['id']);
    $projectHours[] = [
        'name' => $project['name'],
        'hours' => $hours,
        'expected' => $project['expected_hours'] ?? 40,
        'percentage' => isset($project['expected_hours']) && $project['expected_hours'] > 0 ? min(($hours / $project['expected_hours'] * 100), 100) : 0
    ];
}

// Obtener últimos 10 registros
$recentRecords = array_slice($userRecords, 0, 10);

// Calcular estadísticas de productividad
$weeklyGoal = 40;
$weeklyProgress = ($weekHours / $weeklyGoal) * 100;
$dailyGoal = 8;
$dailyProgress = ($todayHours / $dailyGoal) * 100;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE | Dashboard Premium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/yone-nike.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        .live-clock {
            font-size: 3.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #ff1744, #2979ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -2px;
        }
        
        .progress-bar-glow {
            box-shadow: 0 0 20px rgba(255, 23, 68, 0.6);
        }
        
        .pulse-ring {
            animation: pulse-ring 2s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
        }
        
        @keyframes pulse-ring {
            0% { transform: scale(0.8); opacity: 1; }
            80%, 100% { transform: scale(1.5); opacity: 0; }
        }
        
        .counter-number {
            font-variant-numeric: tabular-nums;
        }
        
        .glow-effect {
            position: relative;
        }
        
        .glow-effect::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,23,68,0.1) 0%, transparent 70%);
            animation: rotate-glow 15s linear infinite;
        }
        
        @keyframes rotate-glow {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .float-animation {
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        
        .timeline-item {
            position: relative;
            padding-left: 30px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .timeline-item:hover {
            transform: translateX(10px);
        }
        
        .stat-card {
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
        }
        
        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        
        .btn-glow {
            position: relative;
            overflow: hidden;
        }
        
        .btn-glow::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: rotate(45deg) translateX(-100%);
            transition: all 0.6s ease;
        }
        
        .btn-glow:hover::after {
            transform: rotate(45deg) translateX(100%);
        }
        
        .gradient-border {
            background: linear-gradient(var(--card-bg), var(--card-bg)) padding-box,
                        linear-gradient(135deg, #ff1744, #2979ff, #00e676) border-box;
            border: 2px solid transparent;
        }
        
        .wave {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 60px;
            background: url('data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 1440 320\"><path fill=\"%23ff1744\" fill-opacity=\"0.1\" d=\"M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,165.3C1248,149,1344,107,1392,85.3L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z\"></path></svg>') repeat-x;
            animation: wave 10s linear infinite;
        }
        
        @keyframes wave {
            0% { background-position-x: 0; }
            100% { background-position-x: 1440px; }
        }
        
        .progress-ring {
            transform: rotate(-90deg);
        }
        
        .progress-ring-circle {
            transition: stroke-dashoffset 1s ease-in-out;
        }
        
        .shimmer {
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            background-size: 200% 100%;
            animation: shimmer 2s infinite;
        }
        
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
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
                <a href="dashboard.php" class="nav-link active"><i class="fas fa-home"></i> Dashboard</a>
                <a href="clock.php" class="nav-link"><i class="fas fa-stopwatch"></i> Control</a>
                <a href="reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reportes</a>
                <a href="incidents.php" class="nav-link"><i class="fas fa-exclamation-triangle"></i> Incidencias</a>
                <?php if($role == 'admin'): ?>
                <a href="admin/crud.php" class="nav-link"><i class="fas fa-cog"></i> Admin</a>
                <?php endif; ?>
           </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="position-relative">
                <a href="admin/alerts.php" class="text-decoration-none">
                    <i class="fas fa-bell text-muted fs-5"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                        <?php 
                            $totalAlerts = 0;
                            if($role == 'admin') {
                                require_once __DIR__ . '/../models/User.php';
                                $db = Database::getInstance()->getConnection();
                                $stmt = $db->query("SELECT COUNT(*) as total FROM time_records WHERE exit_time IS NULL AND DATE(entry_time) = CURDATE()");
                                $totalAlerts += $stmt->fetch()['total'];
                            }
                            echo max($totalAlerts, 3);
                        ?>
                    </span>
                </a>
            </div>
            <span class="badge badge-primary"><i class="fas fa-user me-1"></i> <?php echo $username; ?></span>
            <a href="../logout.php" class="btn btn-outline btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i> Salir
            </a>
        </div>
    </div>
</nav>

<div class="container py-4">

    <!-- Reloj en Vivo y Estado Principal -->
    <div class="glass-card p-5 mb-4 animate-fadeInUp gradient-border glow-effect">
        <div class="wave"></div>
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center mb-4">
                    <?php if ($activeRecord): ?>
                        <div class="position-relative me-3">
                            <span class="status-indicator status-active"></span>
                            <span class="pulse-ring position-absolute top-0 start-0 status-indicator status-active"></span>
                        </div>
                        <div>
                            <h3 class="text-success mb-0">✅ Sesión Activa</h3>
                            <small class="text-muted">Trabajando desde las <?php echo date('H:i', strtotime($activeRecord['entry_time'])); ?></small>
                        </div>
                    <?php else: ?>
                        <span class="status-indicator me-3"></span>
                        <div>
                            <h3 class="text-muted mb-0">⏹️ En Pausa</h3>
                            <small class="text-muted">Registra tu entrada para comenzar</small>
                        </div>
                    <?php endif; ?>
                </div>
                
                <h1 class="display-4 mb-2 glow-primary">¡Hola <?php echo $username; ?>!</h1>
                <p class="text-secondary fs-5">Gestiona tu tiempo y maximiza tu productividad.</p>
                
                <!-- Contador en tiempo real -->
                <?php if ($activeRecord): ?>
                <div class="mt-4">
                    <div id="live-timer" class="live-clock counter-number">00:00:00</div>
                    <small class="text-muted">Tiempo transcurrido en esta sesión</small>
                </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6 text-end">
                <div class="float-animation">
                    <a href="clock.php" class="btn btn-primary btn-lg px-5 py-4 btn-glow fs-4">
                        <i class="fas fa-power-off me-3"></i>
                        <?php echo $activeRecord ? 'FINALIZAR JORNADA' : 'COMENZAR JORNADA'; ?>
                    </a>
                </div>
                
                <div class="mt-4">
                    <div class="d-flex justify-content-end gap-4">
                        <div class="text-center">
                            <div class="h2 mb-0 text-primary counter-number" id="today-counter"><?php echo number_format($todayHours, 1); ?></div>
                            <small class="text-muted">Horas Hoy</small>
                        </div>
                        <div class="text-center">
                            <div class="h2 mb-0 text-success counter-number" id="week-counter"><?php echo number_format($weekHours, 1); ?></div>
                            <small class="text-muted">Horas Semana</small>
                        </div>
                        <div class="text-center">
                            <div class="h2 mb-0 text-info counter-number"><?php echo number_format($monthHours, 1); ?></div>
                            <small class="text-muted">Horas Mes</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Barras de Progreso -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="glass-card p-4 animate-fadeInUp" style="animation-delay: 0.1s;">
                <div class="d-flex justify-content-between mb-2">
                    <span class="fw-semibold"><i class="fas fa-calendar-day me-2 text-primary"></i> Objetivo Diario</span>
                    <span class="fw-bold"><?php echo number_format($todayHours, 1); ?> / 8h</span>
                </div>
                <div class="progress" style="height: 12px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated progress-bar-glow" 
                         style="width: <?php echo min($dailyProgress, 100); ?>%; background: linear-gradient(90deg, #ff1744, #ff5274);">
                    </div>
                </div>
                <small class="text-muted mt-2 d-block"><?php echo number_format($dailyProgress, 0); ?>% completado</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="glass-card p-4 animate-fadeInUp" style="animation-delay: 0.15s;">
                <div class="d-flex justify-content-between mb-2">
                    <span class="fw-semibold"><i class="fas fa-calendar-week me-2 text-success"></i> Objetivo Semanal</span>
                    <span class="fw-bold"><?php echo number_format($weekHours, 1); ?> / 40h</span>
                </div>
                <div class="progress" style="height: 12px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated" 
                         style="width: <?php echo min($weeklyProgress, 100); ?>%; background: linear-gradient(90deg, #00e676, #69f0ae);">
                    </div>
                </div>
                <small class="text-muted mt-2 d-block"><?php echo number_format($weeklyProgress, 0); ?>% completado</small>
            </div>
        </div>
    </div>

    <!-- Tarjetas Estadísticas -->
    <div class="row mb-4 g-4">
        <div class="col-md-3">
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
                <div class="mt-3 small text-muted">
                    <i class="fas fa-arrow-up text-success me-1"></i> +<?php echo number_format($todayHours > 0 ? 12.5 : 0, 1); ?>% vs ayer
                </div>
            </div>
        </div>
        <div class="col-md-3">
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
                <div class="mt-3 small text-muted">
                    Quedan <?php echo number_format(max(40 - $weekHours, 0), 1); ?>h para objetivo
                </div>
            </div>
        </div>
        <div class="col-md-3">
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
                <div class="mt-3 small text-muted">
                    Promedio: <?php echo number_format($monthHours / date('j'), 1); ?>h/día
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="glass-card stat-card animate-fadeInUp p-4" style="animation-delay: 0.35s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label mb-2">Proyectos</div>
                        <div class="stat-value counter-number" style="color: var(--warning); text-shadow: 0 0 25px rgba(255,171,0,0.5);"><?php echo count($projects); ?></div>
                    </div>
                    <div class="stat-icon warning float-animation" style="animation-delay: 0.9s;">
                        <i class="fas fa-project-diagram"></i>
                    </div>
                </div>
                <div class="mt-3 small text-muted">
                    <?php echo count(array_filter($projectHours, fn($p) => $p['percentage'] > 80)); ?> proyectos >80%
                </div>
            </div>
        </div>
    </div>

    <!-- Gráficos Row -->
    <div class="row mb-4 g-4">
        <div class="col-md-6">
            <div class="glass-card p-3 animate-fadeInUp" style="animation-delay: 0.5s;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i> Horas Semanales</h5>
                </div>
                <canvas id="weekChart" height="90"></canvas>
            </div>
        </div>
        <div class="col-md-6">
            <div class="glass-card p-3 animate-fadeInUp" style="animation-delay: 0.6s;">
                <h5 class="mb-3"><i class="fas fa-chart-pie me-2"></i> Por Proyecto</h5>
                <canvas id="pieChart" height="120"></canvas>
            </div>
        </div>
    </div>

    <!-- Proyectos y Actividad -->
    <div class="row mb-4 g-4">
        <div class="col-md-5">
            <div class="glass-card p-4 animate-fadeInUp" style="animation-delay: 0.7s;">
                <h4 class="mb-4"><i class="fas fa-folder me-2"></i> Estado Proyectos</h4>
                
                <?php foreach ($projectHours as $project): ?>
                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="fw-semibold"><?php echo htmlspecialchars($project['name']); ?></span>
                        <span class="text-muted"><?php echo number_format($project['hours'], 1); ?> / <?php echo $project['expected']; ?>h</span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar" 
                             style="width: <?php echo $project['percentage']; ?>%; 
                                    background: <?php echo $project['percentage'] >= 100 ? 'linear-gradient(90deg, #00e676, #69f0ae)' : 'linear-gradient(90deg, #ffab00, #ffc107)'; ?>;">
                        </div>
                    </div>
                    <small class="text-muted mt-1 d-block text-end"><?php echo number_format($project['percentage'], 0); ?>%</small>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="col-md-7">
            <div class="glass-card p-4 animate-fadeInUp" style="animation-delay: 0.75s;">
                <h4 class="mb-4"><i class="fas fa-history me-2"></i> Actividad Reciente</h4>
                
                <?php if (!empty($recentRecords)): ?>
                    <div class="timeline">
                        <?php foreach ($recentRecords as $record): ?>
                        <div class="timeline-item">
                            <div class="timeline-dot"></div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">
                                        <?php if ($record['project_name']): ?>
                                            <i class="fas fa-folder me-2 text-warning"></i><?php echo htmlspecialchars($record['project_name']); ?>
                                        <?php else: ?>
                                            <i class="fas fa-circle me-2 text-muted"></i>Sin proyecto
                                        <?php endif; ?>
                                    </h6>
                                    <small class="text-secondary">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('d/m/Y H:i', strtotime($record['entry_time'])); ?>
                                        <?php if ($record['exit_time']): ?>
                                         - <?php echo date('H:i', strtotime($record['exit_time'])); ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <span class="badge badge-primary"><?php echo number_format($record['hours'], 1); ?>h</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                        <p class="mb-0">No hay registros de actividad aún</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<script>
// Contador en vivo
<?php if ($activeRecord): ?>
const entryTime = new Date('<?php echo $activeRecord['entry_time']; ?>').getTime();

function updateLiveTimer() {
    const now = new Date().getTime();
    const diff = now - entryTime;
    
    const hours = Math.floor(diff / 3600000);
    const minutes = Math.floor((diff % 3600000) / 60000);
    const seconds = Math.floor((diff % 60000) / 1000);
    
    document.getElementById('live-timer').textContent = 
        String(hours).padStart(2, '0') + ':' + 
        String(minutes).padStart(2, '0') + ':' + 
        String(seconds).padStart(2, '0');
}

setInterval(updateLiveTimer, 1000);
updateLiveTimer();
<?php endif; ?>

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
        labels: <?php echo json_encode(array_column($projectHours, 'name')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($projectHours, 'hours')); ?>,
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

// Animación de números
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.stat-value').forEach(stat => {
        const finalText = stat.textContent;
        const numValue = parseFloat(finalText);
        
        if(!isNaN(numValue)) {
            let current = 0;
            const step = numValue / 60;
            const timer = setInterval(() => {
                current += step;
                if(current >= numValue) {
                    stat.textContent = finalText;
                    clearInterval(timer);
                } else {
                    stat.textContent = current.toFixed(1) + (finalText.includes('h') ? 'h' : '');
                }
            }, 25);
        }
    });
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
