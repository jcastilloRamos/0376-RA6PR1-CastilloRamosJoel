<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/TimeRecord.php';

$userModel = new User();
$timeRecordModel = new TimeRecord();

// Verificar autenticaciรณn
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

$currentTab = isset($_GET['tab']) ? $_GET['tab'] : 'clockin';

// Obtener registros pendientes de validaciรณn
$pendingRecords = $timeRecordModel->getPendingValidation();

// Obtener incidencias
$db = Database::getInstance()->getConnection();
$stmt = $db->query("
    SELECT i.*, u.username, u.first_name, u.last_name
    FROM incidents i
    JOIN users u ON i.user_id = u.id
    ORDER BY i.created_at DESC
");
$incidents = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE | Validaciones e Incidencias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght{300,400,500,600,700,800}&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/yone-nike.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        .nav-pills .nav-link {
            color: var(--text-secondary);
            border-radius: var(--radius-md);
            padding: 12px 20px;
        }
        
        .nav-pills .nav-link.active {
            background: var(--primary);
            color: white;
        }
        
        .incident-card {
            border-left: 4px solid;
            transition: all var(--transition-normal);
        }
        
        .incident-card.pending { border-left-color: var(--warning); }
        .incident-card.review { border-left-color: var(--info); }
        .incident-card.resolved { border-left-color: var(--success); }
        .incident-card.rejected { border-left-color: var(--danger); }
        
        .incident-card:hover {
            transform: translateX(5px);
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
                <a href="../dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
                <a href="../clock.php" class="nav-link"><i class="fas fa-stopwatch"></i> Control</a>
                <a href="../reports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reportes</a>
                <a href="crud.php" class="nav-link"><i class="fas fa-cog"></i> Admin</a>
                <a href="validations.php" class="nav-link active"><i class="fas fa-check-double"></i> Validaciones</a>
           </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="position-relative">
                <i class="fas fa-bell text-muted fs-5"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">3</span>
            </div>
            <span class="badge badge-primary"><i class="fas fa-user me-1"></i> <?php echo $username; ?></span>
            <a href="../../logout.php" class="btn btn-outline btn-sm">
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
                <h1 class="display-4 mb-2 glow-primary"><i class="fas fa-check-double me-3"></i>Validaciones e Incidencias</h1>
                <p class="text-secondary fs-5">Gestiรณn de registros de jornada e incidencias reportadas.</p>
            </div>
            <div class="col-md-4 text-end">
                <div class="badge badge-lg bg-info fs-6 px-4 py-2">
                    <i class="fas fa-hourglass-half me-2"></i> <?php echo count($pendingRecords); ?> pendientes
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs internas -->
    <ul class="nav nav-pills mb-4" id="validationTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo $currentTab === 'clockin' ? 'active' : ''; ?>" 
                    onclick="window.location.href='validations.php?tab=clockin'" 
                    type="button">
                <i class="fas fa-clock me-2"></i> Validaciรณn de Registros
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo $currentTab === 'incidents' ? 'active' : ''; ?>" 
                    onclick="window.location.href='validations.php?tab=incidents'" 
                    type="button">
                <i class="fas fa-exclamation-triangle me-2"></i> Gestiรณn de Incidencias
            </button>
        </li>
    </ul>

    <!-- Sub-secciรณn A: Validaciรณn de registros -->
    <?php if ($currentTab === 'clockin'): ?>
    <div class="glass-card p-4 animate-fadeInUp">
        <h4 class="mb-4"><i class="fas fa-clock me-2"></i> Registros pendientes de aprobaciรณn</h4>
        
        <?php if (!empty($pendingRecords)): ?>
        <div class="table-responsive">
            <table class="table table-dark table-hover">
                <thead>
                    <tr>
                        <th>Empleado</th>
                        <th>Fecha</th>
                        <th>Entrada</th>
                        <th>Salida</th>
                        <th>Horas Totales</th>
                        <th>Proyecto</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingRecords as $record): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($record['username']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($record['entry_time'])); ?></td>
                        <td><?php echo date('H:i', strtotime($record['entry_time'])); ?></td>
                        <td><?php echo $record['exit_time'] ? date('H:i', strtotime($record['exit_time'])) : '-'; ?></td>
                        <td><?php echo number_format($record['hours'], 2); ?>h</td>
                        <td><?php echo htmlspecialchars($record['project_name'] ?? 'Sin proyecto'); ?></td>
                         <td class="text-center">
                             <button class="btn btn-sm btn-success me-2" onclick="validateRecord(<?php echo $record['id']; ?>, 'approve')">
                                 <i class="fas fa-check"></i> Aprobar
                             </button>
                             <button class="btn btn-sm btn-danger" onclick="showRejectForm(<?php echo $record['id']; ?>)">
                                 <i class="fas fa-times"></i> Rechazar
                             </button>
                             <div id="reject-form-<?php echo $record['id']; ?>" style="display:none; margin-top: 10px;">
                                 <input type="text" class="form-control form-control-sm" id="reject-reason-<?php echo $record['id']; ?>" placeholder="Motivo del rechazo">
                                 <button class="btn btn-danger btn-sm mt-2" onclick="validateRecord(<?php echo $record['id']; ?>, 'reject')">Confirmar</button>
                             </div>
                         </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-5 text-muted">
            <i class="fas fa-check-circle fa-3x mb-3 text-success opacity-50"></i>
            <p class="mb-0">No hay registros pendientes de aprobaciรณn</p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Sub-secciรณn B: Gestiรณn de incidencias -->
    <?php if ($currentTab === 'incidents'): ?>
    <div class="row mb-3 g-3">
        <div class="col-md-4">
            <input type="text" class="form-control" placeholder="Buscar incidencia...">
        </div>
        <div class="col-md-2">
            <select class="form-control">
                <option value="">Todos los estados</option>
                <option value="pending">Pendiente</option>
                <option value="review">En revisiรณn</option>
                <option value="resolved">Resuelto</option>
                <option value="rejected">Rechazado</option>
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-control">
                <option value="">Todos los empleados</option>
            </select>
        </div>
    </div>

    <div class="row g-4">
        <?php if (!empty($incidents)): ?>
            <?php foreach ($incidents as $incident): ?>
            <div class="col-md-6">
                <div class="glass-card p-4 incident-card <?php echo $incident['status']; ?>">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="mb-1">
                                <?php echo htmlspecialchars($incident['first_name'] . ' ' . $incident['last_name']); ?>
                            </h5>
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
                    
                    <div class="mb-3">
                        <span class="badge badge-primary mb-2">
                            <?php echo ucwords(str_replace('_', ' ', $incident['type'])); ?>
                        </span>
                        <p class="mb-0"><?php echo htmlspecialchars($incident['description']); ?></p>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <button class="btn btn-sm btn-outline">
                            <i class="fas fa-eye"></i> Ver detalle
                        </button>
                        <button class="btn btn-sm btn-primary">
                            <i class="fas fa-reply"></i> Responder
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
        <div class="col-12 text-center py-5 text-muted">
            <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
            <p class="mb-0">No hay incidencias reportadas</p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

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

    // Funciones para validar registros
    function showRejectForm(id) {
        document.getElementById('reject-form-' + id).style.display = 'block';
    }

    function validateRecord(id, action) {
        const reason = action === 'reject' 
            ? document.getElementById('reject-reason-' + id)?.value 
            : '';
        
        if (action === 'reject' && !reason) {
            alert('El motivo de rechazo es obligatorio');
            return;
        }

        fetch('../../controllers/validate_clockin.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `id=${id}&action=${action}&reason=${encodeURIComponent(reason)}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.error || 'Error al validar');
            }
        });
    }
</script>

</body>
</html>