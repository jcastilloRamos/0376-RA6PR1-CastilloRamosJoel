<?php
session_start();

/**
 * YONE Time Tracker - Punto de entrada principal
 * ALUMNO: Joel Castillo Ramos
 * 
 * Redirige al dashboard si está autenticado, sino al login
 */

// Verificar si el usuario está autenticado
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    // Redirigir al dashboard
    header("Location: /0376-RA6PR1-CastilloRamosJoel/views/dashboard.php");
    exit();
}

// Mostrar página de bienvenida con enlaces a login/registro
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE Time Tracker - Bienvenido</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/yone-style.css">
    <style>
        .welcome-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .welcome-card {
            max-width: 500px;
            text-align: center;
        }
        .welcome-logo {
            font-size: 4em;
            font-weight: bold;
            color: #ff3333;
            margin-bottom: 10px;
        }
        .welcome-subtitle {
            color: #666;
            font-size: 1.2em;
            margin-bottom: 30px;
        }
        .btn-group-custom {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="welcome-container">
        <div class="card welcome-card">
            <div class="card-body">
                <div class="welcome-logo">YONE</div>
                <p class="welcome-subtitle">Time Tracker - Sistema de Control de Horas</p>
                
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-green">
                        <?php 
                        echo htmlspecialchars($_SESSION['success_message']);
                        unset($_SESSION['success_message']);
                        ?>
                    </div>
                <?php endif; ?>
                
                <div class="btn-group-custom">
                    <a href="/0376-RA6PR1-CastilloRamosJoel/controllers/auth.php?action=login" class="btn btn-primary btn-lg">
                        Iniciar Sesión
                    </a>
                    <a href="/0376-RA6PR1-CastilloRamosJoel/controllers/auth.php?action=register" class="btn btn-secondary btn-lg">
                        Registrarse
                    </a>
                </div>
                
                <div class="mt-4">
                    <p class="text-muted">
                        <small>
                            Demo: admin / password<br>
                            Proyecto Académico - Joel Castillo Ramos
                        </small>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <p class="mb-0">&copy; 2024 YONE Time Tracker. Todos los derechos reservados.</p>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>