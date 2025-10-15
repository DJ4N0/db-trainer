<?php
session_start();
require_once 'config/database.php';
require_once 'modules/auth/Auth.php';
require_once 'modules/lessons/LessonManager.php';
require_once 'modules/courses/CourseManager.php';

$auth = new Auth();
if(!$auth->isLoggedIn()) {
    header("Location: modules/auth/login.php");
    exit;
}

$lessonManager = new LessonManager();
$courseManager = new CourseManager();

$lesson_id = $_GET['id'] ?? 1;
$lesson = $lessonManager->getLesson($lesson_id);

if(!$lesson) {
    header("Location: dashboard.php");
    exit;
}

// Ottieni tutte le lezioni del modulo per la navigazione
$module_lessons = $lessonManager->getLessonsByModule($lesson['module_id']);
$lesson_progress = $lessonManager->getUserLessonProgress($_SESSION['user_id'], $lesson['module_id']);

// Trova lezione precedente e successiva
$prev_lesson = null;
$next_lesson = null;
$current_index = -1;

foreach($module_lessons as $i => $ml) {
    if($ml['id'] == $lesson_id) {
        $current_index = $i;
        if($i > 0) {
            $prev_lesson = $module_lessons[$i - 1];
        }
        if($i < count($module_lessons) - 1) {
            $next_lesson = $module_lessons[$i + 1];
        }
        break;
    }
}

// Verifica se la lezione è completata
$is_completed = false;
foreach($lesson_progress as $lp) {
    if($lp['id'] == $lesson_id && $lp['completed']) {
        $is_completed = true;
        break;
    }
}

// Gestione completamento
if($_POST && isset($_POST['complete_lesson'])) {
    $time_spent = $_POST['time_spent'] ?? 0;
    $lessonManager->markLessonComplete($_SESSION['user_id'], $lesson_id, $time_spent);
    header("Location: lesson.php?id=" . $lesson_id);
    exit;
}

include 'templates/header.php';
?>

<div class="container mt-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="module.php?id=<?php echo $lesson['module_id']; ?>">
                Giorno <?php echo $lesson['day_number']; ?>: <?php echo $lesson['module_title']; ?>
            </a></li>
            <li class="breadcrumb-item active"><?php echo $lesson['title']; ?></li>
        </ol>
    </nav>

    <div class="row">
        <!-- Sidebar con indice lezioni -->
        <div class="col-md-3">
            <div class="card sticky-top" style="top: 20px;">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-list me-2"></i>Lezioni del Modulo</h6>
                </div>
                <div class="list-group list-group-flush">
                    <?php foreach($module_lessons as $ml): 
                        $ml_completed = false;
                        foreach($lesson_progress as $lp) {
                            if($lp['id'] == $ml['id'] && $lp['completed']) {
                                $ml_completed = true;
                                break;
                            }
                        }
                    ?>
                        <a href="lesson.php?id=<?php echo $ml['id']; ?>" 
                           class="list-group-item list-group-item-action <?php echo $ml['id'] == $lesson_id ? 'active' : ''; ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <?php if($ml_completed): ?>
                                        <i class="fas fa-check-circle text-success me-2"></i>
                                    <?php else: ?>
                                        <i class="far fa-circle text-muted me-2"></i>
                                    <?php endif; ?>
                                    <small><?php echo $ml['order_number']; ?>. <?php echo $ml['title']; ?></small>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-clock"></i> <?php echo $ml['duration_minutes']; ?>m
                                </small>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="card-footer">
                    <a href="module.php?id=<?php echo $lesson['module_id']; ?>#exercises" class="btn btn-sm btn-success w-100">
                        <i class="fas fa-tasks me-2"></i>Vai agli Esercizi
                    </a>
                </div>
            </div>
        </div>

        <!-- Contenuto della lezione -->
        <div class="col-md-9">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h3 class="mb-0">
                                <i class="fas fa-book-open me-2"></i>
                                Lezione <?php echo $lesson['order_number']; ?>: <?php echo $lesson['title']; ?>
                            </h3>
                            <small>
                                <i class="fas fa-calendar me-1"></i>
                                Giorno <?php echo $lesson['day_number']; ?> - <?php echo $lesson['module_title']; ?>
                            </small>
                        </div>
                        <div>
                            <?php if($is_completed): ?>
                                <span class="badge bg-success">
                                    <i class="fas fa-check-circle me-1"></i>Completata
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning">
                                    <i class="fas fa-clock me-1"></i>In corso
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Informazioni lezione -->
                    <div class="alert alert-light border">
                        <div class="row">
                            <div class="col-md-6">
                                <i class="fas fa-clock text-primary me-2"></i>
                                <strong>Durata stimata:</strong> <?php echo $lesson['duration_minutes']; ?> minuti
                            </div>
                            <div class="col-md-6 text-end">
                                <i class="fas fa-layer-group text-success me-2"></i>
                                <strong>Lezione <?php echo $current_index + 1; ?> di <?php echo count($module_lessons); ?></strong>
                            </div>
                        </div>
                    </div>

                    <!-- Contenuto della lezione -->
                    <div class="lesson-content-full mt-4">
                        <?php echo $lesson['content']; ?>
                    </div>

                    <!-- Video (se presente) -->
                    <?php if($lesson['video_url']): ?>
                        <div class="mt-4">
                            <h5><i class="fas fa-video text-danger me-2"></i>Video della Lezione</h5>
                            <div class="ratio ratio-16x9">
                                <iframe src="<?php echo $lesson['video_url']; ?>" 
                                        allowfullscreen></iframe>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Note dello studente -->
                    <div class="mt-4">
                        <h5><i class="fas fa-sticky-note text-warning me-2"></i>Le Tue Note</h5>
                        <textarea class="form-control" rows="4" 
                                  placeholder="Scrivi qui i tuoi appunti personali..." 
                                  id="studentNotes"></textarea>
                        <button class="btn btn-sm btn-outline-primary mt-2" onclick="saveNotes()">
                            <i class="fas fa-save me-1"></i>Salva Note
                        </button>
                    </div>

                    <!-- Pulsante completamento -->
                    <?php if(!$is_completed): ?>
                        <div class="mt-4 p-3 bg-light border rounded">
                            <h6><i class="fas fa-trophy text-warning me-2"></i>Completa questa lezione</h6>
                            <p class="mb-3">Hai terminato lo studio di questa lezione? Segna come completata per tracciare i tuoi progressi.</p>
                            <form method="POST" id="completeForm">
                                <input type="hidden" name="lesson_id" value="<?php echo $lesson_id; ?>">
                                <input type="hidden" name="time_spent" id="timeSpent" value="0">
                                <button type="submit" name="complete_lesson" class="btn btn-success">
                                    <i class="fas fa-check-circle me-2"></i>Segna come Completata
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success mt-4">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Ottimo lavoro!</strong> Hai completato questa lezione.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Navigazione -->
                <div class="card-footer bg-light">
                    <div class="d-flex justify-content-between">
                        <?php if($prev_lesson): ?>
                            <a href="lesson.php?id=<?php echo $prev_lesson['id']; ?>" class="btn btn-outline-primary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Lezione Precedente
                            </a>
                        <?php else: ?>
                            <a href="module.php?id=<?php echo $lesson['module_id']; ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Torna al Modulo
                            </a>
                        <?php endif; ?>

                        <?php if($next_lesson): ?>
                            <a href="lesson.php?id=<?php echo $next_lesson['id']; ?>" class="btn btn-primary">
                                Prossima Lezione
                                <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        <?php else: ?>
                            <a href="module.php?id=<?php echo $lesson['module_id']; ?>#exercises" class="btn btn-success">
                                Vai agli Esercizi
                                <i class="fas fa-tasks ms-2"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.lesson-content-full {
    font-size: 1.05rem;
    line-height: 1.8;
}

