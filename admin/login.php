<?php
// ============================================================
//  FICHIER  : admin/login.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Page de connexion pour les administrateurs
//
//  Fonctionnement :
//  1. Si l'admin est déjà connecté → redirige vers dashboard
//  2. Affiche le formulaire de connexion (GET)
//  3. Traite le formulaire (POST) :
//     a. Récupère et nettoie les données
//     b. Cherche l'admin par email en base
//     c. Vérifie le mot de passe avec password_verify()
//     d. Si OK → crée la session et redirige
//     e. Si KO → affiche un message d'erreur générique
// ============================================================


// Démarre la session PHP en premier
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclut la connexion PDO à la base de données
require_once '../config/database.php';


// ------------------------------------------------------------
//  SI DÉJÀ CONNECTÉ → REDIRECTION IMMÉDIATE
//  Inutile d'afficher le login si la session existe déjà
// ------------------------------------------------------------

if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}


// ------------------------------------------------------------
//  VARIABLES D'ÉTAT
//  Initialisées à vide pour éviter les erreurs PHP
// ------------------------------------------------------------

$erreur  = '';   // Message d'erreur à afficher sous le form
$email   = '';   // Email pré-rempli après une tentative ratée
$success = '';   // Message de succès (non utilisé ici mais prévu)


// ------------------------------------------------------------
//  TRAITEMENT DU FORMULAIRE (méthode POST uniquement)
// ------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --------------------------------------------------------
    //  ÉTAPE 1 : Récupérer et nettoyer les données du formulaire
    //
    //  trim()          → supprime les espaces en début/fin
    //  htmlspecialchars() → convertit < > " & en entités HTML
    //                       pour éviter les attaques XSS
    //  strtolower()    → met l'email en minuscules
    //                    (cohérence avec la BDD)
    // --------------------------------------------------------

    $email          = trim($_POST['email'] ?? '');
    $email          = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $email          = strtolower($email);
    $mot_de_passe   = $_POST['mot_de_passe'] ?? '';

    // --------------------------------------------------------
    //  ÉTAPE 2 : Validation basique côté serveur
    //  Ne jamais faire confiance uniquement au HTML/JS
    // --------------------------------------------------------

    if (empty($email) || empty($mot_de_passe)) {

        $erreur = "Veuillez remplir tous les champs.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        // Vérifie que l'email a un format valide
        $erreur = "L'adresse email n'est pas valide.";

    } else {

        // ----------------------------------------------------
        //  ÉTAPE 3 : Rechercher l'admin en base de données
        //
        //  On utilise une requête préparée avec :email
        //  pour éviter les injections SQL.
        //
        //  IMPORTANT : On cherche UNIQUEMENT par email,
        //  pas encore par mot de passe. Le mot de passe est
        //  vérifié séparément avec password_verify() car
        //  il est hashé en base (on ne peut pas le comparer
        //  directement dans la requête SQL).
        // ----------------------------------------------------

        $stmt = $pdo->prepare(
            "SELECT id, nom, email, mot_de_passe
             FROM admins
             WHERE email = :email
             LIMIT 1"
        );

        $stmt->execute([':email' => $email]);

        // Récupère la ligne trouvée (ou false si rien trouvé)
        $admin = $stmt->fetch();


        // ----------------------------------------------------
        //  ÉTAPE 4 : Vérification du mot de passe
        //
        //  password_verify($saisi, $hash_en_base)
        //  → Compare le mot de passe tapé par l'utilisateur
        //    avec le hash stocké en base de données.
        //  → Retourne true si correspondance, false sinon.
        //
        //  On vérifie AUSSI que $admin existe (email trouvé)
        //  pour éviter d'appeler password_verify sur false.
        //
        //  Message d'erreur VOLONTAIREMENT vague :
        //  "Email ou mot de passe incorrect" et non pas
        //  "Email introuvable" — pour ne pas confirmer
        //  à un attaquant que l'email existe en base.
        // ----------------------------------------------------

        if ($admin && password_verify($mot_de_passe, $admin['mot_de_passe'])) {

            // ------------------------------------------------
            //  CONNEXION RÉUSSIE
            //
            //  1. Régénère l'ID de session pour éviter la
            //     fixation de session (attaque session fixation)
            //     Un nouveau ID de session est créé, l'ancien
            //     est invalidé.
            //
            //  2. Stocke les infos de l'admin dans la session
            //
            //  3. Redirige vers le tableau de bord
            // ------------------------------------------------

            // Protège contre la fixation de session
            session_regenerate_id(true);

            // Stocke les infos de l'admin connecté
            $_SESSION['admin_id']    = $admin['id'];
            $_SESSION['admin_nom']   = $admin['nom'];
            $_SESSION['admin_email'] = $admin['email'];

            // Enregistre le timestamp de connexion
            $_SESSION['connecte_le']       = time();
            $_SESSION['derniere_activite'] = time();

            // Redirige vers le tableau de bord
            header('Location: dashboard.php');
            exit();

        } else {

            // Connexion échouée → message générique
            $erreur = "Email ou mot de passe incorrect.";

        }
    }
}


// ------------------------------------------------------------
//  MESSAGES SELON L'ORIGINE DE LA REDIRECTION
//  (définis par les paramètres GET dans l'URL)
// ------------------------------------------------------------

