<?php
session_start();
require_once 'config/database.php';
require_once 'modules/auth/Auth.php';
require_once 'modules/courses/CourseManager.php';
require_once 'modules/progress/ProgressTracker.php';

$auth = new Auth();
if(!$auth->isLoggedIn()) {
    header("Location: modules/auth/login.php");
    exit;
}

$courseManager = new CourseManager();
$progressTracker = new ProgressTracker();

$courses = $courseManager->getActiveCourses();
$main_course = $courses[0] ?? null;

if($main_course) {
    $overall_progress = $progressTracker->getOverallProgress($_SESSION['user_id'], $main_course['id']);
    $modules = $courseManager->getModules($main_course['id']);
}

include 'templates/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h3>Dashboard - <?php echo $_SESSION['username']; ?></h3>
                </div>
                <div class="card-body">
                    <?php if($main_course): ?>
                        <div class="progress mb-4" style="height: 25px;">
                            <?php 
                            $percentage = $overall_progress['total_exercises'] > 0 ? 
                                ($overall_progress['completed_exercises'] / $overall_progress['total_exercises']) * 100 : 0;
                            ?>
                            <div class="progress-bar bg-success" role="progressbar" 
                                 style="width: <?php echo $percentage; ?>%;" 
                                 aria-valuenow="<?php echo $percentage; ?>" aria-valuemin="0" aria-valuemax="100">
                                <?php echo round($percentage); ?>%
                            </div>
                        </div>
                        
                        <div class="row text-center mb-4">
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h5><?php echo $overall_progress['completed_exercises'] ?? 0; ?></h5>
                                        <small>Esercizi Completati</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h5><?php echo $overall_progress['total_exercises'] ?? 0; ?></h5>
                                        <small>Esercizi Totali</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h5><?php echo $overall_progress['completed_modules'] ?? 0; ?></h5>
                                        <small>Moduli Completati</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h5><?php echo $overall_progress['total_modules'] ?? 0; ?></h5>
                                        <small>Moduli Totali</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <h4>Prossimi Moduli</h4>
                        <div class="list-group">
                            <?php foreach($modules as $module): 
                                $mod_progress = $progressTracker->getModuleProgress($_SESSION['user_id'], $module['id']);
                            ?>
                                <a href="module.php?id=<?php echo $module['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h5 class="mb-1">Giorno <?php echo $module['day_number']; ?>: <?php echo $module['title']; ?></h5>
                                        <?php if($mod_progress && $mod_progress['total_exercises'] > 0): ?>
                                            <span class="badge bg-<?php echo $mod_progress['completed_exercises'] == $mod_progress['total_exercises'] ? 'success' : 'warning'; ?>">
                                                <?php echo $mod_progress['completed_exercises']; ?>/<?php echo $mod_progress['total_exercises']; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="mb-1"><?php echo $module['description']; ?></p>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p>Nessun corso attivo al momento.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5>Progressi Recenti</h5>
                </div>
                <div class="card-body">
                    <?php
                    $recent_progress = $progressTracker->getUserProgress($_SESSION['user_id'], $main_course['id'] ?? null);
                    $recent_progress = array_slice($recent_progress, -5); // Ultimi 5
                    ?>
                    <?php if($recent_progress): ?>
                        <?php foreach($recent_progress as $progress): ?>
                            <div class="d-flex mb-2">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-<?php echo $progress['completed'] ? 'check-circle text-success' : 'clock text-warning'; ?>"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <small><?php echo $progress['exercise_title']; ?></small><br>
                                    <small class="text-muted">Giorno <?php echo $progress['day_number']; ?> - Punteggio: <?php echo $progress['score']; ?>/<?php echo $progress['points']; ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">Nessun progresso recente.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>