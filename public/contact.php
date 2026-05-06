<?php
// ============================================================
//  FICHIER  : public/contact.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Page de contact exceptionnelle
//
//  Sections :
//  - Hero
//  - Infos de contact (4 blocs)
//  - Formulaire de contact sécurisé (PDO + validation)
//  - FAQ (questions fréquentes sur la chaîne et le site)
//  - Réseaux sociaux
//  - Footer
// ============================================================

require_once '../config/database.php';
require_once '../config/infos.php';

$page_courante = "contact.php";

// ── Variables de retour formulaire ──
$success  = '';
$erreurs  = [];
$form_nom    = '';
$form_email  = '';
$form_sujet  = '';
$form_message= '';

// ============================================================
//  TRAITEMENT DU FORMULAIRE (POST)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Récupération et nettoyage
    $form_nom     = trim($_POST['nom']     ?? '');
    $form_email   = trim($_POST['email']   ?? '');
    $form_sujet   = trim($_POST['sujet']   ?? '');
    $form_message = trim($_POST['message'] ?? '');

    // 2. Validation côté serveur
    if (empty($form_nom)) {
        $erreurs['nom'] = 'Votre nom est requis.';
    } elseif (mb_strlen($form_nom) < 2) {
        $erreurs['nom'] = 'Le nom doit contenir au moins 2 caractères.';
    }

    if (empty($form_email)) {
        $erreurs['email'] = 'Votre adresse email est requise.';
    } elseif (!filter_var($form_email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'L\'adresse email n\'est pas valide.';
    }

    if (empty($form_message)) {
        $erreurs['message'] = 'Votre message est requis.';
    } elseif (mb_strlen($form_message) < 10) {
        $erreurs['message'] = 'Le message doit contenir au moins 10 caractères.';
    }

    // Anti-spam simple : honeypot (champ caché qui ne doit pas être rempli)
    if (!empty($_POST['website'])) {
        // Bot détecté → on fait semblant de valider mais on n'insère rien
        $success = 'Merci pour votre message ! Nous vous répondrons dans les plus brefs délais.';
        goto fin_traitement;
    }

    // 3. Si aucune erreur → insertion en base
    if (empty($erreurs)) {

        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        $stmt = $pdo->prepare(
            "INSERT INTO messages_contact (nom, email, sujet, message, statut, ip_expediteur)
             VALUES (:nom, :email, :sujet, :message, 'non_lu', :ip)"
        );

        $stmt->execute([
            ':nom'    => htmlspecialchars($form_nom,     ENT_QUOTES, 'UTF-8'),
            ':email'  => htmlspecialchars($form_email,   ENT_QUOTES, 'UTF-8'),
            ':sujet'  => htmlspecialchars($form_sujet,   ENT_QUOTES, 'UTF-8'),
            ':message'=> htmlspecialchars($form_message, ENT_QUOTES, 'UTF-8'),
            ':ip'     => $ip,
        ]);

        $success = 'Merci pour votre message ! Nous vous répondrons dans les plus brefs délais.';

        // Réinitialise les champs après succès
        $form_nom = $form_email = $form_sujet = $form_message = '';
    }
}

fin_traitement:

