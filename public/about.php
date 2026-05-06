<?php
require_once '../config/infos.php';
// ============================================================
//  FICHIER  : public/about.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Page "À propos" — présentation de la chaîne
//
//  Sections :
//  - Navbar
//  - Hero page
//  - Intro + image
//  - Nos valeurs (4 cartes)
//  - Notre mission
//  - L'équipe (4 membres)
//  - CTA Contact
//  - Footer
// ============================================================

// Page courante pour surligner le bon lien navbar
$page_courante = "about.php";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>À propos — Bambey Sérère TV</title>
    <meta name="description" content="Découvrez Bambey Sérère TV, la chaîne culturelle dédiée à la communauté Sérère de Bambey et du Sénégal.">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet">
    <!-- CSS Global -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>


<!-- ============================================================
     TOPBAR
     ============================================================ -->
<div class="topbar">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-0" style="flex:1; overflow:hidden;">
                <div class="live-badge">● ACTUS</div>
                <div class="ticker-text">
                    <span>
                        <?= TICKER_TEXTE ?>
                    </span>
                </div>
            </div>
            <div class="social-icons d-flex align-items-center ms-3">
                <a href="<?= RS_FACEBOOK ?>" title="Facebook" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                <a href="<?= RS_YOUTUBE ?>" title="YouTube" target="_blank" rel="noopener" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                <a href="<?= RS_TWITTER ?>" title="Twitter" target="_blank" rel="noopener" aria-label="Twitter"><i class="bi bi-twitter-x"></i></a>
                <a href="<?= RS_INSTAGRAM ?>" title="Instagram" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
            </div>
        </div>
    </div>
</div>


<!-- ============================================================
     NAVBAR
     ============================================================ -->
<nav class="navbar navbar-expand-lg navbar-bstv" role="navigation" aria-label="Navigation principale">
    <div class="container">

        <a class="navbar-brand" href="index.php" aria-label="Accueil Bambey Sérère TV">
            <div class="logo-img-wrap">
                <img
                    src="../assets/images/logo.png"
                    alt="Logo Bambey Sérère TV"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >
                <div style="display:none; width:100%; height:100%; align-items:center;
                            justify-content:center; font-family:'Oswald',sans-serif;
                            font-weight:700; font-size:1rem; color:white;">
                    BS<span style="color:#E53935;">TV</span>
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
                <li class="nav-item">
                    <a class="nav-link" href="index.php">
                        <i class="bi bi-house-fill me-1 d-lg-none"></i>Accueil
                    </a>
                </li>
                <li class="nav-item">
                    <!-- "active" ici car c'est la page about.php -->
                    <a class="nav-link active" href="about.php">
                        <i class="bi bi-info-circle-fill me-1 d-lg-none"></i>À propos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="videos.php">
                        <i class="bi bi-play-circle-fill me-1 d-lg-none"></i>Vidéos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="actualites.php">
                        <i class="bi bi-newspaper me-1 d-lg-none"></i>Actualités
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="evenements.php">
                        <i class="bi bi-calendar-event-fill me-1 d-lg-none"></i>Événements
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="contact.php">
                        <i class="bi bi-envelope-fill me-1 d-lg-none"></i>Contact
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-btn-live" href="videos.php">
                        <span class="live-dot"></span>Live
                    </a>
                </li>
            </ul>
        </div>

    </div>
</nav>


<!-- ============================================================
     HERO PAGE
     ============================================================ -->
<div class="page-hero">
    <div class="container">

        <!-- Fil d'Ariane -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb breadcrumb-bstv">
                <li class="breadcrumb-item">
                    <a href="index.php"><i class="bi bi-house-fill me-1"></i>Accueil</a>
                </li>
                <li class="breadcrumb-item active">À propos</li>
            </ol>
        </nav>

        <h1>
            <i class="bi bi-info-circle-fill me-3" style="color:#E53935;"></i>
            À propos de nous
        </h1>
        <p class="mt-2">Découvrez notre histoire, notre mission et notre équipe</p>

    </div>
</div>


