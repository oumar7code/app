<?php
include_once 'includes/header.php';

// Check if user is logged in
requireLogin();

// Connect to database
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get user details
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        setFlashMessage('error', 'Erreur de sécurité. Veuillez réessayer.');
        redirect('profile.php');
    }
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        // Get form data
        $nom = $_POST['nom'] ?? '';
        $prenom = $_POST['prenom'] ?? '';
        $email = $_POST['email'] ?? '';
        
        // Validate input
        $errors = [];
        
        if (empty($nom)) {
            $errors[] = 'Le nom est requis.';
        }
        
        if (empty($prenom)) {
            $errors[] = 'Le prénom est requis.';
        }
        
        if (empty($email)) {
            $errors[] = 'L\'email est requis.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Veuillez entrer une adresse email valide.';
        }
        
        // Check if email already exists (excluding current user)
        $query = "SELECT id FROM users WHERE email = :email AND id != :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $errors[] = 'Cette adresse email est déjà utilisée.';
        }
        
        // If no errors, update user
        if (empty($errors)) {
            $query = "UPDATE users SET nom = :nom, prenom = :prenom, email = :email WHERE id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nom', $nom);
            $stmt->bindParam(':prenom', $prenom);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                // Update session variables
                $_SESSION['user_name'] = $prenom . ' ' . $nom;
                $_SESSION['user_email'] = $email;
                
                setFlashMessage('success', 'Profil mis à jour avec succès.');
                redirect('profile.php');
            } else {
                setFlashMessage('error', 'Une erreur est survenue lors de la mise à jour du profil.');
            }
        } else {
            // Set error messages
            setFlashMessage('error', implode('<br>', $errors));
        }
    } elseif ($action === 'change_password') {
        // Get form data
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate input
        $errors = [];
        
        if (empty($current_password)) {
            $errors[] = 'Le mot de passe actuel est requis.';
        }
        
        if (empty($new_password)) {
            $errors[] = 'Le nouveau mot de passe est requis.';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'Le nouveau mot de passe doit comporter au moins 6 caractères.';
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = 'Les nouveaux mots de passe ne correspondent pas.';
        }
        
        // Verify current password
        if (!password_verify($current_password, $user['password'])) {
            $errors[] = 'Le mot de passe actuel est incorrect.';
        }
        
        // If no errors, update password
        if (empty($errors)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $query = "UPDATE users SET password = :password WHERE id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                setFlashMessage('success', 'Mot de passe mis à jour avec succès.');
                redirect('profile.php');
            } else {
                setFlashMessage('error', 'Une erreur est survenue lors de la mise à jour du mot de passe.');
            }
        } else {
            // Set error messages
            setFlashMessage('error', implode('<br>', $errors));
        }
    }
}
?>

