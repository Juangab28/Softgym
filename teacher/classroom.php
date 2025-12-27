<?php
include '../includes/config.php';
include '../includes/auth.php';
redirectIfNotLoggedIn();
if (!hasPermission('teacher')) {
    header("Location: ../access_denied.php");
    exit();
}

// Variables para mensajes
$success = '';
$error = '';

// CREAR NUEVO ESTUDIANTE
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_student'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);
    
    // Validaciones
    if ($password !== $confirm_password) {
        $error = "Las contraseñas no coinciden";
    } elseif (strlen($password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres";
    } else {
        try {
            // Verificar si el usuario ya existe
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            $existing_user = $stmt->fetch();
            
            if ($existing_user) {
                $error = "El usuario o email ya existe en el sistema";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, role, status) VALUES (?, ?, ?, ?, 'student', 'active')");
                $stmt->execute([$username, $hashed_password, $email, $full_name]);
                $success = "Estudiante registrado correctamente";
                
                // Limpiar el formulario
                $_POST = array();
            }
        } catch(PDOException $e) {
            $error = "Error al registrar estudiante: " . $e->getMessage();
        }
    }
}

// Obtener lista de estudiantes
$stmt = $pdo->query("SELECT * FROM users WHERE role = 'student' ORDER BY full_name");
$students = $stmt->fetchAll();

