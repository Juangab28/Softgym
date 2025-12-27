<?php
include '../includes/config.php';
include '../includes/auth.php';
redirectIfNotLoggedIn();
if (!hasPermission('student')) {
    header("Location: ../access_denied.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$submission_id = isset($_GET['submission_id']) ? $_GET['submission_id'] : null;

// Verificar que la entrega existe y pertenece al estudiante
$stmt = $pdo->prepare("SELECT asub.*, a.title, a.description, a.activity_type 
                       FROM activity_submissions asub 
                       JOIN activities a ON asub.activity_id = a.id 
                       WHERE asub.id = ? AND asub.student_id = ?");
$stmt->execute([$submission_id, $student_id]);
$submission = $stmt->fetch();

if (!$submission || $submission['activity_type'] !== 'quiz') {
    header("Location: activities.php");
    exit();
}

// Obtener respuestas del cuestionario
$stmt = $pdo->prepare("SELECT qa.*, qq.question_text, qq.question_type, qq.points as max_points,
                       qo.option_text as selected_option_text,
                       (SELECT option_text FROM question_options WHERE question_id = qq.id AND is_correct = 1 LIMIT 1) as correct_option_text
                       FROM quiz_answers qa
                       JOIN quiz_questions qq ON qa.question_id = qq.id
                       LEFT JOIN question_options qo ON qa.selected_option_id = qo.id
                       WHERE qa.submission_id = ?
                       ORDER BY qq.id ASC");
$stmt->execute([$submission_id]);
$answers = $stmt->fetchAll();

// Calcular estadísticas
$total_questions = count($answers);
$correct_answers = count(array_filter($answers, function($a) { return $a['is_correct']; }));
$score = $submission['score'] ?? 0;
$max_score = array_sum(array_column($answers, 'max_points'));
$percentage = $max_score > 0 ? round(($score / $max_score) * 100, 1) : 0;

// Determinar mensaje según el desempeño
if ($percentage >= 90) {
    $performance_message = "¡Excelente trabajo! 🎉";
    $performance_class = "excellent";
} elseif ($percentage >= 70) {
    $performance_message = "Buen trabajo 👍";
    $performance_class = "good";
} elseif ($percentage >= 50) {
    $performance_message = "Puedes mejorar 💪";
    $performance_class = "average";
} else {
    $performance_message = "Sigue practicando 📚";
    $performance_class = "poor";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultados del Cuestionario - ERP UAC</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="card">
                <!-- ENCABEZADO DE RESULTADOS -->
                <div class="results-header">
                    <h2><i>📊</i> Resultados del Cuestionario</h2>
                    <a href="activities.php" class="btn btn-secondary">⬅️ Volver a Actividades</a>
                </div>
                
                <div class="quiz-info">
                    <h3><?php echo htmlspecialchars($submission['title']); ?></h3>
                    <p><?php echo htmlspecialchars($submission['description']); ?></p>
                    <div class="submission-meta">
                        <small><strong>📅 Entregado:</strong> <?php echo date('d/m/Y H:i', strtotime($submission['submitted_at'])); ?></small>
                    </div>
                </div>

                <!-- RESUMEN DE RESULTADOS -->
                <div class="results-summary <?php echo $performance_class; ?>">
                    <div class="score-circle">
                        <div class="circle-content">
                            <div class="score-percentage"><?php echo $percentage; ?>%</div>
                            <div class="score-text">Calificación</div>
                        </div>
                    </div>
                    
                    <div class="results-details">
                        <h4><?php echo $performance_message; ?></h4>
                        <div class="results-stats">
                            <div class="stat-item">
                                <span class="stat-number"><?php echo $score; ?>/<?php echo $max_score; ?></span>
                                <span class="stat-label">Puntos</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number"><?php echo $correct_answers; ?>/<?php echo $total_questions; ?></span>
                                <span class="stat-label">Correctas</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number"><?php echo $total_questions - $correct_answers; ?></span>
                                <span class="stat-label">Incorrectas</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DETALLE DE RESPUESTAS -->
                <div class="answers-detail">
                    <h3><i>📝</i> Revisión de Respuestas</h3>
                    
                    <?php foreach($answers as $index => $answer): ?>
                    <div class="answer-item <?php echo $answer['is_correct'] ? 'correct' : 'incorrect'; ?>">
                        <div class="question-header">
                            <h4>❓ Pregunta <?php echo $index + 1; ?> <span class="question-points">(<?php echo $answer['max_points']; ?> puntos)</span></h4>
                            <span class="answer-status">
                                <?php if ($answer['is_correct']): ?>
                                    ✅ Correcta (+<?php echo $answer['points_earned']; ?> pts)
                                <?php else: ?>
                                    ❌ Incorrecta (0 pts)
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <div class="question-text">
                            <p><?php echo htmlspecialchars($answer['question_text']); ?></p>
                        </div>
                        
                        <div class="answer-comparison">
                            <div class="answer-section">
                                <strong>Tu respuesta:</strong>
                                <div class="student-answer">
                                    <?php if ($answer['question_type'] === 'multiple_choice'): ?>
                                        <span><?php echo htmlspecialchars($answer['selected_option_text'] ?? 'No respondida'); ?></span>
                                    <?php elseif ($answer['question_type'] === 'true_false'): ?>
                                        <span><?php echo $answer['answer_text'] === 'true' ? '✅ Verdadero' : '❌ Falso'; ?></span>
                                    <?php else: ?>
                                        <span><?php echo htmlspecialchars($answer['answer_text'] ?? 'No respondida'); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if (!$answer['is_correct'] && $answer['question_type'] === 'multiple_choice' && !empty($answer['correct_option_text'])): ?>
                            <div class="answer-section">
                                <strong>Respuesta correcta:</strong>
                                <div class="correct-answer">
                                    <?php echo htmlspecialchars($answer['correct_option_text']); ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- ACCIONES -->
                <div class="results-actions">
                    <button onclick="window.print()" class="btn">
                        🖨️ Imprimir Resultados
                    </button>
                    <a href="activities.php" class="btn btn-primary">
                        📋 Ver Otras Actividades
                    </a>
                    <?php if ($percentage < 70): ?>
                        <button onclick="retryQuiz(<?php echo $submission['activity_id']; ?>)" class="btn btn-warning">
                            🔄 Intentar Nuevamente
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <style>
    .results-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #e9ecef;
    }
    
    .quiz-info {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 8px;
        margin-bottom: 2rem;
        border: 1px solid #e9ecef;
    }
    
    .submission-meta {
        margin-top: 1rem;
    }
    
    .results-summary {
        display: flex;
        align-items: center;
        gap: 2rem;
        padding: 2rem;
        border-radius: 12px;
        margin-bottom: 2rem;
        background: white;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .results-summary.excellent {
        border-left: 6px solid #28a745;
        background: linear-gradient(135deg, #f8fff9, #e8f5e8);
    }
    
    .results-summary.good {
        border-left: 6px solid #20c997;
        background: linear-gradient(135deg, #f0fff4, #e0f2e8);
    }
    
    .results-summary.average {
        border-left: 6px solid #ffc107;
        background: linear-gradient(135deg, #fffef0, #fef9e7);
    }
    
    .results-summary.poor {
        border-left: 6px solid #dc3545;
        background: linear-gradient(135deg, #fff5f5, #feebee);
    }
    
    .score-circle {
        position: relative;
        width: 120px;
        height: 120px;
        background: conic-gradient(
            #0056a6 0% <?php echo $percentage; ?>%,
            #e9ecef <?php echo $percentage; ?>% 100%
        );
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .circle-content {
        width: 100px;
        height: 100px;
        background: white;
        border-radius: 50%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
    }
    
    .score-percentage {
        font-size: 1.8rem;
        font-weight: bold;
        color: #0056a6;
        line-height: 1;
    }
    
    .score-text {
        font-size: 0.8rem;
        color: #666;
        margin-top: 5px;
    }
    
    .results-details {
        flex: 1;
    }
    
    .results-details h4 {
        margin: 0 0 1rem 0;
        font-size: 1.5rem;
        color: #333;
    }
    
    .results-stats {
        display: flex;
        gap: 2rem;
    }
    
    .stat-item {
        text-align: center;
    }
    
    .stat-number {
        display: block;
        font-size: 1.5rem;
        font-weight: bold;
        color: #0056a6;
    }
    
    .stat-label {
        font-size: 0.9rem;
        color: #666;
    }
    
    .answers-detail {
        margin: 2rem 0;
    }
    
    .answers-detail h3 {
        margin-bottom: 1.5rem;
        color: #0056a6;
        border-bottom: 2px solid #e9ecef;
        padding-bottom: 0.5rem;
    }
    
    .answer-item {
        background: white;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .answer-item.correct {
        border-left: 4px solid #28a745;
        background: #f8fff9;
    }
    
    .answer-item.incorrect {
        border-left: 4px solid #dc3545;
        background: #fff5f5;
    }
    
    .question-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }
    
    .question-header h4 {
        margin: 0;
        color: #333;
    }
    
    .question-points {
        font-size: 0.9rem;
        color: #666;
        font-weight: normal;
    }
    
    .answer-status {
        font-size: 0.9rem;
        font-weight: 600;
        padding: 4px 8px;
        border-radius: 12px;
    }
    
    .answer-item.correct .answer-status {
        background: #d4edda;
        color: #155724;
    }
    
    .answer-item.incorrect .answer-status {
        background: #f8d7da;
        color: #721c24;
    }
    
    .question-text {
        margin-bottom: 1rem;
    }
    
    .question-text p {
        font-size: 1.1rem;
        line-height: 1.5;
        margin: 0;
    }
    
    .answer-comparison {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-top: 1rem;
    }
    
    .answer-section {
        padding: 1rem;
        background: white;
        border-radius: 6px;
        border: 1px solid #e9ecef;
    }
    
    .student-answer, .correct-answer {
        margin-top: 0.5rem;
        padding: 0.8rem;
        border-radius: 4px;
        font-weight: 500;
    }
    
    .answer-item.correct .student-answer {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    
    .answer-item.incorrect .student-answer {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    .correct-answer {
        background: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }
    
    .results-actions {
        display: flex;
        gap: 15px;
        justify-content: center;
        padding: 2rem;
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        margin-top: 2rem;
        flex-wrap: wrap;
    }
    
    @media (max-width: 768px) {
        .results-header {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }
        
        .results-summary {
            flex-direction: column;
            text-align: center;
        }
        
        .results-stats {
            justify-content: center;
        }
        
        .answer-comparison {
            grid-template-columns: 1fr;
        }
        
        .question-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        
        .results-actions {
            flex-direction: column;
            align-items: center;
        }
    }
    
    @media print {
        .results-header .btn,
        .results-actions {
            display: none !important;
        }
        
        .results-summary {
            break-inside: avoid;
        }
        
        .answer-item {
            break-inside: avoid;
            margin-bottom: 1.5rem;
        }
    }
    </style>

    <script>
    function retryQuiz(activityId) {
        if (confirm('¿Estás seguro de que quieres intentar este cuestionario nuevamente?\n\nTu intento anterior será reemplazado.')) {
            // Eliminar el intento anterior
            fetch('delete_quiz_attempt.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'submission_id=<?php echo $submission_id; ?>'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'take_quiz.php?activity_id=' + activityId;
                } else {
                    alert('Error al reiniciar el cuestionario: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error de conexión');
            });
        }
    }
    
    // Animación para el círculo de puntuación
    document.addEventListener('DOMContentLoaded', function() {
        const scoreCircle = document.querySelector('.score-circle');
        scoreCircle.style.transform = 'scale(0.8)';
        scoreCircle.style.opacity = '0';
        
        setTimeout(() => {
            scoreCircle.style.transition = 'all 0.5s ease';
            scoreCircle.style.transform = 'scale(1)';
            scoreCircle.style.opacity = '1';
        }, 300);
    });
    </script>
</body>
</html>