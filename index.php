<?php
session_start();
require_once 'config/database.php';
require_once 'modules/auth/Auth.php';

$auth = new Auth();

// Se l'utente è già loggato, reindirizza alla dashboard
if($auth->isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

// Gestione del login
$error = '';
if($_POST && isset($_POST['username']) && isset($_POST['password'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if($auth->login($username, $password)) {
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Username o password errati";
    }
}

// Gestione della registrazione
if($_POST && isset($_POST['register_username'])) {
    $username = $_POST['register_username'];
    $email = $_POST['register_email'];
    $password = $_POST['register_password'];
    $confirm_password = $_POST['confirm_password'];

    if($password !== $confirm_password) {
        $error = "Le password non coincidono";
    } else {
        if($auth->register($username, $email, $password)) {
            // Auto-login dopo la registrazione
            if($auth->login($username, $password)) {
                header("Location: dashboard.php");
                exit;
            }
        } else {
            $error = "Errore durante la registrazione. Username o email già esistenti.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Database Trainer - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-8 col-lg-6">
                <!-- Header -->
                <div class="text-center mb-5">
                    <h1 class="display-4 text-primary fw-bold">
                        <i class="fas fa-database me-3"></i>Database Trainer
                    </h1>
                    <p class="lead text-muted">Impara i database relazionali con un percorso guidato di 10 giorni</p>
                </div>

                <div class="row g-4">
                    <!-- Login Form -->
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h4 class="mb-0"><i class="fas fa-sign-in-alt me-2"></i>Accedi</h4>
                            </div>
                            <div class="card-body">
                                <?php if($error && !isset($_POST['register_username'])): ?>
                                    <div class="alert alert-danger"><?php echo $error; ?></div>
                                <?php endif; ?>
                                
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Username</label>
                                        <input type="text" name="username" class="form-control" required 
                                               value="<?php echo $_POST['username'] ?? ''; ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <input type="password" name="password" class="form-control" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-sign-in-alt me-2"></i>Accedi
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Register Form -->
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-success text-white">
                                <h4 class="mb-0"><i class="fas fa-user-plus me-2"></i>Registrati</h4>
                            </div>
                            <div class="card-body">
                                <?php if($error && isset($_POST['register_username'])): ?>
                                    <div class="alert alert-danger"><?php echo $error; ?></div>
                                <?php endif; ?>
                                
                                <form method="POST">
                                    <div class="mb-3">
                                        <label class="form-label">Username</label>
                                        <input type="text" name="register_username" class="form-control" required
                                               value="<?php echo $_POST['register_username'] ?? ''; ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="register_email" class="form-control" required
                                               value="<?php echo $_POST['register_email'] ?? ''; ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <input type="password" name="register_password" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Conferma Password</label>
                                        <input type="password" name="confirm_password" class="form-control" required>
                                    </div>
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fas fa-user-plus me-2"></i>Registrati
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Informazioni sul corso -->
                <div class="card mt-4">
                    <div class="card-body text-center">
                        <h5 class="card-title">Cosa imparerai</h5>
                        <div class="row mt-3">
                            <div class="col-md-3">
                                <i class="fas fa-table fa-2x text-primary mb-2"></i>
                                <p class="mb-0"><small>Modello Relazionale</small></p>
                            </div>
                            <div class="col-md-3">
                                <i class="fas fa-code fa-2x text-success mb-2"></i>
                                <p class="mb-0"><small>SQL Avanzato</small></p>
                            </div>
                            <div class="col-md-3">
                                <i class="fas fa-sitemap fa-2x text-info mb-2"></i>
                                <p class="mb-0"><small>Normalizzazione</small></p>
                            </div>
                            <div class="col-md-3">
                                <i class="fas fa-bolt fa-2x text-warning mb-2"></i>
                                <p class="mb-0"><small>Ottimizzazione</small></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>