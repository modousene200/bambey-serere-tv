<?php
// ============================================================
//  FICHIER  : public/videos.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Page publique — liste toutes les vidéos publiées
//
//  Fonctionnement :
//  - L'admin publie des vidéos depuis admin/videos.php
//  - Elles apparaissent ici automatiquement (statut='publie')
//  - Minimum 6 cartes par page
//  - Filtre par catégorie via ?categorie=xxx
//  - Pagination via ?page=N
//  - Clic sur une carte → modal lecteur YouTube intégré
// ============================================================

require_once '../config/database.php';
require_once '../config/infos.php';

$page_courante = "videos.php";

// ------------------------------------------------------------
//  CATÉGORIES DISPONIBLES (correspond à l'ENUM en BDD)
// ------------------------------------------------------------
$categories_dispo = ['culture', 'musique', 'evenement', 'actualite', 'autre'];

// ------------------------------------------------------------
//  FILTRE CATÉGORIE via ?categorie=xxx
// ------------------------------------------------------------
$cat_filtre = '';
if (isset($_GET['categorie']) && in_array($_GET['categorie'], $categories_dispo, true)) {
    $cat_filtre = $_GET['categorie'];
}

// ------------------------------------------------------------
//  PAGINATION — 6 cartes minimum par page
// ------------------------------------------------------------
$par_page = 6;
$page_num = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page_num - 1) * $par_page;

// ------------------------------------------------------------
//  REQUÊTES SQL selon filtre catégorie
// ------------------------------------------------------------
if (!empty($cat_filtre)) {

    $stmt_count = $pdo->prepare(
        "SELECT COUNT(*) FROM videos WHERE statut='publie' AND categorie=:cat"
    );
    $stmt_count->execute([':cat' => $cat_filtre]);

    $stmt = $pdo->prepare(
        "SELECT id, titre, description, lien_youtube, miniature, categorie, vues, cree_le
         FROM videos
         WHERE statut='publie' AND categorie=:cat
         ORDER BY cree_le DESC
         LIMIT :limite OFFSET :offset"
    );
    $stmt->bindValue(':cat',    $cat_filtre, PDO::PARAM_STR);
    $stmt->bindValue(':limite', $par_page,   PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,     PDO::PARAM_INT);
    $stmt->execute();

} else {

    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE statut='publie'");
    $stmt_count->execute();

    $stmt = $pdo->prepare(
        "SELECT id, titre, description, lien_youtube, miniature, categorie, vues, cree_le
         FROM videos
         WHERE statut='publie'
         ORDER BY cree_le DESC
         LIMIT :limite OFFSET :offset"
    );
    $stmt->bindValue(':limite', $par_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
    $stmt->execute();
}

$total_videos = (int)$stmt_count->fetchColumn();
$videos       = $stmt->fetchAll();
$total_pages  = (int)ceil($total_videos / $par_page);

// ------------------------------------------------------------
//  VIDÉO EN VEDETTE — la plus vue
// ------------------------------------------------------------
$stmt_vedette = $pdo->prepare(
    "SELECT id, titre, description, lien_youtube, miniature, categorie, vues, cree_le
     FROM videos
     WHERE statut='publie'
     ORDER BY vues DESC, cree_le DESC
     LIMIT 1"
);
$stmt_vedette->execute();
$video_vedette = $stmt_vedette->fetch();

// ------------------------------------------------------------
//  COMPTEURS PAR CATÉGORIE (pour les badges dans les filtres)
// ------------------------------------------------------------
$stmt_cats = $pdo->query(
    "SELECT categorie, COUNT(*) as nb FROM videos WHERE statut='publie' GROUP BY categorie"
);
$compteurs_cats = [];
foreach ($stmt_cats->fetchAll() as $row) {
    $compteurs_cats[$row['categorie']] = (int)$row['nb'];
}
$total_toutes = array_sum($compteurs_cats);

// ------------------------------------------------------------
//  FONCTIONS UTILITAIRES
// ------------------------------------------------------------

// Extrait l'ID YouTube depuis une URL
function extraire_yt(string $url): string {
    preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m);
    return $m[1] ?? '';
}

// Construit l'URL embed YouTube (avec autoplay)
function embed_url(string $url): string {
    $id = extraire_yt($url);
    return $id ? "https://www.youtube.com/embed/{$id}?autoplay=1&rel=0" : '';
}

