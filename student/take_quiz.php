<?php
include '../includes/config.php';
include '../includes/auth.php';
redirectIfNotLoggedIn();
if (!hasPermission('student')) {
    header("Location: ../access_denied.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$activity_id = isset($_GET['activity_id']) ? $_GET['activity_id'] : null;

// Verificar que la actividad existe y es un cuestionario
$stmt = $pdo->prepare("SELECT * FROM activities WHERE id = ? AND activity_type = 'quiz'");
$stmt->execute([$activity_id]);
$activity = $stmt->fetch();

if (!$activity) {
    header("Location: activities.php");
    exit();
}

// Verificar si ya fue entregado
$stmt = $pdo->prepare("SELECT * FROM activity_submissions WHERE activity_id = ? AND student_id = ?");
$stmt->execute([$activity_id, $student_id]);
$existing_submission = $stmt->fetch();

if ($existing_submission) {
    header("Location: quiz_results.php?submission_id=" . $existing_submission['id']);
    exit();
}

// Obtener preguntas del cuestionario
$stmt = $pdo->prepare("SELECT qq.* FROM quiz_questions qq WHERE qq.activity_id = ? ORDER BY qq.id ASC");
$stmt->execute([$activity_id]);
$questions = $stmt->fetchAll();

// Obtener opciones para preguntas de múltiple choice
foreach ($questions as &$question) {
    if ($question['question_type'] === 'multiple_choice') {
        $stmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id = ? ORDER BY id ASC");
        $stmt->execute([$question['id']]);
        $question['options'] = $stmt->fetchAll();
    }
}
unset($question);

// Procesar envío del cuestionario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_quiz'])) {
    try {
        // Calcular puntaje total primero
        $total_points = 0;
        $correct_answers = 0;
        $answers_data = [];
        
        // Procesar respuestas y calcular puntaje
        foreach ($questions as $question) {
            $answer_text = null;
            $selected_option_id = null;
            $is_correct = false;
            $points_earned = 0;
            $manually_graded = false;
            
            if ($question['question_type'] === 'multiple_choice') {
                $selected_option_id = $_POST['question_' . $question['id']] ?? null;
                if ($selected_option_id) {
                    // Verificar si la opción es correcta
                    $stmt = $pdo->prepare("SELECT is_correct FROM question_options WHERE id = ?");
                    $stmt->execute([$selected_option_id]);
                    $option = $stmt->fetch();
                    $is_correct = $option ? $option['is_correct'] : false;
                    $points_earned = $is_correct ? $question['points'] : 0;
                    
                    // Obtener texto de la opción seleccionada
                    $stmt = $pdo->prepare("SELECT option_text FROM question_options WHERE id = ?");
                    $stmt->execute([$selected_option_id]);
                    $selected_option = $stmt->fetch();
                    $answer_text = $selected_option ? $selected_option['option_text'] : null;
                }
            } elseif ($question['question_type'] === 'true_false') {
                $answer_text = $_POST['question_' . $question['id']] ?? null;
                // Para verdadero/falso, damos los puntos si respondió
                $is_correct = !empty($answer_text);
                $points_earned = $is_correct ? $question['points'] : 0;
            } elseif ($question['question_type'] === 'short_answer') {
                $answer_text = trim($_POST['question_' . $question['id']] ?? '');
                // Para respuestas cortas, damos los puntos si respondió
                $is_correct = !empty($answer_text);
                $points_earned = $is_correct ? $question['points'] : 0;
            }
            
            $total_points += $points_earned;
            if ($is_correct) $correct_answers++;
            
            // Guardar datos de la respuesta para insertar después
            $answers_data[] = [
                'question_id' => $question['id'],
                'answer_text' => $answer_text,
                'selected_option_id' => $selected_option_id,
                'is_correct' => $is_correct,
                'points_earned' => $points_earned,
                'manually_graded' => $manually_graded
            ];
        }
        
        // Crear registro de entrega CON el score
        $stmt = $pdo->prepare("INSERT INTO activity_submissions (activity_id, student_id, status, score) VALUES (?, ?, 'reviewed', ?)");
        $stmt->execute([$activity_id, $student_id, $total_points]);
        $submission_id = $pdo->lastInsertId();
        
        // Insertar respuestas
        foreach ($answers_data as $answer) {
            $stmt = $pdo->prepare("INSERT INTO quiz_answers (submission_id, question_id, answer_text, selected_option_id, is_correct, points_earned, manually_graded) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $submission_id, 
                $answer['question_id'], 
                $answer['answer_text'], 
                $answer['selected_option_id'], 
                $answer['is_correct'], 
                $answer['points_earned'],
                $answer['manually_graded']
            ]);
        }
        
        header("Location: quiz_results.php?submission_id=" . $submission_id);
        exit();
        
    } catch(PDOException $e) {
        $error = "Error al procesar el cuestionario: " . $e->getMessage();
    }
}

