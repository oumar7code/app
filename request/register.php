<?php
include_once 'includes/header.php';

// Check if user is already logged in
if (isLoggedIn()) {
    redirect('index.php');
}

// Process registration form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        setFlashMessage('error', 'Erreur de sécurité. Veuillez réessayer.');
        redirect('register.php');
    }
    
    // Get form data
    $nom = $_POST['nom'] ?? '';
    $prenom = $_POST['prenom'] ?? '';
    $matricule = $_POST['matricule'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate input
    $errors = [];
    
    if (empty($nom)) {
        $errors[] = 'Le nom est requis.';
    }
    
    if (empty($prenom)) {
        $errors[] = 'Le prénom est requis.';
    }
    
    if (empty($matricule)) {
        $errors[] = 'Le matricule est requis.';
    } elseif (strlen($matricule) < 5) {
        $errors[] = 'Le matricule doit comporter au moins 5 caractères.';
    }
    
    if (empty($email)) {
        $errors[] = 'L\'email est requis.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Veuillez entrer une adresse email valide.';
    }
    
    if (empty($password)) {
        $errors[] = 'Le mot de passe est requis.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Le mot de passe doit comporter au moins 6 caractères.';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }
    
    // If no errors, proceed with registration
    if (empty($errors)) {
        // Connect to database
        require_once 'config/database.php';
        $database = new Database();
        $db = $database->getConnection();
        
        // Check if email or matricule already exists
        $query = "SELECT id FROM users WHERE email = :email OR matricule = :matricule";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':matricule', $matricule);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            setFlashMessage('error', 'Cette adresse email ou ce matricule est déjà utilisé.');
            redirect('register.php');
        }
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $query = "INSERT INTO users (nom, prenom, matricule, email, password, role) 
                  VALUES (:nom, :prenom, :matricule, :email, :password, 'user')";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':nom', $nom);
        $stmt->bindParam(':prenom', $prenom);
        $stmt->bindParam(':matricule', $matricule);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashed_password);
        
        if ($stmt->execute()) {
            setFlashMessage('success', 'Compte créé avec succès! Vous pouvez maintenant vous connecter.');
            redirect('login.php');
        } else {
            setFlashMessage('error', 'Une erreur est survenue lors de la création du compte. Veuillez réessayer.');
            redirect('register.php');
        }
    } else {
        // Set error messages
        setFlashMessage('error', implode('<br>', $errors));
        redirect('register.php');
    }
}
?>

<div class="row justify-content-center mt-5 pt-5">
    <div class="col-md-8 col-lg-6">
        <div class="card shadow-lg border-0 rounded-lg">
            <div class="card-header bg-gradient-primary-to-secondary text-white text-center py-4">
                <h2 class="fs-4 fw-bold mb-0"><i class="fas fa-user-plus me-2"></i>Inscription</h2>
            </div>
            <div class="card-body p-4">
                <form action="register.php" method="POST" class="needs-validation" novalidate>
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-floating mb-3 mb-md-0">
                                <input type="text" class="form-control" id="nom" name="nom" placeholder="Nom" required>
                                <label for="nom"><i class="fas fa-user me-2"></i>Nom</label>
                                <div class="invalid-feedback">Veuillez saisir votre nom.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="text" class="form-control" id="prenom" name="prenom" placeholder="Prénom" required>
                                <label for="prenom"><i class="fas fa-user me-2"></i>Prénom</label>
                                <div class="invalid-feedback">Veuillez saisir votre prénom.</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="matricule" name="matricule" placeholder="Matricule" required>
                        <label for="matricule"><i class="fas fa-id-card me-2"></i>Matricule</label>
                        <div class="invalid-feedback">Veuillez saisir votre matricule étudiant.</div>
                    </div>
                    
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="email" name="email" placeholder="nom@exemple.com" required>
                        <label for="email"><i class="fas fa-envelope me-2"></i>Adresse email</label>
                        <div class="invalid-feedback">Veuillez saisir une adresse email valide.</div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-floating mb-3 mb-md-0">
                                <input type="password" class="form-control" id="password" name="password" placeholder="Mot de passe" required>
                                <label for="password"><i class="fas fa-lock me-2"></i>Mot de passe</label>
                                <div class="invalid-feedback">Veuillez saisir un mot de passe (min. 6 caractères).</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirmer le mot de passe" required>
                                <label for="confirm_password"><i class="fas fa-lock me-2"></i>Confirmer</label>
                                <div class="invalid-feedback">Les mots de passe doivent correspondre.</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="agree" name="agree" required>
                        <label class="form-check-label" for="agree">
                            J'accepte les <a href="#" class="link-primary">conditions d'utilisation</a> et la <a href="#" class="link-primary">politique de confidentialité</a>.
                        </label>
                        <div class="invalid-feedback">Vous devez accepter les conditions pour continuer.</div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-user-plus me-2"></i>Créer un compte
                        </button>
                    </div>
                </form>
            </div>
            <div class="card-footer text-center py-3">
                <div class="small">
                    <p>Vous avez déjà un compte ? <a href="login.php" class="link-primary">Se connecter</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include_once 'includes/footer.php';
?>