// Redirigé depuis auth.php car pas connecté
if (isset($_GET['redirect'])) {
    $erreur = "Veuillez vous connecter pour accéder à cette page.";
}

// Redirigé depuis auth.php car session expirée
if (isset($_GET['expire'])) {
    $erreur = "Votre session a expiré. Veuillez vous reconnecter.";
}

// Redirigé depuis logout.php après déconnexion
if (isset($_GET['deconnecte'])) {
    $success = "Vous avez été déconnecté avec succès.";
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Admin — Bambey Sérère TV</title>

    <!-- Bootstrap 5 CSS via CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
          rel="stylesheet">

    <style>
        /* -------------------------------------------------- */
        /*  STYLES SPÉCIFIQUES À LA PAGE DE LOGIN             */
        /* -------------------------------------------------- */

        /* Fond de page avec couleur identitaire */
        body {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Carte de connexion */
        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.4);
            overflow: hidden;
            width: 100%;
            max-width: 420px;
        }

        /* En-tête de la carte avec couleur primaire */
        .login-header {
            background: linear-gradient(135deg, #e63946, #c1121f);
            padding: 2rem;
            text-align: center;
            color: white;
        }

        .login-header .logo-icon {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }

        .login-header h1 {
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0;
        }

        .login-header p {
            font-size: 0.85rem;
            opacity: 0.85;
            margin: 0.25rem 0 0;
        }

        /* Corps du formulaire */
        .login-body {
            padding: 2rem;
        }

        /* Champs du formulaire */
        .form-control:focus {
            border-color: #e63946;
            box-shadow: 0 0 0 0.2rem rgba(230, 57, 70, 0.2);
        }

        /* Bouton de connexion */
        .btn-login {
            background: linear-gradient(135deg, #e63946, #c1121f);
            border: none;
            color: white;
            padding: 0.75rem;
            font-weight: 600;
            border-radius: 8px;
            transition: opacity 0.2s;
        }

        .btn-login:hover {
            opacity: 0.9;
            color: white;
        }

        /* Lien retour accueil */
        .back-link {
            text-align: center;
            margin-top: 1rem;
            font-size: 0.85rem;
        }

        .back-link a {
            color: #6c757d;
            text-decoration: none;
        }

        .back-link a:hover {
            color: #e63946;
        }
    </style>
</head>
<body>

    <div class="login-card">

        <!-- En-tête avec logo et titre -->
        <div class="login-header">
            <div class="logo-icon">📺</div>
            <h1>Bambey Sérère TV</h1>
            <p>Espace Administrateur</p>
        </div>

        <!-- Corps avec formulaire -->
        <div class="login-body">

            <h2 class="text-center mb-4 fs-5 fw-semibold text-dark">
                Connexion
            </h2>

            <!-- -------------------------------------------- -->
            <!--  MESSAGE D'ERREUR                            -->
            <!--  Affiché uniquement si $erreur n'est pas vide-->
            <!--  htmlspecialchars() évite le XSS             -->
            <!-- -------------------------------------------- -->
            <?php if (!empty($erreur)) : ?>
                <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <!-- Message de succès (déconnexion réussie) -->
            <?php if (!empty($success)) : ?>
                <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <span><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <!-- -------------------------------------------- -->
            <!--  FORMULAIRE DE CONNEXION                     -->
            <!--  method="POST" → envoie les données en POST  -->
            <!--  action="" → soumet vers la même page        -->
            <!-- -------------------------------------------- -->
            <form method="POST" action="" novalidate>

                <!-- Champ Email -->
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">
                        <i class="bi bi-envelope me-1"></i> Adresse email
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        placeholder="admin@bambeyserere.tv"
                        value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                        required
                        autocomplete="email"
                    >
                    <!-- value pré-remplit l'email si erreur -->
                </div>

                <!-- Champ Mot de passe -->
                <div class="mb-4">
                    <label for="mot_de_passe" class="form-label fw-semibold">
                        <i class="bi bi-lock me-1"></i> Mot de passe
                    </label>

                    <!-- Groupe pour le bouton "afficher/masquer" -->
                    <div class="input-group">
                        <input
                            type="password"
                            id="mot_de_passe"
                            name="mot_de_passe"
                            class="form-control"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                        >
                        <!-- Bouton pour afficher/masquer le mdp -->
                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            id="togglePassword"
                            title="Afficher/masquer le mot de passe"
                        >
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Bouton de soumission -->
                <div class="d-grid">
                    <button type="submit" class="btn btn-login">
                        <i class="bi bi-box-arrow-in-right me-2"></i>
                        Se connecter
                    </button>
                </div>

            </form>

            <!-- Lien retour vers le site public -->
            <div class="back-link mt-3">
                <a href="../public/index.php">
                    <i class="bi bi-arrow-left"></i> Retour au site
                </a>
            </div>

        </div><!-- /.login-body -->

    </div><!-- /.login-card -->


    <!-- Bootstrap 5 JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // ------------------------------------------------
        //  Afficher / Masquer le mot de passe
        //  Clique sur l'icône œil → change type password/text
        // ------------------------------------------------
        document.getElementById('togglePassword').addEventListener('click', function () {
            const input   = document.getElementById('mot_de_passe');
            const eyeIcon = document.getElementById('eyeIcon');

            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.className = 'bi bi-eye-slash';
            } else {
                input.type = 'password';
                eyeIcon.className = 'bi bi-eye';
            }
        });
    </script>

</body>
</html>