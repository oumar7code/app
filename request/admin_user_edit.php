<?php
include_once 'includes/header.php';

// Check if user is admin
requireAdmin();

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    setFlashMessage('error', 'ID utilisateur non spécifié.');
    redirect('admin_users.php');
}

$user_id = $_GET['id'];

// Connect to database
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get user details
$query = "SELECT * FROM users WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    setFlashMessage('error', 'Utilisateur non trouvé.');
    redirect('admin_users.php');
}

$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        setFlashMessage('error', 'Erreur de sécurité. Veuillez réessayer.');
        redirect('admin_user_edit.php?id=' . $user_id);
    }
    
    // Get form data
    $nom = $_POST['nom'] ?? '';
    $prenom = $_POST['prenom'] ?? '';
    $matricule = $_POST['matricule'] ?? '';
    $email = $_POST['email'] ?? '';
    $role = $_POST['role'] ?? '';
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
    }
    
    if (empty($email)) {
        $errors[] = 'L\'email est requis.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Veuillez entrer une adresse email valide.';
    }
    
    if (empty($role)) {
        $errors[] = 'Le rôle est requis.';
    }
    
    // Check if email or matricule already exists (excluding current user)
    $query = "SELECT id FROM users WHERE (email = :email OR matricule = :matricule) AND id != :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':matricule', $matricule);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $errors[] = 'Cette adresse email ou ce matricule est déjà utilisé.';
    }
    
    // Check if password is being changed
    $update_password = false;
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = 'Le mot de passe doit comporter au moins 6 caractères.';
        }
        
        if ($password !== $confirm_password) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }
        
        $update_password = true;
    }
    
    // If no errors, update user
    if (empty($errors)) {
        // Prepare query based on whether password is being updated
        if ($update_password) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $query = "UPDATE users 
                      SET nom = :nom, prenom = :prenom, matricule = :matricule, 
                          email = :email, role = :role, password = :password 
                      WHERE id = :user_id";
        } else {
            $query = "UPDATE users 
                      SET nom = :nom, prenom = :prenom, matricule = :matricule, 
                          email = :email, role = :role 
                      WHERE id = :user_id";
        }
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':nom', $nom);
        $stmt->bindParam(':prenom', $prenom);
        $stmt->bindParam(':matricule', $matricule);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':role', $role);
        
        if ($update_password) {
            $stmt->bindParam(':password', $hashed_password);
        }
        
        $stmt->bindParam(':user_id', $user_id);
        
        if ($stmt->execute()) {
            // Log admin action
            $action = 'update_user';
            $description = "L'administrateur {$_SESSION['user_name']} a modifié l'utilisateur {$prenom} {$nom}";
            logAdminAction($_SESSION['user_id'], $action, $description, 'user', $user_id);
            
            setFlashMessage('success', 'Utilisateur mis à jour avec succès.');
            redirect('admin_user_view.php?id=' . $user_id);
        } else {
            setFlashMessage('error', 'Une erreur est survenue lors de la mise à jour de l\'utilisateur.');
            redirect('admin_user_edit.php?id=' . $user_id);
        }
    } else {
        // Set error messages
        setFlashMessage('error', implode('<br>', $errors));
    }
}
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="mb-4"><i class="fas fa-user-edit me-2 text-primary"></i>Modifier l'utilisateur</h2>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="admin_user_view.php?id=<?= $user_id ?>" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-2"></i>Retour au profil
            </a>
        </div>
    </div>
    
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <form action="admin_user_edit.php?id=<?= $user_id ?>" method="POST" class="needs-validation" novalidate>
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-floating mb-3 mb-md-0">
                            <input type="text" class="form-control" id="nom" name="nom" placeholder="Nom" value="<?= escape($user['nom']) ?>" required>
                            <label for="nom"><i class="fas fa-user me-2"></i>Nom</label>
                            <div class="invalid-feedback">Veuillez saisir le nom.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="prenom" name="prenom" placeholder="Prénom" value="<?= escape($user['prenom']) ?>" required>
                            <label for="prenom"><i class="fas fa-user me-2"></i>Prénom</label>
                            <div class="invalid-feedback">Veuillez saisir le prénom.</div>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="matricule" name="matricule" placeholder="Matricule" value="<?= escape($user['matricule']) ?>" required>
                            <label for="matricule"><i class="fas fa-id-card me-2"></i>Matricule</label>
                            <div class="invalid-feedback">Veuillez saisir le matricule.</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="email" class="form-control" id="email" name="email" placeholder="Email" value="<?= escape($user['email']) ?>" required>
                            <label for="email"><i class="fas fa-envelope me-2"></i>Email</label>
                            <div class="invalid-feedback">Veuillez saisir une adresse email valide.</div>
                        </div>
                    </div>
                </div>
                
                <div class="form-floating mb-3">
                    <select class="form-select" id="role" name="role" required>
                        <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>Étudiant</option>
                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                    </select>
                    <label for="role"><i class="fas fa-user-tag me-2"></i>Rôle</label>
                    <div class="invalid-feedback">Veuillez sélectionner un rôle.</div>
                </div>
                
                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="change_password" onchange="togglePasswordFields()">
                        <label class="form-check-label" for="change_password">Changer le mot de passe</label>
                    </div>
                </div>
                
                <div id="password_fields" style="display: none;">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-floating mb-3 mb-md-0">
                                <input type="password" class="form-control" id="password" name="password" placeholder="Nouveau mot de passe">
                                <label for="password"><i class="fas fa-lock me-2"></i>Nouveau mot de passe</label>
                                <div class="invalid-feedback">Veuillez saisir un mot de passe (min. 6 caractères).</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirmer le mot de passe">
                                <label for="confirm_password"><i class="fas fa-lock me-2"></i>Confirmer</label>
                                <div class="invalid-feedback">Les mots de passe doivent correspondre.</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="admin_user_view.php?id=<?= $user_id ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-2"></i>Annuler
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function togglePasswordFields() {
    const changePassword = document.getElementById('change_password');
    const passwordFields = document.getElementById('password_fields');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    if (changePassword.checked) {
        passwordFields.style.display = 'block';
        passwordInput.setAttribute('required', 'required');
        confirmPasswordInput.setAttribute('required', 'required');
    } else {
        passwordFields.style.display = 'none';
        passwordInput.removeAttribute('required');
        confirmPasswordInput.removeAttribute('required');
    }
}
</script>

<?php
include_once 'includes/footer.php';
?>