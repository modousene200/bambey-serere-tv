<?php
// ============================================================
//  FICHIER  : public/index.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Page d'accueil publique
//
//  Sections :
//  - Navbar
//  - Hero
//  - Vidéos récentes (6)
//  - Bande statistiques
//  - Actualités (3)
//  - Événements à venir (3)
//  - CTA Contact
//  - Footer
// ============================================================

// --- Connexion base de données ---
require_once '../config/database.php';
require_once '../config/infos.php';

// --- Page courante pour surligner le bon lien navbar ---
$page_courante = "index.php";


// ------------------------------------------------------------
//  REQUÊTES SQL
// ------------------------------------------------------------

// 6 dernières vidéos publiées
$stmt = $pdo->prepare(
    "SELECT id, titre, lien_youtube, miniature, categorie, vues, cree_le
     FROM videos
     WHERE statut = 'publie'
     ORDER BY cree_le DESC
     LIMIT 6"
);
$stmt->execute();
$videos = $stmt->fetchAll();

// 3 dernières actualités publiées
$stmt = $pdo->prepare(
    "SELECT id, titre, resume, image, categorie, cree_le
     FROM actualites
     WHERE statut = 'publie'
     ORDER BY cree_le DESC
     LIMIT 3"
);
$stmt->execute();
$actualites = $stmt->fetchAll();

// 3 prochains événements
$stmt = $pdo->prepare(
    "SELECT id, titre, description, lieu, date_debut, statut
     FROM evenements
     WHERE statut IN ('a_venir','en_cours')
       AND date_debut >= NOW()
     ORDER BY date_debut ASC
     LIMIT 3"
);
$stmt->execute();
$evenements = $stmt->fetchAll();

// Statistiques globales
$nb_videos  = $pdo->query("SELECT COUNT(*) FROM videos WHERE statut='publie'")->fetchColumn();
$nb_actus   = $pdo->query("SELECT COUNT(*) FROM actualites WHERE statut='publie'")->fetchColumn();
$nb_evts    = $pdo->query("SELECT COUNT(*) FROM evenements")->fetchColumn();
$total_vues = $pdo->query("SELECT COALESCE(SUM(vues),0) FROM videos WHERE statut='publie'")->fetchColumn();


// ------------------------------------------------------------
//  FONCTION : extrait l'ID d'une URL YouTube
//  Ex: https://www.youtube.com/watch?v=XXXXXXXXXXX → XXXXXXXXXXX
// ------------------------------------------------------------
function extraire_yt(string $url): string {
    preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m);
    return $m[1] ?? '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil — Bambey Sérère TV</title>
    <meta name="description" content="Bambey Sérère TV — La chaîne culturelle de la communauté Sérère. Vidéos, actualités et événements de Bambey et du Sénégal.">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet">
    <!-- CSS Global du projet -->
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

        <!-- Logo -->
        <a class="navbar-brand" href="index.php" aria-label="Accueil Bambey Sérère TV">
            <div class="logo-img-wrap">
                <img
                    src="../assets/images/logo.png"
                    alt="Logo Bambey Sérère TV"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >
                <!-- Fallback si image absente -->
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

        <!-- Hamburger mobile -->
        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navMenu"
                aria-controls="navMenu" aria-expanded="false" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Liens du menu -->
        <!-- "active" est sur "Accueil" car c'est la page index.php -->
        <div class="collapse navbar-collapse justify-content-end" id="navMenu">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">
                        <i class="bi bi-house-fill me-1 d-lg-none"></i>Accueil
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="about.php">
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
     SECTION 1 : HERO
     ============================================================ -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center gy-5">

            <!-- Texte gauche -->
            <div class="col-lg-6 hero-content">

                <div class="hero-badge">
                    <span class="dot"></span>
                    Chaîne Culturelle Sérère
                </div>

                <h1 class="hero-title">
                    Bambey<br>
                    Sérère <span class="accent">TV</span>
                </h1>

                <p class="hero-desc">
                    La chaîne dédiée à la culture, à l'histoire et aux événements
                    de la communauté Sérère de Bambey et du Sénégal.
                </p>

                <div class="hero-btns">
                    <a href="videos.php"  class="btn-bstv-rouge">
                        <i class="bi bi-play-circle-fill"></i> Voir les vidéos
                    </a>
                    <a href="about.php" class="btn-bstv-outline">
                        <i class="bi bi-info-circle"></i> À propos
                    </a>
                </div>

            </div>

            <!-- Lecteur vidéo droite -->
            <div class="col-lg-6 hero-visual">
                <div class="hero-tv-frame">

                    <!-- Lecteur YouTube intégré -->
                    <div class="hero-yt-player">
                        <iframe
                            id="heroPlayer"
                            src="https://www.youtube.com/embed/GAZQ5WmDMZ4?rel=0&modestbranding=1"
                            title="Bambey Sérère TV — Vidéo à la une"
                            frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen>
                        </iframe>
                    </div>

                    <!-- Bouton S'abonner -->
                    <div class="hero-subscribe-bar">
                        <span class="subscribe-text">
                            <i class="bi bi-youtube"></i> Rejoignez notre communauté YouTube
                        </span>
                        <a href="https://youtube.com/@bambeysereretv?sub_confirmation=1"
                           target="_blank" rel="noopener noreferrer"
                           class="btn-subscribe">
                            <i class="bi bi-bell-fill"></i> S'abonner
                        </a>
                    </div>

                    <!-- Stats -->
                    <div class="hero-stats-row">
                        <div class="hero-stat">
                            <strong><?= number_format((int)$nb_videos) ?></strong>
                            <span>Vidéos</span>
                        </div>
                        <div class="hero-stat">
                            <strong><?= number_format((int)$nb_actus) ?></strong>
                            <span>Articles</span>
                        </div>
                        <div class="hero-stat">
                            <strong><?= number_format((int)$nb_evts) ?></strong>
                            <span>Événements</span>
                        </div>
                        <div class="hero-stat">
                            <strong><?= number_format((int)$total_vues) ?></strong>
                            <span>Vues</span>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</section>


