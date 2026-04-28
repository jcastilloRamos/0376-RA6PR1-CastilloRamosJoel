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
$currentView = isset($_GET['view']) ? $_GET['view'] : 'users';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE - Panel de Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/yone-style.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-brand">YONE Time Tracker - Admin</div>
        <ul class="navbar-nav">
            <li><a href="../dashboard.php">Dashboard</a></li>
            <li><a href="crud.php" class="active">Admin</a></li>
            <li><a href="alerts.php">Alertas</a></li>
        </ul>
        <div class="user-info">
            <span class="user-badge badge badge-admin">Admin</span>
            <span><?php echo $username; ?></span>
            <a href="../../logout.php" class="btn btn-sm btn-secondary">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-green">
                <?php 
                echo htmlspecialchars($_SESSION['success_message']);
                unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-red">
                <?php 
                echo htmlspecialchars($_SESSION['error_message']);
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <!-- Pestañas de navegación -->
        <ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $currentView === 'users' ? 'active' : ''; ?>" 
                        onclick="window.location.href='crud.php?view=users'" 
                        type="button">
                    Usuarios
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo $currentView === 'projects' ? 'active' : ''; ?>" 
                        onclick="window.location.href='crud.php?view=projects'" 
                        type="button">
                    Proyectos
                </button>
            </li>
        </ul>

        <!-- Panel de Usuarios -->
        <?php if ($currentView === 'users'): ?>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="card-title mb-0">Gestión de Usuarios</h2>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        + Nuevo Usuario
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Usuario</th>
                                    <th>Rol</th>
                                    <th>Fecha de Registro</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($users)): ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo htmlspecialchars($user['role']); ?>">
                                                    <?php echo ucfirst(htmlspecialchars($user['role'])); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-secondary" 
                                                        onclick="editUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>', '<?php echo htmlspecialchars($user['role']); ?>')">
                                                    Editar
                                                </button>
                                                <button class="btn btn-sm btn-danger" 
                                                        onclick="confirmDelete('user', <?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')"
                                                        <?php echo ($user['id'] == $_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                                    Eliminar
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">No hay usuarios registrados</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Modal para agregar/editar usuario -->
            <div class="modal fade" id="addUserModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content" style="background: #1a1a1a; border: 1px solid #ff3333;">
                        <div class="modal-header" style="border-bottom: 1px solid #333;">
                            <h5 class="modal-title" id="userModalTitle">Nuevo Usuario</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="../../controllers/admin.php?action=user-save" method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="user_id" id="editUserId">
                                <div class="form-group mb-3">
                                    <label for="username">Nombre de Usuario</label>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label for="password">Contraseña</label>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Dejar vacío para no cambiar">
                                </div>
                                <div class="form-group mb-3">
                                    <label for="role">Rol</label>
                                    <select class="form-control" id="role" name="role">
                                        <option value="empleado">Empleado</option>
                                        <option value="admin">Administrador</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer" style="border-top: 1px solid #333;">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-primary">Guardar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Panel de Proyectos -->
        <?php if ($currentView === 'projects'): ?>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="card-title mb-0">Gestión de Proyectos</h2>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                        + Nuevo Proyecto
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Horas Esperadas</th>
                                    <th>Horas Registradas</th>
                                    <th>Fecha de Creación</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($projects)): ?>
                                    <?php foreach ($projects as $project): ?>
                                        <?php
                                        $hoursSpent = $projectModel->getTotalHours($project['id']);
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($project['id']); ?></td>
                                            <td><?php echo htmlspecialchars($project['name']); ?></td>
                                            <td><?php echo htmlspecialchars($project['expected_hours']); ?>h</td>
                                            <td class="<?php echo $hoursSpent > $project['expected_hours'] ? 'text-danger' : ''; ?>">
                                                <strong><?php echo number_format($hoursSpent, 2); ?>h</strong>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($project['created_at'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-secondary" 
                                                        onclick="editProject(<?php echo $project['id']; ?>, '<?php echo htmlspecialchars($project['name']); ?>', <?php echo $project['expected_hours']; ?>)">
                                                    Editar
                                                </button>
                                                <button class="btn btn-sm btn-danger" 
                                                        onclick="confirmDelete('project', <?php echo $project['id']; ?>, '<?php echo htmlspecialchars($project['name']); ?>')">
                                                    Eliminar
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">No hay proyectos registrados</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Modal para agregar/editar proyecto -->
            <div class="modal fade" id="addProjectModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content" style="background: #1a1a1a; border: 1px solid #ff3333;">
                        <div class="modal-header" style="border-bottom: 1px solid #333;">
                            <h5 class="modal-title" id="projectModalTitle">Nuevo Proyecto</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="../../controllers/admin.php?action=project-save" method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="project_id" id="editProjectId">
                                <div class="form-group mb-3">
                                    <label for="projectName">Nombre del Proyecto</label>
                                    <input type="text" class="form-control" id="projectName" name="name" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label for="expectedHours">Horas Esperadas</label>
                                    <input type="number" class="form-control" id="expectedHours" name="expected_hours" value="40" min="1" required>
                                </div>
                            </div>
                            <div class="modal-footer" style="border-top: 1px solid #333;">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn btn-primary">Guardar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Modal de confirmación de eliminación -->
        <div class="modal fade" id="deleteModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content" style="background: #1a1a1a; border: 1px solid #ff3333;">
                    <div class="modal-header" style="border-bottom: 1px solid #333;">
                        <h5 class="modal-title text-danger">Confirmar Eliminación</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <form id="deleteForm" action="" method="POST">
                        <div class="modal-body">
                            <p>¿Está seguro de que desea eliminar <strong id="deleteItemName"></strong>?</p>
                            <p class="text-muted">Esta acción no se puede deshacer.</p>
                        </div>
                        <div class="modal-footer" style="border-top: 1px solid #333;">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Eliminar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="mt-3">
            <a href="../dashboard.php" class="btn btn-secondary">Volver al Dashboard</a>
            <a href="alerts.php" class="btn btn-secondary">Ver Alertas</a>
        </div>
    </div>

    <footer class="footer">
        <p class="mb-0">&copy; 2024 YONE Time Tracker. Todos los derechos reservados.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para editar usuario
        function editUser(id, username, role) {
            document.getElementById('editUserId').value = id;
            document.getElementById('username').value = username;
            document.getElementById('role').value = role;
            document.getElementById('userModalTitle').textContent = 'Editar Usuario';
            new bootstrap.Modal(document.getElementById('addUserModal')).show();
        }

        // Función para editar proyecto
        function editProject(id, name, expectedHours) {
            document.getElementById('editProjectId').value = id;
            document.getElementById('projectName').value = name;
            document.getElementById('expectedHours').value = expectedHours;
            document.getElementById('projectModalTitle').textContent = 'Editar Proyecto';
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
    </script>
</body>
</html>