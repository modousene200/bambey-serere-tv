<?php
// ============================================================
//  FICHIER  : admin/logout.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Déconnexion sécurisée de l'administrateur
//
//  Fonctionnement :
//  1. Démarre la session existante
//  2. Vide toutes les variables de session ($_SESSION)
//  3. Supprime le cookie de session du navigateur
//  4. Détruit la session côté serveur
//  5. Redirige vers la page de login avec confirmation
//
//  ⚠️  Ce fichier ne contient AUCUN affichage HTML
//      Il agit uniquement puis redirige.
//
//  Appel depuis un lien dans le menu admin :
//      <a href="logout.php">Se déconnecter</a>
// ============================================================


// Démarre ou reprend la session PHP
// Nécessaire pour pouvoir accéder à $_SESSION et la détruire
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// ------------------------------------------------------------
//  ÉTAPE 1 : Vider toutes les variables de session
//
//  session_unset() supprime TOUTES les variables stockées
//  dans $_SESSION (admin_id, admin_nom, admin_email, etc.)
//  Après cette ligne, $_SESSION est un tableau vide.
// ------------------------------------------------------------

session_unset();


// ------------------------------------------------------------
//  ÉTAPE 2 : Supprimer le cookie de session du navigateur
//
//  PHP identifie chaque session grâce à un cookie
//  nommé PHPSESSID dans le navigateur de l'utilisateur.
//
//  Pour déconnecter proprement, on doit aussi supprimer
//  ce cookie côté client en lui donnant une date
//  d'expiration dans le passé (time() - 3600).
//
//  session_get_cookie_params() récupère la configuration
//  actuelle des cookies de session (chemin, domaine, etc.)
//  pour respecter les mêmes paramètres lors de la suppression.
// ------------------------------------------------------------

if (ini_get("session.use_cookies")) {

    // Récupère les paramètres du cookie de session actuel
    $params = session_get_cookie_params();

    // Écrase le cookie avec une date d'expiration passée
    // Cela demande au navigateur de supprimer le cookie
    setcookie(
        session_name(),          // Nom du cookie (PHPSESSID)
        '',                      // Valeur vide
        time() - 3600,           // Expiration : 1h dans le passé
        $params['path'],         // Chemin du cookie
        $params['domain'],       // Domaine du cookie
        $params['secure'],       // HTTPS uniquement ou non
        $params['httponly']      // Inaccessible via JavaScript
    );
}


// ------------------------------------------------------------
//  ÉTAPE 3 : Détruire la session côté SERVEUR
//
//  session_destroy() supprime le fichier de session
//  stocké sur le serveur (dans /tmp/ par défaut).
//
//  Sans cette étape, la session existerait encore côté
//  serveur même si le cookie est supprimé côté client.
//  Un attaquant connaissant l'ID de session pourrait
//  encore l'utiliser.
// ------------------------------------------------------------

session_destroy();


// ------------------------------------------------------------
//  ÉTAPE 4 : Redirection vers la page de login
//
//  Le paramètre ?deconnecte=1 permet à login.php
//  d'afficher un message de confirmation :
//  "Vous avez été déconnecté avec succès."
// ------------------------------------------------------------

header('Location: login.php?deconnecte=1');
exit(); // Toujours après header() pour stopper l'exécution


// ============================================================
//  RÉSUMÉ DES ÉTAPES DE DÉCONNEXION :
//
//  1. session_start()     → reprend la session existante
//  2. session_unset()     → vide $_SESSION[]
//  3. setcookie(...)      → supprime le cookie navigateur
//  4. session_destroy()   → supprime la session serveur
//  5. header('Location')  → redirige vers login.php
//  6. exit()              → arrête le script PHP
// ============================================================