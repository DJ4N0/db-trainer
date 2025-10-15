<?php
// Autoloader semplice per le classi
spl_autoload_register(function ($class_name) {
    $directories = [
        __DIR__ . '/../modules/auth/',
        __DIR__ . '/../modules/courses/',
        __DIR__ . '/../modules/exercises/',
        __DIR__ . '/../modules/progress/'
    ];
    
    foreach ($directories as $directory) {
        $file = $directory . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Includi la configurazione
require_once 'config.php';
require_once 'database.php';
?>