<!-- ============================================================
     SECTION 1 : INTRODUCTION
     ============================================================ -->
<section class="section-light">
    <div class="container">
        <div class="row align-items-center g-5">

            <!-- Texte gauche -->
            <div class="col-lg-6 fade-in-up">

                <span class="section-label">🎬 Notre histoire</span>
                <h2 class="section-title mt-2">
                    Qui sommes-<span>nous</span> ?
                </h2>
                <div class="section-line" style="margin: 16px 0 24px;"></div>

                <p class="about-lead">
                    <strong>Bambey Sérère TV (BSTV)</strong> est une chaîne audiovisuelle
                    communautaire fondée pour valoriser, promouvoir et préserver le
                    patrimoine culturel de la communauté Sérère de Bambey et de toute
                    la région de Diourbel au Sénégal.
                </p>

                <p style="color:#6a7a99; line-height:1.9; margin-top:16px;">
                    Depuis notre création, nous nous sommes donnés pour mission de couvrir
                    les événements culturels, de documenter les traditions ancestrales,
                    de relayer les actualités locales et de donner une voix aux artistes
                    et aux acteurs de la société civile Sérère.
                </p>

                <p style="color:#6a7a99; line-height:1.9; margin-top:16px;">
                    Grâce à notre plateforme numérique, nous atteignons une diaspora
                    Sérère éparpillée aux quatre coins du monde, créant un lien fort
                    entre les communautés locales et ceux qui vivent loin de leurs racines.
                </p>

                <!-- Points clés -->
                <div class="mt-4" style="display:flex; flex-direction:column; gap:12px;">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div style="width:36px; height:36px; background:rgba(21,101,192,0.1);
                                    border-radius:8px; display:flex; align-items:center;
                                    justify-content:center; color:#1565C0; font-size:1rem; flex-shrink:0;">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <span style="font-size:0.95rem; color:#3a4a6a;">
                            Couverture des événements culturels Sérères
                        </span>
                    </div>
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div style="width:36px; height:36px; background:rgba(21,101,192,0.1);
                                    border-radius:8px; display:flex; align-items:center;
                                    justify-content:center; color:#1565C0; font-size:1rem; flex-shrink:0;">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <span style="font-size:0.95rem; color:#3a4a6a;">
                            Documentation des traditions et rites ancestraux
                        </span>
                    </div>
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div style="width:36px; height:36px; background:rgba(21,101,192,0.1);
                                    border-radius:8px; display:flex; align-items:center;
                                    justify-content:center; color:#1565C0; font-size:1rem; flex-shrink:0;">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <span style="font-size:0.95rem; color:#3a4a6a;">
                            Lien entre la diaspora et la communauté locale
                        </span>
                    </div>
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div style="width:36px; height:36px; background:rgba(21,101,192,0.1);
                                    border-radius:8px; display:flex; align-items:center;
                                    justify-content:center; color:#1565C0; font-size:1rem; flex-shrink:0;">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <span style="font-size:0.95rem; color:#3a4a6a;">
                            Promotion des artistes et talents locaux
                        </span>
                    </div>
                </div>

            </div>

            <!-- Image droite -->
            <div class="col-lg-6 fade-in-up">
                <div class="about-img-wrap">
                    <!-- Si vous avez une photo de la chaîne, remplacez le src -->
                    <img
                        src="../assets/images/about-bstv.jpg"
                        alt="Équipe Bambey Sérère TV"
                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                    >
                    <!-- Placeholder si image absente -->
                    <div style="font-size:6rem; display:flex; align-items:center; justify-content:center; width:100%; height:100%;">
                        📺
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- ============================================================
     SECTION 2 : NOS VALEURS
     ============================================================ -->
