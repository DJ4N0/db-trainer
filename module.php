<?php
session_start();
require_once 'config/database.php';
require_once 'modules/auth/Auth.php';
require_once 'modules/courses/CourseManager.php';
require_once 'modules/lessons/LessonManager.php';
require_once 'modules/exercises/ExerciseManager.php';
require_once 'modules/progress/ProgressTracker.php';

// Controlla autenticazione
$auth = new Auth();
if(!$auth->isLoggedIn()) {
    header("Location: modules/auth/login.php");
    exit;
}

$courseManager = new CourseManager();
$lessonManager = new LessonManager();
$exerciseManager = new ExerciseManager();
$progressTracker = new ProgressTracker();

$module_id = $_GET['id'] ?? 1;
$module = $courseManager->getModule($module_id);

if(!$module) {
    header("Location: dashboard.php");
    exit;
}

// Carica lezioni ed esercizi
$lessons = $lessonManager->getLessonsByModule($module_id);
$lesson_progress = $lessonManager->getUserLessonProgress($_SESSION['user_id'], $module_id);
$lesson_stats = $lessonManager->getModuleLessonStats($_SESSION['user_id'], $module_id);
$exercises = $exerciseManager->getExercisesByModule($module_id);

// Gestione completamento lezione
if($_POST && isset($_POST['complete_lesson'])) {
    $lesson_id = $_POST['lesson_id'];
    $time_spent = $_POST['time_spent'] ?? 0;
    $lessonManager->markLessonComplete($_SESSION['user_id'], $lesson_id, $time_spent);
    header("Location: module.php?id=" . $module_id);
    exit;
}

// Gestione invio risposte esercizi
if($_POST && isset($_POST['exercise_id'])) {
    $exercise_id = $_POST['exercise_id'];
    $exercise = $exerciseManager->getExercise($exercise_id);
    
    if($exercise) {
        $template_file = 'templates/exercises/' . $exercise['template_file'];
        if(file_exists($template_file)) {
            require_once $template_file;
            $check_function = 'check' . str_replace(' ', '', ucwords(str_replace('_', ' ', $exercise['type_name']))) . 'Answer';
            
            if(function_exists($check_function)) {
                $is_correct = $check_function($exercise, $_POST['answer_' . $exercise_id]);
                $score = $is_correct ? $exercise['points'] : 0;
                
                $exerciseManager->submitAnswer($_SESSION['user_id'], $exercise_id, $_POST['answer_' . $exercise_id], $is_correct);
                $progressTracker->updateProgress($_SESSION['user_id'], $module_id, $exercise_id, $score, $is_correct);
            }
        }
    }
    
    header("Location: module.php?id=" . $module_id . "#exercises");
    exit;
}

// Carica le risposte dell'utente per gli esercizi
$user_answers = [];
foreach($exercises as $exercise) {
    $user_answers[$exercise['id']] = $exerciseManager->getUserAnswers($_SESSION['user_id'], $exercise['id']);
}

