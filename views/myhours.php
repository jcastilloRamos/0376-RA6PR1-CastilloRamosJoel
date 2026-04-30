<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/TimeRecord.php';

$userModel = new User();
$timeRecordModel = new TimeRecord();

// Verificar autenticación
if (!$userModel->isLoggedIn()) {
    header("Location: ../controllers/auth.php?action=login");
    exit();
}

$currentUser = $userModel->getCurrentUser();
$username = htmlspecialchars($currentUser['username']);
$role = htmlspecialchars($currentUser['role']);
$userId = $_SESSION['user_id'];

// Obtener registros del usuario
$userRecords = $timeRecordModel->getUserRecords($userId);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE | Mis Horas</title>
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
                <a href="myhours.php" class="nav-link active"><i class="fas fa-clock"></i> Mis Horas</a>
                <a href="myprojects.php" class="nav-link"><i class="fas fa-folder"></i> Mis Proyectos</a>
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
                <h1 class="display-4 mb-2 glow-primary"><i class="fas fa-clock me-3"></i>Mis Horas</h1>
                <p class="text-secondary fs-5">Historial completo de tus registros de jornada.</p>
            </div>
        </div>
    </div>

    <div class="glass-card p-4 animate-fadeInUp">
        <h4 class="mb-4"><i class="fas fa-history me-2"></i> Historial de Registros</h4>
        
        <div class="table-responsive">
            <table class="table table-dark table-hover">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Entrada</th>
                        <th>Salida</th>
                        <th>Descansos</th>
                        <th>Horas Netas</th>
                        <th>Proyecto</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($userRecords)): ?>
                        <?php foreach ($userRecords as $record): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($record['entry_time'])); ?></td>
                            <td><?php echo date('H:i', strtotime($record['entry_time'])); ?></td>
                            <td><?php echo $record['exit_time'] ? date('H:i', strtotime($record['exit_time'])) : '<span class="badge bg-warning">Activo</span>'; ?></td>
                            <td>0 min</td>
                            <td class="fw-bold"><?php echo number_format($record['hours'], 2); ?>h</td>
                            <td><?php echo $record['project_name'] ?? 'Sin proyecto'; ?></td>
                            <td>
                                <span class="badge bg-success">Validado</span>
                            </td>
                            <td>
                                 <button class="btn btn-sm btn-outline btn-glow" onclick="reportIncorrectRecord(<?php echo $record['id']; ?>)">
                                     <i class="fas fa-flag"></i> Marcar incorrecto
                                 </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                            <p class="mb-0">No tienes registros aún</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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

    // Marcar registro como incorrecto
    function reportIncorrectRecord(recordId) {
        const reason = prompt('Por favor, indica el motivo por el que consideras que este registro es incorrecto:');
        
        if (reason && reason.trim().length > 5) {
            fetch('../controllers/submit_incident.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `type=schedule_correction&affected_date=<?php echo date('Y-m-d'); ?>&description=Registro incorrecto ID ${recordId}: ${encodeURIComponent(reason)}`
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('✅ Incidencia reportada correctamente. El administrador revisará tu solicitud.');
                } else {
                    alert('❌ Error: ' + data.error);
                }
            })
            .catch(err => {
                alert('❌ Error de conexión');
            });
        }
    }
</script>

</body>
</html>