// Estadísticas
$total_students = count($students);
$active_students = count(array_filter($students, function($s) { return $s['status'] == 'active'; }));
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aula Virtual - ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2><i>🏫</i> Aula Virtual</h2>
                <p>Gestiona tus estudiantes y grupos de clase.</p>
                
                <!-- ESTADÍSTICAS -->
                <div class="classroom-stats">
                    <div class="stat-card" style="background: linear-gradient(135deg, #28a745, #20c997);">
                        <div class="stat-number"><?php echo $total_students; ?></div>
                        <div class="stat-label">Total Estudiantes</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #17a2b8, #138496);">
                        <div class="stat-number"><?php echo $active_students; ?></div>
                        <div class="stat-label">Estudiantes Activos</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #ffc107, #e0a800);">
                        <div class="stat-number"><?php echo $total_students - $active_students; ?></div>
                        <div class="stat-label">Estudiantes Inactivos</div>
                    </div>
                </div>

                <!-- FORMULARIO PARA AGREGAR ESTUDIANTE -->
                <div class="add-student-section">
                    <h3><i>➕</i> Registrar Nuevo Estudiante</h3>
                    
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-error"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" class="student-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Nombre completo:</label>
                                <input type="text" name="full_name" class="form-control" required 
                                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Usuario:</label>
                                <input type="text" name="username" class="form-control" required 
                                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Email:</label>
                                <input type="email" name="email" class="form-control" required 
                                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label>Contraseña:</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Confirmar contraseña:</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" name="add_student" class="btn btn-success">
                                    <i>➕</i> Registrar Estudiante
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-help">
                            <small><strong>Nota:</strong> El estudiante será registrado con rol "Estudiante" y estado "Activo" automáticamente.</small>
                        </div>
                    </form>
                </div>

                <!-- LISTA DE ESTUDIANTES -->
                <h3><i>👥</i> Lista de Estudiantes</h3>
                
                <!-- Barra de búsqueda -->
                <div class="search-box">
                    <input type="text" id="studentSearch" class="form-control" placeholder="🔍 Buscar estudiante por nombre, usuario o email...">
                </div>
                
                <div class="table-container">
                    <table class="data-table" id="studentsTable">
                        <thead>
                            <tr>
                                <th>Nombre Completo</th>
                                <th>Usuario</th>
                                <th>Email</th>
                                <th>Estado</th>
                                <th>Fecha Registro</th>
                                <th>Último Acceso</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($students as $student): ?>
                            <tr>
                                <td>
                                    <div class="user-info-small">
                                        <div class="user-avatar-small"><?php echo strtoupper(substr($student['full_name'], 0, 1)); ?></div>
                                        <?php echo htmlspecialchars($student['full_name']); ?>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($student['username']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $student['status']; ?>">
                                        <?php echo ucfirst($student['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($student['created_at'])); ?></td>
                                <td>
                                    <small>
                                        <?php 
                                        // En un sistema real, aquí iría la fecha del último login
                                        echo date('d/m/Y', strtotime($student['created_at'])); 
                                        ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-small btn-info" 
                                                onclick="viewStudentProgress(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['full_name']); ?>')">
                                            📊 Progreso
                                        </button>
                                        <button class="btn btn-small" 
                                                onclick="sendMessage(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['full_name']); ?>')">
                                            ✉️ Mensaje
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- EXPORTAR LISTA -->
                <div class="export-section" style="margin-top: 2rem; text-align: center;">
                    <button class="btn" onclick="exportStudents('pdf')">📄 Exportar Lista PDF</button>
                    <button class="btn" onclick="exportStudents('excel')">📊 Exportar Lista Excel</button>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .add-student-section {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 8px;
        margin: 2rem 0;
        border: 1px solid #e9ecef;
    }
    
    .add-student-section h3 {
        margin-bottom: 1rem;
        color: #0056a6;
        border-bottom: 2px solid #0056a6;
        padding-bottom: 0.5rem;
    }
    
    .student-form {
        margin-top: 1rem;
    }
    
    .form-help {
        margin-top: 1rem;
        padding: 0.8rem;
        background: #e7f3ff;
        border-radius: 6px;
        border-left: 4px solid #0056a6;
    }
    
    .classroom-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin: 1rem 0 2rem 0;
    }
    
    .search-box {
        margin-bottom: 1rem;
    }
    
    .user-info-small {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .user-avatar-small {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        background: #0056a6;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 0.9rem;
    }
    
    .action-buttons {
        display: flex;
        gap: 5px;
        flex-wrap: wrap;
    }
    
    .btn-success {
        background: linear-gradient(135deg, #28a745, #20c997);
    }
    
    .export-section {
        display: flex;
        gap: 15px;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    @media (max-width: 768px) {
        .action-buttons {
            flex-direction: column;
        }
        
        .export-section {
            flex-direction: column;
            align-items: center;
        }
        
        .classroom-stats {
            grid-template-columns: 1fr;
        }
    }
    </style>

    <script>
    // Búsqueda en tiempo real
    document.getElementById('studentSearch').addEventListener('input', function() {
        const searchValue = this.value.toLowerCase();
        const rows = document.querySelectorAll('#studentsTable tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchValue) ? '' : 'none';
        });
    });

    function viewStudentProgress(studentId, studentName) {
        alert(`Ver progreso del estudiante: ${studentName} (ID: ${studentId})`);
        // Aquí iría la lógica para ver el progreso detallado del estudiante
        // window.location.href = `student_progress.php?id=${studentId}`;
    }

    function sendMessage(studentId, studentName) {
        const message = prompt(`Enviar mensaje a ${studentName}:`);
        if (message) {
            alert(`Mensaje enviado a ${studentName}: "${message}"`);
            // Aquí iría la lógica para enviar el mensaje
        }
    }

    function exportStudents(format) {
        alert(`Exportando lista de estudiantes en formato ${format.toUpperCase()}...`);
        // Aquí iría la lógica real de exportación
    }

    // Generar usuario automáticamente basado en el nombre
    document.querySelector('input[name="full_name"]').addEventListener('blur', function() {
        const fullName = this.value.trim();
        const usernameInput = document.querySelector('input[name="username"]');
        const emailInput = document.querySelector('input[name="email"]');
        
        if (fullName && (!usernameInput.value || !emailInput.value)) {
            // Generar username (primera letra nombre + apellido)
            const names = fullName.toLowerCase().split(' ');
            let username = '';
            if (names.length >= 2) {
                username = names[0].charAt(0) + names[names.length - 1];
            } else {
                username = names[0].substring(0, 8);
            }
            
            // Limpiar caracteres especiales
            username = username.normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/[^a-z0-9]/g, '');
            
            if (!usernameInput.value) {
                usernameInput.value = username;
            }
            
            if (!emailInput.value) {
                emailInput.value = username + '@uac.edu.pe';
            }
        }
    });
    </script>
</body>
</html>