include 'templates/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3">
            <div class="card sticky-top" style="top: 20px;">
                <div class="card-header bg-primary text-white">
                    <h5><i class="fas fa-list me-2"></i>Moduli</h5>
                </div>
                <div class="list-group list-group-flush">
                    <?php
                    $modules = $courseManager->getModules($module['course_id']);
                    foreach($modules as $mod): 
                        $mod_progress = $progressTracker->getModuleProgress($_SESSION['user_id'], $mod['id']);
                        $mod_lesson_stats = $lessonManager->getModuleLessonStats($_SESSION['user_id'], $mod['id']);
                    ?>
                        <a href="module.php?id=<?php echo $mod['id']; ?>" 
                           class="list-group-item list-group-item-action <?php echo $mod['id'] == $module_id ? 'active' : ''; ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>Giorno <?php echo $mod['day_number']; ?></strong><br>
                                    <small><?php echo $mod['title']; ?></small>
                                </div>
                                <div class="text-end">
                                    <?php if($mod_lesson_stats && $mod_lesson_stats['total_lessons'] > 0): ?>
                                        <span class="badge bg-<?php echo $mod_lesson_stats['completed_lessons'] == $mod_lesson_stats['total_lessons'] ? 'success' : 'warning'; ?>">
                                            <i class="fas fa-book me-1"></i>
                                            <?php echo $mod_lesson_stats['completed_lessons']; ?>/<?php echo $mod_lesson_stats['total_lessons']; ?>
                                        </span><br>
                                    <?php endif; ?>
                                    <?php if($mod_progress && $mod_progress['total_exercises'] > 0): ?>
                                        <span class="badge bg-<?php echo $mod_progress['completed_exercises'] == $mod_progress['total_exercises'] ? 'success' : 'info'; ?>">
                                            <i class="fas fa-tasks me-1"></i>
                                            <?php echo $mod_progress['completed_exercises']; ?>/<?php echo $mod_progress['total_exercises']; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Contenuto principale -->
        <div class="col-md-9">
            <!-- Header Modulo -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h2><i class="fas fa-calendar-day me-2"></i>Giorno <?php echo $module['day_number']; ?>: <?php echo $module['title']; ?></h2>
                    <p class="mb-0"><?php echo $module['description']; ?></p>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h5><i class="fas fa-book text-primary me-2"></i>Lezioni</h5>
                                    <p class="mb-0">
                                        <strong><?php echo $lesson_stats['completed_lessons'] ?? 0; ?></strong> / 
                                        <?php echo $lesson_stats['total_lessons'] ?? 0; ?> completate
                                    </p>
                                    <small class="text-muted">
                                        <?php echo $lesson_stats['completed_duration'] ?? 0; ?> / 
                                        <?php echo $lesson_stats['total_duration'] ?? 0; ?> minuti
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h5><i class="fas fa-tasks text-success me-2"></i>Esercizi</h5>
                                    <p class="mb-0">
                                        <strong><?php echo $mod_progress['completed_exercises'] ?? 0; ?></strong> / 
                                        <?php echo $mod_progress['total_exercises'] ?? count($exercises); ?> completati
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sezione Lezioni -->
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h3><i class="fas fa-graduation-cap me-2"></i>📚 Lezioni Teoriche</h3>
                </div>
                <div class="card-body">
                    <?php if(empty($lessons)): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Nessuna lezione disponibile per questo modulo.
                        </div>
                    <?php else: ?>
                        <div class="accordion" id="lessonsAccordion">
                            <?php foreach($lessons as $index => $lesson): 
                                $is_completed = false;
                                foreach($lesson_progress as $lp) {
                                    if($lp['id'] == $lesson['id'] && $lp['completed']) {
                                        $is_completed = true;
                                        break;
                                    }
                                }
                            ?>
                                <div class="accordion-item">
                                    <h2 class="accordion-header" id="heading<?php echo $lesson['id']; ?>">
                                        <button class="accordion-button <?php echo $index > 0 ? 'collapsed' : ''; ?>" 
                                                type="button" 
                                                data-bs-toggle="collapse" 
                                                data-bs-target="#collapse<?php echo $lesson['id']; ?>" 
                                                aria-expanded="<?php echo $index == 0 ? 'true' : 'false'; ?>" 
                                                aria-controls="collapse<?php echo $lesson['id']; ?>">
                                            <div class="d-flex justify-content-between align-items-center w-100 me-3">
                                                <span>
                                                    <?php if($is_completed): ?>
                                                        <i class="fas fa-check-circle text-success me-2"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-circle text-muted me-2"></i>
                                                    <?php endif; ?>
                                                    <strong>Lezione <?php echo $lesson['order_number']; ?>:</strong> 
                                                    <?php echo $lesson['title']; ?>
                                                </span>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo $lesson['duration_minutes']; ?> min
                                                </small>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="collapse<?php echo $lesson['id']; ?>" 
                                         class="accordion-collapse collapse <?php echo $index == 0 ? 'show' : ''; ?>" 
                                         aria-labelledby="heading<?php echo $lesson['id']; ?>" 
                                         data-bs-parent="#lessonsAccordion">
                                        <div class="accordion-body">
                                            <div class="lesson-content">
                                                <?php echo $lesson['content']; ?>
                                            </div>
                                            
                                            <?php if($lesson['video_url']): ?>
                                                <div class="mt-3">
                                                    <h6><i class="fas fa-video me-2"></i>Video della lezione</h6>
                                                    <div class="ratio ratio-16x9">
                                                        <iframe src="<?php echo $lesson['video_url']; ?>" 
                                                                allowfullscreen></iframe>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if(!$is_completed): ?>
                                                <form method="POST" class="mt-3">
                                                    <input type="hidden" name="lesson_id" value="<?php echo $lesson['id']; ?>">
                                                    <input type="hidden" name="time_spent" value="<?php echo $lesson['duration_minutes'] * 60; ?>">
                                                    <button type="submit" name="complete_lesson" class="btn btn-success">
                                                        <i class="fas fa-check me-2"></i>Segna come Completata
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <div class="alert alert-success mt-3">
                                                    <i class="fas fa-check-circle me-2"></i>
                                                    Lezione completata!
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sezione Esercizi -->
            <div id="exercises" class="card">
                <div class="card-header bg-success text-white">
                    <h3><i class="fas fa-pencil-alt me-2"></i>✏️ Esercizi Pratici</h3>
                </div>
                <div class="card-body">
                    <?php 
                    $all_lessons_completed = $lessonManager->areAllLessonsCompleted($_SESSION['user_id'], $module_id);
                    ?>
                    
                    <?php if(!$all_lessons_completed && !empty($lessons)): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Attenzione:</strong> Si consiglia di completare tutte le lezioni prima di affrontare gli esercizi.
                        </div>
                    <?php endif; ?>

                    <?php if(empty($exercises)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Nessun esercizio disponibile per questo modulo.
                        </div>
                    <?php else: ?>
                        <?php foreach($exercises as $ex_index => $exercise): ?>
                            <div class="exercise-container mb-4 p-4 border rounded <?php echo $ex_index > 0 ? 'mt-4' : ''; ?>">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-question-circle me-2"></i>
                                    Esercizio <?php echo $ex_index + 1; ?>
                                    <span class="badge bg-<?php echo $exercise['difficulty'] == 'easy' ? 'success' : ($exercise['difficulty'] == 'medium' ? 'warning' : 'danger'); ?>">
                                        <?php echo ucfirst($exercise['difficulty']); ?>
                                    </span>
                                </h5>
                                
                                <form method="POST">
                                    <input type="hidden" name="exercise_id" value="<?php echo $exercise['id']; ?>">
                                    
                                    <?php
                                    $template_file = 'templates/exercises/' . $exercise['template_file'];
                                    if(file_exists($template_file)) {
                                        require_once $template_file;
                                        $render_function = 'render' . str_replace(' ', '', ucwords(str_replace('_', ' ', $exercise['type_name'])));
                                        if(function_exists($render_function)) {
                                            $render_function($exercise, $user_answers[$exercise['id']]);
                                        }
                                    } else {
                                        echo "<p class='text-danger'>Template non trovato per questo tipo di esercizio.</p>";
                                    }
                                    ?>
                                    
                                    <?php if(empty($user_answers[$exercise['id']]) || !end($user_answers[$exercise['id']])['is_correct']): ?>
                                        <button type="submit" class="btn btn-primary mt-3">
                                            <i class="fas fa-paper-plane me-2"></i>Invia Risposta
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Navigazione tra moduli -->
            <div class="