// Construit l'URL de la miniature d'une vidéo
function thumb_url(array $v): string {
    if (!empty($v['miniature'])) {
        return '../assets/images/' . htmlspecialchars($v['miniature'], ENT_QUOTES, 'UTF-8');
    }
    $id = !empty($v['lien_youtube']) ? extraire_yt($v['lien_youtube']) : '';
    return $id ? "https://img.youtube.com/vi/{$id}/mqdefault.jpg" : '';
}

// Construit l'URL href d'un lien de pagination en conservant le filtre
function lien_page(int $page, string $cat): string {
    $params = [];
    if ($cat !== '') $params['categorie'] = $cat;
    $params['page'] = $page;
    return 'videos.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vidéos — Bambey Sérère TV</title>
    <meta name="description" content="Regardez toutes les vidéos de Bambey Sérère TV — culture, musique, événements Sérères.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        /* ===== Vidéo vedette ===== */
        .vedette-section {
            background   : #0A0E1A;
            padding      : 50px 0;
            border-bottom: 1px solid #1a2035;
        }

        .vedette-player {
            position     : relative;
            aspect-ratio : 16/9;
            background   : #000;
            border-radius: 14px;
            overflow     : hidden;
            box-shadow   : 0 20px 60px rgba(0,0,0,0.6);
            cursor       : pointer;
        }

        .vedette-player img {
            width     : 100%;
            height    : 100%;
            object-fit: cover;
            transition: transform 0.4s;
        }

        .vedette-player:hover img { transform: scale(1.03); }

        .vedette-play-overlay {
            position       : absolute;
            inset          : 0;
            display        : flex;
            align-items    : center;
            justify-content: center;
            background     : rgba(0,0,0,0.32);
            transition     : background 0.3s;
            border         : none;
            cursor         : pointer;
            width          : 100%;
        }

        .vedette-play-overlay:hover { background: rgba(0,0,0,0.5); }

        .vedette-play-icon {
            width          : 80px;
            height         : 80px;
            background     : #E53935;
            border-radius  : 50%;
            display        : flex;
            align-items    : center;
            justify-content: center;
            color          : white;
            font-size      : 2rem;
            box-shadow     : 0 8px 30px rgba(229,57,53,0.7);
            transition     : transform 0.2s;
        }

        .vedette-play-overlay:hover .vedette-play-icon { transform: scale(1.1); }

        .vedette-cat-badge {
            position      : absolute;
            top           : 14px;
            left          : 14px;
            background    : #E53935;
            color         : white;
            font-size     : 0.7rem;
            font-weight   : 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding       : 5px 14px;
            border-radius : 50px;
        }

        .vedette-titre {
            font-family  : 'Oswald', sans-serif;
            font-size    : 1.9rem;
            font-weight  : 700;
            color        : white;
            line-height  : 1.2;
            margin-bottom: 14px;
        }

        .vedette-desc {
            color            : #6a7a99;
            font-size        : 0.92rem;
            line-height      : 1.7;
            margin-bottom    : 20px;
            display          : -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow         : hidden;
        }

        .vedette-meta {
            display    : flex;
            align-items: center;
            gap        : 18px;
            flex-wrap  : wrap;
            margin-bottom: 22px;
        }

        .vedette-meta span {
            font-size  : 0.82rem;
            color      : #4a5a7a;
            display    : flex;
            align-items: center;
            gap        : 5px;
        }

        /* ===== Modal lecteur ===== */
        .modal-player .modal-content {
            background   : #0A0E1A;
            border       : 1px solid #1a2035;
            border-radius: 16px;
            overflow     : hidden;
        }

        .modal-player .modal-header {
            border-bottom: 1px solid #1a2035;
            padding      : 14px 20px;
        }

        .modal-player .modal-title {
            font-family: 'Oswald', sans-serif;
            color      : white;
            font-size  : 1rem;
            white-space: nowrap;
            overflow   : hidden;
            text-overflow: ellipsis;
            max-width  : 90%;
        }

        .modal-player .btn-close { filter: invert(1); }
        .modal-player .modal-body { padding: 0; }

        .modal-player iframe {
            width        : 100%;
            aspect-ratio : 16/9;
            border       : none;
            display      : block;
        }

        /* ===== Grille ===== */
        .videos-grid-section { background: #f4f6f9; padding: 60px 0; }

        .results-bar {
            display        : flex;
            justify-content: space-between;
            align-items    : center;
            margin-bottom  : 28px;
            flex-wrap      : wrap;
            gap            : 10px;
        }

        .results-info {
            font-size  : 0.85rem;
            color      : #9aa0b0;
            display    : flex;
            align-items: center;
            gap        : 6px;
        }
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
                <!-- active sur Vidéos -->
                <li class="nav-item"><a class="nav-link active" href="videos.php"><i class="bi bi-play-circle-fill me-1 d-lg-none"></i>Vidéos</a></li>
                <li class="nav-item"><a class="nav-link" href="actualites.php"><i class="bi bi-newspaper me-1 d-lg-none"></i>Actualités</a></li>
                <li class="nav-item"><a class="nav-link" href="evenements.php"><i class="bi bi-calendar-event-fill me-1 d-lg-none"></i>Événements</a></li>
                <li class="nav-item"><a class="nav-link" href="contact.php"><i class="bi bi-envelope-fill me-1 d-lg-none"></i>Contact</a></li>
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
                <li class="breadcrumb-item"><a href="index.php"><i class="bi bi-house-fill me-1"></i>Accueil</a></li>
                <li class="breadcrumb-item active">Vidéos</li>
            </ol>
        </nav>
        <h1><i class="bi bi-play-circle-fill me-3" style="color:#E53935;"></i>Nos Vidéos</h1>
        <p class="mt-2">
            <?= $total_toutes ?> vidéo<?= $total_toutes > 1 ? 's' : '' ?> publiée<?= $total_toutes > 1 ? 's' : '' ?> par l'équipe BSTV
        </p>
    </div>
</div>


<!-- ============================================================
     VIDÉO EN VEDETTE
     ============================================================ -->
<?php if ($video_vedette) :
    $thumb_v = thumb_url($video_vedette);
    $embed_v = !empty($video_vedette['lien_youtube']) ? embed_url($video_vedette['lien_youtube']) : '';
    $date_v  = date('d/m/Y', strtotime($video_vedette['cree_le']));
?>
<section class="vedette-section">
    <div class="container">

        <div class="mb-4">
            <span class="section-label" style="color:#ff8a80;">⭐ À la une</span>
            <h2 class="section-title light mt-1" style="font-size:1.3rem;">Vidéo en vedette</h2>
        </div>

        <div class="row align-items-center g-4">

            <!-- Player -->
            <div class="col-lg-7">
                <div class="vedette-player">
                    <?php if ($thumb_v) : ?>
                        <img src="<?= $thumb_v ?>"
                             alt="<?= htmlspecialchars($video_vedette['titre'], ENT_QUOTES, 'UTF-8') ?>"
                             loading="eager">
                    <?php else : ?>
                        <div style="width:100%;height:100%;background:linear-gradient(135deg,#0D47A1,#1565C0);
                                    display:flex;align-items:center;justify-content:center;font-size:5rem;">🎬</div>
                    <?php endif; ?>

                    <!-- Badge catégorie -->
                    <span class="vedette-cat-badge">
                        <?= htmlspecialchars(ucfirst($video_vedette['categorie']), ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <!-- Bouton play → modal ou lien externe -->
                    <?php if ($embed_v) : ?>
                        <button class="vedette-play-overlay"
                                data-bs-toggle="modal"
                                data-bs-target="#modalPlayer"
                                data-embed="<?= htmlspecialchars($embed_v, ENT_QUOTES, 'UTF-8') ?>"
                                data-titre="<?= htmlspecialchars($video_vedette['titre'], ENT_QUOTES, 'UTF-8') ?>"
                                aria-label="Lire la vidéo vedette">
                            <div class="vedette-play-icon"><i class="bi bi-play-fill"></i></div>
                        </button>
                    <?php elseif (!empty($video_vedette['lien_youtube'])) : ?>
                        <a href="<?= htmlspecialchars($video_vedette['lien_youtube'], ENT_QUOTES, 'UTF-8') ?>"
                           class="vedette-play-overlay" target="_blank" rel="noopener">
                            <div class="vedette-play-icon"><i class="bi bi-play-fill"></i></div>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Infos -->
            <div class="col-lg-5" style="padding-left:24px;">
                <div style="font-size:0.72rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;
                            color:#E53935;margin-bottom:10px;">
                    <?= htmlspecialchars(ucfirst($video_vedette['categorie']), ENT_QUOTES, 'UTF-8') ?>
                </div>
                <h2 class="vedette-titre">
                    <?= htmlspecialchars($video_vedette['titre'], ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <?php if (!empty($video_vedette['description'])) : ?>
                    <p class="vedette-desc">
                        <?= htmlspecialchars($video_vedette['description'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>
                <div class="vedette-meta">
                    <span><i class="bi bi-calendar3"></i> <?= $date_v ?></span>
                    <?php if ($video_vedette['vues'] > 0) : ?>
                        <span><i class="bi bi-eye-fill"></i> <?= number_format((int)$video_vedette['vues']) ?> vues</span>
                    <?php endif; ?>
                </div>

                <?php if ($embed_v) : ?>
                    <button class="btn-bstv-rouge"
                            data-bs-toggle="modal"
                            data-bs-target="#modalPlayer"
                            data-embed="<?= htmlspecialchars($embed_v, ENT_QUOTES, 'UTF-8') ?>"
                            data-titre="<?= htmlspecialchars($video_vedette['titre'], ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi bi-play-fill"></i> Regarder maintenant
                    </button>
                <?php elseif (!empty($video_vedette['lien_youtube'])) : ?>
                    <a href="<?= htmlspecialchars($video_vedette['lien_youtube'], ENT_QUOTES, 'UTF-8') ?>"
                       class="btn-bstv-rouge" target="_blank" rel="noopener">
                        <i class="bi bi-play-fill"></i> Voir sur YouTube
                    </a>
                <?php endif; ?>
            </div>

        </div>
    </div>
</section>
<?php endif; ?>


<!-- ============================================================
     BARRE FILTRES CATÉGORIE
     ============================================================ -->
<div class="filter-bar">
    <div class="container">
        <div class="d-flex gap-2 flex-wrap align-items-center justify-content-between">

            <div class="d-flex gap-2 flex-wrap">
                <!-- Toutes -->
                <a href="videos.php" class="filter-btn <?= empty($cat_filtre) ? 'active' : '' ?>">
                    Toutes <span style="font-size:.72rem;opacity:.7;">(<?= $total_toutes ?>)</span>
                </a>
                <!-- Une par catégorie publiée -->
                <?php foreach ($categories_dispo as $cat) :
                    $nb = $compteurs_cats[$cat] ?? 0;
                    if ($nb === 0) continue;
                ?>
                    <a href="videos.php?categorie=<?= urlencode($cat) ?>"
                       class="filter-btn <?= $cat_filtre === $cat ? 'active' : '' ?>">
                        <?= ucfirst($cat) ?> <span style="font-size:.72rem;opacity:.7;">(<?= $nb ?>)</span>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Info résultats -->
            <div class="results-info">
                <i class="bi bi-film"></i>
                <?= $total_videos ?> résultat<?= $total_videos > 1 ? 's' : '' ?>
                <?php if (!empty($cat_filtre)) : ?>
                    — <strong><?= ucfirst($cat_filtre) ?></strong>
                <?php endif; ?>
                &nbsp;• Page <?= $page_num ?>/<?= max(1, $total_pages) ?>
            </div>

        </div>
    </div>
</div>


<!-- ============================================================
     GRILLE DES VIDÉOS — minimum 6 cartes si l'admin publie
     ============================================================ -->
<section class="videos-grid-section">
    <div class="container">

        <?php if (!empty($videos)) : ?>

            <div class="row g-4">
                <?php foreach ($videos as $v) :
                    $thumb  = thumb_url($v);
                    $embed  = !empty($v['lien_youtube']) ? embed_url($v['lien_youtube']) : '';
                    $lien   = !empty($v['lien_youtube'])
                              ? htmlspecialchars($v['lien_youtube'], ENT_QUOTES, 'UTF-8')
                              : '#';
                    $date_v = date('d/m/Y', strtotime($v['cree_le']));
                ?>
                <div class="col-lg-4 col-md-6 fade-in-up">
                    <div class="video-card">

                        <!-- Miniature -->
                        <div class="video-thumb">
                            <?php if ($thumb) : ?>
                                <img src="<?= $thumb ?>"
                                     alt="<?= htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8') ?>"
                                     loading="lazy">
                            <?php else : ?>
                                <div class="video-thumb-placeholder">🎬</div>
                            <?php endif; ?>

                            <!-- Badge catégorie -->
                            <span class="video-cat-badge">
                                <?= htmlspecialchars(ucfirst($v['categorie']), ENT_QUOTES, 'UTF-8') ?>
                            </span>

                            <!-- Bouton play :
                                 YouTube → modal intégré
                                 Autre   → lien externe -->
                            <?php if ($embed) : ?>
                                <button class="video-play-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPlayer"
                                        data-embed="<?= htmlspecialchars($embed, ENT_QUOTES, 'UTF-8') ?>"
                                        data-titre="<?= htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8') ?>"
                                        aria-label="Lire <?= htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="play-icon"><i class="bi bi-play-fill"></i></div>
                                </button>
                            <?php elseif ($lien !== '#') : ?>
                                <a href="<?= $lien ?>" class="video-play-btn"
                                   target="_blank" rel="noopener"
                                   aria-label="Lire <?= htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="play-icon"><i class="bi bi-play-fill"></i></div>
                                </a>
                            <?php endif; ?>

                            <!-- Compteur vues -->
                            <?php if ($v['vues'] > 0) : ?>
                                <span class="video-vues-badge">
                                    <i class="bi bi-eye-fill"></i>
                                    <?= number_format((int)$v['vues']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Corps carte -->
                        <div class="video-body">
                            <h3 class="video-titre">
                                <?= htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                            <?php if (!empty($v['description'])) : ?>
                                <p style="font-size:.82rem;color:#9aa0b0;line-height:1.5;margin-bottom:10px;
                                          display:-webkit-box;-webkit-line-clamp:2;line-clamp:2;
                                          -webkit-box-orient:vertical;overflow:hidden;">
                                    <?= htmlspecialchars($v['description'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            <?php endif; ?>

                            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:auto;">
                                <span class="video-date">
                                    <i class="bi bi-calendar3"></i> <?= $date_v ?>
                                </span>
                                <!-- Bouton "Voir" fonctionnel -->
                                <?php if ($embed) : ?>
                                    <button class="btn-bstv-rouge"
                                            style="font-size:.75rem;padding:5px 14px;"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalPlayer"
                                            data-embed="<?= htmlspecialchars($embed, ENT_QUOTES, 'UTF-8') ?>"
                                            data-titre="<?= htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="bi bi-play-fill"></i> Voir
                                    </button>
                                <?php elseif ($lien !== '#') : ?>
                                    <a href="<?= $lien ?>" target="_blank" rel="noopener"
                                       class="btn-bstv-rouge" style="font-size:.75rem;padding:5px 14px;">
                                        <i class="bi bi-box-arrow-up-right"></i> Voir
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                </div>
                <?php endforeach; ?>
            </div>


            <!-- ============================================================
                 PAGINATION COMPLÈTE — conserve le filtre catégorie
                 ============================================================ -->
            <?php if ($total_pages > 1) : ?>
                <nav class="mt-5 d-flex justify-content-center" aria-label="Pagination">
                    <ul class="pagination pagination-bstv gap-1 flex-wrap">

                        <!-- Précédent -->
                        <li class="page-item <?= $page_num <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= lien_page($page_num - 1, $cat_filtre) ?>"
                               aria-label="Précédent">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>

                        <?php
                        $debut = max(1, $page_num - 2);
                        $fin   = min($total_pages, $page_num + 2);
                        ?>

                        <?php if ($debut > 1) : ?>
                            <li class="page-item">
                                <a class="page-link" href="<?= lien_page(1, $cat_filtre) ?>">1</a>
                            </li>
                            <?php if ($debut > 2) : ?>
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $debut; $i <= $fin; $i++) : ?>
                            <li class="page-item <?= $i === $page_num ? 'active' : '' ?>">
                                <a class="page-link" href="<?= lien_page($i, $cat_filtre) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($fin < $total_pages) : ?>
                            <?php if ($fin < $total_pages - 1) : ?>
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            <?php endif; ?>
                            <li class="page-item">
                                <a class="page-link" href="<?= lien_page($total_pages, $cat_filtre) ?>"><?= $total_pages ?></a>
                            </li>
                        <?php endif; ?>

                        <!-- Suivant -->
                        <li class="page-item <?= $page_num >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= lien_page($page_num + 1, $cat_filtre) ?>"
                               aria-label="Suivant">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>

                    </ul>
                </nav>

                <p class="text-center mt-3" style="font-size:.82rem;color:#9aa0b0;">
                    Vidéos <?= ($offset + 1) ?>–<?= min($offset + $par_page, $total_videos) ?>
                    sur <?= $total_videos ?>
                </p>
            <?php endif; ?>


        <?php else : ?>
            <!-- État vide -->
            <div class="empty-state">
                <i class="bi bi-camera-video-off"></i>
                <h3>Aucune vidéo disponible</h3>
                <?php if (!empty($cat_filtre)) : ?>
                    <p>Aucune vidéo dans la catégorie <strong><?= ucfirst($cat_filtre) ?></strong>.</p>
                    <a href="videos.php" class="btn-bstv-bleu mt-3">
                        <i class="bi bi-grid-3x3-gap-fill"></i> Toutes les vidéos
                    </a>
                <?php else : ?>
                    <p>L'administrateur n'a pas encore publié de vidéo.<br>Revenez bientôt !</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</section>


<!-- ============================================================
     MODAL LECTEUR YOUTUBE
     Injecte dynamiquement l'iframe au clic, la vide à la fermeture
     ============================================================ -->
<div class="modal fade modal-player" id="modalPlayer" tabindex="-1"
     aria-label="Lecteur vidéo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitre">Lecture…</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div id="modalFrame"></div>
            </div>
        </div>
    </div>
</div>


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
                    Bambey Sérère TV — chaîne culturelle dédiée à la communauté Sérère
                    de Bambey et du Sénégal.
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
                <h3 class="footer-heading">Catégories</h3>
                <ul class="footer-links">
                    <?php foreach ($categories_dispo as $cat) :
                        $nb = $compteurs_cats[$cat] ?? 0;
                        if ($nb === 0) continue;
                    ?>
                        <li>
                            <a href="videos.php?categorie=<?= urlencode($cat) ?>">
                                <i class="bi bi-chevron-right"></i> <?= ucfirst($cat) ?> (<?= $nb ?>)
                            </a>
                        </li>
                    <?php endforeach; ?>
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


<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ---- Retour en haut ----
const btnTop = document.getElementById('backToTop');
window.addEventListener('scroll', () => {
    btnTop.classList.toggle('visible', window.scrollY > 300);
});

// ---- Animations fade-in-up ----
const obs = new IntersectionObserver((entries) => {
    entries.forEach((e, i) => {
        if (e.isIntersecting) {
            setTimeout(() => e.target.classList.add('visible'), i * 80);
            obs.unobserve(e.target);
        }
    });
}, { threshold: 0.1 });
document.querySelectorAll('.fade-in-up').forEach(el => obs.observe(el));


// ---- MODAL LECTEUR YOUTUBE ----
// Quand un bouton play est cliqué :
// 1. Récupère data-embed (URL embed YouTube)
// 2. Injecte une <iframe> dans le modal
// 3. Vide l'iframe à la fermeture pour stopper la vidéo

const modalEl  = document.getElementById('modalPlayer');
const frameDiv = document.getElementById('modalFrame');
const titrEl   = document.getElementById('modalTitre');

// Ouverture : injecte l'iframe
modalEl.addEventListener('show.bs.modal', (event) => {
    const trigger = event.relatedTarget;
    const embed   = trigger?.getAttribute('data-embed') || '';
    const titre   = trigger?.getAttribute('data-titre') || 'Lecture…';

    if (titrEl) titrEl.textContent = titre;

    if (embed && frameDiv) {
        frameDiv.innerHTML =
            `<iframe
                src="${embed}"
                allow="autoplay; encrypted-media; picture-in-picture"
                allowfullscreen
                title="${titre}"
            ></iframe>`;
    }
});

// Fermeture : vide l'iframe → stoppe la vidéo
modalEl.addEventListener('hidden.bs.modal', () => {
    if (frameDiv) frameDiv.innerHTML = '';
    if (titrEl)   titrEl.textContent = 'Lecture…';
});
</script>

</body>
</html>