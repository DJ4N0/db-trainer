<?php
echo "Testing paths...<br>";

// Test database connection
try {
    require_once 'config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    if($conn) {
        echo "✅ Database connection successful<br>";
    } else {
        echo "❌ Database connection failed<br>";
    }
} catch(Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test class loading
try {
    require_once 'config/autoload.php';
    $auth = new Auth();
    echo "✅ Auth class loaded successfully<br>";
} catch(Exception $e) {
    echo "❌ Auth class error: " . $e->getMessage() . "<br>";
}

// Test file paths
$files_to_check = [
    'config/database.php',
    'modules/auth/Auth.php',
    'modules/courses/CourseManager.php',
    'modules/exercises/ExerciseManager.php',
    'modules/progress/ProgressTracker.php'
];

foreach($files_to_check as $file) {
    if(file_exists($file)) {
        echo "✅ $file exists<br>";
    } else {
        echo "❌ $file missing<br>";
    }
}
?>