<section class="about-values-section">
    <div class="container">

        <div class="section-header">
            <span class="section-label">💡 Ce qui nous guide</span>
            <h2 class="section-title">Nos <span>Valeurs</span></h2>
            <div class="section-line"></div>
        </div>

        <div class="row g-4">

            <!-- Valeur 1 : Culture -->
            <div class="col-lg-3 col-md-6 fade-in-up">
                <div class="value-card">
                    <div class="value-icon">
                        <i class="bi bi-stars"></i>
                    </div>
                    <h3>Culture</h3>
                    <p>
                        Nous mettons la culture Sérère au cœur de chaque contenu que
                        nous produisons, en respectant les traditions et les valeurs
                        ancestrales de notre peuple.
                    </p>
                </div>
            </div>

            <!-- Valeur 2 : Vérité -->
            <div class="col-lg-3 col-md-6 fade-in-up">
                <div class="value-card">
                    <div class="value-icon" style="background:linear-gradient(135deg,#E53935,#C62828);">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h3>Vérité</h3>
                    <p>
                        Nous nous engageons à diffuser des informations vérifiées,
                        exactes et objectives, servant l'intérêt de notre communauté
                        sans parti pris.
                    </p>
                </div>
            </div>

            <!-- Valeur 3 : Communauté -->
            <div class="col-lg-3 col-md-6 fade-in-up">
                <div class="value-card">
                    <div class="value-icon" style="background:linear-gradient(135deg,#0D47A1,#1565C0);">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <h3>Communauté</h3>
                    <p>
                        Nous construisons des ponts entre les générations et les
                        géographies, en renforçant le sentiment d'appartenance à
                        la grande famille Sérère.
                    </p>
                </div>
            </div>

            <!-- Valeur 4 : Innovation -->
            <div class="col-lg-3 col-md-6 fade-in-up">
                <div class="value-card">
                    <div class="value-icon" style="background:linear-gradient(135deg,#1565C0,#1E88E5);">
                        <i class="bi bi-lightbulb-fill"></i>
                    </div>
                    <h3>Innovation</h3>
                    <p>
                        Nous adoptons les outils numériques modernes pour rendre
                        notre culture accessible au plus grand nombre, partout
                        dans le monde.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- ============================================================
     SECTION 3 : NOTRE MISSION (fond sombre)
     ============================================================ -->
