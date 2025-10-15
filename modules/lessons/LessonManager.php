<?php
require_once __DIR__ . '/../../config/database.php';

class LessonManager {
    private $conn;
    private $table_lessons = "lessons";
    private $table_lesson_progress = "lesson_progress";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Ottieni tutte le lezioni di un modulo
    public function getLessonsByModule($module_id) {
        $query = "SELECT * FROM " . $this->table_lessons . " 
                  WHERE module_id = :module_id AND is_active = 1 
                  ORDER BY order_number";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":module_id", $module_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ottieni una singola lezione
    public function getLesson($lesson_id) {
        $query = "SELECT l.*, m.title as module_title, m.day_number 
                  FROM " . $this->table_lessons . " l
                  LEFT JOIN modules m ON l.module_id = m.id
                  WHERE l.id = :lesson_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":lesson_id", $lesson_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Segna una lezione come completata
    public function markLessonComplete($user_id, $lesson_id, $time_spent = 0) {
        // Verifica se esiste già un record
        $check_query = "SELECT id FROM " . $this->table_lesson_progress . " 
                        WHERE user_id = :user_id AND lesson_id = :lesson_id";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(":user_id", $user_id);
        $check_stmt->bindParam(":lesson_id", $lesson_id);
        $check_stmt->execute();

        if($check_stmt->rowCount() > 0) {
            // Aggiorna
            $query = "UPDATE " . $this->table_lesson_progress . " 
                      SET completed = 1, completed_at = NOW(), time_spent = :time_spent
                      WHERE user_id = :user_id AND lesson_id = :lesson_id";
        } else {
            // Inserisci
            $query = "INSERT INTO " . $this->table_lesson_progress . " 
                      (user_id, lesson_id, completed, completed_at, time_spent) 
                      VALUES (:user_id, :lesson_id, 1, NOW(), :time_spent)";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":lesson_id", $lesson_id);
        $stmt->bindParam(":time_spent", $time_spent);
        return $stmt->execute();
    }

    // Ottieni il progresso delle lezioni per un utente in un modulo
    public function getUserLessonProgress($user_id, $module_id) {
        $query = "SELECT l.id, l.title, l.order_number, 
                         COALESCE(lp.completed, 0) as completed,
                         lp.completed_at, lp.time_spent
                  FROM " . $this->table_lessons . " l
                  LEFT JOIN " . $this->table_lesson_progress . " lp 
                      ON l.id = lp.lesson_id AND lp.user_id = :user_id
                  WHERE l.module_id = :module_id AND l.is_active = 1
                  ORDER BY l.order_number";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":module_id", $module_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Verifica se tutte le lezioni di un modulo sono completate
    public function areAllLessonsCompleted($user_id, $module_id) {
        $query = "SELECT COUNT(*) as total_lessons,
                         SUM(CASE WHEN lp.completed = 1 THEN 1 ELSE 0 END) as completed_lessons
                  FROM " . $this->table_lessons . " l
                  LEFT JOIN " . $this->table_lesson_progress . " lp 
                      ON l.id = lp.lesson_id AND lp.user_id = :user_id
                  WHERE l.module_id = :module_id AND l.is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":module_id", $module_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['total_lessons'] > 0 && 
               $result['total_lessons'] == $result['completed_lessons'];
    }

    // Statistiche lezioni per un modulo
    public function getModuleLessonStats($user_id, $module_id) {
        $query = "SELECT 
                    COUNT(*) as total_lessons,
                    SUM(CASE WHEN lp.completed = 1 THEN 1 ELSE 0 END) as completed_lessons,
                    SUM(l.duration_minutes) as total_duration,
                    SUM(CASE WHEN lp.completed = 1 THEN l.duration_minutes ELSE 0 END) as completed_duration
                  FROM " . $this->table_lessons . " l
                  LEFT JOIN " . $this->table_lesson_progress . " lp 
                      ON l.id = lp.lesson_id AND lp.user_id = :user_id
                  WHERE l.module_id = :module_id AND l.is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":module_id", $module_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>