<!-- ============================================================
     SECTION 2 : VIDÉOS RÉCENTES
     ============================================================ -->
<section class="section-grey" id="videos">
    <div class="container">

        <div class="section-header">
            <span class="section-label">📹 Nos contenus</span>
            <h2 class="section-title">Dernières <span>Vidéos</span></h2>
            <div class="section-line"></div>
        </div>

        <?php if (!empty($videos)) : ?>

            <div class="row g-4">
                <?php foreach ($videos as $v) :
                    // Miniature : uploadée > YouTube auto > placeholder
                    $yt_id = !empty($v['lien_youtube']) ? extraire_yt($v['lien_youtube']) : '';
                    if (!empty($v['miniature'])) {
                        $thumb = '../assets/images/' . htmlspecialchars($v['miniature'], ENT_QUOTES, 'UTF-8');
                    } elseif ($yt_id) {
                        $thumb = "https://img.youtube.com/vi/{$yt_id}/mqdefault.jpg";
                    } else {
                        $thumb = '';
                    }
                    // Lien lecture
                    $lien = !empty($v['lien_youtube'])
                            ? htmlspecialchars($v['lien_youtube'], ENT_QUOTES, 'UTF-8')
                            : 'videos.php?id=' . (int)$v['id'];
                    $date = date('d/m/Y', strtotime($v['cree_le']));
                ?>
                <div class="col-lg-4 col-md-6 fade-in-up">
                    <div class="video-card">

                        <div class="video-thumb">
                            <?php if ($thumb) : ?>
                                <img src="<?= $thumb ?>"
                                     alt="<?= htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8') ?>"
                                     loading="lazy">
                            <?php else : ?>
                                <div class="video-thumb-placeholder">🎬</div>
                            <?php endif; ?>

                            <span class="video-cat-badge">
                                <?= htmlspecialchars(ucfirst($v['categorie']), ENT_QUOTES, 'UTF-8') ?>
                            </span>

                            <a href="#" class="video-play-btn"
                               onclick="ouvrirVideo('<?= $yt_id ?: '' ?>', '<?= addslashes(htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8')) ?>'); return false;"
                               aria-label="Lire la vidéo">
                                <div class="play-icon"><i class="bi bi-play-fill"></i></div>
                            </a>

                            <?php if ($v['vues'] > 0) : ?>
                                <span class="video-vues-badge">
                                    <i class="bi bi-eye-fill"></i>
                                    <?= number_format((int)$v['vues']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="video-body">
                            <h3 class="video-titre">
                                <a href="#"
                                   onclick="ouvrirVideo('<?= $yt_id ?: '' ?>', '<?= addslashes(htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8')) ?>'); return false;"
                                   style="color:inherit;text-decoration:none;">
                                    <?= htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </h3>
                            <p class="video-date">
                                <i class="bi bi-calendar3"></i> <?= $date ?>
                            </p>
                        </div>

                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5">
                <a href="videos.php" class="btn-voir-tout">
                    Toutes les vidéos <i class="bi bi-arrow-right"></i>
                </a>
            </div>

        <?php else : ?>
            <div class="empty-state">
                <i class="bi bi-camera-video-off"></i>
                <h3>Aucune vidéo publiée</h3>
                <p>Revenez bientôt, du contenu arrive !</p>
            </div>
        <?php endif; ?>

    </div>
</section>


<!-- ============================================================
     SECTION 3 : BANDE STATISTIQUES
     ============================================================ -->
<section class="section-bleu">
    <div class="container">
        <div class="row text-center g-4">
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-number"><?= number_format((int)$nb_videos) ?>+</div>
                    <div class="stat-label">Vidéos publiées</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-number"><?= number_format((int)$nb_actus) ?>+</div>
                    <div class="stat-label">Articles rédigés</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-number"><?= number_format((int)$nb_evts) ?>+</div>
                    <div class="stat-label">Événements couverts</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-item">
                    <div class="stat-number"><?= number_format((int)$total_vues) ?>+</div>
                    <div class="stat-label">Vues totales</div>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- ============================================================
     SECTION 4 : ACTUALITÉS
     ============================================================ -->
<section class="section-light" id="actualites">
    <div class="container">

        <div class="section-header">
            <span class="section-label">📰 Informations</span>
            <h2 class="section-title">Dernières <span>Actualités</span></h2>
            <div class="section-line"></div>
        </div>

        <?php if (!empty($actualites)) : ?>

            <div class="row g-4">
                <?php foreach ($actualites as $a) :
                    $date_a = date('d/m/Y', strtotime($a['cree_le']));
                ?>
                <div class="col-lg-4 col-md-6 fade-in-up">
                    <div class="actu-card">

                        <?php if (!empty($a['image'])) : ?>
                            <img class="actu-img"
                                 src="../assets/images/<?= htmlspecialchars($a['image'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($a['titre'], ENT_QUOTES, 'UTF-8') ?>"
                                 loading="lazy">
                        <?php else : ?>
                            <div class="actu-img-placeholder">📰</div>
                        <?php endif; ?>

                        <div class="actu-body">
                            <div class="actu-cat">
                                <?= htmlspecialchars(ucfirst($a['categorie']), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <h3 class="actu-titre">
                                <?= htmlspecialchars($a['titre'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                            <?php if (!empty($a['resume'])) : ?>
                                <p class="actu-resume">
                                    <?= htmlspecialchars($a['resume'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            <?php endif; ?>
                            <div class="actu-footer">
                                <span class="actu-date">
                                    <i class="bi bi-calendar3"></i> <?= $date_a ?>
                                </span>
                                <a href="actualites.php?id=<?= (int)$a['id'] ?>" class="actu-lire">
                                    Lire <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>

                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5">
                <a href="actualites.php" class="btn-voir-tout">
                    Toutes les actualités <i class="bi bi-arrow-right"></i>
                </a>
            </div>

        <?php else : ?>
            <div class="empty-state">
                <i class="bi bi-newspaper"></i>
                <h3>Aucune actualité</h3>
                <p>Revenez bientôt !</p>
            </div>
        <?php endif; ?>

    </div>
</section>


<!-- ============================================================
     SECTION 5 : ÉVÉNEMENTS À VENIR
     ============================================================ -->
<section class="section-events-dark" id="evenements">
    <div class="container">

        <div class="section-header">
            <span class="section-label light">📅 Agenda</span>
            <h2 class="section-title light">Prochains <span>Événements</span></h2>
            <div class="section-line"></div>
        </div>

        <?php if (!empty($evenements)) : ?>

            <div class="row g-4">
                <?php foreach ($evenements as $e) :
                    $ts    = strtotime($e['date_debut']);
                    $jour  = date('d', $ts);
                    // Mois en français via IntlDateFormatter si disponible, sinon date()
                    if (class_exists('IntlDateFormatter')) {
                        $fmt  = new IntlDateFormatter('fr_FR', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM yyyy');
                        $mois = ucfirst($fmt->format($ts));
                    } else {
                        $mois = date('M Y', $ts);
                    }
                    $heure = date('H\hi', $ts);
                ?>
                <div class="col-lg-4 col-md-6 fade-in-up">
                    <div class="event-card">

                        <div class="event-date-band">
                            <div class="event-date-num"><?= $jour ?></div>
                            <div class="event-date-info">
                                <div class="event-date-mois">
                                    <?= htmlspecialchars($mois, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="event-date-heure">
                                    <i class="bi bi-clock"></i> <?= $heure ?>
                                </div>
                            </div>
                            <?php if ($e['statut'] === 'en_cours') : ?>
                                <span class="event-live-badge">● En cours</span>
                            <?php endif; ?>
                        </div>

                        <div class="event-body">
                            <h3 class="event-titre">
                                <?= htmlspecialchars($e['titre'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                            <?php if (!empty($e['description'])) : ?>
                                <p class="event-desc">
                                    <?= htmlspecialchars($e['description'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($e['lieu'])) : ?>
                                <div class="event-lieu">
                                    <i class="bi bi-geo-alt-fill"></i>
                                    <?= htmlspecialchars($e['lieu'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5">
                <a href="evenements.php" class="btn-voir-tout light">
                    Tous les événements <i class="bi bi-arrow-right"></i>
                </a>
            </div>

        <?php else : ?>
            <div class="empty-state" style="color:#4a5a7a;">
                <i class="bi bi-calendar-x" style="color:#2a3555;"></i>
                <h3 style="color:#3a4a6a;">Aucun événement à venir</h3>
                <p>Consultez-nous prochainement.</p>
            </div>
        <?php endif; ?>

    </div>
</section>


<!-- ============================================================
     SECTION 6 : CTA CONTACT
     ============================================================ -->
<section class="cta-section">
    <div class="container">
        <span class="section-label">✉️ Restons en contact</span>
        <h2 class="section-title mt-2">Vous avez un <span>projet</span> ?</h2>
        <div class="section-line"></div>
        <p style="color:#6a7a99; max-width:500px; margin:20px auto 36px; line-height:1.8;">
            Partenariat, reportage, couverture d'événement ou simple question —
            notre équipe est à votre écoute.
        </p>
        <a href="contact.php" class="btn-bstv-rouge">
            <i class="bi bi-envelope-fill"></i> Nous contacter
        </a>
    </div>
</section>


<!-- ============================================================
     FOOTER
     ============================================================ -->
<div class="footer-separator"></div>

<footer class="site-footer">
    <div class="container">
        <div class="row gy-5">

            <!-- Colonne 1 : Logo + description + réseaux -->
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

            <!-- Colonne 2 : Navigation -->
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

            <!-- Colonne 3 : Catégories -->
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

            <!-- Colonne 4 : Contact -->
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
// --------------------------------------------------------
//  Bouton retour en haut
// --------------------------------------------------------
const btnTop = document.getElementById('backToTop');
window.addEventListener('scroll', () => {
    btnTop.classList.toggle('visible', window.scrollY > 300);
});

// --------------------------------------------------------
//  Animation fade-in-up au scroll (Intersection Observer)
//  Chaque .fade-in-up apparaît quand il entre dans la vue
// --------------------------------------------------------
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, i) => {
        if (entry.isIntersecting) {
            setTimeout(() => {
                entry.target.classList.add('visible');
            }, i * 80); // délai progressif entre les cartes
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.12 });

document.querySelectorAll('.fade-in-up').forEach(el => observer.observe(el));
</script>

<!-- ============================================================
     POPUP LECTEUR VIDÉO
     ============================================================ -->
<div id="videoModal" class="video-modal" onclick="fermerVideo(event)">
    <div class="video-modal-content">
        <button class="video-modal-close" onclick="fermerVideo()"
                aria-label="Fermer">
            <i class="bi bi-x-lg"></i>
        </button>
        <div class="video-modal-titre" id="videoModalTitre"></div>
        <div class="video-modal-player">
            <iframe id="videoModalFrame" src="" frameborder="0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
        </div>
        <div class="video-modal-footer">
            <a href="https://youtube.com/@bambeysereretv?sub_confirmation=1"
               target="_blank" rel="noopener noreferrer"
               class="btn-subscribe-modal">
                <i class="bi bi-youtube"></i> S'abonner à la chaîne
            </a>
            <a href="videos.php" class="btn-voir-tout-modal">
                <i class="bi bi-grid-fill"></i> Toutes les vidéos
            </a>
        </div>
    </div>
</div>

<style>
/* ── Hero lecteur YouTube ── */
.hero-yt-player {
    position: relative;
    width: 100%;
    padding-top: 56.25%; /* 16:9 */
    border-radius: 14px;
    overflow: hidden;
    background: #000;
    box-shadow: 0 8px 32px rgba(0,0,0,.4);
}
.hero-yt-player iframe {
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    border: none;
}
.hero-subscribe-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background: rgba(255,255,255,.06);
    border: 1px solid rgba(255,255,255,.1);
    border-radius: 10px;
    padding: 10px 16px;
    margin-top: 12px;
    flex-wrap: wrap;
}
.subscribe-text {
    font-size: .84rem;
    color: rgba(255,255,255,.75);
    display: flex;
    align-items: center;
    gap: 7px;
}
.subscribe-text .bi-youtube { color: #FF0000; font-size: 1.1rem; }
.btn-subscribe {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 20px;
    background: #FF0000;
    color: #fff;
    border-radius: 50px;
    font-weight: 700;
    font-size: .84rem;
    text-decoration: none;
    transition: background .2s, transform .2s;
    white-space: nowrap;
}
.btn-subscribe:hover { background: #cc0000; color: #fff; transform: scale(1.04); }

/* ── Popup vidéo ── */
.video-modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.88);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 16px;
    backdrop-filter: blur(4px);
}
.video-modal.active { display: flex; }
.video-modal-content {
    background: #0D1120;
    border-radius: 16px;
    width: 100%;
    max-width: 860px;
    overflow: hidden;
    border: 1px solid rgba(255,255,255,.1);
    position: relative;
}
.video-modal-close {
    position: absolute;
    top: 12px; right: 12px;
    background: rgba(255,255,255,.1);
    border: none;
    color: #fff;
    width: 36px; height: 36px;
    border-radius: 50%;
    font-size: 1rem;
    cursor: pointer;
    z-index: 10;
    display: flex; align-items: center; justify-content: center;
    transition: background .2s;
}
.video-modal-close:hover { background: #D42B2B; }
.video-modal-titre {
    padding: 16px 52px 8px 20px;
    font-family: 'Oswald', sans-serif;
    font-size: 1rem;
    font-weight: 600;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.video-modal-player {
    position: relative;
    padding-top: 56.25%;
    background: #000;
}
.video-modal-player iframe {
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
}
.video-modal-footer {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 14px;
    padding: 14px 20px;
    flex-wrap: wrap;
}
.btn-subscribe-modal {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 9px 22px;
    background: #FF0000; color: #fff;
    border-radius: 50px; font-weight: 700; font-size: .84rem;
    text-decoration: none; transition: background .2s;
}
.btn-subscribe-modal:hover { background: #cc0000; color: #fff; }
.btn-voir-tout-modal {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 9px 22px;
    background: rgba(255,255,255,.08); color: #fff;
    border: 1px solid rgba(255,255,255,.15);
    border-radius: 50px; font-weight: 600; font-size: .84rem;
    text-decoration: none; transition: background .2s;
}
.btn-voir-tout-modal:hover { background: rgba(255,255,255,.15); }

@media (max-width: 575.98px) {
    .hero-subscribe-bar { justify-content: center; text-align: center; }
    .video-modal-content { border-radius: 10px; }
}
</style>

<script>
// Ouvre le popup avec la vidéo YouTube
function ouvrirVideo(ytId, titre) {
    if (!ytId) return;
    document.getElementById('videoModalFrame').src =
        'https://www.youtube.com/embed/' + ytId + '?autoplay=1&rel=0&modestbranding=1';
    document.getElementById('videoModalTitre').textContent = titre || '';
    document.getElementById('videoModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

// Ferme le popup
function fermerVideo(e) {
    if (e && e.target !== document.getElementById('videoModal')) return;
    document.getElementById('videoModalFrame').src = '';
    document.getElementById('videoModal').classList.remove('active');
    document.body.style.overflow = '';
}

// Fermer avec la touche Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') fermerVideo();
});
</script>

</body>
</html>