<section class="section-dark">
    <div class="container">
        <div class="row align-items-center g-5">

            <!-- Chiffres clés -->
            <div class="col-lg-5 fade-in-up">
                <div class="row g-3">

                    <div class="col-6">
                        <div style="background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.08);
                                    border-radius:14px; padding:28px 20px; text-align:center;">
                            <div style="font-family:'Oswald',sans-serif; font-size:2.5rem;
                                        font-weight:700; color:#E53935; line-height:1;">
                                2020
                            </div>
                            <div style="font-size:0.78rem; color:#6a7a99; text-transform:uppercase;
                                        letter-spacing:2px; margin-top:6px;">
                                Année de création
                            </div>
                        </div>
                    </div>

                    <div class="col-6">
                        <div style="background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.08);
                                    border-radius:14px; padding:28px 20px; text-align:center;">
                            <div style="font-family:'Oswald',sans-serif; font-size:2.5rem;
                                        font-weight:700; color:#E53935; line-height:1;">
                                10+
                            </div>
                            <div style="font-size:0.78rem; color:#6a7a99; text-transform:uppercase;
                                        letter-spacing:2px; margin-top:6px;">
                                Membres actifs
                            </div>
                        </div>
                    </div>

                    <div class="col-6">
                        <div style="background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.08);
                                    border-radius:14px; padding:28px 20px; text-align:center;">
                            <div style="font-family:'Oswald',sans-serif; font-size:2.5rem;
                                        font-weight:700; color:#E53935; line-height:1;">
                                5+
                            </div>
                            <div style="font-size:0.78rem; color:#6a7a99; text-transform:uppercase;
                                        letter-spacing:2px; margin-top:6px;">
                                Pays couverts
                            </div>
                        </div>
                    </div>

                    <div class="col-6">
                        <div style="background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.08);
                                    border-radius:14px; padding:28px 20px; text-align:center;">
                            <div style="font-family:'Oswald',sans-serif; font-size:2.5rem;
                                        font-weight:700; color:#E53935; line-height:1;">
                                100%
                            </div>
                            <div style="font-size:0.78rem; color:#6a7a99; text-transform:uppercase;
                                        letter-spacing:2px; margin-top:6px;">
                                Indépendant
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Texte mission -->
            <div class="col-lg-7 fade-in-up">
                <span class="section-label light">🎯 Ce que nous faisons</span>
                <h2 class="section-title light mt-2">
                    Notre <span>Mission</span>
                </h2>
                <div class="section-line" style="margin: 16px 0 24px;"></div>

                <p style="color:#a0b8d8; line-height:1.9; font-size:1.05rem;">
                    Notre mission est de <strong style="color:white;">documenter, valoriser et diffuser</strong>
                    la richesse culturelle de la communauté Sérère à travers des contenus
                    audiovisuels de qualité — des cérémonies traditionnelles aux actualités
                    locales, en passant par les talents artistiques.
                </p>

                <p style="color:#7a90b0; line-height:1.9; margin-top:16px;">
                    Nous croyons que la culture est le socle de l'identité d'un peuple.
                    En la rendant visible et accessible dans l'ère numérique, nous contribuons
                    à sa transmission aux générations futures et à son rayonnement international.
                </p>

                <!-- Liste des engagements -->
                <div style="margin-top:28px; display:flex; flex-direction:column; gap:14px;">

                    <div style="display:flex; align-items:flex-start; gap:14px;">
                        <div style="width:40px; height:40px; background:rgba(229,57,53,0.15);
                                    border:1px solid rgba(229,57,53,0.3); border-radius:8px;
                                    display:flex; align-items:center; justify-content:center;
                                    color:#E53935; font-size:1rem; flex-shrink:0;">
                            <i class="bi bi-camera-video-fill"></i>
                        </div>
                        <div>
                            <strong style="color:white; font-family:'Oswald',sans-serif;">
                                Production de contenus culturels
                            </strong>
                            <p style="color:#6a7a99; font-size:0.88rem; margin:4px 0 0; line-height:1.6;">
                                Reportages, documentaires, interviews d'artistes et de sages de la communauté.
                            </p>
                        </div>
                    </div>

                    <div style="display:flex; align-items:flex-start; gap:14px;">
                        <div style="width:40px; height:40px; background:rgba(229,57,53,0.15);
                                    border:1px solid rgba(229,57,53,0.3); border-radius:8px;
                                    display:flex; align-items:center; justify-content:center;
                                    color:#E53935; font-size:1rem; flex-shrink:0;">
                            <i class="bi bi-broadcast"></i>
                        </div>
                        <div>
                            <strong style="color:white; font-family:'Oswald',sans-serif;">
                                Couverture en direct des événements
                            </strong>
                            <p style="color:#6a7a99; font-size:0.88rem; margin:4px 0 0; line-height:1.6;">
                                Festivals, cérémonies, matchs, fêtes communautaires retransmis en temps réel.
                            </p>
                        </div>
                    </div>

                    <div style="display:flex; align-items:flex-start; gap:14px;">
                        <div style="width:40px; height:40px; background:rgba(229,57,53,0.15);
                                    border:1px solid rgba(229,57,53,0.3); border-radius:8px;
                                    display:flex; align-items:center; justify-content:center;
                                    color:#E53935; font-size:1rem; flex-shrink:0;">
                            <i class="bi bi-globe2"></i>
                        </div>
                        <div>
                            <strong style="color:white; font-family:'Oswald',sans-serif;">
                                Rayonnement international
                            </strong>
                            <p style="color:#6a7a99; font-size:0.88rem; margin:4px 0 0; line-height:1.6;">
                                Nos contenus touchent la diaspora Sérère en Europe, en Amérique et partout dans le monde.
                            </p>
                        </div>
                    </div>

                </div>

            </div>

        </div>
    </div>
</section>


<!-- ============================================================
     SECTION 4 : L'ÉQUIPE
     ============================================================ -->
