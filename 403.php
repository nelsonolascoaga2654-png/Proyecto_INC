<?php
require_once 'bootstrap.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso No Autorizado</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root { 
            --menu-color: rgba(247, 12, 25, 0.78);
            --menu-color-solid: rgba(247, 12, 25, 1);
            --crema-nacar: #FFFEF7;
            --blanco-puro: #FFFFFF;
        }
        body {
            background: var(--crema-nacar);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .error-container {
            background: var(--blanco-puro);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            padding: 60px;
            text-align: center;
            max-width: 600px;
            width: 100%;
            border: 1px solid rgba(234, 226, 183, 0.3);
        }
        .error-icon {
            color: var(--menu-color-solid);
            font-size: 5rem;
            margin-bottom: 30px;
        }
        .btn-primary {
            background: var(--menu-color-solid);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(247, 12, 25, 0.3);
            background: rgba(220, 10, 20, 1);
        }
        .btn-secondary {
            background: #6c757d;
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
        }
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(108, 117, 125, 0.3);
            background: #5a6268;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <i class="fas fa-exclamation-triangle error-icon"></i>
        <h1 class="mb-4">403 - Acceso No Autorizado</h1>
        <p class="lead">No tienes permisos para acceder a esta página.</p>
        <div class="mt-4">
            <a href="index.php" class="btn btn-primary me-2">
                <i class="fas fa-home me-2"></i>Ir al Inicio
            </a>
            <?php if (is_logged_in()): ?>
                <a href="logout.php" class="btn btn-secondary">
                    <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                </a>
            <?php else: ?>
                <a href="login.php" class="btn btn-secondary">
                    <i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>