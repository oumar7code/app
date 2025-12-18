# Système de Gestion des Demandes Universitaires

Une application web moderne, sécurisée et conviviale pour gérer les demandes des étudiants universitaires et les réponses administratives.

## Fonctionnalités

### Pour les étudiants
- Créer et gérer des comptes étudiants
- Soumettre divers types de demandes (attestations, relevés de notes, etc.)
- Suivre l'état des demandes en temps réel
- Téléverser des documents justificatifs
- Consulter l'historique des demandes

### Pour les administrateurs
- Tableau de bord complet avec analyses
- Traiter les demandes (approuver/rejeter)
- Gérer les comptes utilisateurs
- Exporter les données en CSV
- Suivre les actions administratives

## Technologies utilisées

- **Frontend** : HTML5, CSS3, Bootstrap 5, Chart.js
- **Backend** : PHP 8+
- **Base de données** : MySQL
- **Sécurité** : Protection CSRF, Prévention XSS, Protection contre les injections SQL

## Installation

1. Cloner le dépôt :
    ```
    git clone https://github.com/yourusername/university-request-system.git
    ```

2. Importer la base de données :
    - Créer une base MySQL nommée `Majid`
    - Importer le fichier SQL depuis `supabase/migrations/20250514055321_solitary_swamp.sql`

3. Configurer la connexion à la base :
    - Ouvrir `config/database.php`
    - Mettre à jour les identifiants si nécessaire (par défaut : root/sans mot de passe)

4. Configurer le serveur web :
    - Pointer le serveur web vers le répertoire du projet
    - Vérifier que PHP 8+ est installé



## Structure des fichiers

├── assets/
│ ├── css/
│ ├── js/
│ └── images/
├── config/
├── includes/
├── supabase/
│ └── migrations/
└── uploads/
└── requests/



## Sécurité

- Hachage des mots de passe avec `password_hash()` de PHP
- Protection par token CSRF
- Sanitisation des entrées contre les XSS
- Prévention des injections SQL via requêtes préparées
- Contrôle d'accès basé sur les rôles

## Rôles utilisateurs

### Étudiant
- S'inscrire/se connecter
- Soumettre des demandes
- Suivre l'état des demandes
- Consulter son historique
- Mettre à jour son profil

### Administrateur
- Gérer toutes les demandes
- Traiter les soumissions
- Gérer les comptes utilisateurs
- Consulter les analyses
- Exporter des données




## Support

Pour toute assistance : support@university.com ou ouvrez une issue sur le dépôt.

## Remerciements

- Bootstrap pour l'interface responsive
- Chart.js pour les visualisations
- FontAwesome pour les icônes
- Tous les contributeurs
"# app" 
