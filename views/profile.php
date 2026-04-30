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

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE | Mi Perfil</title>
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
                <a href="myprojects.php" class="nav-link"><i class="fas fa-folder"></i> Mis Proyectos</a>
                <a href="myreports.php" class="nav-link"><i class="fas fa-chart-bar"></i> Mis Reportes</a>
                <a href="incidents.php" class="nav-link"><i class="fas fa-exclamation-triangle"></i> Incidencias</a>
                <a href="profile.php" class="nav-link active"><i class="fas fa-user"></i> Mi Perfil</a>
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
                <h1 class="display-4 mb-2 glow-primary"><i class="fas fa-user me-3"></i>Mi Perfil</h1>
                <p class="text-secondary fs-5">Configuración de datos personales y cuenta.</p>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="glass-card p-4 animate-fadeInUp">
                <h4 class="mb-4"><i class="fas fa-user-edit me-2"></i> Datos Personales</h4>
                
                <form action="../controllers/auth.php?action=update-profile" method="POST">
                    <div class="form-group mb-3">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($currentUser['first_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Apellidos</label>
                        <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($currentUser['last_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Teléfono</label>
                        <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>">
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Contacto de Emergencia</label>
                        <input type="text" name="emergency_contact" class="form-control" value="<?php echo htmlspecialchars($currentUser['emergency_contact'] ?? ''); ?>">
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Dirección</label>
                        <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($currentUser['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Notas / Bio</label>
                        <textarea name="bio" class="form-control" rows="2"><?php echo htmlspecialchars($currentUser['bio'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-glow w-100">
                        <i class="fas fa-save me-2"></i> Guardar Cambios
                    </button>
                </form>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="glass-card p-4 animate-fadeInUp" style="animation-delay: 0.2s;">
                <h4 class="mb-4"><i class="fas fa-key me-2"></i> Cambiar Contraseña</h4>
                
                <form action="../controllers/auth.php?action=change-password" method="POST">
                    <div class="form-group mb-3">
                        <label class="form-label">Contraseña Actual</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Nueva Contraseña</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Confirmar Nueva Contraseña</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn btn-warning btn-glow w-100">
                        <i class="fas fa-key me-2"></i> Cambiar Contraseña
                    </button>
                </form>
                
                <hr class="my-4">
                
                <div class="p-3 rounded" style="background: rgba(255,255,255,0.05);">
                    <h5 class="mb-3"><i class="fas fa-info-circle me-2 text-info"></i> Información de la cuenta</h5>
                    <div class="mb-2">
                        <span class="text-muted">Nombre de usuario:</span>
                        <span class="fw-bold ms-2"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted">Rol:</span>
                        <span class="badge badge-info ms-2"><?php echo ucfirst($role); ?></span>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted">Registrado desde:</span>
                        <span class="fw-bold ms-2"><?php echo date('d/m/Y', strtotime($currentUser['created_at'])); ?></span>
                    </div>
                </div>
            </div>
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
</script>

</body>
</html>