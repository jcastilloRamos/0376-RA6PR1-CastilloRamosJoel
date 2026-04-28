<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YONE - Registro</title>
    <!-- Bootstrap CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- YONE Custom CSS -->
    <link rel="stylesheet" href="../assets/css/yone-style.css">
</head>
<body>
    <div class="auth-container">
        <div class="container-sm">
            <div class="auth-logo">
                <h1>YONE</h1>
                <p>Time Tracker</p>
            </div>
            
            <div class="card">
                <div class="card-header text-center">
                    <h2 class="card-title">Crear Cuenta</h2>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-red">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-red">
                            <ul class="mb-0">
                                <?php foreach ($errors as $err): ?>
                                    <li><?php echo htmlspecialchars($err); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="/0376-RA6PR1-CastilloRamosJoel/controllers/auth.php?action=register" method="POST">
                        <div class="form-group">
                            <label for="username">Nombre de Usuario</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="username" 
                                name="username" 
                                placeholder="Elija un nombre de usuario"
                                value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                required
                                autofocus
                                pattern="[a-zA-Z0-9_]+"
                                minlength="3"
                                maxlength="50"
                            >
                            <small class="text-muted">Solo letras, números y guiones bajos (3-50 caracteres)</small>
                        </div>

                        <div class="form-group">
                            <label for="password">Contraseña</label>
                            <input 
                                type="password" 
                                class="form-control" 
                                id="password" 
                                name="password" 
                                placeholder="Elija una contraseña"
                                required
                                minlength="6"
                            >
                            <small class="text-muted">Mínimo 6 caracteres</small>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirmar Contraseña</label>
                            <input 
                                type="password" 
                                class="form-control" 
                                id="confirm_password" 
                                name="confirm_password" 
                                placeholder="Confirme su contraseña"
                                required
                            >
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-block">
                                Registrarse
                            </button>
                        </div>
                    </form>
                </div>
                <div class="card-footer text-center" style="background: transparent; border-top: 1px solid #333; padding: 15px;">
                    <p class="mb-0">
                        ¿Ya tienes cuenta? 
                        <a href="/0376-RA6PR1-CastilloRamosJoel/controllers/auth.php?action=login">Inicia sesión aquí</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <p class="mb-0">&copy; 2024 YONE Time Tracker. Todos los derechos reservados.</p>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>