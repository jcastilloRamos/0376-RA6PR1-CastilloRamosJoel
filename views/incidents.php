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
$userId = $_SESSION['user_id'];

// Obtener incidencias del usuario
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT * FROM incidents WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$incidents = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE | Incidencias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght{300,400,500,600,700,800}&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/yone-nike.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        .incident-card {
            border-left: 4px solid;
            transition: all var(--transition-normal);
        }
        
        .incident-card.pending { border-left-color: var(--warning); }
        .incident-card.review { border-left-color: var(--info); }
        .incident-card.resolved { border-left-color: var(--success); }
        .incident-card.rejected { border-left-color: var(--danger); }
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
                <a href="myreports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Mis Reportes</a>
                <a href="incidents.php" class="nav-link active"><i class="fas fa-exclamation-triangle"></i> Incidencias</a>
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
                <h1 class="display-4 mb-2 glow-primary"><i class="fas fa-exclamation-triangle me-3"></i>Incidencias</h1>
                <p class="text-secondary fs-5">Historial y gestión de incidencias reportadas.</p>
            </div>
            <div class="col-md-4 text-end">
                <button class="btn btn-primary btn-lg px-4 btn-glow" data-bs-toggle="modal" data-bs-target="#newIncidentModal">
                    <i class="fas fa-plus me-2"></i> Nueva Incidencia
                </button>
            </div>
        </div>
    </div>

    <!-- Lista de incidencias -->
    <div class="row g-4">
        <?php if (!empty($incidents)): ?>
            <?php foreach ($incidents as $incident): ?>
            <div class="col-md-6">
                <div class="glass-card p-4 incident-card <?php echo $incident['status']; ?> animate-fadeInUp">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="mb-1"><?php echo ucwords(str_replace('_', ' ', $incident['type'])); ?></h5>
                            <small class="text-muted">
                                <i class="fas fa-calendar me-1"></i> 
                                <?php echo date('d/m/Y H:i', strtotime($incident['created_at'])); ?>
                            </small>
                        </div>
                        <span class="badge bg-<?php 
                            echo $incident['status'] === 'pending' ? 'warning' : 
                                 ($incident['status'] === 'review' ? 'info' : 
                                 ($incident['status'] === 'resolved' ? 'success' : 'danger')); 
                        ?>">
                            <?php echo ucfirst($incident['status']); ?>
                        </span>
                    </div>
                    
                    <p class="mb-2"><?php echo htmlspecialchars($incident['description']); ?></p>
                    
                    <?php if (!empty($incident['admin_note'])): ?>
                    <div class="p-3 rounded" style="background: rgba(255,255,255,0.05);">
                        <small class="text-info"><i class="fas fa-reply me-1"></i> Respuesta administración:</small>
                        <p class="mb-0 mt-1"><?php echo htmlspecialchars($incident['admin_note']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
        <div class="col-12 text-center py-5 text-muted">
            <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
            <p class="mb-0">No tienes incidencias reportadas</p>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- Modal nueva incidencia -->
<div class="modal fade" id="newIncidentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i> Nueva Incidencia</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="../controllers/submit_incident.php" method="POST" enctype="multipart/form-data" id="incidentForm">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Tipo de incidencia</label>
                        <select name="type" class="form-control" required>
                            <option value="late_arrival">Llegada tardía</option>
                            <option value="missing_punch">Falta de registro</option>
                            <option value="schedule_correction">Corrección horario</option>
                            <option value="other">Otro</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Fecha afectada</label>
                        <input type="date" name="affected_date" class="form-control" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea name="description" class="form-control" rows="3" required placeholder="Explica el motivo de la incidencia..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-glow">
                        <i class="fas fa-save me-2"></i> Enviar Incidencia
                    </button>
                </div>
            </form>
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

    // Manejar envío del formulario de incidencias
    document.getElementById('incidentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        fetch('../controllers/submit_incident.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('newIncidentModal')).hide();
                location.reload();
            } else {
                alert(data.error || 'Error al enviar la incidencia');
            }
        })
        .catch(err => {
            alert('Error de conexión');
        });
    });
</script>

</body>
</html>