// ============================================================
//  FAQ — Questions / Réponses
// ============================================================
$faqs = [
    [
        'question' => 'Qu\'est-ce que Bambey Sérère TV (BSTV) ?',
        'reponse'  => 'Bambey Sérère TV est une chaîne audiovisuelle communautaire dédiée à la culture, à l\'histoire et aux événements de la communauté Sérère de Bambey et du Sénégal. Nous produisons des vidéos, des reportages et des actualités pour valoriser le patrimoine Sérère.',
        'icone'    => 'bi-tv-fill',
    ],
    [
        'question' => 'Comment puis-je regarder vos vidéos ?',
        'reponse'  => 'Toutes nos vidéos sont disponibles gratuitement sur notre site dans la section "Vidéos". Elles sont également publiées sur notre chaîne YouTube. Il suffit de cliquer sur le bouton play pour les visionner directement.',
        'icone'    => 'bi-play-circle-fill',
    ],
    [
        'question' => 'Comment soumettre un événement à couvrir ?',
        'reponse'  => 'Vous pouvez nous contacter via ce formulaire en précisant dans le sujet "Couverture événement". Notre équipe éditoriale étudiera votre demande et vous répondra dans les 48 heures.',
        'icone'    => 'bi-calendar-event-fill',
    ],
    [
        'question' => 'Comment proposer un partenariat avec BSTV ?',
        'reponse'  => 'Pour tout partenariat (sponsoring, collaboration, co-production), envoyez-nous un message via ce formulaire avec le sujet "Partenariat". Vous pouvez aussi nous écrire directement à ' . CONTACT_EMAIL . '.',
        'icone'    => 'bi-handshake-fill',
    ],
    [
        'question' => 'Puis-je rejoindre l\'équipe de BSTV ?',
        'reponse'  => 'Oui ! Nous accueillons toujours des journalistes, caméramen, monteurs vidéo et bénévoles passionnés de culture Sérère. Envoyez-nous votre candidature avec votre profil et vos motivations via le formulaire.',
        'icone'    => 'bi-people-fill',
    ],
    [
        'question' => 'Comment signaler un problème technique sur le site ?',
        'reponse'  => 'Si vous rencontrez un bug, une vidéo qui ne se charge pas ou tout autre problème technique, utilisez ce formulaire avec le sujet "Problème technique" et décrivez le problème ainsi que votre navigateur et appareil.',
        'icone'    => 'bi-bug-fill',
    ],
    [
        'question' => 'Vos contenus sont-ils accessibles en dehors du Sénégal ?',
        'reponse'  => 'Absolument ! Notre site et nos vidéos sont accessibles partout dans le monde. Nous visons particulièrement la diaspora Sérère en Europe, en Amérique et dans le reste du monde.',
        'icone'    => 'bi-globe2',
    ],
    [
        'question' => 'Comment s\'abonner aux actualités de BSTV ?',
        'reponse'  => 'Suivez-nous sur nos réseaux sociaux (Facebook, YouTube, Instagram, TikTok) pour ne rien manquer de nos publications. Vous recevrez les nouvelles vidéos, actualités et événements en temps réel.',
        'icone'    => 'bi-bell-fill',
    ],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact — Bambey Sérère TV</title>
    <meta name="description" content="Contactez Bambey Sérère TV — partenariat, couverture événement, questions ou suggestions.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        /* ── Variables logo ── */
        :root {
            --bleu       : #1E6FD9;
            --bleu-fonce : #1455A8;
            --bleu-clair : #3D8EF0;
            --bleu-pale  : #EAF2FF;
            --rouge      : #D42B2B;
            --rouge-fonce: #A81E1E;
            --noir       : #0A0A0A;
            --gris-sombre: #141824;
            --gris-clair : #F2F5FB;
            --blanc      : #FFFFFF;
            --bordure    : #E2E8F5;
            --texte-titre: #0D1225;
            --texte-corps: #374060;
            --texte-sec  : #6B7A99;
            --texte-muted: #9BAABE;
        }

        /* ── Blocs infos contact ── */
        .contact-info-wrap {
            display       : flex;
            flex-direction: column;
            gap           : 18px;
        }

        .info-bloc {
            background   : var(--blanc);
            border-radius: 14px;
            padding      : 22px 22px 22px 20px;
            display      : flex;
            align-items  : center;
            gap          : 18px;
            border       : 1px solid var(--bordure);
            transition   : transform 0.25s, box-shadow 0.25s, border-color 0.25s;
        }

        .info-bloc:hover {
            transform   : translateX(6px);
            box-shadow  : 0 6px 22px rgba(30,111,217,0.1);
            border-color: var(--bleu);
        }

        .info-bloc-icon {
            width          : 52px;
            height         : 52px;
            border-radius  : 12px;
            display        : flex;
            align-items    : center;
            justify-content: center;
            font-size      : 1.3rem;
            flex-shrink    : 0;
            color          : var(--blanc);
        }

        .info-bloc-icon.bleu  { background: linear-gradient(135deg, var(--bleu), var(--bleu-clair)); box-shadow: 0 4px 16px rgba(30,111,217,0.35); }
        .info-bloc-icon.rouge { background: linear-gradient(135deg, var(--rouge), var(--rouge-fonce)); box-shadow: 0 4px 16px rgba(212,43,43,0.35); }
        .info-bloc-icon.vert  { background: linear-gradient(135deg, #16A34A, #22C55E); box-shadow: 0 4px 16px rgba(22,163,74,0.35); }
        .info-bloc-icon.orange{ background: linear-gradient(135deg, #D97706, #F59E0B); box-shadow: 0 4px 16px rgba(217,119,6,0.35); }

        .info-bloc-content h4 {
            font-family   : 'Oswald', sans-serif;
            font-size     : 0.82rem;
            font-weight   : 600;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color         : var(--texte-muted);
            margin-bottom : 3px;
        }

        .info-bloc-content p,
        .info-bloc-content a {
            font-size      : 0.96rem;
            font-weight    : 600;
            color          : var(--texte-titre);
            text-decoration: none;
            margin         : 0;
            transition     : color 0.2s;
        }

        .info-bloc-content a:hover { color: var(--bleu); }

        .info-bloc-content small {
            display  : block;
            font-size: 0.78rem;
            color    : var(--texte-muted);
            margin-top: 2px;
        }

        /* ── Formulaire ── */
        .form-wrap {
            background   : var(--blanc);
            border-radius: 20px;
            padding      : 48px;
            border       : 1px solid var(--bordure);
            box-shadow   : 0 8px 40px rgba(30,111,217,0.07);
            position     : relative;
            overflow     : hidden;
        }

        /* Décoration coins formulaire */
        .form-wrap::before {
            content      : '';
            position     : absolute;
            top          : 0;
            left         : 0;
            right        : 0;
            height       : 4px;
            background   : linear-gradient(90deg, var(--bleu), var(--rouge));
        }

        .form-wrap::after {
            content      : '';
            position     : absolute;
            bottom       : -80px;
            right        : -80px;
            width        : 200px;
            height       : 200px;
            border-radius: 50%;
            background   : radial-gradient(circle, rgba(30,111,217,0.05), transparent 70%);
            pointer-events: none;
        }

        .form-section-title {
            font-family  : 'Oswald', sans-serif;
            font-size    : 1.7rem;
            font-weight  : 700;
            color        : var(--texte-titre);
            margin-bottom: 6px;
        }

        .form-section-sub {
            font-size    : 0.9rem;
            color        : var(--texte-sec);
            margin-bottom: 32px;
        }

        /* Groupes de champ */
        .field-group { margin-bottom: 22px; }

        .field-label {
            font-family   : 'Oswald', sans-serif;
            font-size     : 0.82rem;
            font-weight   : 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color         : var(--texte-titre);
            margin-bottom : 7px;
            display       : flex;
            align-items   : center;
            gap           : 6px;
        }

        .field-label .bi { color: var(--bleu); font-size: 0.85rem; }

        .field-label .required {
            color    : var(--rouge);
            font-size: 0.9rem;
            margin-left: 2px;
        }

        /* Input + Textarea */
        .field-input {
            width        : 100%;
            border       : 2px solid var(--bordure);
            border-radius: 10px;
            padding      : 12px 16px;
            font-size    : 0.96rem;
            font-family  : 'Source Sans 3', sans-serif;
            color        : var(--texte-titre);
            background   : #FAFBFF;
            transition   : border-color 0.22s, box-shadow 0.22s, background 0.22s;
            outline      : none;
        }

        .field-input:focus {
            border-color: var(--bleu);
            background  : var(--blanc);
            box-shadow  : 0 0 0 4px rgba(30,111,217,0.1);
        }

        .field-input.is-error {
            border-color: var(--rouge);
            background  : #FFF8F8;
        }

        .field-input.is-error:focus {
            box-shadow: 0 0 0 4px rgba(212,43,43,0.1);
        }

        .field-input::placeholder { color: #B0BAD0; }

        textarea.field-input {
            resize    : vertical;
            min-height: 150px;
        }

        select.field-input { cursor: pointer; appearance: none; }

        /* Icône déroulant select */
        .select-wrap { position: relative; }

        .select-wrap::after {
            content    : '\F282';
            font-family: 'bootstrap-icons';
            position   : absolute;
            right      : 14px;
            top        : 50%;
            transform  : translateY(-50%);
            color      : var(--bleu);
            font-size  : 1rem;
            pointer-events: none;
        }

        /* Message d'erreur champ */
        .field-error {
            font-size  : 0.8rem;
            color      : var(--rouge);
            margin-top : 5px;
            display    : flex;
            align-items: center;
            gap        : 4px;
        }

        /* Alerte succès / erreur global */
        .alert-bstv {
            border-radius: 10px;
            padding      : 16px 20px;
            font-size    : 0.92rem;
            display      : flex;
            align-items  : flex-start;
            gap          : 12px;
            margin-bottom: 28px;
            border       : none;
        }

        .alert-bstv .bi { font-size: 1.3rem; flex-shrink: 0; margin-top: 1px; }

        .alert-bstv.success {
            background : rgba(30,111,217,0.08);
            color      : var(--bleu);
            border-left: 5px solid var(--bleu);
        }

        .alert-bstv.success .bi { color: var(--bleu); }

        .alert-bstv.error {
            background : rgba(212,43,43,0.08);
            color      : var(--rouge);
            border-left: 5px solid var(--rouge);
        }

        /* Bouton submit */
        .btn-submit {
            width          : 100%;
            background     : linear-gradient(135deg, var(--bleu), var(--bleu-fonce));
            color          : var(--blanc);
            border         : none;
            border-radius  : 50px;
            padding        : 15px 30px;
            font-family    : 'Oswald', sans-serif;
            font-size      : 1.02rem;
            font-weight    : 700;
            letter-spacing : 1.5px;
            text-transform : uppercase;
            cursor         : pointer;
            transition     : all 0.25s;
            display        : flex;
            align-items    : center;
            justify-content: center;
            gap            : 10px;
            box-shadow     : 0 6px 22px rgba(30,111,217,0.42);
            margin-top     : 8px;
        }

        .btn-submit .bi { font-size: 1.1rem; }

        .btn-submit:hover {
            background: linear-gradient(135deg, var(--rouge), var(--rouge-fonce));
            box-shadow: 0 8px 28px rgba(212,43,43,0.5);
            transform : translateY(-3px);
        }

        .btn-submit:active { transform: translateY(0); }

        /* Champ honeypot (anti-spam, caché) */
        .honeypot { display: none !important; }

        /* ── FAQ section ── */
        .faq-section {
            background: var(--gris-clair);
            padding   : 90px 0;
        }

        .faq-item {
            background   : var(--blanc);
            border-radius: 14px;
            border       : 1px solid var(--bordure);
            margin-bottom: 14px;
            overflow     : hidden;
            transition   : box-shadow 0.25s;
        }

        .faq-item:hover { box-shadow: 0 4px 20px rgba(30,111,217,0.08); }

        .faq-item:last-child { margin-bottom: 0; }

        /* Bouton question */
        .faq-question {
            width      : 100%;
            background : none;
            border     : none;
            padding    : 22px 24px;
            display    : flex;
            align-items: center;
            gap        : 16px;
            cursor     : pointer;
            text-align : left;
            transition : background 0.2s;
        }

        .faq-question:hover { background: #F8FAFF; }

        .faq-icon-wrap {
            width          : 42px;
            height         : 42px;
            border-radius  : 10px;
            background     : var(--bleu-pale);
            display        : flex;
            align-items    : center;
            justify-content: center;
            color          : var(--bleu);
            font-size      : 1rem;
            flex-shrink    : 0;
            transition     : background 0.2s, color 0.2s;
        }

        .faq-item.open .faq-icon-wrap {
            background: var(--bleu);
            color     : var(--blanc);
        }

        .faq-question-text {
            font-family: 'Oswald', sans-serif;
            font-size  : 1.02rem;
            font-weight: 600;
            color      : var(--texte-titre);
            flex       : 1;
            line-height: 1.3;
        }

        /* Chevron droit/bas */
        .faq-chevron {
            color     : var(--texte-muted);
            font-size : 1.1rem;
            transition: transform 0.3s, color 0.2s;
            flex-shrink: 0;
        }

        .faq-item.open .faq-chevron {
            transform: rotate(90deg);
            color    : var(--rouge);
        }

        /* Réponse */
        .faq-answer {
            max-height: 0;
            overflow  : hidden;
            transition: max-height 0.38s ease, padding 0.3s;
        }

        .faq-answer.open {
            max-height: 300px;
        }

        .faq-answer-inner {
            padding       : 0 24px 22px 82px;
            font-size     : 0.92rem;
            color         : var(--texte-sec);
            line-height   : 1.75;
            border-top    : 1px solid var(--bordure);
            padding-top   : 18px;
        }

        /* ── Réseaux sociaux ── */
        .social-section {
            background: linear-gradient(135deg, var(--bleu-fonce), var(--bleu));
            padding   : 80px 0;
            text-align: center;
        }

        .social-grid {
            display        : flex;
            justify-content: center;
            gap            : 20px;
            flex-wrap      : wrap;
            margin-top     : 40px;
        }

        .social-card {
            width          : 150px;
            background     : rgba(255,255,255,0.08);
            border         : 1px solid rgba(255,255,255,0.12);
            border-radius  : 16px;
            padding        : 28px 16px 20px;
            text-decoration: none;
            display        : flex;
            flex-direction : column;
            align-items    : center;
            gap            : 10px;
            transition     : all 0.28s;
        }

        .social-card:hover {
            transform  : translateY(-8px);
            background : rgba(255,255,255,0.14);
            border-color: rgba(255,255,255,0.28);
            box-shadow : 0 12px 36px rgba(0,0,0,0.25);
        }

        .social-card .bi {
            font-size: 2.2rem;
            color    : var(--blanc);
            display  : block;
        }

        .social-card span {
            font-family   : 'Oswald', sans-serif;
            font-size     : 0.88rem;
            font-weight   : 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            color         : rgba(255,255,255,0.82);
        }

        .social-card small {
            font-size: 0.72rem;
            color    : rgba(255,255,255,0.5);
        }

        .social-card.facebook:hover { background: #1877F2; border-color: #1877F2; }
        .social-card.youtube:hover  { background: #FF0000; border-color: #FF0000; }
        .social-card.instagram:hover{ background: linear-gradient(135deg,#833AB4,#FD1D1D,#FCB045); border-color:transparent; }
        .social-card.twitter:hover  { background: #14171A; border-color: #555; }
        .social-card.tiktok:hover   { background: #010101; border-color: #69C9D0; }
        .social-card.whatsapp:hover { background: #25D366; border-color: #25D366; }

        /* ── Horaires ── */
        .horaire-row {
            display        : flex;
            justify-content: space-between;
            padding        : 10px 0;
            border-bottom  : 1px dashed rgba(255,255,255,0.1);
            font-size      : 0.9rem;
        }

        .horaire-row:last-child { border-bottom: none; }

        .horaire-jour  { color: rgba(255,255,255,0.6); }
        .horaire-heure { color: var(--blanc); font-weight: 600; }
        .horaire-ferme { color: rgba(255,255,255,0.3); font-style: italic; }
    </style>
</head>
<body>


<!-- ============================================================
     TOPBAR
     ============================================================ -->
<div class="topbar">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-0" style="flex:1;overflow:hidden;">
                <div class="live-badge">● ACTUS</div>
                <div class="ticker-text">
                    <span>
                        <?= TICKER_TEXTE ?>
                    </span>
                </div>
            </div>
            <div class="social-icons d-flex align-items-center ms-3">
                <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                <a href="#" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                <a href="#" aria-label="Twitter"><i class="bi bi-twitter-x"></i></a>
                <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
            </div>
        </div>
    </div>
</div>


<!-- ============================================================
     NAVBAR
     ============================================================ -->
<nav class="navbar navbar-expand-lg navbar-bstv" role="navigation">
    <div class="container">

        <a class="navbar-brand" href="index.php">
            <div class="logo-img-wrap">
                <img src="../assets/images/logo.png" alt="Logo BSTV"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                <div style="display:none;width:100%;height:100%;align-items:center;
                            justify-content:center;font-family:'Oswald',sans-serif;
                            font-weight:700;font-size:1rem;color:white;">
                    BS<span style="color:#D42B2B;">TV</span>
                </div>
            </div>
            <div class="logo-text">
                <span class="brand-main">BAMBEY SÉRÈRE <span>TV</span></span>
                <span class="brand-sub"><?= SITE_SLOGAN ?></span>
            </div>
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navMenu"
                aria-controls="navMenu" aria-expanded="false" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse justify-content-end" id="navMenu">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-house-fill me-1 d-lg-none"></i>Accueil</a></li>
                <li class="nav-item"><a class="nav-link" href="about.php"><i class="bi bi-info-circle-fill me-1 d-lg-none"></i>À propos</a></li>
                <li class="nav-item"><a class="nav-link" href="videos.php"><i class="bi bi-play-circle-fill me-1 d-lg-none"></i>Vidéos</a></li>
                <li class="nav-item"><a class="nav-link" href="actualites.php"><i class="bi bi-newspaper me-1 d-lg-none"></i>Actualités</a></li>
                <li class="nav-item"><a class="nav-link" href="evenements.php"><i class="bi bi-calendar-event-fill me-1 d-lg-none"></i>Événements</a></li>
                <!-- active sur Contact -->
                <li class="nav-item"><a class="nav-link active" href="contact.php"><i class="bi bi-envelope-fill me-1 d-lg-none"></i>Contact</a></li>
                <li class="nav-item"><a class="nav-link nav-btn-live" href="videos.php"><span class="live-dot"></span>Live</a></li>
            </ul>
        </div>

    </div>
</nav>


<!-- ============================================================
     HERO PAGE
     ============================================================ -->
<div class="page-hero">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb breadcrumb-bstv">
                <li class="breadcrumb-item">
                    <a href="index.php"><i class="bi bi-house-fill me-1"></i>Accueil</a>
                </li>
                <li class="breadcrumb-item active">Contact</li>
            </ol>
        </nav>
        <h1>
            <i class="bi bi-envelope-fill me-3" style="color:#D42B2B;"></i>
            Contactez-nous
        </h1>
        <p class="mt-2">
            Notre équipe vous répond dans les <strong style="color:#7ABAFF;">24 à 48 heures</strong>
            — du lundi au samedi
        </p>
    </div>
</div>


<!-- ============================================================
     SECTION PRINCIPALE : Infos + Formulaire
     ============================================================ -->
<section class="section-light" style="padding:80px 0;">
    <div class="container">
        <div class="row g-5 align-items-start">

            <!-- ================================================
                 COLONNE GAUCHE — Infos de contact + horaires
                 ================================================ -->
            <div class="col-lg-5 fade-in-up">

                <!-- Titre -->
                <span class="section-label">
                    <i class="bi bi-geo-alt-fill me-1"></i> Nous trouver
                </span>
                <h2 class="section-title mt-2" style="font-size:1.8rem;">
                    Parlons de votre <span>projet</span>
                </h2>
                <div class="section-line" style="margin:14px 0 28px;"></div>

                <p style="color:#6B7A99;line-height:1.8;margin-bottom:32px;font-size:0.96rem;">
                    Que ce soit pour un partenariat, une couverture d'événement,
                    rejoindre notre équipe ou simplement nous dire bonjour —
                    nous sommes là pour vous.
                </p>

                <!-- Blocs infos -->
                <div class="contact-info-wrap">

                    <div class="info-bloc">
                        <div class="info-bloc-icon bleu">
                            <i class="bi bi-geo-alt-fill"></i>
                        </div>
                        <div class="info-bloc-content">
                            <h4>Adresse</h4>
                            <p>Bambey, Région de Diourbel</p>
                            <small>République du Sénégal</small>
                        </div>
                    </div>

                    <div class="info-bloc">
                        <div class="info-bloc-icon rouge">
                            <i class="bi bi-telephone-fill"></i>
                        </div>
                        <div class="info-bloc-content">
                            <h4>Téléphone</h4>
                            <a href="tel:<?= CONTACT_TEL_LIEN ?>"><?= CONTACT_TEL ?></a>
                            <small>Appels et WhatsApp</small>
                        </div>
                    </div>

                    <div class="info-bloc">
                        <div class="info-bloc-icon vert">
                            <i class="bi bi-envelope-fill"></i>
                        </div>
                        <div class="info-bloc-content">
                            <h4>Email</h4>
                            <a href="mailto:<?= CONTACT_EMAIL ?>"><?= CONTACT_EMAIL ?></a>
                            <small>Réponse sous 24–48h</small>
                        </div>
                    </div>

                    <div class="info-bloc">
                        <div class="info-bloc-icon orange">
                            <i class="bi bi-clock-fill"></i>
                        </div>
                        <div class="info-bloc-content">
                            <h4>Horaires</h4>
                            <p>Lun – Sam : 08h00 – 20h00</p>
                            <small>Dimanche : fermé</small>
                        </div>
                    </div>

                </div>

                <!-- Accès rapide WhatsApp -->
                <a href="https://api.whatsapp.com/send?phone=221771234567&text=Bonjour%20BSTV,%20je%20souhaite%20vous%20contacter."
                   target="_blank" rel="noopener"
                   style="display:inline-flex;align-items:center;gap:10px;margin-top:28px;
                          background:#25D366;color:white;border:none;padding:13px 28px;
                          border-radius:50px;font-family:'Oswald',sans-serif;font-weight:700;
                          font-size:0.9rem;letter-spacing:1px;text-transform:uppercase;
                          text-decoration:none;transition:all 0.25s;
                          box-shadow:0 4px 18px rgba(37,211,102,0.42);"
                   onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 26px rgba(37,211,102,0.55)'"
                   onmouseout="this.style.transform='none';this.style.boxShadow='0 4px 18px rgba(37,211,102,0.42)'">
                    <i class="bi bi-whatsapp" style="font-size:1.2rem;"></i>
                    Écrire sur WhatsApp
                </a>

            </div>


            <!-- ================================================
                 COLONNE DROITE — Formulaire
                 ================================================ -->
            <div class="col-lg-7 fade-in-up">
                <div class="form-wrap">

                    <div class="form-section-title">
                        <i class="bi bi-send-fill me-2" style="color:#D42B2B;"></i>
                        Envoyer un message
                    </div>
                    <p class="form-section-sub">
                        Remplissez le formulaire ci-dessous. Les champs marqués
                        <span style="color:#D42B2B;font-weight:700;">*</span> sont obligatoires.
                    </p>

                    <!-- Alerte succès -->
                    <?php if (!empty($success)) : ?>
                        <div class="alert-bstv success">
                            <i class="bi bi-check-circle-fill"></i>
                            <div>
                                <strong>Message envoyé !</strong><br>
                                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Alerte erreurs globale -->
                    <?php if (!empty($erreurs) && empty($success)) : ?>
                        <div class="alert-bstv error">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <div>
                                <strong>Veuillez corriger les erreurs ci-dessous.</strong>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- FORMULAIRE -->
                    <form method="POST" action="contact.php#formulaire" id="contactForm" novalidate>

                        <!-- Honeypot anti-spam (caché aux humains) -->
                        <div class="honeypot">
                            <label for="website">Ne pas remplir</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <!-- Ligne Nom + Email -->
                        <div class="row g-3">

                            <!-- Nom -->
                            <div class="col-md-6">
                                <div class="field-group">
                                    <label class="field-label" for="nom">
                                        <i class="bi bi-person-fill"></i>
                                        Nom complet <span class="required">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        id="nom"
                                        name="nom"
                                        class="field-input <?= isset($erreurs['nom']) ? 'is-error' : '' ?>"
                                        placeholder="Ex : Moussa Diop"
                                        value="<?= htmlspecialchars($form_nom, ENT_QUOTES, 'UTF-8') ?>"
                                        autocomplete="name"
                                        maxlength="100"
                                    >
                                    <?php if (isset($erreurs['nom'])) : ?>
                                        <div class="field-error">
                                            <i class="bi bi-exclamation-circle-fill"></i>
                                            <?= htmlspecialchars($erreurs['nom'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Email -->
                            <div class="col-md-6">
                                <div class="field-group">
                                    <label class="field-label" for="email">
                                        <i class="bi bi-envelope-fill"></i>
                                        Adresse email <span class="required">*</span>
                                    </label>
                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        class="field-input <?= isset($erreurs['email']) ? 'is-error' : '' ?>"
                                        placeholder="vous@exemple.com"
                                        value="<?= htmlspecialchars($form_email, ENT_QUOTES, 'UTF-8') ?>"
                                        autocomplete="email"
                                        maxlength="150"
                                    >
                                    <?php if (isset($erreurs['email'])) : ?>
                                        <div class="field-error">
                                            <i class="bi bi-exclamation-circle-fill"></i>
                                            <?= htmlspecialchars($erreurs['email'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </div>

                        <!-- Sujet -->
                        <div class="field-group">
                            <label class="field-label" for="sujet">
                                <i class="bi bi-tag-fill"></i>
                                Sujet de votre demande
                            </label>
                            <div class="select-wrap">
                                <select id="sujet" name="sujet" class="field-input">
                                    <option value="" <?= empty($form_sujet) ? 'selected' : '' ?>>
                                        — Choisissez un sujet —
                                    </option>
                                    <?php
                                    $sujets = [
                                        'Information générale',
                                        'Partenariat / Sponsoring',
                                        'Couverture événement',
                                        'Proposition de contenu',
                                        'Rejoindre l\'équipe',
                                        'Problème technique',
                                        'Autre',
                                    ];
                                    foreach ($sujets as $s) :
                                        $sel = ($form_sujet === $s) ? 'selected' : '';
                                    ?>
                                        <option value="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>" <?= $sel ?>>
                                            <?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Message -->
                        <div class="field-group">
                            <label class="field-label" for="message">
                                <i class="bi bi-chat-text-fill"></i>
                                Votre message <span class="required">*</span>
                            </label>
                            <textarea
                                id="message"
                                name="message"
                                class="field-input <?= isset($erreurs['message']) ? 'is-error' : '' ?>"
                                placeholder="Décrivez votre demande en détail…"
                                maxlength="2000"
                            ><?= htmlspecialchars($form_message, ENT_QUOTES, 'UTF-8') ?></textarea>
                            <!-- Compteur de caractères -->
                            <div style="text-align:right;font-size:0.75rem;color:#B0BAD0;margin-top:5px;">
                                <span id="charCount">0</span>/2000 caractères
                            </div>
                            <?php if (isset($erreurs['message'])) : ?>
                                <div class="field-error">
                                    <i class="bi bi-exclamation-circle-fill"></i>
                                    <?= htmlspecialchars($erreurs['message'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Bouton Submit -->
                        <button type="submit" class="btn-submit" id="btnSubmit">
                            <i class="bi bi-send-fill"></i>
                            Envoyer le message
                        </button>

                        <!-- Note confidentialité -->
                        <p style="text-align:center;font-size:0.75rem;color:#B0BAD0;margin-top:16px;">
                            <i class="bi bi-lock-fill me-1"></i>
                            Vos données sont confidentielles et ne seront jamais partagées.
                        </p>

                    </form>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- ============================================================
     SECTION FAQ
     ============================================================ -->
<section class="faq-section" id="faq">
    <div class="container">

        <div class="section-header">
            <span class="section-label">
                <i class="bi bi-question-circle-fill me-1"></i>
                Questions fréquentes
            </span>
            <h2 class="section-title">
                Tout ce que vous voulez <span>savoir</span>
            </h2>
            <div class="section-line"></div>
            <p style="color:#6B7A99;max-width:540px;margin:18px auto 0;font-size:0.94rem;">
                Vous n'avez pas trouvé la réponse ? Utilisez le formulaire
                ci-dessus pour nous contacter directement.
            </p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9">

                <?php foreach ($faqs as $idx => $faq) : ?>
                <div class="faq-item fade-in-up" id="faq-<?= $idx ?>">

                    <!-- Question (bouton) -->
                    <button
                        class="faq-question"
                        onclick="toggleFaq(<?= $idx ?>)"
                        aria-expanded="false"
                        aria-controls="faq-answer-<?= $idx ?>"
                    >
                        <div class="faq-icon-wrap">
                            <i class="bi <?= htmlspecialchars($faq['icone'], ENT_QUOTES, 'UTF-8') ?>"></i>
                        </div>
                        <span class="faq-question-text">
                            <?= htmlspecialchars($faq['question'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <i class="bi bi-chevron-right faq-chevron"></i>
                    </button>

                    <!-- Réponse -->
                    <div class="faq-answer" id="faq-answer-<?= $idx ?>">
                        <div class="faq-answer-inner">
                            <?= htmlspecialchars($faq['reponse'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>

                </div>
                <?php endforeach; ?>

            </div>
        </div>

        <!-- CTA bas FAQ -->
        <div class="text-center mt-5">
            <p style="color:#9BAABE;font-size:0.9rem;margin-bottom:20px;">
                Vous avez une autre question ?
            </p>
            <a href="#formulaire" class="btn-bstv-rouge"
               onclick="document.getElementById('nom').focus()">
                <i class="bi bi-chat-dots-fill"></i> Poser une question
            </a>
        </div>

    </div>
</section>


<!-- ============================================================
     SECTION RÉSEAUX SOCIAUX
     ============================================================ -->
<section class="social-section">
    <div class="container">

        <div class="section-header">
            <span class="section-label light">
                <i class="bi bi-broadcast me-1"></i>
                Suivez-nous
            </span>
            <h2 class="section-title light mt-2">
                Rejoignez notre <span>communauté</span>
            </h2>
            <div class="section-line"></div>
            <p style="color:rgba(255,255,255,0.5);max-width:480px;margin:18px auto 0;font-size:0.92rem;">
                Ne manquez aucune vidéo, actualité ou événement —
                abonnez-vous sur tous nos réseaux.
            </p>
        </div>

        <div class="social-grid">

            <a href="#" class="social-card facebook" target="_blank" rel="noopener">
                <i class="bi bi-facebook"></i>
                <span>Facebook</span>
                <small>BSTV Officiel</small>
            </a>

            <a href="#" class="social-card youtube" target="_blank" rel="noopener">
                <i class="bi bi-youtube"></i>
                <span>YouTube</span>
                <small>Chaîne BSTV</small>
            </a>

            <a href="#" class="social-card instagram" target="_blank" rel="noopener">
                <i class="bi bi-instagram"></i>
                <span>Instagram</span>
                <small>@bambeyserere_tv</small>
            </a>

            <a href="#" class="social-card twitter" target="_blank" rel="noopener">
                <i class="bi bi-twitter-x"></i>
                <span>Twitter / X</span>
                <small>@bstvsenegal</small>
            </a>

            <a href="#" class="social-card tiktok" target="_blank" rel="noopener">
                <i class="bi bi-tiktok"></i>
                <span>TikTok</span>
                <small>@bstv_officiel</small>
            </a>

            <a href="https://api.whatsapp.com/send?phone=221771234567"
               class="social-card whatsapp" target="_blank" rel="noopener">
                <i class="bi bi-whatsapp"></i>
                <span>WhatsApp</span>
                <small>Écrire directement</small>
            </a>

        </div>

    </div>
</section>


<!-- ============================================================
     FOOTER
     ============================================================ -->
<div class="footer-separator"></div>

<footer class="site-footer">
    <div class="container">
        <div class="row gy-5">

            <div class="col-lg-4 col-md-6">
                <div class="footer-brand mb-3">
                    <span class="brand-title">BAMBEY SÉRÈRE <span>TV</span></span>
                    <span class="brand-tagline"><?= SITE_SLOGAN ?></span>
                </div>
                <p class="footer-desc">
                    Bambey Sérère TV est la chaîne culturelle dédiée à la communauté
                    Sérère de Bambey et du Sénégal.
                </p>
                <div class="mt-4">
                    <span class="social-label">Suivez-nous</span>
                    <div class="social-links mt-2">
                        <a href="<?= RS_FACEBOOK ?>" class="social-btn facebook" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                        <a href="<?= RS_YOUTUBE ?>" class="social-btn youtube" target="_blank" rel="noopener" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                        <a href="<?= RS_TWITTER ?>" class="social-btn twitter" target="_blank" rel="noopener" aria-label="Twitter"><i class="bi bi-twitter-x"></i></a>
                        <a href="<?= RS_INSTAGRAM ?>" class="social-btn instagram" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                        <a href="<?= RS_TIKTOK ?>" class="social-btn tiktok" target="_blank" rel="noopener" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
                    </div>
                </div>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h3 class="footer-heading">Navigation</h3>
                <ul class="footer-links">
                    <li><a href="index.php"><i class="bi bi-chevron-right"></i> Accueil</a></li>
                    <li><a href="about.php"><i class="bi bi-chevron-right"></i> À propos</a></li>
                    <li><a href="videos.php"><i class="bi bi-chevron-right"></i> Vidéos</a></li>
                    <li><a href="actualites.php"><i class="bi bi-chevron-right"></i> Actualités</a></li>
                    <li><a href="evenements.php"><i class="bi bi-chevron-right"></i> Événements</a></li>
                    <li><a href="contact.php"><i class="bi bi-chevron-right"></i> Contact</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h3 class="footer-heading">FAQ rapide</h3>
                <ul class="footer-links">
                    <li><a href="#faq" onclick="toggleFaq(0)"><i class="bi bi-chevron-right"></i> Qu'est-ce que BSTV ?</a></li>
                    <li><a href="#faq" onclick="toggleFaq(1)"><i class="bi bi-chevron-right"></i> Voir les vidéos</a></li>
                    <li><a href="#faq" onclick="toggleFaq(2)"><i class="bi bi-chevron-right"></i> Soumettre un événement</a></li>
                    <li><a href="#faq" onclick="toggleFaq(3)"><i class="bi bi-chevron-right"></i> Partenariat</a></li>
                    <li><a href="#faq" onclick="toggleFaq(4)"><i class="bi bi-chevron-right"></i> Rejoindre l'équipe</a></li>
                    <li><a href="contact.php"><i class="bi bi-chevron-right"></i> Autre question</a></li>
                </ul>
            </div>

            <div class="col-lg-4 col-md-6">
                <h3 class="footer-heading">Nous contacter</h3>
                <ul class="footer-contact-list">
                    <li>
                        <div class="contact-icon"><i class="bi bi-geo-alt-fill"></i></div>
                        <div class="contact-text"><span>Bambey, Région de Diourbel</span><span>Sénégal</span></div>
                    </li>
                    <li>
                        <div class="contact-icon"><i class="bi bi-telephone-fill"></i></div>
                        <div class="contact-text"><a href="tel:<?= CONTACT_TEL_LIEN ?>"><?= CONTACT_TEL ?></a></div>
                    </li>
                    <li>
                        <div class="contact-icon"><i class="bi bi-envelope-fill"></i></div>
                        <div class="contact-text"><a href="mailto:<?= CONTACT_EMAIL ?>"><?= CONTACT_EMAIL ?></a></div>
                    </li>
                    <li>
                        <div class="contact-icon"><i class="bi bi-clock-fill"></i></div>
                        <div class="contact-text"><span><?= CONTACT_HORAIRES ?></span></div>
                    </li>
                </ul>
                <a href="contact.php" class="btn-contact-footer mt-3">
                    <i class="bi bi-send-fill"></i> Envoyer un message
                </a>
            </div>

        </div>
    </div>

    <div class="footer-bottom mt-5">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <p class="mb-0">&copy; <?= date('Y') ?> <strong>Bambey Sérère TV</strong>. Tous droits réservés.</p>
                <div class="footer-legal-links">
                    <a href="#">Mentions légales</a>
                    <span class="separator">|</span>
                    <a href="#">Confidentialité</a>
                    <span class="separator">|</span>
                    <a href="../admin/login.php"><i class="bi bi-shield-lock"></i> Admin</a>
                </div>
            </div>
        </div>
    </div>
</footer>


<!-- Bouton retour en haut -->
<button id="backToTop" class="back-to-top"
        onclick="window.scrollTo({top:0,behavior:'smooth'})"
        aria-label="Retour en haut">
    <i class="bi bi-arrow-up-short"></i>
</button>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ── Retour en haut ──
const btnTop = document.getElementById('backToTop');
window.addEventListener('scroll', () => {
    btnTop.classList.toggle('visible', window.scrollY > 300);
});

// ── Animations fade-in-up ──
const obs = new IntersectionObserver((entries) => {
    entries.forEach((e, i) => {
        if (e.isIntersecting) {
            setTimeout(() => e.target.classList.add('visible'), i * 90);
            obs.unobserve(e.target);
        }
    });
}, { threshold: 0.1 });
document.querySelectorAll('.fade-in-up').forEach(el => obs.observe(el));

// ── Compteur de caractères textarea ──
const msgField  = document.getElementById('message');
const charCount = document.getElementById('charCount');

if (msgField && charCount) {
    function majCompteur() {
        const len = msgField.value.length;
        charCount.textContent = len;
        charCount.style.color = len > 1800 ? '#D42B2B' : '#B0BAD0';
    }
    msgField.addEventListener('input', majCompteur);
    majCompteur();
}

// ── FAQ accordion ──
// Ouvre/ferme une question FAQ au clic
function toggleFaq(idx) {
    const item   = document.getElementById('faq-' + idx);
    const answer = document.getElementById('faq-answer-' + idx);
    const btn    = item?.querySelector('.faq-question');

    if (!item || !answer) return;

    const isOpen = item.classList.contains('open');

    // Ferme tous les items ouverts
    document.querySelectorAll('.faq-item.open').forEach(el => {
        el.classList.remove('open');
        const ans = el.querySelector('.faq-answer');
        if (ans) ans.classList.remove('open');
        const b = el.querySelector('.faq-question');
        if (b) b.setAttribute('aria-expanded', 'false');
    });

    // Si l'item cliqué n'était pas ouvert → l'ouvre
    if (!isOpen) {
        item.classList.add('open');
        answer.classList.add('open');
        if (btn) btn.setAttribute('aria-expanded', 'true');

        // Scroll doux vers la question
        setTimeout(() => {
            item.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }, 100);
    }
}

// ── Validation formulaire côté client (avant envoi) ──
const form = document.getElementById('contactForm');
if (form) {
    form.addEventListener('submit', function(e) {
        let valide = true;

        const nomField = document.getElementById('nom');
        const emailField = document.getElementById('email');
        const msgFieldVal = document.getElementById('message');

        // Réinitialise les erreurs JS
        [nomField, emailField, msgFieldVal].forEach(f => {
            if (f) f.classList.remove('is-error');
        });

        if (nomField && nomField.value.trim().length < 2) {
            nomField.classList.add('is-error');
            nomField.focus();
            valide = false;
        }

        if (emailField) {
            const emailReg = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailReg.test(emailField.value.trim())) {
                emailField.classList.add('is-error');
                if (valide) emailField.focus();
                valide = false;
            }
        }

        if (msgFieldVal && msgFieldVal.value.trim().length < 10) {
            msgFieldVal.classList.add('is-error');
            if (valide) msgFieldVal.focus();
            valide = false;
        }

        if (!valide) {
            e.preventDefault();
            return;
        }

        // Désactive le bouton pour éviter double envoi
        const btn = document.getElementById('btnSubmit');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Envoi en cours…';
        }
    });
}

// ── Ouvre la FAQ si ancre #faq dans l'URL ──
if (window.location.hash === '#faq') {
    document.getElementById('faq')?.scrollIntoView({ behavior: 'smooth' });
}
</script>

</body>
</html>