<div class="container py-5">
    <h2 class="mb-4"><i class="fas fa-user-circle me-2 text-primary"></i>Mon profil</h2>
    
    <div class="row">
        <div class="col-lg-4 mb-4">
            <!-- User Info Card -->
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Informations</h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="avatar-circle mx-auto mb-3">
                            <span class="avatar-initials"><?= strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)) ?></span>
                        </div>
                        <h5 class="mb-1"><?= escape($user['prenom']) ?> <?= escape($user['nom']) ?></h5>
                        <p class="text-muted mb-0">
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="badge bg-warning">Administrateur</span>
                            <?php else: ?>
                                <span class="badge bg-info">Étudiant</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Matricule:</span>
                            <span class="text-muted"><?= escape($user['matricule']) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Email:</span>
                            <span class="text-muted"><?= escape($user['email']) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Inscrit le:</span>
                            <span class="text-muted"><?= date('d/m/Y', strtotime($user['created_at'])) ?></span>
                        </li>
                    </ul>
                </div>
                <div class="card-footer">
                    <div class="d-grid">
                        <button class="btn btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#editProfileForm" aria-expanded="false" aria-controls="editProfileForm">
                            <i class="fas fa-edit me-2"></i>Modifier mon profil
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <!-- Edit Profile Form (Collapsed by default) -->
            <div class="collapse mb-4" id="editProfileForm">
                <div class="card shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0">Modifier mon profil</h5>
                    </div>
                    <div class="card-body">
                        <form action="profile.php" method="POST" class="needs-validation" novalidate>
                            <!-- CSRF Token -->
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <div class="form-floating mb-3 mb-md-0">
                                        <input type="text" class="form-control" id="nom" name="nom" placeholder="Nom" value="<?= escape($user['nom']) ?>" required>
                                        <label for="nom"><i class="fas fa-user me-2"></i>Nom</label>
                                        <div class="invalid-feedback">Veuillez saisir votre nom.</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="prenom" name="prenom" placeholder="Prénom" value="<?= escape($user['prenom']) ?>" required>
                                        <label for="prenom"><i class="fas fa-user me-2"></i>Prénom</label>
                                        <div class="invalid-feedback">Veuillez saisir votre prénom.</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-floating mb-3">
                                <input type="email" class="form-control" id="email" name="email" placeholder="Email" value="<?= escape($user['email']) ?>" required>
                                <label for="email"><i class="fas fa-envelope me-2"></i>Email</label>
                                <div class="invalid-feedback">Veuillez saisir une adresse email valide.</div>
                            </div>
                            
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="matricule" value="<?= escape($user['matricule']) ?>" readonly>
                                <label for="matricule"><i class="fas fa-id-card me-2"></i>Matricule (non modifiable)</label>
                            </div>
                            
                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#editProfileForm">
                                    <i class="fas fa-times me-2"></i>Annuler
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Enregistrer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Change Password Card -->
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Changer mon mot de passe</h5>
                </div>
                <div class="card-body">
                    <form action="profile.php" method="POST" class="needs-validation" novalidate>
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="current_password" name="current_password" placeholder="Mot de passe actuel" required>
                            <label for="current_password"><i class="fas fa-lock me-2"></i>Mot de passe actuel</label>
                            <div class="invalid-feedback">Veuillez saisir votre mot de passe actuel.</div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-floating mb-3 mb-md-0">
                                    <input type="password" class="form-control" id="new_password" name="new_password" placeholder="Nouveau mot de passe" required>
                                    <label for="new_password"><i class="fas fa-lock me-2"></i>Nouveau mot de passe</label>
                                    <div class="invalid-feedback">Veuillez saisir un nouveau mot de passe (min. 6 caractères).</div>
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
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-key me-2"></i>Changer mon mot de passe
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- User Stats Card -->
            <div class="card shadow-sm mt-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Mes statistiques</h5>
                </div>
                <div class="card-body">
                    <?php
                    // Get request stats for user
                    $query = "SELECT status, COUNT(*) as count FROM requests WHERE user_id = :user_id GROUP BY status";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->execute();
                    $request_counts = [];
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $request_counts[$row['status']] = $row['count'];
                    }
                    
                    // Calculate totals
                    $total_requests = array_sum($request_counts);
                    $pending_count = $request_counts['pending'] ?? 0;
                    $approved_count = $request_counts['approved'] ?? 0;
                    $rejected_count = $request_counts['rejected'] ?? 0;
                    ?>
                    
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center mb-4">
                                <div class="stat-icon bg-info text-white">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                                <h5 class="stat-title mb-1">Total</h5>
                                <p class="stat-value mb-0"><?= $total_requests ?></p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center mb-4">
                                <div class="stat-icon bg-warning text-white">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <h5 class="stat-title mb-1">En attente</h5>
                                <p class="stat-value mb-0"><?= $pending_count ?></p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center mb-4">
                                <div class="stat-icon bg-success text-white">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <h5 class="stat-title mb-1">Validées</h5>
                                <p class="stat-value mb-0"><?= $approved_count ?></p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center mb-4">
                                <div class="stat-icon bg-danger text-white">
                                    <i class="fas fa-times-circle"></i>
                                </div>
                                <h5 class="stat-title mb-1">Rejetées</h5>
                                <p class="stat-value mb-0"><?= $rejected_count ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($total_requests > 0): ?>
                        <div class="text-center mt-3">
                            <a href="my_requests.php" class="btn btn-outline-primary">
                                <i class="fas fa-list me-2"></i>Voir mes requêtes
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center">
                            <p class="mb-3">Vous n'avez pas encore soumis de requêtes.</p>
                            <a href="new_request.php" class="btn btn-primary">
                                <i class="fas fa-plus-circle me-2"></i>Nouvelle requête
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include_once 'includes/footer.php';
?>