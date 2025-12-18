<?php 
include_once 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section text-white position-relative">
    <div class="overlay"></div>
    <div class="container py-5">
        <div class="row align-items-center min-vh-75">
            <div class="col-lg-6 py-5 my-5 text-center text-lg-start position-relative">
                <h1 class="display-4 fw-bold mb-4 text-shadow animate__animated animate__fadeInUp">Gestion des Requêtes Universitaires</h1>
                <p class="lead mb-4 text-shadow animate__animated animate__fadeInUp animate__delay-1s">
                    Plateforme moderne pour soumettre et suivre vos demandes administratives en toute simplicité.
                </p>
                <div class="d-flex justify-content-center justify-content-lg-start gap-3 animate__animated animate__fadeInUp animate__delay-2s">
                    <?php if (!isLoggedIn()): ?>
                        <a href="login.php" class="btn btn-primary btn-lg px-4 me-md-2">
                            <i class="fas fa-sign-in-alt me-2"></i>Connexion
                        </a>
                        <a href="register.php" class="btn btn-outline-light btn-lg px-4">
                            <i class="fas fa-user-plus me-2"></i>Inscription
                        </a>
                    <?php else: ?>
                        <?php if (isAdmin()): ?>
                            <a href="admin_dashboard.php" class="btn btn-primary btn-lg px-4 me-md-2">
                                <i class="fas fa-tachometer-alt me-2"></i>Tableau de bord
                            </a>
                        <?php else: ?>
                            <a href="new_request.php" class="btn btn-primary btn-lg px-4 me-md-2">
                                <i class="fas fa-plus-circle me-2"></i>Nouvelle requête
                            </a>
                        <?php endif; ?>
                        <a href="my_requests.php" class="btn btn-outline-light btn-lg px-4">
                            <i class="fas fa-list me-2"></i>Mes requêtes
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-block text-center">
                <img src="assets/images/university-illustration.svg" alt="University Illustration" class="img-fluid animate__animated animate__fadeInRight animate__delay-1s">
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5 features-section">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title display-5 fw-bold">Comment ça fonctionne ?</h2>
            <p class="lead text-muted">Un processus simple en trois étapes</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 feature-card shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-primary text-white mb-3">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <h3 class="card-title h4">1. Créez votre compte</h3>
                        <p class="card-text">Inscrivez-vous avec votre matricule étudiant et vos informations personnelles pour accéder au système.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 feature-card shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-primary text-white mb-3">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h3 class="card-title h4">2. Soumettez votre requête</h3>
                        <p class="card-text">Choisissez le type de requête, ajoutez un titre, une description détaillée et éventuellement une pièce jointe.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 feature-card shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon bg-primary text-white mb-3">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="card-title h4">3. Suivez le traitement</h3>
                        <p class="card-text">Consultez l'état de votre demande à tout moment et recevez une réponse de l'administration.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Request Types Section -->
