<?php
// ============================================================
//  FICHIER MODÈLE : config/database.example.php
//  
//  ➡️  Copiez ce fichier en "database.php"
//  ➡️  Remplissez vos vraies informations
//  ➡️  Ne jamais mettre database.php sur GitHub !
// ============================================================

define('DB_HOST',    'localhost');
define('DB_NAME',    'bambey_serere_tv');
define('DB_USER',    'VOTRE_UTILISATEUR');
define('DB_PASS',    'VOTRE_MOT_DE_PASSE');
define('DB_PORT',    '3306');
define('DB_CHARSET', 'utf8mb4');

$dsn = "mysql:"
     . "host="    . DB_HOST    . ";"
     . "port="    . DB_PORT    . ";"
     . "dbname="  . DB_NAME    . ";"
     . "charset=" . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log("Erreur de connexion BDD : " . $e->getMessage());
    die("Une erreur est survenue. Veuillez réessayer plus tard.");
}
