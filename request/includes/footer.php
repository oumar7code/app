</div> <!-- End of main-container -->

    <!-- Footer -->
    <footer class="footer mt-5 py-4 bg-dark text-white">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5 class="footer-heading"><i class="fas fa-university me-2"></i>University Request System</h5>
                    <p>Une plateforme moderne pour la gestion des requêtes universitaires.</p>
                </div>
                <div class="col-md-4">
                    <h5 class="footer-heading">Liens rapides</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="footer-link"><i class="fas fa-angle-right me-1"></i>Accueil</a></li>
                        <?php if (!isLoggedIn()): ?>
                            <li><a href="login.php" class="footer-link"><i class="fas fa-angle-right me-1"></i>Connexion</a></li>
                            <li><a href="register.php" class="footer-link"><i class="fas fa-angle-right me-1"></i>Inscription</a></li>
                        <?php endif; ?>
                        <li><a href="#" class="footer-link"><i class="fas fa-angle-right me-1"></i>À propos</a></li>
                        <li><a href="#" class="footer-link"><i class="fas fa-angle-right me-1"></i>Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5 class="footer-heading">Contact</h5>
                    <address>
                        <p><i class="fas fa-map-marker-alt me-2"></i>Institut Universitaires De Technologies</p>
                        <p><i class="fas fa-phone me-2"></i>+237 695 290 906</p>
                        <p><i class="fas fa-envelope me-2"></i>contact@university.com</p>
                    </address>
                </div>
            </div>
            <hr class="mt-4 mb-3">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0">&copy; <?= date('Y') ?> University Request System. Tous droits réservés.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <ul class="list-inline social-icons mb-0">
                        <li class="list-inline-item"><a href="#"><i class="fab fa-facebook-f"></i></a></li>
                        <li class="list-inline-item"><a href="#"><i class="fab fa-twitter"></i></a></li>
                        <li class="list-inline-item"><a href="#"><i class="fab fa-instagram"></i></a></li>
                        <li class="list-inline-item"><a href="#"><i class="fab fa-linkedin-in"></i></a></li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/scripts.js"></script>
</body>
</html>