<?php
session_start();
require_once 'config/database.php';
require_once 'modules/auth/Auth.php';
require_once 'modules/courses/CourseManager.php';
require_once 'modules/exercises/ExerciseManager.php';
require_once 'modules/progress/ProgressTracker.php';

// Controlla autenticazione
$auth = new Auth();
if(!$auth->isLoggedIn()) {
    header("Location: modules/auth/login.php");
    exit;
}

$courseManager = new CourseManager();
$exerciseManager = new ExerciseManager();
$progressTracker = new ProgressTracker();

$module_id = $_GET['id'] ?? 1;
$module = $courseManager->getModule($module_id);
$exercises = $exerciseManager->getExercisesByModule($module_id);

if(!$module) {
    header("Location: dashboard.php");
    exit;
}

// Gestione invio risposte
if($_POST && isset($_POST['exercise_id'])) {
    $exercise_id = $_POST['exercise_id'];
    $exercise = $exerciseManager->getExercise($exercise_id);
    
    if($exercise) {
        // Carica il template appropriato per la verifica
        $template_file = 'templates/exercises/' . $exercise['template_file'];
        if(file_exists($template_file)) {
            require_once $template_file;
            $check_function = 'check' . str_replace(' ', '', ucwords(str_replace('_', ' ', $exercise['type_name']))) . 'Answer';
            
            if(function_exists($check_function)) {
                $is_correct = $check_function($exercise, $_POST['answer_' . $exercise_id]);
                $score = $is_correct ? $exercise['points'] : 0;
                
                // Salva la risposta
                $exerciseManager->submitAnswer($_SESSION['user_id'], $exercise_id, $_POST['answer_' . $exercise_id], $is_correct);
                
                // Aggiorna il progresso
                $progressTracker->updateProgress($_SESSION['user_id'], $module_id, $exercise_id, $score, $is_correct);
            }
        }
    }
    
    header("Location: module.php?id=" . $module_id);
    exit;
}

// Carica le risposte dell'utente
$user_answers = [];
foreach($exercises as $exercise) {
    $user_answers[$exercise['id']] = $exerciseManager->getUserAnswers($_SESSION['user_id'], $exercise['id']);
}

include 'templates/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-3">
            <div class="card">
                <div class="card-header">
                    <h5>Moduli</h5>
                </div>
                <div class="list-group list-group-flush">
                    <?php
                    $modules = $courseManager->getModules($module['course_id']);
                    foreach($modules as $mod): 
                        $mod_progress = $progressTracker->getModuleProgress($_SESSION['user_id'], $mod['id']);
                    ?>
                        <a href="module.php?id=<?php echo $mod['id']; ?>" 
                           class="list-group-item list-group-item-action <?php echo $mod['id'] == $module_id ? 'active' : ''; ?>">
                            Giorno <?php echo $mod['day_number']; ?>: <?php echo $mod['title']; ?>
                            <?php if($mod_progress && $mod_progress['total_exercises'] > 0): ?>
                                <span class="badge bg-<?php echo $mod_progress['completed_exercises'] == $mod_progress['total_exercises'] ? 'success' : 'warning'; ?> float-end">
                                    <?php echo $mod_progress['completed_exercises']; ?>/<?php echo $mod_progress['total_exercises']; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-9">
            <div class="card">
                <div class="card-header">
                    <h2>Giorno <?php echo $module['day_number']; ?>: <?php echo $module['title']; ?></h2>
                    <p class="text-muted"><?php echo $module['description']; ?></p>
                </div>
                <div class="card-body">
                    <?php if($module['content']): ?>
                        <div class="module-content mb-4">
                            <?php echo $module['content']; ?>
                        </div>
                    <?php endif; ?>
                    
                    <h4>Esercizi</h4>
                    <?php foreach($exercises as $exercise): ?>
                        <div class="exercise-container mb-4 p-3 border rounded">
                            <?php
                            $template_file = 'templates/exercises/' . $exercise['template_file'];
                            if(file_exists($template_file)) {
                                require_once $template_file;
                                $render_function = 'render' . str_replace(' ', '', ucwords(str_replace('_', ' ', $exercise['type_name'])));
                                if(function_exists($render_function)) {
                                    $render_function($exercise, $user_answers[$exercise['id']]);
                                }
                            } else {
                                echo "<p>Template non trovato per questo tipo di esercizio.</p>";
                            }
                            ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>