// Calcular puntaje máximo
$max_score = 0;
foreach ($questions as $question) {
    $max_score += $question['points'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resolver Cuestionario - ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="card">
                <div class="quiz-header">
                    <h2><i>📝</i> <?php echo htmlspecialchars($activity['title']); ?></h2>
                    <div class="quiz-info">
                        <span class="quiz-stats">❓ <?php echo count($questions); ?> Preguntas</span>
                        <span class="quiz-stats">⭐ <?php echo $max_score; ?> Puntos Totales</span>
                        <span class="quiz-stats">⏱️ Tiempo ilimitado</span>
                    </div>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="quiz-description">
                    <p><?php echo htmlspecialchars($activity['description']); ?></p>
                    <div class="quiz-instructions">
                        <h4>📋 Instrucciones:</h4>
                        <ul>
                            <li>Responde todas las preguntas antes de enviar</li>
                            <li>No puedes modificar las respuestas después de enviar</li>
                            <li>Tu progreso se guarda automáticamente</li>
                        </ul>
                    </div>
                </div>
                
                <?php if (count($questions) > 0): ?>
                <form method="POST" id="quizForm">
                    <input type="hidden" name="submit_quiz" value="1">
                    
                    <div class="questions-container">
                        <?php foreach($questions as $index => $question): ?>
                        <div class="question-item">
                            <div class="question-header">
                                <h3>❓ Pregunta <?php echo $index + 1; ?> <span class="question-points">(<?php echo $question['points']; ?> puntos)</span></h3>
                            </div>
                            
                            <div class="question-text">
                                <p><?php echo htmlspecialchars($question['question_text']); ?></p>
                            </div>
                            
                            <div class="question-options">
                                <?php if ($question['question_type'] === 'multiple_choice'): ?>
                                    <?php foreach($question['options'] as $option): ?>
                                    <div class="option-item">
                                        <label class="option-label">
                                            <input type="radio" name="question_<?php echo $question['id']; ?>" value="<?php echo $option['id']; ?>" required>
                                            <span class="option-text"><?php echo htmlspecialchars($option['option_text']); ?></span>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                    
                                <?php elseif ($question['question_type'] === 'true_false'): ?>
                                    <div class="option-item">
                                        <label class="option-label">
                                            <input type="radio" name="question_<?php echo $question['id']; ?>" value="true" required>
                                            <span class="option-text">✅ Verdadero</span>
                                        </label>
                                    </div>
                                    <div class="option-item">
                                        <label class="option-label">
                                            <input type="radio" name="question_<?php echo $question['id']; ?>" value="false" required>
                                            <span class="option-text">❌ Falso</span>
                                        </label>
                                    </div>
                                    
                                <?php elseif ($question['question_type'] === 'short_answer'): ?>
                                    <div class="short-answer-container">
                                        <textarea name="question_<?php echo $question['id']; ?>" class="form-control" rows="3" placeholder="Escribe tu respuesta aquí..." required></textarea>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="quiz-actions">
                        <button type="button" class="btn btn-secondary" onclick="confirmCancel()">Cancelar</button>
                        <button type="submit" class="btn btn-success">📤 Enviar Cuestionario</button>
                    </div>
                </form>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">❓</div>
                        <h3>Cuestionario no disponible</h3>
                        <p>El profesor aún no ha agregado preguntas a este cuestionario.</p>
                        <a href="activities.php" class="btn">Volver a Actividades</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .quiz-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #e9ecef;
    }
    
    .quiz-info {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }
    
    .quiz-stats {
        background: #f8f9fa;
        padding: 8px 12px;
        border-radius: 6px;
        font-weight: 500;
        font-size: 0.9rem;
    }
    
    .quiz-description {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 8px;
        margin-bottom: 2rem;
        border: 1px solid #e9ecef;
    }
    
    .quiz-instructions {
        margin-top: 1rem;
    }
    
    .quiz-instructions ul {
        margin: 0.5rem 0 0 1.5rem;
        color: #666;
    }
    
    .questions-container {
        margin: 2rem 0;
    }
    
    .question-item {
        background: white;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .question-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #e9ecef;
    }
    
    .question-header h3 {
        margin: 0;
        color: #0056a6;
    }
    
    .question-points {
        font-size: 0.9rem;
        color: #666;
        font-weight: normal;
    }
    
    .question-text {
        margin-bottom: 1.5rem;
    }
    
    .question-text p {
        font-size: 1.1rem;
        line-height: 1.5;
        margin: 0;
    }
    
    .question-options {
        margin-left: 1rem;
    }
    
    .option-item {
        margin-bottom: 0.8rem;
    }
    
    .option-label {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        cursor: pointer;
        padding: 8px;
        border-radius: 6px;
        transition: background 0.2s;
    }
    
    .option-label:hover {
        background: #f8f9fa;
    }
    
    .option-label input[type="radio"] {
        margin-top: 2px;
    }
    
    .option-text {
        flex: 1;
        font-size: 1rem;
    }
    
    .short-answer-container {
        margin: 1rem 0;
    }
    
    .quiz-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.5rem;
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        position: sticky;
        bottom: 20px;
    }
    
    @media (max-width: 768px) {
        .quiz-header {
            flex-direction: column;
            gap: 1rem;
        }
        
        .quiz-info {
            justify-content: center;
        }
        
        .quiz-actions {
            flex-direction: column;
            gap: 10px;
        }
        
        .question-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
    }
    </style>

    <script>
    function confirmCancel() {
        if (confirm('¿Estás seguro de que quieres cancelar? Se perderán tus respuestas.')) {
            window.location.href = 'activities.php';
        }
    }
    
    // Validar que todas las preguntas estén respondidas antes de enviar
    document.getElementById('quizForm').addEventListener('submit', function(e) {
        const unanswered = document.querySelectorAll('.question-item').length - 
                          document.querySelectorAll('input[type="radio"]:checked, textarea:valid').length;
        
        if (unanswered > 0) {
            e.preventDefault();
            alert(`⚠️ Tienes ${unanswered} pregunta(s) sin responder. Por favor, responde todas las preguntas antes de enviar.`);
        }
    });
    
    // Auto-guardar respuestas en localStorage
    document.addEventListener('DOMContentLoaded', function() {
        const quizKey = 'quiz_<?php echo $activity_id; ?>_<?php echo $student_id; ?>';
        const savedAnswers = JSON.parse(localStorage.getItem(quizKey) || '{}');
        
        // Cargar respuestas guardadas
        Object.keys(savedAnswers).forEach(questionId => {
            const input = document.querySelector(`[name="question_${questionId}"]`);
            if (input) {
                if (input.type === 'radio') {
                    const radioToCheck = document.querySelector(`[name="question_${questionId}"][value="${savedAnswers[questionId]}"]`);
                    if (radioToCheck) radioToCheck.checked = true;
                } else if (input.type === 'textarea') {
                    input.value = savedAnswers[questionId];
                }
            }
        });
        
        // Guardar respuestas automáticamente
        document.querySelectorAll('input, textarea').forEach(element => {
            element.addEventListener('change', function() {
                const questionId = this.name.replace('question_', '');
                let value = this.value;
                
                if (this.type === 'radio' && this.checked) {
                    value = this.value;
                } else if (this.type === 'textarea') {
                    value = this.value;
                }
                
                savedAnswers[questionId] = value;
                localStorage.setItem(quizKey, JSON.stringify(savedAnswers));
            });
        });
        
        // Limpiar localStorage al enviar el formulario
        document.getElementById('quizForm').addEventListener('submit', function() {
            localStorage.removeItem(quizKey);
        });
    });
    </script>
</body>
</html>