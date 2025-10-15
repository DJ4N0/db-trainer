<?php
require_once __DIR__ . '/../../config/database.php';

class ExerciseManager  {
    private $conn;
    private $table_exercises = "exercises";
    private $table_exercise_types = "exercise_types";
    private $table_user_answers = "user_answers";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getExercisesByModule($module_id) {
        $query = "SELECT e.*, et.name as type_name, et.template_file 
                  FROM " . $this->table_exercises . " e
                  LEFT JOIN " . $this->table_exercise_types . " et ON e.exercise_type_id = et.id
                  WHERE e.module_id = :module_id AND e.is_active = 1
                  ORDER BY e.id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":module_id", $module_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getExercise($exercise_id) {
        $query = "SELECT e.*, et.name as type_name, et.template_file 
                  FROM " . $this->table_exercises . " e
                  LEFT JOIN " . $this->table_exercise_types . " et ON e.exercise_type_id = et.id
                  WHERE e.id = :exercise_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":exercise_id", $exercise_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function submitAnswer($user_id, $exercise_id, $answer_data, $is_correct) {
        $query = "INSERT INTO " . $this->table_user_answers . " 
                  (user_id, exercise_id, answer_data, is_correct) 
                  VALUES (:user_id, :exercise_id, :answer_data, :is_correct)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":exercise_id", $exercise_id);
        $stmt->bindParam(":answer_data", json_encode($answer_data));
        $stmt->bindParam(":is_correct", $is_correct, PDO::PARAM_BOOL);
        return $stmt->execute();
    }

    public function getUserAnswers($user_id, $exercise_id) {
        $query = "SELECT * FROM " . $this->table_user_answers . " 
                  WHERE user_id = :user_id AND exercise_id = :exercise_id 
                  ORDER BY submitted_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":exercise_id", $exercise_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getExerciseTypes() {
        $query = "SELECT * FROM " . $this->table_exercise_types;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>