<section class="section-grey">
    <div class="container">

        <div class="section-header">
            <span class="section-label">👥 Les personnes derrière BSTV</span>
            <h2 class="section-title">Notre <span>Équipe</span></h2>
            <div class="section-line"></div>
        </div>

        <div class="row g-4 justify-content-center">

            <!-- Membre 1 -->
            <div class="col-lg-3 col-md-6 fade-in-up">
                <div class="team-card">
                    <div class="team-avatar">👨‍💼</div>
                    <div class="px-3 pb-4">
                        <div class="team-name">Moussa Diop</div>
                        <div class="team-role">Directeur Général</div>
                        <p style="font-size:0.83rem; color:#9aa0b0; line-height:1.6; margin:0;">
                            Fondateur de BSTV, journaliste et passionné de culture Sérère depuis plus de 15 ans.
                        </p>
                        <!-- Réseaux sociaux du membre -->
                        <div style="display:flex; justify-content:center; gap:8px; margin-top:16px;">
                            <a href="#" style="color:#6a7a99; text-decoration:none; font-size:0.95rem; transition:color 0.2s;"
                               onmouseover="this.style.color='#1877F2'" onmouseout="this.style.color='#6a7a99'">
                                <i class="bi bi-facebook"></i>
                            </a>
                            <a href="#" style="color:#6a7a99; text-decoration:none; font-size:0.95rem; transition:color 0.2s;"
                               onmouseover="this.style.color='#14171A'" onmouseout="this.style.color='#6a7a99'">
                                <i class="bi bi-twitter-x"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Membre 2 -->
            <div class="col-lg-3 col-md-6 fade-in-up">
                <div class="team-card">
                    <div class="team-avatar">👩‍🎬</div>
                    <div class="px-3 pb-4">
                        <div class="team-name">Fatou Sarr</div>
                        <div class="team-role">Responsable Éditoriale</div>
                        <p style="font-size:0.83rem; color:#9aa0b0; line-height:1.6; margin:0;">
                            Journaliste et documentariste, elle coordonne la production de tous les contenus de la chaîne.
                        </p>
                        <div style="display:flex; justify-content:center; gap:8px; margin-top:16px;">
                            <a href="#" style="color:#6a7a99; text-decoration:none; font-size:0.95rem; transition:color 0.2s;"
                               onmouseover="this.style.color='#1877F2'" onmouseout="this.style.color='#6a7a99'">
                                <i class="bi bi-facebook"></i>
                            </a>
                            <a href="#" style="color:#6a7a99; text-decoration:none; font-size:0.95rem; transition:color 0.2s;"
                               onmouseover="this.style.color='#E4405F'" onmouseout="this.style.color='#6a7a99'">
                                <i class="bi bi-instagram"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Membre 3 -->
            <div class="col-lg-3 col-md-6 fade-in-up">
                <div class="team-card">
                    <div class="team-avatar">👨‍💻</div>
                    <div class="px-3 pb-4">
                        <div class="team-name">Ibrahima Fall</div>
                        <div class="team-role">Responsable Technique</div>
                        <p style="font-size:0.83rem; color:#9aa0b0; line-height:1.6; margin:0;">
                            Développeur et technicien audiovisuel, il gère la plateforme numérique et les équipements.
                        </p>
                        <div style="display:flex; justify-content:center; gap:8px; margin-top:16px;">
                            <a href="#" style="color:#6a7a99; text-decoration:none; font-size:0.95rem; transition:color 0.2s;"
                               onmouseover="this.style.color='#0A66C2'" onmouseout="this.style.color='#6a7a99'">
                                <i class="bi bi-linkedin"></i>
                            </a>
                            <a href="#" style="color:#6a7a99; text-decoration:none; font-size:0.95rem; transition:color 0.2s;"
                               onmouseover="this.style.color='#14171A'" onmouseout="this.style.color='#6a7a99'">
                                <i class="bi bi-twitter-x"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Membre 4 -->
            <div class="col-lg-3 col-md-6 fade-in-up">
                <div class="team-card">
                    <div class="team-avatar">👩‍🎤</div>
                    <div class="px-3 pb-4">
                        <div class="team-name">Mariama Ndour</div>
                        <div class="team-role">Chargée de Communication</div>
                        <p style="font-size:0.83rem; color:#9aa0b0; line-height:1.6; margin:0;">
                            Elle gère les réseaux sociaux, les partenariats et la communication externe de la chaîne.
                        </p>
                        <div style="display:flex; justify-content:center; gap:8px; margin-top:16px;">
                            <a href="#" style="color:#6a7a99; text-decoration:none; font-size:0.95rem; transition:color 0.2s;"
                               onmouseover="this.style.color='#1877F2'" onmouseout="this.style.color='#6a7a99'">
                                <i class="bi bi-facebook"></i>
                            </a>
                            <a href="#" style="color:#6a7a99; text-decoration:none; font-size:0.95rem; transition:color 0.2s;"
                               onmouseover="this.style.color='#E4405F'" onmouseout="this.style.color='#6a7a99'">
                                <i class="bi bi-instagram"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- ============================================================
     SECTION 5 : NOS PARTENAIRES
     ============================================================ -->
