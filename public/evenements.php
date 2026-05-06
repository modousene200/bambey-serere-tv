<?php
// ============================================================
//  FICHIER  : public/evenements.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Page publique — liste des événements
// ============================================================

require_once '../config/database.php';
require_once '../config/infos.php';

$page_courante = "evenements.php";

$par_page = 6;
$page_num = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page_num - 1) * $par_page;

$statuts_dispo = ['a_venir', 'en_cours', 'termine', 'annule'];
$statut_filtre = '';
if (isset($_GET['statut']) && in_array($_GET['statut'], $statuts_dispo, true)) {
    $statut_filtre = $_GET['statut'];
}

if (!empty($statut_filtre)) {
    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM evenements WHERE statut = :statut");
    $stmt_count->execute([':statut' => $statut_filtre]);
    $stmt = $pdo->prepare(
        "SELECT id, titre, description, lieu, date_debut, date_fin, image, lien_externe, statut
         FROM evenements WHERE statut = :statut
         ORDER BY date_debut ASC LIMIT :limite OFFSET :offset"
    );
    $stmt->bindValue(':statut', $statut_filtre, PDO::PARAM_STR);
    $stmt->bindValue(':limite', $par_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
} else {
    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM evenements");
    $stmt_count->execute();
    $stmt = $pdo->prepare(
        "SELECT id, titre, description, lieu, date_debut, date_fin, image, lien_externe, statut
         FROM evenements ORDER BY date_debut ASC LIMIT :limite OFFSET :offset"
    );
    $stmt->bindValue(':limite', $par_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
}

$total_evenements = (int)$stmt_count->fetchColumn();
$evenements       = $stmt->fetchAll();
$total_pages      = (int)ceil($total_evenements / $par_page);

$stmt_featured = $pdo->prepare(
    "SELECT id, titre, description, lieu, date_debut, date_fin, image, lien_externe, statut
     FROM evenements WHERE statut IN ('a_venir','en_cours')
     ORDER BY date_debut ASC LIMIT 1"
);
$stmt_featured->execute();
$evenement_vedette = $stmt_featured->fetch();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Événements — Bambey Sérère TV</title>
    <meta name="description" content="Calendrier des événements culturels Sérères : festivals, cérémonies, concerts à Bambey et au Sénégal.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .event-card {
            background: #fff;
            border-radius: 14px;
            border: 1px solid #e5e9f2;
            overflow: hidden;
            transition: transform .25s, box-shadow .25s;
            height: 100%;
        }
        .event-card:hover { transform: translateY(-4px); box-shadow: 0 10px 30px rgba(0,0,0,.1); }
        .event-card-annule { opacity: .65; }
        .event-date-block {
            background: linear-gradient(135deg, #1E6FD9, #3D8EF0);
            color: #fff;
            padding: 18px 22px;
            display: flex;
            align-items: baseline;
            gap: 6px;
        }
        .event-day   { font-family:'Oswald',sans-serif; font-size:2.2rem; font-weight:700; line-height:1; }
        .event-month { font-family:'Oswald',sans-serif; font-size:1rem;  font-weight:600; text-transform:uppercase; }
        .event-year  { font-size:.75rem; opacity:.75; margin-left:auto; }
        .event-card-body { padding: 20px; }
        .badge-event { display:inline-block; font-size:.62rem; font-weight:700; letter-spacing:1px;
            text-transform:uppercase; padding:3px 10px; border-radius:50px; margin-bottom:10px; }
        .badge-event-avenir  { background:rgba(30,111,217,.1);  color:#1E6FD9; }
        .badge-event-encours { background:rgba(212,43,43,.1);   color:#D42B2B; animation: pulse-badge 2s infinite; }
        .badge-event-termine { background:rgba(0,0,0,.06);      color:#888; }
        .badge-event-annule  { background:rgba(212,43,43,.06);  color:#c44; }
        @keyframes pulse-badge { 0%,100%{opacity:1} 50%{opacity:.6} }
        .event-card-titre { font-family:'Oswald',sans-serif; font-size:1.05rem; font-weight:600;
            color:#0D1225; margin-bottom:8px; line-height:1.3; }
        .event-card-desc  { font-size:.85rem; color:#6B7A99; margin-bottom:12px;
            display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
        .event-card-meta  { list-style:none; padding:0; margin:0 0 14px; display:flex; flex-wrap:wrap; gap:8px; }
        .event-card-meta li { font-size:.78rem; color:#6B7A99; display:flex; align-items:center; gap:5px; }
        .event-card-meta .bi { color:#1E6FD9; font-size:.78rem; }
        .event-card-link { font-size:.83rem; font-weight:600; color:#1E6FD9; text-decoration:none;
            display:inline-flex; align-items:center; gap:5px; transition:gap .2s,color .2s; }
        .event-card-link:hover { gap:9px; color:#D42B2B; }
        .featured-event { background:#fff; border-radius:16px; border:1px solid #e5e9f2;
            overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,.07); }
        .featured-event-img { width:100%; height:320px; object-fit:cover; display:block; }
        .featured-event-placeholder { width:100%; height:320px; background:linear-gradient(135deg,#1E6FD9,#3D8EF0);
            display:flex; align-items:center; justify-content:center; font-size:5rem; color:rgba(255,255,255,.3); }
        .featured-event-body { padding:32px; }
        .featured-event-titre { font-family:'Oswald',sans-serif; font-size:1.6rem; font-weight:700;
            color:#0D1225; margin:10px 0 14px; line-height:1.25; }
        .featured-event-desc { color:#6B7A99; font-size:.93rem; margin-bottom:18px; }
        .event-meta-list { list-style:none; padding:0; margin:0 0 22px; display:flex; flex-wrap:wrap; gap:12px; }
        .event-meta-list li { font-size:.87rem; color:#3A4A68; display:flex; align-items:center; gap:7px; }
        .event-meta-list .bi { color:#1E6FD9; }
        .btn-event-detail { display:inline-flex; align-items:center; gap:8px; padding:11px 24px;
            background:linear-gradient(135deg,#1E6FD9,#3D8EF0); color:#fff; border-radius:50px;
            font-weight:700; font-family:'Oswald',sans-serif; letter-spacing:.5px; font-size:.9rem;
            text-decoration:none; transition:opacity .2s; }
        .btn-event-detail:hover { opacity:.88; color:#fff; }
        .empty-state { text-align:center; padding:80px 20px; color:#9BAABE; }
        .empty-state .bi { font-size:4rem; opacity:.3; display:block; margin-bottom:20px; }
        .empty-state h3 { font-family:'Oswald',sans-serif; color:#0D1225; margin-bottom:12px; }
        .empty-state a { color:#1E6FD9; font-weight:600; text-decoration:none; }
        .filter-bar { display:flex; flex-wrap:wrap; gap:10px; }
        .filter-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 20px;
            border-radius:50px; font-size:.84rem; font-weight:600; text-decoration:none;
            color:#6B7A99; background:#f2f5fb; border:1px solid #e5e9f2; transition:all .2s;
            font-family:'Oswald',sans-serif; letter-spacing:.5px; }
        .filter-btn:hover, .filter-btn.active { background:#1E6FD9; color:#fff; border-color:#1E6FD9; }
        .page-hero { background:linear-gradient(135deg,#0D1120 0%,#1a2545 60%,#0f3460 100%);
            padding:70px 0 50px; margin-bottom:0; }
        .page-hero-content { max-width:700px; }
        .page-hero-label { display:inline-flex; align-items:center; gap:7px; color:#3D8EF0;
            font-size:.8rem; font-weight:700; text-transform:uppercase; letter-spacing:2px; margin-bottom:14px; }
        .page-hero-title { font-family:'Oswald',sans-serif; font-size:2.6rem; font-weight:700;
            color:#fff; margin:0 0 14px; line-height:1.15; }
        .page-hero-title span { color:#D42B2B; }
        .page-hero-desc { color:rgba(255,255,255,.65); font-size:1rem; max-width:560px; margin:0; }
        .section-padding { padding:60px 0; }
        .pagination-wrap { display:flex; justify-content:center; }
        .pagination-list { display:flex; list-style:none; padding:0; margin:0; gap:8px; }
        .page-btn { display:flex; align-items:center; justify-content:center; width:40px; height:40px;
            border-radius:50%; background:#fff; border:1px solid #e5e9f2; color:#3A4A68;
            text-decoration:none; font-weight:600; transition:all .2s; }
        .page-btn:hover, .page-btn.active { background:#1E6FD9; color:#fff; border-color:#1E6FD9; }
    </style>
</head>
<body>

<!-- TOPBAR -->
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

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-bstv" role="navigation" aria-label="Navigation principale">
    <div class="container">
        <a class="navbar-brand" href="index.php" aria-label="Accueil Bambey Sérère TV">
            <div class="logo-img-wrap">
                <img src="../assets/images/logo.png" alt="Logo Bambey Sérère TV"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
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
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="bi bi-house-fill me-1 d-lg-none"></i>Accueil</a></li>
                <li class="nav-item"><a class="nav-link" href="about.php"><i class="bi bi-info-circle-fill me-1 d-lg-none"></i>À propos</a></li>
                <li class="nav-item"><a class="nav-link" href="videos.php"><i class="bi bi-play-circle-fill me-1 d-lg-none"></i>Vidéos</a></li>
                <li class="nav-item"><a class="nav-link" href="actualites.php"><i class="bi bi-newspaper me-1 d-lg-none"></i>Actualités</a></li>
                <li class="nav-item"><a class="nav-link active" href="evenements.php"><i class="bi bi-calendar-event-fill me-1 d-lg-none"></i>Événements</a></li>
                <li class="nav-item"><a class="nav-link" href="contact.php"><i class="bi bi-envelope-fill me-1 d-lg-none"></i>Contact</a></li>
                <li class="nav-item"><a class="nav-link nav-btn-live" href="videos.php"><span class="live-dot"></span>Live</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="page-hero">
    <div class="container">
        <div class="page-hero-content">
            <span class="page-hero-label"><i class="bi bi-calendar-event-fill"></i> Agenda</span>
            <h1 class="page-hero-title">Événements</h1>
            <p class="page-hero-desc">
                Retrouvez tous les événements culturels, cérémonies, concerts et
                rassemblements de la communauté Sérère de Bambey et du Sénégal.
            </p>
        </div>
    </div>
</section>

<!-- CONTENU -->
<section class="section-padding">
    <div class="container">

        <!-- Filtres -->
        <div class="filter-bar mb-5">
            <a href="evenements.php" class="filter-btn <?= empty($statut_filtre) ? 'active' : '' ?>">Tous</a>
            <a href="evenements.php?statut=a_venir"  class="filter-btn <?= $statut_filtre === 'a_venir'  ? 'active' : '' ?>"><i class="bi bi-clock-fill"></i> À venir</a>
            <a href="evenements.php?statut=en_cours" class="filter-btn <?= $statut_filtre === 'en_cours' ? 'active' : '' ?>"><i class="bi bi-circle-fill" style="color:#e63946;font-size:.6rem;"></i> En cours</a>
            <a href="evenements.php?statut=termine"  class="filter-btn <?= $statut_filtre === 'termine'  ? 'active' : '' ?>"><i class="bi bi-check-circle-fill"></i> Terminés</a>
        </div>

        <!-- Événement vedette -->
        <?php if ($evenement_vedette && empty($statut_filtre)) :
            $badge_v = match($evenement_vedette['statut']) {
                'a_venir'  => ['label' => 'À venir',  'class' => 'badge-event-avenir'],
                'en_cours' => ['label' => 'En cours', 'class' => 'badge-event-encours'],
                default    => ['label' => 'À venir',  'class' => 'badge-event-avenir'],
            };
        ?>
        <div class="featured-event mb-5 fade-in-up">
            <div class="row g-0 align-items-center">
                <div class="col-md-5">
                    <?php if (!empty($evenement_vedette['image'])) : ?>
                        <img src="../uploads/evenements/<?= htmlspecialchars($evenement_vedette['image'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($evenement_vedette['titre'], ENT_QUOTES, 'UTF-8') ?>"
                             class="featured-event-img"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                        <div class="featured-event-placeholder" style="display:none;"><i class="bi bi-calendar-event-fill"></i></div>
                    <?php else : ?>
                        <div class="featured-event-placeholder"><i class="bi bi-calendar-event-fill"></i></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-7">
                    <div class="featured-event-body">
                        <span class="badge-event <?= $badge_v['class'] ?>"><?= $badge_v['label'] ?></span>
                        <h2 class="featured-event-titre"><?= htmlspecialchars($evenement_vedette['titre'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <?php if (!empty($evenement_vedette['description'])) : ?>
                            <p class="featured-event-desc">
                                <?= htmlspecialchars(mb_substr($evenement_vedette['description'], 0, 200), ENT_QUOTES, 'UTF-8') ?><?= mb_strlen($evenement_vedette['description']) > 200 ? '…' : '' ?>
                            </p>
                        <?php endif; ?>
                        <ul class="event-meta-list">
                            <?php if (!empty($evenement_vedette['lieu'])) : ?>
                            <li><i class="bi bi-geo-alt-fill"></i><?= htmlspecialchars($evenement_vedette['lieu'], ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endif; ?>
                            <li><i class="bi bi-calendar3"></i><?= date('d/m/Y à H\hi', strtotime($evenement_vedette['date_debut'])) ?></li>
                            <?php if (!empty($evenement_vedette['date_fin'])) : ?>
                            <li><i class="bi bi-calendar-check"></i>Fin : <?= date('d/m/Y à H\hi', strtotime($evenement_vedette['date_fin'])) ?></li>
                            <?php endif; ?>
                        </ul>
                        <?php if (!empty($evenement_vedette['lien_externe'])) : ?>
                            <a href="<?= htmlspecialchars($evenement_vedette['lien_externe'], ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank" rel="noopener noreferrer" class="btn-event-detail">
                                <i class="bi bi-box-arrow-up-right me-2"></i>Plus d'informations
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Grille -->
        <?php if (!empty($evenements)) : ?>
        <div class="row g-4">
            <?php foreach ($evenements as $evt) :
                $badge = match($evt['statut']) {
                    'a_venir'  => ['label' => 'À venir',  'class' => 'badge-event-avenir'],
                    'en_cours' => ['label' => 'En cours', 'class' => 'badge-event-encours'],
                    'termine'  => ['label' => 'Terminé',  'class' => 'badge-event-termine'],
                    'annule'   => ['label' => 'Annulé',   'class' => 'badge-event-annule'],
                    default    => ['label' => 'À venir',  'class' => 'badge-event-avenir'],
                };
            ?>
            <div class="col-md-6 col-lg-4 fade-in-up">
                <div class="event-card <?= $evt['statut'] === 'annule' ? 'event-card-annule' : '' ?>">
                    <div class="event-date-block">
                        <span class="event-day"><?= date('d', strtotime($evt['date_debut'])) ?></span>
                        <span class="event-month"><?= mb_strtoupper(date('M', strtotime($evt['date_debut']))) ?></span>
                        <span class="event-year"><?= date('Y', strtotime($evt['date_debut'])) ?></span>
                    </div>
                    <div class="event-card-body">
                        <span class="badge-event <?= $badge['class'] ?>"><?= $badge['label'] ?></span>
                        <h3 class="event-card-titre"><?= htmlspecialchars($evt['titre'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <?php if (!empty($evt['description'])) : ?>
                            <p class="event-card-desc">
                                <?= htmlspecialchars(mb_substr($evt['description'], 0, 120), ENT_QUOTES, 'UTF-8') ?><?= mb_strlen($evt['description']) > 120 ? '…' : '' ?>
                            </p>
                        <?php endif; ?>
                        <ul class="event-card-meta">
                            <?php if (!empty($evt['lieu'])) : ?>
                            <li><i class="bi bi-geo-alt-fill"></i><?= htmlspecialchars($evt['lieu'], ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endif; ?>
                            <li><i class="bi bi-clock-fill"></i><?= date('H\hi', strtotime($evt['date_debut'])) ?></li>
                            <?php if (!empty($evt['date_fin'])) : ?>
                            <li><i class="bi bi-arrow-right"></i><?= date('d/m/Y', strtotime($evt['date_fin'])) ?></li>
                            <?php endif; ?>
                        </ul>
                        <?php if (!empty($evt['lien_externe'])) : ?>
                            <a href="<?= htmlspecialchars($evt['lien_externe'], ENT_QUOTES, 'UTF-8') ?>"
                               target="_blank" rel="noopener noreferrer" class="event-card-link">
                                En savoir plus <i class="bi bi-arrow-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1) : ?>
        <nav class="pagination-wrap mt-5" aria-label="Pagination">
            <ul class="pagination-list">
                <?php if ($page_num > 1) : ?>
                <li><a href="?<?= http_build_query(array_merge($_GET, ['page' => $page_num - 1])) ?>" class="page-btn"><i class="bi bi-chevron-left"></i></a></li>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $total_pages; $p++) : ?>
                <li><a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>" class="page-btn <?= $p === $page_num ? 'active' : '' ?>"><?= $p ?></a></li>
                <?php endfor; ?>
                <?php if ($page_num < $total_pages) : ?>
                <li><a href="?<?= http_build_query(array_merge($_GET, ['page' => $page_num + 1])) ?>" class="page-btn"><i class="bi bi-chevron-right"></i></a></li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>

        <?php else : ?>
        <div class="empty-state fade-in-up">
            <i class="bi bi-calendar-x"></i>
            <h3>Aucun événement</h3>
            <p>
                <?php if (!empty($statut_filtre)) : ?>
                    Aucun événement avec ce statut. <a href="evenements.php">Voir tous les événements</a>
                <?php else : ?>
                    Aucun événement n'est programmé pour le moment. Revenez bientôt !
                <?php endif; ?>
            </p>
        </div>
        <?php endif; ?>

    </div>
</section>

<!-- FOOTER -->
<div class="footer-separator"></div>
<footer class="site-footer">
    <div class="container">
        <div class="row gy-5">
            <div class="col-lg-4 col-md-6">
                <div class="footer-brand mb-3">
                    <span class="brand-title">BAMBEY SÉRÈRE <span>TV</span></span>
                    <span class="brand-tagline"><?= SITE_SLOGAN ?></span>
                </div>
                <p class="footer-desc">Bambey Sérère TV est la chaîne culturelle dédiée à la communauté Sérère de Bambey et du Sénégal.</p>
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
            <div class="col-lg-4 col-md-6">
                <h3 class="footer-heading">Nous contacter</h3>
                <ul class="footer-contact-list">
                    <li><div class="contact-icon"><i class="bi bi-geo-alt-fill"></i></div><div class="contact-text"><span>Bambey, Région de Diourbel</span><span>Sénégal</span></div></li>
                    <li><div class="contact-icon"><i class="bi bi-telephone-fill"></i></div><div class="contact-text"><a href="tel:<?= CONTACT_TEL_LIEN ?>"><?= CONTACT_TEL ?></a></div></li>
                    <li><div class="contact-icon"><i class="bi bi-envelope-fill"></i></div><div class="contact-text"><a href="mailto:<?= CONTACT_EMAIL ?>"><?= CONTACT_EMAIL ?></a></div></li>
                    <li><div class="contact-icon"><i class="bi bi-clock-fill"></i></div><div class="contact-text"><span><?= CONTACT_HORAIRES ?></span></div></li>
                </ul>
                <a href="contact.php" class="btn-contact-footer mt-3"><i class="bi bi-send-fill"></i> Envoyer un message</a>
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

<button id="backToTop" class="back-to-top" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Retour en haut">
    <i class="bi bi-arrow-up-short"></i>
</button>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const btnTop = document.getElementById('backToTop');
window.addEventListener('scroll', () => { btnTop.classList.toggle('visible', window.scrollY > 300); });
const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, i) => {
        if (entry.isIntersecting) {
            setTimeout(() => entry.target.classList.add('visible'), i * 80);
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.12 });
document.querySelectorAll('.fade-in-up').forEach(el => observer.observe(el));
</script>
</body>
</html>
