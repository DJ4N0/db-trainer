<?php
session_start();
require_once 'config/database.php';
require_once 'modules/auth/Auth.php';
require_once 'modules/courses/CourseManager.php';
require_once 'modules/lessons/LessonManager.php';
require_once 'modules/progress/ProgressTracker.php';

$auth = new Auth();
if(!$auth->isLoggedIn()) {
    header("Location: modules/auth/login.php");
    exit;
}

$courseManager = new CourseManager();
$lessonManager = new LessonManager();
$progressTracker = new ProgressTracker();

$courses = $courseManager->getActiveCourses();
$main_course = $courses[0] ?? null;

if($main_course) {
    $overall_progress = $progressTracker->getOverallProgress($_SESSION['user_id'], $main_course['id']);
    $modules = $courseManager->getModules($main_course['id']);
    
    // Calcola progresso totale lezioni
    $total_lessons = 0;
    $completed_lessons = 0;
    
    foreach($modules as $module) {
        $lesson_stats = $lessonManager->getModuleLessonStats($_SESSION['user_id'], $module['id']);
        $total_lessons += $lesson_stats['total_lessons'] ?? 0;
        $completed_lessons += $lesson_stats['completed_lessons'] ?? 0;
    }
}

include 'templates/header.php';
?>

<div class="container mt-4">
    <!-- Header Dashboard -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-gradient" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="card-body  p-4">
                    <h2 class="mb-2">
                        <i class="fas fa-rocket me-2"></i>
                        Benvenuto, <?php echo $_SESSION['username']; ?>! 👋
                    </h2>
                    <p class="mb-0 lead">Continua il tuo percorso di apprendimento sui database relazionali</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Colonna principale -->
        <div class="col-md-8">
            <?php if($main_course): ?>
                <!-- Statistiche Generali -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-chart-line me-2"></i>Il Tuo Progresso</h4>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <!-- Lezioni -->
                            <div class="col-md-6">
                                <div class="card h-100 border-info">
                                    <div class="card-body text-center">
                                        <i class="fas fa-book fa-3x text-info mb-3"></i>
                                        <h3 class="mb-0"><?php echo $completed_lessons; ?> / <?php echo $total_lessons; ?></h3>
                                        <p class="text-muted mb-2">Lezioni Completate</p>
                                        <div class="progress" style="height: 10px;">
                                            <?php 
                                            $lesson_percentage = $total_lessons > 0 ? ($completed_lessons / $total_lessons) * 100 : 0;
                                            ?>
                                            <div class="progress-bar bg-info" style="width: <?php echo $lesson_percentage; ?>%"></div>
                                        </div>
                                        <small class="text-muted"><?php echo round($lesson_percentage); ?>%</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Esercizi -->
                            <div class="col-md-6">
                                <div class="card h-100 border-success">
                                    <div class="card-body text-center">
                                        <i class="fas fa-tasks fa-3x text-success mb-3"></i>
                                        <h3 class="mb-0"><?php echo $overall_progress['completed_exercises'] ?? 0; ?> / <?php echo $overall_progress['total_exercises'] ?? 0; ?></h3>
                                        <p class="text-muted mb-2">Esercizi Completati</p>
                                        <div class="progress" style="height: 10px;">
                                            <?php 
                                            $exercise_percentage = ($overall_progress['total_exercises'] ?? 0) > 0 ? 
                                                (($overall_progress['completed_exercises'] ?? 0) / ($overall_progress['total_exercises'] ?? 1)) * 100 : 0;
                                            ?>
                                            <div class="progress-bar bg-success" style="width: <?php echo $exercise_percentage; ?>%"></div>
                                        </div>
                                        <small class="text-muted"><?php echo round($exercise_percentage); ?>%</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Moduli -->
                            <div class="col-md-6">
                                <div class="card h-100 border-warning">
                                    <div class="card-body text-center">
                                        <i class="fas fa-calendar-check fa-3x text-warning mb-3"></i>
                                        <h3 class="mb-0"><?php echo $overall_progress['completed_modules'] ?? 0; ?> / <?php echo $overall_progress['total_modules'] ?? 0; ?></h3>
                                        <p class="text-muted mb-2">Moduli Completati</p>
                                        <div class="progress" style="height: 10px;">
                                            <?php 
                                            $module_percentage = ($overall_progress['total_modules'] ?? 0) > 0 ? 
                                                (($overall_progress['completed_modules'] ?? 0) / ($overall_progress['total_modules'] ?? 1)) * 100 : 0;
                                            ?>
                                            <div class="progress-bar bg-warning" style="width: <?php echo $module_percentage; ?>%"></div>
                                        </div>
                                        <small class="text-muted"><?php echo round($module_percentage); ?>%</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Progresso Complessivo -->
                            <div class="col-md-6">
                                <div class="card h-100 border-primary">
                                    <div class="card-body text-center">
                                        <i class="fas fa-trophy fa-3x text-primary mb-3"></i>
                                        <?php 
                                        $total_items = $total_lessons + ($overall_progress['total_exercises'] ?? 0);
                                        $completed_items = $completed_lessons + ($overall_progress['completed_exercises'] ?? 0);
                                        $total_percentage = $total_items > 0 ? ($completed_items / $total_items) * 100 : 0;
                                        ?>
                                        <h3 class="mb-0"><?php echo round($total_percentage); ?>%</h3>
                                        <p class="text-muted mb-2">Progresso Totale</p>
                                        <div class="progress" style="height: 10px;">
                                            <div class="progress-bar bg-primary" style="width: <?php echo $total_percentage; ?>%"></div>
                                        </div>
                                        <small class="text-muted"><?php echo $completed_items; ?> / <?php echo $total_items; ?> attività</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Lista Moduli -->
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h4 class="mb-0"><i class="fas fa-list-ol me-2"></i>Percorso di Apprendimento</h4>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach($modules as $module): 
                                $mod_progress = $progressTracker->getModuleProgress($_SESSION['user_id'], $module['id']);
                                $lesson_stats = $lessonManager->getModuleLessonStats($_SESSION['user_id'], $module['id']);
                                
                                $module_lessons_complete = ($lesson_stats['total_lessons'] ?? 0) > 0 && 
                                    ($lesson_stats['completed_lessons'] ?? 0) == ($lesson_stats['total_lessons'] ?? 0);
                                $module_exercises_complete = ($mod_progress['total_exercises'] ?? 0) > 0 && 
                                    ($mod_progress['completed_exercises'] ?? 0) == ($mod_progress['total_exercises'] ?? 0);
                                $module_complete = $module_lessons_complete && $module_exercises_complete;
                            ?>
                                <div class="list-group-item list-group-item-action p-3">
                                    <div class="row align-items-center">
                                        <div class="col-md-8">
                                            <h5 class="mb-1">
                                                <?php if($module_complete): ?>
                                                    <i class="fas fa-check-circle text-success me-2"></i>
                                                <?php else: ?>
                                                    <i class="far fa-circle text-muted me-2"></i>
                                                <?php endif; ?>
                                                Giorno <?php echo $module['day_number']; ?>: <?php echo $module['title']; ?>
                                            </h5>
                                            <p class="mb-2 text-muted"><?php echo $module['description']; ?></p>
                                            
                                            <!-- Progress bars -->
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <small class="text-muted">
                                                        <i class="fas fa-book me-1"></i>
                                                        Lezioni: <?php echo $lesson_stats['completed_lessons'] ?? 0; ?>/<?php echo $lesson_stats['total_lessons'] ?? 0; ?>
                                                    </small>
                                                    <div class="progress" style="height: 6px;">
                                                        <?php 
                                                        $l_perc = ($lesson_stats['total_lessons'] ?? 0) > 0 ? 
                                                            (($lesson_stats['completed_lessons'] ?? 0) / ($lesson_stats['total_lessons'] ?? 1)) * 100 : 0;
                                                        ?>
                                                        <div class="progress-bar bg-info" style="width: <?php echo $l_perc; ?>%"></div>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <small class="text-muted">
                                                        <i class="fas fa-tasks me-1"></i>
                                                        Esercizi: <?php echo $mod_progress['completed_exercises'] ?? 0; ?>/<?php echo $mod_progress['total_exercises'] ?? 0; ?>
                                                    </small>
                                                    <div class="progress" style="height: 6px;">
                                                        <?php 
                                                        $e_perc = ($mod_progress['total_exercises'] ?? 0) > 0 ? 
                                                            (($mod_progress['completed_exercises'] ?? 0) / ($mod_progress['total_exercises'] ?? 1)) * 100 : 0;
                                                        ?>
                                                        <div class="progress-bar bg-success" style="width: <?php echo $e_perc; ?>%"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <a href="module.php?id=<?php echo $module['id']; ?>" class="btn btn-primary">
                                                <?php if($module_complete): ?>
                                                                                                       <i class="fas fa-redo me-2"></i>Rivedi
                                                <?php else: ?>
                                                    <i class="fas fa-play me-2"></i>Continua
                                                <?php endif; ?>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-info-circle me-2"></i>
                    Nessun corso attivo disponibile al momento.
                </div>
            <?php endif; ?>
        </div>

        <!-- Colonna laterale -->
        <div class="col-md-4">
            <!-- Progressi recenti -->
            <div class="card mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="fas fa-history me-2"></i>Progressi Recenti</h5>
                </div>
                <div class="card-body">
                    <?php
                    $recent_progress = $progressTracker->getUserProgress($_SESSION['user_id'], $main_course['id'] ?? null);
                    $recent_progress = array_slice($recent_progress, -5);
                    ?>
                    <?php if($recent_progress): ?>
                        <?php foreach($recent_progress as $progress): ?>
                            <div class="d-flex mb-3 align-items-center">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-<?php echo $progress['completed'] ? 'check-circle text-success' : 'clock text-warning'; ?> fa-lg"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <strong><?php echo htmlspecialchars($progress['exercise_title']); ?></strong><br>
                                    <small class="text-muted">
                                        Giorno <?php echo $progress['day_number']; ?> –
                                        Punteggio: <?php echo $progress['score']; ?>/<?php echo $progress['points']; ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted mb-0">Nessun progresso recente.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Info corso -->
            <?php if(!empty($main_course)): ?>
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Informazioni Corso</h5>
                </div>
                <div class="card-body">
                    <h6 class="fw-bold"><?php echo htmlspecialchars($main_course['title']); ?></h6>
                    <p class="text-muted mb-3"><?php echo htmlspecialchars($main_course['description']); ?></p>
                    <p class="mb-1"><strong>Durata:</strong> <?php echo htmlspecialchars($main_course['duration'] ?? 'N/A'); ?> giorni</p>
                    <p class="mb-1"><strong>Livello:</strong> <?php echo htmlspecialchars(isset($main_course['level']) ? ucfirst($main_course['level']) : 'N/A'); ?></p>
                    <p class="mb-0"><strong>Ultimo aggiornamento:</strong> <?php echo htmlspecialchars(isset($main_course['updated_at']) ? date('d/m/Y', strtotime($main_course['updated_at'])) : 'N/A'); ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>
