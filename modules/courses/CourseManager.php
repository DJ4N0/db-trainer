<?php
require_once __DIR__ . '/../../config/database.php';

class CourseManager {
    private $conn;
    private $table_courses = "courses";
    private $table_modules = "modules";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getActiveCourses() {
        $query = "SELECT * FROM " . $this->table_courses . " WHERE is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCourse($course_id) {
        $query = "SELECT * FROM " . $this->table_courses . " WHERE id = :course_id AND is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":course_id", $course_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getModules($course_id) {
        $query = "SELECT * FROM " . $this->table_modules . " WHERE course_id = :course_id AND is_active = 1 ORDER BY day_number";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":course_id", $course_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getModule($module_id) {
        $query = "SELECT m.*, c.title as course_title FROM " . $this->table_modules . " m 
                  LEFT JOIN courses c ON m.course_id = c.id 
                  WHERE m.id = :module_id AND m.is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":module_id", $module_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getModuleByDay($course_id, $day_number) {
        $query = "SELECT * FROM " . $this->table_modules . " 
                  WHERE course_id = :course_id AND day_number = :day_number AND is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":course_id", $course_id);
        $stmt->bindParam(":day_number", $day_number);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>