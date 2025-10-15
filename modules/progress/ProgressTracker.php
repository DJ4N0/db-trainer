<?php
require_once __DIR__ . '/../../config/database.php';

class ProgressTracker {
    private $conn;
    private $table_progress = "user_progress";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function updateProgress($user_id, $module_id, $exercise_id, $score, $completed = false) {
        // Verifica se esiste già un record
        $check_query = "SELECT id FROM " . $this->table_progress . " 
                        WHERE user_id = :user_id AND exercise_id = :exercise_id";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(":user_id", $user_id);
        $check_stmt->bindParam(":exercise_id", $exercise_id);
        $check_stmt->execute();

        if($check_stmt->rowCount() > 0) {
            // Aggiorna il record esistente
            $query = "UPDATE " . $this->table_progress . " 
                      SET score = :score, attempts = attempts + 1, last_attempt = NOW(), 
                          completed = :completed, completed_at = CASE WHEN :completed = 1 THEN NOW() ELSE completed_at END
                      WHERE user_id = :user_id AND exercise_id = :exercise_id";
        } else {
            // Crea un nuovo record
            $query = "INSERT INTO " . $this->table_progress . " 
                      (user_id, module_id, exercise_id, score, attempts, completed, completed_at) 
                      VALUES (:user_id, :module_id, :exercise_id, :score, 1, :completed, CASE WHEN :completed = 1 THEN NOW() ELSE NULL END)";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":module_id", $module_id);
        $stmt->bindParam(":exercise_id", $exercise_id);
        $stmt->bindParam(":score", $score);
        $stmt->bindParam(":completed", $completed, PDO::PARAM_BOOL);
        return $stmt->execute();
    }

    public function getUserProgress($user_id, $course_id = null) {
        if($course_id) {
            $query = "SELECT up.*, m.day_number, e.title as exercise_title, e.points 
                      FROM " . $this->table_progress . " up
                      LEFT JOIN exercises e ON up.exercise_id = e.id
                      LEFT JOIN modules m ON up.module_id = m.id
                      WHERE up.user_id = :user_id AND m.course_id = :course_id
                      ORDER BY m.day_number, up.exercise_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
            $stmt->bindParam(":course_id", $course_id);
        } else {
            $query = "SELECT up.*, m.day_number, e.title as exercise_title, e.points, m.title as module_title
                      FROM " . $this->table_progress . " up
                      LEFT JOIN exercises e ON up.exercise_id = e.id
                      LEFT JOIN modules m ON up.module_id = m.id
                      WHERE up.user_id = :user_id
                      ORDER BY m.day_number, up.exercise_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":user_id", $user_id);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getModuleProgress($user_id, $module_id) {
        $query = "SELECT COUNT(*) as total_exercises,
                         SUM(CASE WHEN completed = 1 THEN 1 ELSE 0 END) as completed_exercises,
                         AVG(score) as avg_score
                  FROM " . $this->table_progress . " 
                  WHERE user_id = :user_id AND module_id = :module_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":module_id", $module_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getOverallProgress($user_id, $course_id) {
        $query = "SELECT COUNT(DISTINCT e.id) as total_exercises,
                         COUNT(DISTINCT CASE WHEN up.completed = 1 THEN e.id END) as completed_exercises,
                         COUNT(DISTINCT m.id) as total_modules,
                         COUNT(DISTINCT CASE WHEN mod_progress.completed_exercises = mod_progress.total_exercises THEN m.id END) as completed_modules
                  FROM modules m
                  LEFT JOIN exercises e ON m.id = e.module_id AND e.is_active = 1
                  LEFT JOIN user_progress up ON e.id = up.exercise_id AND up.user_id = :user_id
                  LEFT JOIN (
                      SELECT module_id, 
                             COUNT(*) as total_exercises,
                             SUM(CASE WHEN completed = 1 THEN 1 ELSE 0 END) as completed_exercises
                      FROM user_progress 
                      WHERE user_id = :user_id2 
                      GROUP BY module_id
                  ) mod_progress ON m.id = mod_progress.module_id
                  WHERE m.course_id = :course_id AND m.is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":user_id2", $user_id);
        $stmt->bindParam(":course_id", $course_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>