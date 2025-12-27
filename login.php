<?php
// Iniciar session solo si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si ya está logueado, redirigir
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Incluir config
include 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            
            // Redirigir según el rol
            header("Location: index.php");
            exit();
        } else {
            $error = "Usuario o contraseña incorrectos";
        }
    } catch(PDOException $e) {
        $error = "Error en el sistema: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SoftGym - Iniciar Sesión</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    /* Estilos generales */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    body {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 20px;
        position: relative;
        overflow: hidden;
    }
    
    /* Partículas de fondo */
    .particles {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 1;
    }
    
    .particle {
        position: absolute;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
    }
    
    /* Contenedor principal del login */
    .login-wrapper {
        display: flex;
        width: 100%;
        max-width: 1000px;
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
        z-index: 2;
        position: relative;
        min-height: 600px;
    }
    
    /* Panel izquierdo - Imagen/Branding */
    .login-brand {
        flex: 1;
        background: linear-gradient(180deg, #172743 0%, #1e3a5f 100%);
        padding: 3rem 2rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        color: white;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    
    .brand-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none" opacity="0.05"><path d="M0,0 L100,0 L100,100 Z" fill="white"/></svg>');
        background-size: cover;
    }
    
    .brand-logo {
        margin-bottom: 2rem;
        position: relative;
        z-index: 2;
    }
    
    .brand-logo i {
        font-size: 5rem;
        color: #3498db;
        filter: drop-shadow(0 4px 6px rgba(0,0,0,0.2));
    }
    
    .brand-content {
        position: relative;
        z-index: 2;
    }
    
    .brand-content h1 {
        font-size: 2.2rem;
        margin-bottom: 0.5rem;
        font-weight: 700;
        letter-spacing: 0.5px;
    }
    
    .brand-content p {
        font-size: 1.1rem;
        opacity: 0.9;
        margin-bottom: 2rem;
        line-height: 1.5;
    }
    
    .brand-features {
        text-align: left;
        margin-top: 2rem;
        width: 100%;
        max-width: 300px;
    }
    
    .feature-item {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 1rem;
        padding: 0.8rem;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 10px;
        transition: transform 0.3s;
    }
    
    .feature-item:hover {
        transform: translateX(5px);
        background: rgba(255, 255, 255, 0.15);
    }
    
    .feature-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: rgba(52, 152, 219, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        color: #3498db;
    }
    
    .feature-text h4 {
        margin-bottom: 3px;
        font-size: 1rem;
    }
    
    .feature-text p {
        margin: 0;
        font-size: 0.85rem;
        opacity: 0.8;
    }
    
    /* Panel derecho - Formulario */
    .login-form {
        flex: 1;
        padding: 3rem 2.5rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
        background: white;
    }
    
    .form-header {
        margin-bottom: 2.5rem;
        text-align: center;
    }
    
    .form-header h2 {
        font-size: 2rem;
        color: #172743;
        margin-bottom: 0.5rem;
        font-weight: 700;
    }
    
    .form-header p {
        color: #666;
        font-size: 1rem;
    }
    
    /* Formulario */
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .input-group {
        position: relative;
    }
    
    .input-group i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #666;
        font-size: 1.1rem;
        z-index: 2;
    }
    
    .form-control {
        width: 100%;
        padding: 15px 15px 15px 45px;
        border: 2px solid #e1e5eb;
        border-radius: 10px;
        font-size: 1rem;
        transition: all 0.3s;
        background: #f8f9fa;
        color: #333;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #3498db;
        background: white;
        box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
    }
    
    /* Checkbox recordar */
    .remember-me {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 1.5rem;
        font-size: 0.9rem;
        color: #666;
    }
    
    .remember-me input[type="checkbox"] {
        width: 18px;
        height: 18px;
        accent-color: #3498db;
    }
    
    /* Botón de login */
    .login-btn {
        width: 100%;
        padding: 16px;
        background: linear-gradient(135deg, #172743, #1e3a5f);
        color: white;
        border: none;
        border-radius: 10px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 15px rgba(23, 39, 67, 0.2);
    }
    
    .login-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(23, 39, 67, 0.3);
        background: linear-gradient(135deg, #1e3a5f, #172743);
    }
    
    .login-btn:active {
        transform: translateY(0);
    }
    
    /* Alertas */
    .alert {
        padding: 15px;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: slideIn 0.5s ease;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .alert-error {
        background: #fee;
        color: #c33;
        border-left: 4px solid #c33;
    }
    
    .alert-error i {
        color: #c33;
    }
    
    /* Links adicionales */
    .login-links {
        display: flex;
        justify-content: space-between;
        margin-top: 1.5rem;
        padding-top: 1.5rem;
        border-top: 1px solid #e1e5eb;
    }
    
    .login-links a {
        color: #666;
        text-decoration: none;
        font-size: 0.9rem;
        transition: color 0.3s;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .login-links a:hover {
        color: #3498db;
    }
    
    /* Footer */
    .login-footer {
        margin-top: 2rem;
        text-align: center;
        color: #888;
        font-size: 0.85rem;
    }
    
    /* Responsive */
    @media (max-width: 900px) {
        .login-wrapper {
            flex-direction: column;
            max-width: 450px;
        }
        
        .login-brand {
            padding: 2rem 1.5rem;
        }
        
        .brand-logo i {
            font-size: 4rem;
        }
        
        .brand-content h1 {
            font-size: 1.8rem;
        }
        
        .login-form {
            padding: 2rem 1.5rem;
        }
    }
    
    @media (max-width: 480px) {
        .login-links {
            flex-direction: column;
            gap: 10px;
            align-items: center;
        }
        
        .feature-item {
            padding: 0.6rem;
        }
        
        .brand-features {
            max-width: 100%;
        }
    }
    
    /* Efectos de carga */
    .loader {
        display: none;
        width: 20px;
        height: 20px;
        border: 3px solid rgba(255,255,255,0.3);
        border-radius: 50%;
        border-top-color: white;
        animation: spin 1s ease-in-out infinite;
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    
    /* Efecto de partículas */
    @keyframes float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-20px); }
    }
    
    .floating {
        animation: float 6s ease-in-out infinite;
    }
    </style>
</head>
<body>
    <!-- Partículas de fondo -->
    <div class="particles" id="particles"></div>
    
    <div class="login-wrapper">
        <!-- Panel izquierdo - Branding -->
        <div class="login-brand">
            <div class="brand-overlay"></div>
            
            <div class="brand-logo floating">
                <i class="fas fa-dumbbell"></i>
            </div>
            
            <div class="brand-content">
                <h1>SoftGym</h1>
                <p>Titanium Fitness</p>
                <p>Sistema de Gestión Profesional</p>
                
                <div class="brand-features">
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Gestión de Socios</h4>
                            <p>Control completo de membresías</p>
                        </div>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-dumbbell"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Clases Programadas</h4>
                            <p>Horarios y asistencia</p>
                        </div>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Reportes Avanzados</h4>
                            <p>Análisis y estadísticas</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Panel derecho - Formulario -->
        <div class="login-form">
            <div class="form-header">
                <h2>Iniciar Sesión</h2>
                <p>Accede al sistema de gestión</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo $error; ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" name="username" class="form-control" 
                               placeholder="Nombre de usuario" required 
                               autocomplete="username"
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="input-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" class="form-control" 
                               placeholder="Contraseña" required 
                               autocomplete="current-password">
                    </div>
                </div>
                
                <div class="remember-me">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Recordar mi sesión</label>
                </div>
                
                <button type="submit" class="login-btn" id="loginButton">
                    <span>Iniciar Sesión</span>
                    <i class="fas fa-sign-in-alt"></i>
                    <div class="loader" id="loader"></div>
                </button>
            </form>
            
            <div class="login-links">
                <a href="#">
                    <i class="fas fa-question-circle"></i>
                    <span>¿Problemas para acceder?</span>
                </a>
                <a href="#">
                    <i class="fas fa-envelope"></i>
                    <span>Contactar soporte</span>
                </a>
            </div>
            
            <div class="login-footer">
                <p>&copy; <?php echo date('Y'); ?> SoftGym - Titanium Fitness. Todos los derechos reservados.</p>
                <p style="margin-top: 5px; font-size: 0.8rem; color: #aaa;">v2.0</p>
            </div>
        </div>
    </div>
    
    <script>
    // Generar partículas de fondo
    function createParticles() {
        const particlesContainer = document.getElementById('particles');
        const particleCount = 20;
        
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.classList.add('particle');
            
            // Tamaño aleatorio
            const size = Math.random() * 10 + 5;
            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;
            
            // Posición aleatoria
            particle.style.left = `${Math.random() * 100}%`;
            particle.style.top = `${Math.random() * 100}%`;
            
            // Opacidad aleatoria
            particle.style.opacity = Math.random() * 0.3 + 0.1;
            
            // Animación
            const duration = Math.random() * 20 + 10;
            const delay = Math.random() * 5;
            particle.style.animation = `float ${duration}s ease-in-out infinite`;
            particle.style.animationDelay = `${delay}s`;
            
            particlesContainer.appendChild(particle);
        }
    }
    
    // Animación de carga del botón
    document.getElementById('loginForm').addEventListener('submit', function(e) {
        const button = document.getElementById('loginButton');
        const loader = document.getElementById('loader');
        const buttonText = button.querySelector('span');
        const buttonIcon = button.querySelector('i');
        
        // Mostrar loader y ocultar texto/icono
        button.disabled = true;
        buttonText.style.display = 'none';
        buttonIcon.style.display = 'none';
        loader.style.display = 'block';
        
        // Simular carga (en un sistema real esto sería la autenticación)
        setTimeout(() => {
            // Si hay un error, restaurar el botón
            if (document.querySelector('.alert-error')) {
                button.disabled = false;
                buttonText.style.display = 'inline';
                buttonIcon.style.display = 'inline';
                loader.style.display = 'none';
            }
        }, 2000);
    });
    
    // Efecto de focus en los inputs
    document.querySelectorAll('.form-control').forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.querySelector('i').style.color = '#3498db';
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.querySelector('i').style.color = '#666';
        });
    });
    
    // Efecto de hover en el botón
    const loginBtn = document.querySelector('.login-btn');
    loginBtn.addEventListener('mouseenter', function() {
        if (!this.disabled) {
            this.style.transform = 'translateY(-2px)';
        }
    });
    
    loginBtn.addEventListener('mouseleave', function() {
        if (!this.disabled) {
            this.style.transform = 'translateY(0)';
        }
    });
    
    // Inicializar partículas cuando el DOM esté listo
    document.addEventListener('DOMContentLoaded', function() {
        createParticles();
        
        // Efecto de entrada
        const loginWrapper = document.querySelector('.login-wrapper');
        loginWrapper.style.opacity = '0';
        loginWrapper.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            loginWrapper.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            loginWrapper.style.opacity = '1';
            loginWrapper.style.transform = 'translateY(0)';
        }, 100);
        
        // Auto-focus en el primer input
        document.querySelector('input[name="username"]').focus();
    });
    </script>
</body>
</html>