<section class="py-5 bg-light request-types-section">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title display-5 fw-bold">Types de requêtes</h2>
            <p class="lead text-muted">Découvrez les différentes demandes que vous pouvez effectuer</p>
        </div>
        
        <div class="row row-cols-1 row-cols-md-3 g-4">
            <div class="col">
                <div class="card h-100 request-type-card">
                    <div class="card-body">
                        <div class="request-type-icon">
                            <i class="fas fa-certificate"></i>
                        </div>
                        <h3 class="card-title h5">Attestations</h3>
                        <p class="card-text">Demandez des attestations de scolarité, de réussite ou autres documents officiels.</p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card h-100 request-type-card">
                    <div class="card-body">
                        <div class="request-type-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h3 class="card-title h5">Relevés de notes</h3>
                        <p class="card-text">Obtenez vos relevés de notes pour un semestre ou une année universitaire.</p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card h-100 request-type-card">
                    <div class="card-body">
                        <div class="request-type-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <h3 class="card-title h5">Recours sur notes</h3>
                        <p class="card-text">Demandez une vérification ou un recours concernant une note obtenue.</p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card h-100 request-type-card">
                    <div class="card-body">
                        <div class="request-type-icon">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                        <h3 class="card-title h5">Justifications d'absence</h3>
                        <p class="card-text">Soumettez vos justificatifs d'absence aux cours ou aux examens.</p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card h-100 request-type-card">
                    <div class="card-body">
                        <div class="request-type-icon">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <h3 class="card-title h5">Stages</h3>
                        <p class="card-text">Demandez une convention de stage ou des informations sur les stages.</p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card h-100 request-type-card">
                    <div class="card-body">
                        <div class="request-type-icon">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <h3 class="card-title h5">Autres demandes</h3>
                        <p class="card-text">Pour toute autre demande non listée, utilisez cette catégorie.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-5 testimonials-section">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title display-5 fw-bold">Témoignages</h2>
            <p class="lead text-muted">Ce que disent nos utilisateurs</p>
        </div>
        
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div id="testimonialsCarousel" class="carousel slide" data-bs-ride="carousel">
                    <div class="carousel-inner">
                        <div class="carousel-item active">
                            <div class="testimonial-card p-4 text-center">
                                <div class="testimonial-avatar mb-3">
                                    <img src="assets/images/femme1.jpg" alt="Avatar" class="rounded-circle img-fluid">
                                </div>
                                <p class="testimonial-text mb-3">"Grâce à cette plateforme, j'ai pu obtenir mon attestation de scolarité en un temps record. L'interface est intuitive et le processus très simple."</p>
                                <h5 class="testimonial-name mb-0">Sarah Benali</h5>
                                <p class="testimonial-position text-muted">Étudiante en informatique</p>
                            </div>
                        </div>
                        <div class="carousel-item">
                            <div class="testimonial-card p-4 text-center">
                                <div class="testimonial-avatar mb-3">
                                    <img src="assets/images/homme.jpg" alt="Avatar" class="rounded-circle img-fluid">
                                </div>
                                <p class="testimonial-text mb-3">"Le suivi des requêtes est excellent. J'ai pu suivre l'état de ma demande en temps réel et recevoir une réponse rapidement. Je recommande vivement !"</p>
                                <h5 class="testimonial-name mb-0">Mohamed Kadiri</h5>
                                <p class="testimonial-position text-muted">Étudiant en économie</p>
                            </div>
                        </div>
                        <div class="carousel-item">
                            <div class="testimonial-card p-4 text-center">
                                <div class="testimonial-avatar mb-3">
                                    <img src="assets/images/femme2.jpg" alt="Avatar" class="rounded-circle img-fluid">
                                </div>
                                <p class="testimonial-text mb-3">"En tant que délégué de classe, je trouve ce système très efficace. Il simplifie grandement les démarches administratives pour tous les étudiants."</p>
                                <h5 class="testimonial-name mb-0">Amina Touzani</h5>
                                <p class="testimonial-position text-muted">Étudiante en droit</p>
                            </div>
                        </div>
                    </div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#testimonialsCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#testimonialsCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5 bg-primary text-white cta-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 mx-auto text-center">
                <h2 class="section-title fw-bold mb-4">Prêt à commencer ?</h2>
                <p class="lead mb-4">Créez votre compte dès maintenant et commencez à soumettre vos requêtes en toute simplicité.</p>
                <?php if (!isLoggedIn()): ?>
                    <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                        <a href="register.php" class="btn btn-light btn-lg px-4 me-sm-3">
                            <i class="fas fa-user-plus me-2"></i>Créer un compte
                        </a>
                        <a href="login.php" class="btn btn-outline-light btn-lg px-4">
                            <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                        </a>
                    </div>
                <?php else: ?>
                    <a href="new_request.php" class="btn btn-light btn-lg px-4">
                        <i class="fas fa-plus-circle me-2"></i>Nouvelle requête
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php 
include_once 'includes/footer.php';
?>