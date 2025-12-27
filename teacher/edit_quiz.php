<?php
include '../includes/config.php';
include '../includes/auth.php';
redirectIfNotLoggedIn();
if (!hasPermission('teacher')) {
    header("Location: ../access_denied.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$activity_id = isset($_GET['activity_id']) ? $_GET['activity_id'] : null;

// Verificar que la actividad existe y pertenece al profesor
$stmt = $pdo->prepare("SELECT * FROM activities WHERE id = ? AND created_by = ? AND activity_type = 'quiz'");
$stmt->execute([$activity_id, $teacher_id]);
$activity = $stmt->fetch();

if (!$activity) {
    header("Location: activities.php");
    exit();
}

// Agregar nueva pregunta
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_question'])) {
    $question_text = trim($_POST['question_text']);
    $question_type = $_POST['question_type'];
    $points = intval($_POST['points']);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO quiz_questions (activity_id, question_text, question_type, points) VALUES (?, ?, ?, ?)");
        $stmt->execute([$activity_id, $question_text, $question_type, $points]);
        $question_id = $pdo->lastInsertId();
        
        // Para preguntas de múltiple choice, agregar opciones
        if ($question_type === 'multiple_choice') {
            $options = $_POST['options'];
            $correct_option = intval($_POST['correct_option']);
            
            foreach ($options as $index => $option_text) {
                if (!empty(trim($option_text))) {
                    $is_correct = ($index == $correct_option);
                    $stmt = $pdo->prepare("INSERT INTO question_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                    $stmt->execute([$question_id, trim($option_text), $is_correct]);
                }
            }
        }
        
        $success = "Pregunta agregada correctamente";
    } catch(PDOException $e) {
        $error = "Error al agregar pregunta: " . $e->getMessage();
    }
}

// Obtener preguntas del cuestionario
$stmt = $pdo->prepare("SELECT qq.*, 
                       (SELECT COUNT(*) FROM question_options qo WHERE qo.question_id = qq.id) as option_count
                       FROM quiz_questions qq 
                       WHERE qq.activity_id = ?
                       ORDER BY qq.id ASC");
$stmt->execute([$activity_id]);
$questions = $stmt->fetchAll();

// Calcular puntaje total
$total_points = 0;
foreach ($questions as $question) {
    $total_points += $question['points'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Cuestionario - ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="card">
                <div class="quiz-header">
                    <h2><i>📝</i> Editar Cuestionario: <?php echo htmlspecialchars($activity['title']); ?></h2>
                    <div class="quiz-stats">
                        <span class="stat">❓ <?php echo count($questions); ?> Preguntas</span>
                        <span class="stat">⭐ <?php echo $total_points; ?> Puntos Totales</span>
                        <a href="activities.php" class="btn btn-secondary">⬅️ Volver</a>
                    </div>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- FORMULARIO PARA AGREGAR PREGUNTA -->
                <div class="add-question-section">
                    <h3><i>➕</i> Agregar Nueva Pregunta</h3>
                    <form method="POST" id="questionForm">
                        <div class="form-group">
                            <label>Texto de la pregunta:</label>
                            <textarea name="question_text" class="form-control" rows="3" required placeholder="Escribe la pregunta aquí..."></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Tipo de pregunta:</label>
                                <select name="question_type" class="form-control" id="questionType" required>
                                    <option value="multiple_choice">✏️ Opción Múltiple</option>
                                    <option value="true_false">✅ Verdadero/Falso</option>
                                    <option value="short_answer">📝 Respuesta Corta</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Puntos:</label>
                                <input type="number" name="points" class="form-control" value="1" min="1" max="10" required>
                            </div>
                        </div>
                        
                        <!-- OPCIONES PARA PREGUNTAS DE OPCIÓN MÚLTIPLE -->
                        <div id="multipleChoiceOptions" class="options-section">
                            <label>Opciones de respuesta:</label>
                            <div id="optionsContainer">
                                <div class="option-row">
                                    <input type="text" name="options[]" class="form-control" placeholder="Opción 1" required>
                                    <label class="radio-label">
                                        <input type="radio" name="correct_option" value="0" required> Correcta
                                    </label>
                                </div>
                                <div class="option-row">
                                    <input type="text" name="options[]" class="form-control" placeholder="Opción 2" required>
                                    <label class="radio-label">
                                        <input type="radio" name="correct_option" value="1"> Correcta
                                    </label>
                                </div>
                            </div>
                            <button type="button" class="btn btn-small" onclick="addOption()">➕ Agregar Opción</button>
                        </div>
                        
                        <button type="submit" name="add_question" class="btn btn-success">
                            <i>💾</i> Agregar Pregunta
                        </button>
                    </form>
                </div>
                
                <!-- LISTA DE PREGUNTAS EXISTENTES -->
                <div class="questions-list">
                    <h3><i>📋</i> Preguntas del Cuestionario</h3>
                    
                    <?php if (count($questions) > 0): ?>
                        <?php foreach($questions as $question): 
                            // Obtener opciones para preguntas de múltiple choice
                            $options = [];
                            if ($question['question_type'] === 'multiple_choice') {
                                $stmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id = ?");
                                $stmt->execute([$question['id']]);
                                $options = $stmt->fetchAll();
                            }
                        ?>
                        <div class="question-item">
                            <div class="question-header">
                                <h4>❓ <?php echo htmlspecialchars($question['question_text']); ?></h4>
                                <div class="question-meta">
                                    <span class="question-type"><?php echo getQuestionTypeLabel($question['question_type']); ?></span>
                                    <span class="question-points">⭐ <?php echo $question['points']; ?> puntos</span>
                                </div>
                            </div>
                            
                            <?php if ($question['question_type'] === 'multiple_choice' && count($options) > 0): ?>
                                <div class="options-list">
                                    <?php foreach($options as $option): ?>
                                        <div class="option-item <?php echo $option['is_correct'] ? 'correct' : ''; ?>">
                                            <?php echo $option['is_correct'] ? '✅' : '⚪'; ?>
                                            <?php echo htmlspecialchars($option['option_text']); ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="question-actions">
                                <button class="btn btn-small btn-danger" 
                                        onclick="deleteQuestion(<?php echo $question['id']; ?>)">
                                    🗑️ Eliminar
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-icon">❓</div>
                            <h3>No hay preguntas aún</h3>
                            <p>Agrega la primera pregunta para este cuestionario.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .quiz-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #e9ecef;
    }
    
    .quiz-stats {
        display: flex;
        gap: 15px;
        align-items: center;
    }
    
    .quiz-stats .stat {
        background: #f8f9fa;
        padding: 8px 12px;
        border-radius: 6px;
        font-weight: 500;
    }
    
    .add-question-section {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 8px;
        margin-bottom: 2rem;
        border: 1px solid #e9ecef;
    }
    
    .options-section {
        margin: 1rem 0;
        padding: 1rem;
        background: white;
        border-radius: 6px;
        border: 1px solid #e9ecef;
    }
    
    .option-row {
        display: flex;
        gap: 10px;
        align-items: center;
        margin-bottom: 10px;
    }
    
    .option-row input[type="text"] {
        flex: 1;
    }
    
    .radio-label {
        display: flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
        font-size: 0.9rem;
    }
    
    .question-item {
        background: white;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .question-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
    }
    
    .question-header h4 {
        margin: 0;
        flex: 1;
    }
    
    .question-meta {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .question-type, .question-points {
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .question-type {
        background: #e3f2fd;
        color: #1976d2;
    }
    
    .question-points {
        background: #fff3e0;
        color: #f57c00;
    }
    
    .options-list {
        margin: 1rem 0;
    }
    
    .option-item {
        padding: 8px 12px;
        margin-bottom: 5px;
        border-radius: 6px;
        background: #f8f9fa;
        border: 1px solid #e9ecef;
    }
    
    .option-item.correct {
        background: #d4edda;
        border-color: #c3e6cb;
        color: #155724;
    }
    
    .question-actions {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #e9ecef;
    }
    
    @media (max-width: 768px) {
        .quiz-header {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }
        
        .question-header {
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .option-row {
            flex-direction: column;
            align-items: flex-start;
        }
    }
    </style>

    <script>
    let optionCount = 2;
    
    function addOption() {
        const container = document.getElementById('optionsContainer');
        const newOption = document.createElement('div');
        newOption.className = 'option-row';
        newOption.innerHTML = `
            <input type="text" name="options[]" class="form-control" placeholder="Opción ${optionCount + 1}" required>
            <label class="radio-label">
                <input type="radio" name="correct_option" value="${optionCount}"> Correcta
            </label>
        `;
        container.appendChild(newOption);
        optionCount++;
    }
    
    // Mostrar/ocultar opciones según tipo de pregunta
    document.getElementById('questionType').addEventListener('change', function() {
        const optionsSection = document.getElementById('multipleChoiceOptions');
        if (this.value === 'multiple_choice') {
            optionsSection.style.display = 'block';
        } else {
            optionsSection.style.display = 'none';
        }
    });
    
    function deleteQuestion(questionId) {
        if (confirm('¿Está seguro de eliminar esta pregunta?')) {
            // Aquí iría la llamada AJAX para eliminar la pregunta
            alert('Funcionalidad de eliminación en desarrollo para pregunta ID: ' + questionId);
        }
    }
    
    // Inicializar estado
    document.addEventListener('DOMContentLoaded', function() {
        const questionType = document.getElementById('questionType');
        const optionsSection = document.getElementById('multipleChoiceOptions');
        if (questionType.value !== 'multiple_choice') {
            optionsSection.style.display = 'none';
        }
    });
    </script>
</body>
</html>

<?php
function getQuestionTypeLabel($type) {
    switch($type) {
        case 'multiple_choice': return '✏️ Opción Múltiple';
        case 'true_false': return '✅ Verdadero/Falso';
        case 'short_answer': return '📝 Respuesta Corta';
        default: return $type;
    }
}
?>