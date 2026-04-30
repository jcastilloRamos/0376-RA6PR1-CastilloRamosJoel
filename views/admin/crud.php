<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Project.php';

$userModel = new User();
$projectModel = new Project();

// Verificar autenticación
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

// Obtener datos
$users = $userModel->getAllUsers();
$projects = $projectModel->getAll();

// Acción actual (para mostrar la vista correcta)
$currentView = isset($_GET['view']) ? $_GET['view'] : 'employees';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE | Panel de Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/yone-nike.css">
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
        
        .nav-tabs .nav-link {
            border: none;
            padding: 12px 24px;
            color: var(--text-secondary);
            background: transparent;
            border-radius: 8px 8px 0 0;
        }
        
        .nav-tabs .nav-link.active {
            background: var(--card-bg);
            color: var(--text-primary);
            border-bottom: 2px solid var(--primary);
        }
        
        .nav-tabs {
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .modal-content {
            background: var(--card-bg) !important;
            border: 2px solid transparent !important;
            background: linear-gradient(var(--card-bg), var(--card-bg)) padding-box,
                        linear-gradient(135deg, #ff1744, #2979ff) border-box !important;
        }
        
        .modal-header {
            border-bottom: 1px solid rgba(255,255,255,0.1) !important;
        }
        
        .modal-footer {
            border-top: 1px solid rgba(255,255,255,0.1) !important;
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
                <a href="validations.php" class="nav-link"><i class="fas fa-check-double"></i> Validaciones</a>
                <a href="alerts.php" class="nav-link"><i class="fas fa-bell"></i> Alertas</a>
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
                <h1 class="display-4 mb-2 glow-primary"><i class="fas fa-cog me-3"></i>Panel de Administración</h1>
                <p class="text-secondary fs-5">Gestión completa de usuarios y proyectos del sistema.</p>
            </div>
            <div class="col-md-4 text-end">
                <div class="badge badge-lg bg-danger fs-6 px-4 py-2">
                    <i class="fas fa-shield-alt me-2"></i> Modo Administrador
                </div>
            </div>
        </div>
    </div>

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

    <!-- Pestañas de navegación -->
    <ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo $currentView === 'employees' ? 'active' : ''; ?>" 
                    onclick="window.location.href='crud.php?view=employees'" 
                    type="button">
                <i class="fas fa-users me-2"></i> Empleados
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?php echo $currentView === 'projects' ? 'active' : ''; ?>" 
                    onclick="window.location.href='crud.php?view=projects'" 
                    type="button">
                <i class="fas fa-folder me-2"></i> Proyectos
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link" href="alerts.php">
                <i class="fas fa-bell me-2"></i> Alertas
            </a>
        </li>
    </ul>

    <!-- Panel de Empleados -->
    <?php if ($currentView === 'employees'): ?>
        <div class="glass-card p-4 animate-fadeInUp">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><i class="fas fa-users me-2"></i> Gestión de Empleados</h4>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline btn-lg px-4" onclick="exportEmployeesCSV()">
                        <i class="fas fa-download me-2"></i> Exportar CSV
                    </button>
                    <button class="btn btn-primary btn-lg px-4 btn-glow" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="fas fa-plus me-2"></i> Nuevo Empleado
                    </button>
                </div>
            </div>
            
            <!-- Barra de búsqueda y filtros -->
            <div class="row mb-4 g-3">
                <div class="col-md-4">
                    <input type="text" class="form-control" placeholder="Buscar empleado por nombre...">
                </div>
                <div class="col-md-2">
                    <select class="form-control">
                        <option value="">Todos los departamentos</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-control">
                        <option value="">Todos los estados</option>
                        <option value="active">Activo</option>
                        <option value="on_break">En descanso</option>
                        <option value="off">Desconectado</option>
                        <option value="on_leave">De baja</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-control">
                        <option value="">Todos los niveles</option>
                        <option value="0">0% - Ok</option>
                        <option value="15">1-15% - Advertencia</option>
                        <option value="100">>15% - Crítico</option>
                    </select>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>Empleado</th>
                            <th>Departamento</th>
                            <th>Puesto</th>
                            <th class="text-center">Horas Mes / Esperado</th>
                            <th class="text-center">% Incumplimiento</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Incidencias</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($users)): ?>
                            <?php foreach ($users as $user): ?>
                            <?php
                                // Datos simulados para demostración
                                $monthHours = rand(100, 176);
                                $expectedHours = 160;
                                $compliancePercent = $monthHours < $expectedHours ? round((($expectedHours - $monthHours) / $expectedHours) * 100, 1) : 0;
                                
                                if ($compliancePercent == 0) {
                                    $complianceColor = 'success';
                                } elseif ($compliancePercent <= 15) {
                                    $complianceColor = 'warning';
                                } else {
                                    $complianceColor = 'danger';
                                }
                                
                                $statuses = ['active', 'on_break', 'off'];
                                $currentStatus = $statuses[array_rand($statuses)];
                                $statusLabels = [
                                    'active' => ['text' => 'Activo', 'color' => 'success'],
                                    'on_break' => ['text' => 'En descanso', 'color' => 'warning'],
                                    'off' => ['text' => 'Desconectado', 'color' => 'secondary'],
                                    'on_leave' => ['text' => 'De baja', 'color' => 'info']
                                ];
                                
                                $incidentsCount = rand(0, 5);
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="avatar-circle" style="background: <?php echo htmlspecialchars($user['avatar_color'] ?? '#ff1744'); ?>; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700;">
                                                <?php echo strtoupper(substr(htmlspecialchars($user['username']), 0, 2)); ?>
                                            </div>
                                            <div>
                                                <strong><?php echo htmlspecialchars($user['first_name'] ?? $user['username']); ?> <?php echo htmlspecialchars($user['last_name'] ?? ''); ?></strong>
                                                <br><small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['department'] ?? 'Sin asignar'); ?></td>
                                    <td><?php echo htmlspecialchars($user['position'] ?? 'Sin asignar'); ?></td>
                                    <td class="text-center"><?php echo $monthHours; ?> / <?php echo $expectedHours; ?>h</td>
                                    <td class="text-center">
                                        <span class="badge badge-<?php echo $complianceColor; ?>">
                                            <?php echo $compliancePercent; ?>%
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?php echo $statusLabels[$currentStatus]['color']; ?>">
                                            <?php echo $statusLabels[$currentStatus]['text']; ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($incidentsCount > 0): ?>
                                        <span class="badge bg-danger"><?php echo $incidentsCount; ?></span>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline btn-glow me-1" onclick="showEmployeeDetail(<?php echo $user['id']; ?>)">
                                            <i class="fas fa-eye"></i> Ver detalle
                                        </button>
                                        <button class="btn btn-sm btn-outline btn-glow me-1" 
                                                onclick="editUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>', '<?php echo htmlspecialchars($user['role']); ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                                    <p class="mb-0">No hay empleados registrados</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal para agregar/editar usuario -->
        <div class="modal fade" id="addUserModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="userModalTitle"><i class="fas fa-user-plus me-2"></i> Nuevo Usuario</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="../../controllers/admin.php?action=user-save" method="POST">
                        <div class="modal-body">
                            <input type="hidden" name="user_id" id="editUserId">
                            <div class="form-group mb-3">
                                <label for="username" class="form-label">Nombre de Usuario</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="form-group mb-3">
                                <label for="password" class="form-label">Contraseña</label>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Dejar vacío para no cambiar">
                            </div>
                            <div class="form-group mb-3">
                                <label for="role" class="form-label">Rol</label>
                                <select class="form-control" id="role" name="role">
                                    <option value="empleado">Empleado</option>
                                    <option value="admin">Administrador</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary btn-glow">
                                <i class="fas fa-save me-2"></i> Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Panel de Proyectos -->
    <?php if ($currentView === 'projects'): ?>
        <div class="glass-card p-4 animate-fadeInUp">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><i class="fas fa-folder me-2"></i> Gestión de Proyectos</h4>
                <button class="btn btn-primary btn-lg px-4 btn-glow" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                    <i class="fas fa-plus me-2"></i> Nuevo Proyecto
                </button>
            </div>
            
            <div class="row g-4">
                <?php if (!empty($projects)): ?>
                    <?php foreach ($projects as $project): ?>
                        <?php
                        $hoursSpent = $projectModel->getTotalHours($project['id']);
                        $progress = $project['expected_hours'] > 0 ? min(($hoursSpent / $project['expected_hours']) * 100, 100) : 0;
                        $progress = round($progress, 1);
                        
                        // Alertas por presupuesto
                        $cardClass = '';
                        $progressColor = 'primary';
                        if ($progress >= 100) {
                            $cardClass = 'border-danger';
                            $progressColor = 'danger';
                        } elseif ($progress >= 90) {
                            $cardClass = 'border-warning';
                            $progressColor = 'warning';
                        }
                        
                        // Simular miembros del equipo
                        $teamMembers = rand(1, 6);
                        ?>
                        <div class="col-md-6">
                            <div class="glass-card p-4 <?php echo $cardClass; ?>" style="border-width: 2px;">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="mb-1"><?php echo htmlspecialchars($project['name']); ?></h5>
                                        <small class="text-muted">Creado: <?php echo date('d/m/Y', strtotime($project['created_at'])); ?></small>
                                    </div>
                                    <span class="badge bg-<?php echo $progressColor; ?>">
                                        <?php echo $progress; ?>%
                                    </span>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1 small">
                                        <span>Horas consumidas</span>
                                        <span class="fw-bold"><?php echo number_format($hoursSpent, 1); ?> / <?php echo htmlspecialchars($project['expected_hours']); ?>h</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-<?php echo $progressColor; ?>" style="width: <?php echo $progress; ?>%;"></div>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex">
                                        <?php for($i=0; $i < min($teamMembers, 4); $i++): ?>
                                        <div class="avatar-small" style="background: hsl(<?php echo rand(0, 360); ?>, 70%, 50%); width: 28px; height: 28px; border-radius: 50%; border: 2px solid var(--card-bg); margin-left: <?php echo $i > 0 ? '-8px' : '0'; ?>; display: inline-flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700;">
                                            <?php echo chr(65 + $i); ?>
                                        </div>
                                        <?php endfor; ?>
                                        <?php if($teamMembers > 4): ?>
                                        <div class="avatar-small" style="background: var(--dark-600); width: 28px; height: 28px; border-radius: 50%; border: 2px solid var(--card-bg); margin-left: -8px; display: inline-flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700;">
                                            +<?php echo $teamMembers -4; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-outline btn-glow" onclick="showProjectDetail(<?php echo $project['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline btn-glow" 
                                                onclick="editProject(<?php echo $project['id']; ?>, '<?php echo htmlspecialchars($project['name']); ?>', <?php echo $project['expected_hours']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center text-muted py-5">
                        <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                        <p class="mb-0">No hay proyectos registrados</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Modal para agregar/editar proyecto -->
        <div class="modal fade" id="addProjectModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="projectModalTitle"><i class="fas fa-folder-plus me-2"></i> Nuevo Proyecto</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="../../controllers/admin.php?action=project-save" method="POST">
                        <div class="modal-body">
                            <input type="hidden" name="project_id" id="editProjectId">
                            <div class="form-group mb-3">
                                <label for="projectName" class="form-label">Nombre del Proyecto</label>
                                <input type="text" class="form-control" id="projectName" name="name" required>
                            </div>
                            <div class="form-group mb-3">
                                <label for="expectedHours" class="form-label">Horas Esperadas</label>
                                <input type="number" class="form-control" id="expectedHours" name="expected_hours" value="40" min="1" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary btn-glow">
                                <i class="fas fa-save me-2"></i> Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Modal de confirmación de eliminación -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-danger"><i class="fas fa-exclamation-triangle me-2"></i> Confirmar Eliminación</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="deleteForm" action="" method="POST">
                    <div class="modal-body">
                        <p>¿Está seguro de que desea eliminar <strong id="deleteItemName"></strong>?</p>
                        <p class="text-muted">Esta acción no se puede deshacer.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-2"></i> Eliminar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Función para ver detalle de empleado
function showEmployeeDetail(id) {
    fetch('../../controllers/get_employee_detail.php?id=' + id)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('✅ Endpoint funcionando correctamente | Empleado: ' + data.employee.username + ' | Horas mes: ' + data.month_hours + 'h | Proyectos: ' + data.projects.length + ' | Incidencias: ' + data.incidents.length);
            } else {
                alert('❌ Error: ' + data.error);
            }
        })
        .catch(err => {
            alert('❌ Error de conexión: ' + err.message);
        });
}

    // Función para editar usuario
    function editUser(id, username, role) {
        document.getElementById('editUserId').value = id;
        document.getElementById('username').value = username;
        document.getElementById('role').value = role;
        document.getElementById('userModalTitle').innerHTML = '<i class="fas fa-user-edit me-2"></i> Editar Usuario';
        new bootstrap.Modal(document.getElementById('addUserModal')).show();
    }

    // Función para editar proyecto
    function editProject(id, name, expectedHours) {
        document.getElementById('editProjectId').value = id;
        document.getElementById('projectName').value = name;
        document.getElementById('expectedHours').value = expectedHours;
        document.getElementById('projectModalTitle').innerHTML = '<i class="fas fa-edit me-2"></i> Editar Proyecto';
        new bootstrap.Modal(document.getElementById('addProjectModal')).show();
    }

    // Función para confirmar eliminación
    function confirmDelete(type, id, name) {
        document.getElementById('deleteItemName').textContent = name;
        
        if (type === 'user') {
            document.getElementById('deleteForm').action = '../../controllers/admin.php?action=user-delete';
        } else if (type === 'project') {
            document.getElementById('deleteForm').action = '../../controllers/admin.php?action=project-delete';
        }
        
        // Agregar campo oculto con el ID
        let existingInput = document.getElementById('deleteId');
        if (!existingInput) {
            existingInput = document.createElement('input');
            existingInput.type = 'hidden';
            existingInput.id = 'deleteId';
            existingInput.name = type + '_id';
            document.getElementById('deleteForm').appendChild(existingInput);
        }
        existingInput.value = id;
        
        new bootstrap.Modal(document.getElementById('deleteModal')).show();
    }

    // Función para ver detalle de proyecto
    function showProjectDetail(id) {
        fetch('../../controllers/get_project_detail.php?id=' + id)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('✅ Endpoint funcionando correctamente | Proyecto: ' + data.project.name + ' | Horas: ' + data.hours_spent + '/' + data.project.expected_hours + 'h | Equipo: ' + data.team.length + ' miembros');
                } else {
                    alert('❌ Error: ' + data.error);
                }
            })
            .catch(err => {
                alert('❌ Error de conexión: ' + err.message);
            });
    }

    // Función exportar CSV empleados
    function exportEmployeesCSV() {
        window.open('../../controllers/admin.php?action=export-employees', '_blank');
    }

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