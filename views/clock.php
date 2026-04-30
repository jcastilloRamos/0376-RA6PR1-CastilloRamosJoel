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

// Variables pasadas desde el controlador
$activeRecord = $activeRecord ?? $timeRecordModel->getActiveRecord($userId);
// Obtener proyectos asignados al usuario (todos por ahora, sistema de asignación pendiente)
$projects = $projects ?? $projectModel->getAll();
$todayHours = $todayHours ?? $timeRecordModel->getTodayHours($userId);
$weekHours = $weekHours ?? $timeRecordModel->getWeekTotalHours($userId);
$monthHours = $monthHours ?? $timeRecordModel->getMonthTotalHours($userId);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE | Control de Horas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/yone-nike.css">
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
            background: radial-gradient(circle, rgba(255, 23, 68, 0.1) 0%, transparent 70%);
            animation: rotate-glow 15s linear infinite;
            pointer-events: none;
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
                <a href="clock.php" class="nav-link active"><i class="fas fa-stopwatch"></i> Control</a>
                <a href="reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reportes</a>
                <?php if($role == 'admin'): ?>
                <a href="admin/crud.php" class="nav-link"><i class="fas fa-cog"></i> Admin</a>
                <?php endif; ?>
           </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="position-relative">
                <a href="admin/alerts.php" class="text-decoration-none">
                    <i class="fas fa-bell text-muted fs-5"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">3</span>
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

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success mb-4">
            <i class="fas fa-check-circle me-2"></i>
            <?php 
            echo htmlspecialchars($_SESSION['success_message']);
            unset($_SESSION['success_message']);
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger mb-4">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php 
            echo htmlspecialchars($_SESSION['error_message']);
            unset($_SESSION['error_message']);
            ?>
        </div>
    <?php endif; ?>

    <!-- Panel Principal Control -->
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
                
                <h1 class="display-4 mb-2 glow-primary">Control de Horario</h1>
                <p class="text-secondary fs-5">Gestiona tu entrada y salida de jornada.</p>
                
                <!-- Reloj en tiempo real -->
                <div class="mt-4">
                    <div id="currentTime" class="live-clock counter-number">00:00:00</div>
                    <small class="text-muted" id="currentDate"></small>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <?php if ($activeRecord): ?>
                    <div class="mb-4">
                        <p class="text-muted">Tiempo transcurrido:</p>
                        <div id="elapsedTime" class="live-clock counter-number text-success">00:00:00</div>
                        
                        <?php if ($activeRecord['project_name']): ?>
                        <div class="mt-3">
                            <span class="badge badge-warning">
                                <i class="fas fa-folder me-1"></i> <?php echo htmlspecialchars($activeRecord['project_name']); ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <form action="../controllers/time.php?action=pause" method="POST" class="d-inline me-3">
                            <button type="button" onclick="pauseSession()" class="btn btn-warning btn-lg px-4 py-4 btn-glow fs-5 float-animation">
                                <i class="fas fa-pause me-2"></i> PAUSAR JORNADA
                            </button>
                        </form>
                        
                        <form action="../controllers/time.php?action=clock-out" method="POST" class="d-inline">
                            <button type="submit" class="btn btn-danger btn-lg px-5 py-4 btn-glow fs-4 float-animation">
                                <i class="fas fa-stop me-3"></i> FINALIZAR JORNADA
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <form action="../controllers/time.php?action=clock-in" method="POST">
                        <div class="form-group mb-3 text-start">
                            <label class="fw-semibold mb-2 d-block"><i class="fas fa-folder me-2 text-warning"></i> Selecciona Proyecto:</label>
                            <select name="project_id" id="project_id" class="form-control form-control-lg" required>
                                <option value="" disabled selected>-- Seleccionar Proyecto --</option>
                                <?php foreach ($projects as $project): ?>
                                    <option value="<?php echo $project['id']; ?>">
                                        📁 <?php echo htmlspecialchars($project['name']); ?>
                                        (<?php echo $project['expected_hours']; ?>h esperadas)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group mb-3 text-start">
                            <label class="fw-semibold mb-2 d-block"><i class="fas fa-building me-2 text-info"></i> Modo de Trabajo:</label>
                            <select name="work_mode" id="work_mode" class="form-control form-control-lg" required>
                                <option value="onsite">🏢 Presencial</option>
                                <option value="remote">🏠 Remoto</option>
                                <option value="hybrid">🔀 Híbrido</option>
                            </select>
                        </div>
                        
                        <div class="form-group mb-4 text-start">
                            <label class="fw-semibold mb-2 d-block"><i class="fas fa-bullseye me-2 text-success"></i> Objetivo de hoy:</label>
                            <textarea name="session_objective" id="session_objective" class="form-control form-control-lg" rows="2" placeholder="¿Qué planeas trabajar hoy?"></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-lg px-5 py-4 btn-glow fs-4 float-animation">
                            <i class="fas fa-play me-3"></i> COMENZAR JORNADA
                        </button>
                    </form>
                <?php endif; ?>
                
                <div class="mt-4">
                    <div class="d-flex justify-content-end gap-4">
                        <div class="text-center">
                            <div class="h2 mb-0 text-primary counter-number"><?php echo number_format($todayHours, 1); ?></div>
                            <small class="text-muted">Horas Hoy</small>
                        </div>
                        <div class="text-center">
                            <div class="h2 mb-0 text-success counter-number"><?php echo number_format($weekHours, 1); ?></div>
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

    <!-- Asignar Proyecto (si hay sesión activa) -->
    <?php if ($activeRecord): ?>
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="glass-card p-4 animate-fadeInUp">
                <h4 class="mb-4"><i class="fas fa-exchange-alt me-2"></i> Cambiar / Asignar Proyecto</h4>
                <form action="../controllers/time.php?action=assign-project" method="POST" class="row align-items-end">
                    <div class="col-md-8">
                        <label class="form-label">Seleccionar proyecto actual:</label>
                        <select name="project_id" id="assign_project_id" class="form-control form-control-lg" required>
                            <option value="">-- Seleccionar proyecto --</option>
                            <?php foreach ($projects as $project): ?>
                                <option value="<?php echo $project['id']; ?>" 
                                        <?php echo ($activeRecord['project_id'] == $project['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($project['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary btn-lg w-100 btn-glow">
                            <i class="fas fa-check me-2"></i> Asignar Proyecto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Últimos Registros -->
    <div class="glass-card p-4 animate-fadeInUp">
        <h4 class="mb-4"><i class="fas fa-history me-2"></i> Últimos Registros</h4>
        <div class="table-responsive">
            <table class="table table-dark table-hover">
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
                    $recentRecords = $timeRecordModel->getUserRecords($userId);
                    $recentRecords = array_slice($recentRecords, 0, 10);
                    foreach ($recentRecords as $record):
                    ?>
                    <tr>
                        <td><?php echo date('d/m/Y', strtotime($record['entry_time'])); ?></td>
                        <td><?php echo date('H:i', strtotime($record['entry_time'])); ?></td>
                        <td><?php echo $record['exit_time'] ? date('H:i', strtotime($record['exit_time'])) : '<span class="badge bg-warning">Activo</span>'; ?></td>
                        <td><?php echo number_format($record['hours'], 2); ?>h</td>
                        <td><?php echo $record['project_name'] ? htmlspecialchars($record['project_name']) : '<span class="text-muted">Sin proyecto</span>'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
// Reloj en tiempo real
function updateTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('es-ES', { hour12: false });
    document.getElementById('currentTime').textContent = timeString;
    
    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    document.getElementById('currentDate').textContent = now.toLocaleDateString('es-ES', options);
}
setInterval(updateTime, 1000);
updateTime();

// Cronómetro de jornada activa - AUTOMÁTICO
<?php if ($activeRecord): ?>
const entryTime = new Date('<?php echo $activeRecord['entry_time']; ?>').getTime();
let timerInterval = null;
let isPaused = false;
let totalPausedSeconds = 0;
let pauseStartTime = null;

function updateElapsedTime() {
    const now = new Date().getTime();
    const diff = now - entryTime - (totalPausedSeconds * 1000);
    
    const hours = Math.floor(diff / 3600000);
    const minutes = Math.floor((diff % 3600000) / 60000);
    const seconds = Math.floor((diff % 60000) / 1000);
    
    document.getElementById('elapsedTime').textContent = 
        String(hours).padStart(2, '0') + ':' + 
        String(minutes).padStart(2, '0') + ':' + 
        String(seconds).padStart(2, '0');
}

// Funciones Pausa / Reanudar
function pauseSession() {
    if (isPaused || timerInterval === null) return;
    
    clearInterval(timerInterval);
    timerInterval = null;
    isPaused = true;
    pauseStartTime = Date.now();
    
    // Actualizar UI
    const pauseBtn = document.querySelector('form[action="../controllers/time.php?action=pause"] button');
    if (pauseBtn) {
        pauseBtn.innerHTML = '<i class="fas fa-play me-2"></i> REANUDAR';
        pauseBtn.classList.remove('btn-warning');
        pauseBtn.classList.add('btn-success');
        pauseBtn.form.action = '../controllers/time.php?action=resume';
    }
}

function resumeSession() {
    if (!isPaused) return;
    
    isPaused = false;
    if (pauseStartTime) {
        totalPausedSeconds += Math.floor((Date.now() - pauseStartTime) / 1000);
        pauseStartTime = null;
    }
    
    timerInterval = setInterval(updateElapsedTime, 1000);
    
    // Actualizar UI
    const pauseBtn = document.querySelector('form[action="../controllers/time.php?action=resume"] button');
    if (pauseBtn) {
        pauseBtn.innerHTML = '<i class="fas fa-pause me-2"></i> PAUSAR JORNADA';
        pauseBtn.classList.remove('btn-success');
        pauseBtn.classList.add('btn-warning');
        pauseBtn.form.action = '../controllers/time.php?action=pause';
    }
}

// INICIA INMEDIATAMENTE AL CARGAR LA PAGINA
timerInterval = setInterval(updateElapsedTime, 1000);
updateElapsedTime();
<?php endif; ?>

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
