<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Project.php';

$userModel = new User();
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

// Obtener proyectos con horas del usuario
$allProjects = $projectModel->getAll();
$userProjects = [];

foreach ($allProjects as $project) {
    $hours = $projectModel->getUserHours($project['id'], $userId);
    if ($hours > 0 || true) { // Mostrar todos los proyectos activos
        $project['user_hours'] = $hours;
        $userProjects[] = $project;
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE | Mis Proyectos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght{300,400,500,600,700,800}&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/yone-nike.css">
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
                <a href="myprojects.php" class="nav-link active"><i class="fas fa-folder"></i> Mis Proyectos</a>
                <a href="myreports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Mis Reportes</a>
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
                <h1 class="display-4 mb-2 glow-primary"><i class="fas fa-folder me-3"></i>Mis Proyectos</h1>
                <p class="text-secondary fs-5">Proyectos asignados y horas trabajadas.</p>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <?php if (!empty($userProjects)): ?>
            <?php foreach ($userProjects as $project): ?>
            <?php
                $progress = $project['expected_hours'] > 0 ? min(($project['user_hours'] / $project['expected_hours']) * 100, 100) : 0;
                $progress = round($progress, 1);
                $progressColor = $progress >= 80 ? 'success' : ($progress >= 50 ? 'warning' : 'primary');
            ?>
            <div class="col-md-6">
                <div class="glass-card p-4 animate-fadeInUp">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($project['name']); ?></h5>
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i> 
                                Creado: <?php echo date('d/m/Y', strtotime($project['created_at'])); ?>
                            </small>
                        </div>
                        <span class="badge bg-<?php echo $progressColor; ?>">
                            <?php echo $progress; ?>%
                        </span>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1 small">
                            <span>Mis horas registradas</span>
                            <span class="fw-bold"><?php echo number_format($project['user_hours'], 1); ?> / <?php echo htmlspecialchars($project['expected_hours']); ?>h</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-<?php echo $progressColor; ?>" style="width: <?php echo $progress; ?>%;"></div>
                        </div>
                    </div>
                    
                    <div class="text-end">
                        <button class="btn btn-sm btn-outline btn-glow" onclick="showProjectDetail(<?php echo $project['id']; ?>)">
                            <i class="fas fa-eye me-1"></i> Ver detalle
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
        <div class="col-12 text-center py-5 text-muted">
            <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
            <p class="mb-0">No tienes proyectos asignados aún</p>
        </div>
        <?php endif; ?>
    </div>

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

    // Ver detalle de proyecto
    function showProjectDetail(projectId) {
        fetch('../controllers/get_project_detail.php?id=' + projectId)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(`✅ PROYECTO: ${data.project.name}\n⏱️ Horas totales: ${data.hours_spent}h / ${data.project.expected_hours}h\n👥 Miembros equipo: ${data.team.length}\n📝 Registros tuyos: ${data.my_records.length}\n📅 Progreso: ${data.progress}%`);
            } else {
                alert('❌ Error al cargar detalles');
            }
        })
        .catch(err => {
            alert('❌ Error de conexión');
        });
    }
</script>

</body>
</html>