.lesson-content-full h4 {
    color: #0d6efd;
    margin-top: 2rem;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #e9ecef;
}

.lesson-content-full h5 {
    color: #495057;
    margin-top: 1.5rem;
    margin-bottom: 1rem;
}

.lesson-content-full .sql-code {
    background-color: #1e1e1e;
    color: #f8f8f2;
    font-family: "Consolas", "Monaco", monospace;
    border-radius: 8px;
    padding: 1.5rem;
    overflow-x: auto;
    margin: 1.5rem 0;
}

.lesson-content-full .alert {
    border-left: 4px solid;
}

.lesson-content-full .alert-info {
    border-left-color: #0dcaf0;
}

.lesson-content-full .alert-warning {
    border-left-color: #ffc107;
}

.lesson-content-full ul, .lesson-content-full ol {
    margin-left: 2rem;
    margin-bottom: 1rem;
}

.lesson-content-full li {
    margin-bottom: 0.5rem;
}

.lesson-content-full strong {
    color: #212529;
}

.lesson-content-full code {
    background-color: #f8f9fa;
    padding: 0.2rem 0.4rem;
    border-radius: 4px;
    color: #d63384;
}

.lesson-content-full pre code {
    background-color: transparent;
    padding: 0;
    color: #f8f8f2;
}
</style>

<script>
// Timer per tracciare il tempo speso
let startTime = Date.now();

window.addEventListener('beforeunload', function() {
    const timeSpent = Math.floor((Date.now() - startTime) / 1000);
    document.getElementById('timeSpent').value = timeSpent;
});

// Salvataggio note
function saveNotes() {
    const notes = document.getElementById('studentNotes').value;
    // In una implementazione reale, salveresti le note nel database
    alert('Note salvate con successo!');
}

// Carica le note salvate (se esistono)
window.addEventListener('DOMContentLoaded', function() {
    // In una implementazione reale, caricheresti le note dal database
});
</script>

<?php include 'templates/footer.php'; ?>