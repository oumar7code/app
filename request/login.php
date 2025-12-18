<?php
include_once 'includes/header.php';

// Check if user is already logged in
if (isLoggedIn()) {
    redirect('index.php');
}

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        setFlashMessage('error', 'Erreur de sécurité. Veuillez réessayer.');
        redirect('login.php');
    }
    
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Validate input
    if (empty($email) || empty($password)) {
        setFlashMessage('error', 'Veuillez remplir tous les champs.');
        redirect('login.php');
    }
    
    // Connect to database
    require_once 'config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if user exists
    $query = "SELECT id, matricule, nom, prenom, email, password, role FROM users WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() === 1) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_matricule'] = $user['matricule'];
            $_SESSION['user_name'] = $user['prenom'] . ' ' . $user['nom'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            // Redirect based on role
            if ($user['role'] === 'admin') {
                setFlashMessage('success', 'Bienvenue sur votre tableau de bord administrateur.');
                redirect('admin_dashboard.php');
            } else {
                setFlashMessage('success', 'Connexion réussie. Bienvenue ' . $user['prenom'] . '!');
                redirect('index.php');
            }
        } else {
            setFlashMessage('error', 'Identifiants incorrects. Veuillez réessayer.');
            redirect('login.php');
        }
    } else {
        setFlashMessage('error', 'Identifiants incorrects. Veuillez réessayer.');
        redirect('login.php');
    }
}
?>

<div class="row justify-content-center mt-5 pt-5">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-lg border-0 rounded-lg">
            <div class="card-header bg-gradient-primary-to-secondary text-white text-center py-4">
                <h2 class="fs-4 fw-bold mb-0"><i class="fas fa-sign-in-alt me-2"></i>Connexion</h2>
            </div>
            <div class="card-body p-4 p-md-5">
                <form action="login.php" method="POST" class="needs-validation" novalidate>
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="email" name="email" placeholder="nom@exemple.com" required>
                        <label for="email"><i class="fas fa-envelope me-2"></i>Adresse email</label>
                        <div class="invalid-feedback">Veuillez saisir votre adresse email.</div>
                    </div>
                    
                    <div class="form-floating mb-3">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Mot de passe" required>
                        <label for="password"><i class="fas fa-lock me-2"></i>Mot de passe</label>
                        <div class="invalid-feedback">Veuillez saisir votre mot de passe.</div>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Se souvenir de moi</label>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                        </button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center py-3">
                <div class="small">
                    <p>Vous n'avez pas de compte ? <a href="register.php" class="link-primary">S'inscrire</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include_once 'includes/footer.php';
?>