<section class="section-light">
    <div class="container">

        <div class="section-header">
            <span class="section-label">🤝 Ils nous font confiance</span>
            <h2 class="section-title">Nos <span>Partenaires</span></h2>
            <div class="section-line"></div>
        </div>

        <!-- Logos partenaires (placeholders) -->
        <div class="row g-4 align-items-center justify-content-center">
            <?php
            // Liste des partenaires — à remplacer par de vrais logos
            $partenaires = [
                ['nom' => 'Mairie de Bambey',         'emoji' => '🏛️'],
                ['nom' => 'Ministère de la Culture',  'emoji' => '🇸🇳'],
                ['nom' => 'Association Sérère France', 'emoji' => '🌍'],
                ['nom' => 'Radio Bambey FM',           'emoji' => '📻'],
                ['nom' => 'BSTV Diaspora',             'emoji' => '✈️'],
            ];
            foreach ($partenaires as $p) :
            ?>
            <div class="col-6 col-md-4 col-lg-2 fade-in-up">
                <div style="background:#f8f9fc; border:1px solid #eaecf4; border-radius:12px;
                            padding:20px 12px; text-align:center;
                            transition:all 0.25s; cursor:default;"
                     onmouseover="this.style.borderColor='#1565C0'; this.style.transform='translateY(-4px)'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.1)';"
                     onmouseout="this.style.borderColor='#eaecf4'; this.style.transform='none'; this.style.boxShadow='none';">
                    <div style="font-size:2.5rem; margin-bottom:10px;">
                        <?= $p['emoji'] ?>
                    </div>
                    <div style="font-size:0.78rem; font-weight:600; color:#6a7a99;
                                line-height:1.3; text-align:center;">
                        <?= htmlspecialchars($p['nom'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</section>


<!-- ============================================================
     SECTION 6 : CTA CONTACT
     ============================================================ -->
<section class="cta-section">
    <div class="container">
        <span class="section-label">✉️ Rejoignez l'aventure</span>
        <h2 class="section-title mt-2">
            Vous voulez <span>collaborer</span> ?
        </h2>
        <div class="section-line"></div>
        <p style="color:#6a7a99; max-width:520px; margin:20px auto 36px; line-height:1.8;">
            Journaliste, caméraman, artiste ou simple passionné de culture Sérère —
            rejoignez notre équipe ou proposez un partenariat.
        </p>
        <div style="display:flex; gap:14px; justify-content:center; flex-wrap:wrap;">
            <a href="contact.php" class="btn-bstv-rouge">
                <i class="bi bi-envelope-fill"></i> Nous contacter
            </a>
            <a href="videos.php" class="btn-bstv-bleu">
                <i class="bi bi-play-circle-fill"></i> Voir nos vidéos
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

            <!-- Colonne 1 -->
            <div class="col-lg-4 col-md-6">
                <div class="footer-brand mb-3">
                    <span class="brand-title">BAMBEY SÉRÈRE <span>TV</span></span>
                    <span class="brand-tagline"><?= SITE_SLOGAN ?></span>
                </div>
                <p class="footer-desc">
                    Bambey Sérère TV est la chaîne culturelle dédiée à la communauté
                    Sérère de Bambey et du Sénégal. Vidéos, actualités et événements
                    au cœur de notre patrimoine.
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

            <!-- Colonne 2 -->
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

            <!-- Colonne 3 -->
            <div class="col-lg-2 col-md-6 col-6">
                <h3 class="footer-heading">Catégories</h3>
                <ul class="footer-links">
                    <li><a href="videos.php?categorie=culture"><i class="bi bi-chevron-right"></i> Culture</a></li>
                    <li><a href="videos.php?categorie=musique"><i class="bi bi-chevron-right"></i> Musique</a></li>
                    <li><a href="videos.php?categorie=evenement"><i class="bi bi-chevron-right"></i> Événements</a></li>
                    <li><a href="actualites.php?categorie=politique"><i class="bi bi-chevron-right"></i> Politique</a></li>
                    <li><a href="actualites.php?categorie=sport"><i class="bi bi-chevron-right"></i> Sport</a></li>
                    <li><a href="actualites.php?categorie=societe"><i class="bi bi-chevron-right"></i> Société</a></li>
                </ul>
            </div>

            <!-- Colonne 4 -->
            <div class="col-lg-4 col-md-6">
                <h3 class="footer-heading">Nous contacter</h3>
                <ul class="footer-contact-list">
                    <li>
                        <div class="contact-icon"><i class="bi bi-geo-alt-fill"></i></div>
                        <div class="contact-text">
                            <span><?= CONTACT_ADRESSE_1 ?></span>
                            <span><?= CONTACT_ADRESSE_2 ?></span>
                        </div>
                    </li>
                    <li>
                        <div class="contact-icon"><i class="bi bi-telephone-fill"></i></div>
                        <div class="contact-text">
                            <a href="tel:<?= CONTACT_TEL_LIEN ?>"><?= CONTACT_TEL ?></a>
                        </div>
                    </li>
                    <li>
                        <div class="contact-icon"><i class="bi bi-envelope-fill"></i></div>
                        <div class="contact-text">
                            <a href="mailto:<?= CONTACT_EMAIL ?>"><?= CONTACT_EMAIL ?></a>
                        </div>
                    </li>
                    <li>
                        <div class="contact-icon"><i class="bi bi-clock-fill"></i></div>
                        <div class="contact-text">
                            <span><?= CONTACT_HORAIRES ?></span>
                        </div>
                    </li>
                </ul>
                <a href="contact.php" class="btn-contact-footer mt-3">
                    <i class="bi bi-send-fill"></i> Envoyer un message
                </a>
            </div>

        </div>
    </div>

    <!-- Copyright -->
    <div class="footer-bottom mt-5">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <p class="mb-0">
                    &copy; <?= date('Y') ?> <strong>Bambey Sérère TV</strong>.
                    Tous droits réservés.
                </p>
                <div class="footer-legal-links">
                    <a href="#">Mentions légales</a>
                    <span class="separator">|</span>
                    <a href="#">Confidentialité</a>
                    <span class="separator">|</span>
                    <a href="../admin/login.php">
                        <i class="bi bi-shield-lock"></i> Admin
                    </a>
                </div>
            </div>
        </div>
    </div>
</footer>


<!-- ============================================================
     BOUTON RETOUR EN HAUT
     ============================================================ -->
<button id="backToTop" class="back-to-top"
        onclick="window.scrollTo({top:0,behavior:'smooth'})"
        aria-label="Retour en haut">
    <i class="bi bi-arrow-up-short"></i>
</button>


<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Bouton retour en haut
const btnTop = document.getElementById('backToTop');
window.addEventListener('scroll', () => {
    btnTop.classList.toggle('visible', window.scrollY > 300);
});

// Animation fade-in-up au scroll
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, i) => {
        if (entry.isIntersecting) {
            setTimeout(() => entry.target.classList.add('visible'), i * 100);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1 });

document.querySelectorAll('.fade-in-up').forEach(el => observer.observe(el));
</script>

</body>
</html>