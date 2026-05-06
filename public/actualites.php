<?php
// ============================================================
//  FICHIER  : public/actualites.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Page publique — liste et détail des actualités
//
//  Fonctionnement :
//  - Sans ?id=N  → affiche la liste (6 articles min par page)
//  - Avec ?id=N  → affiche le détail d'un article
//  - Filtre par catégorie via ?categorie=xxx
//  - Pagination via ?page=N
//  - L'admin publie depuis admin/actualites.php
// ============================================================

require_once '../config/database.php';
require_once '../config/infos.php';

$categories_dispo = ['culture', 'politique', 'sport', 'societe', 'autre'];

$page_courante = "actualites.php";

// Initialize variables to avoid undefined warnings
$offset = 0;
$total_articles = 0;
$total_toutes = 0;

// ------------------------------------------------------------
//  MODE : liste ou détail ?
// ------------------------------------------------------------
$mode    = 'liste';  // valeur par défaut
$article = null;

if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $mode = 'detail';
}

// ============================================================
//  MODE DÉTAIL — affiche un seul article complet
// ============================================================
if ($mode === 'detail') {

    $id_article = (int)$_GET['id'];

    // Récupère l'article publié correspondant à l'ID
    $stmt = $pdo->prepare(
        "SELECT a.id, a.titre, a.resume, a.contenu, a.image,
                a.categorie, a.cree_le, a.modifie_le,
                adm.nom AS auteur
         FROM actualites a
         LEFT JOIN admins adm ON adm.id = a.admin_id
         WHERE a.id = :id AND a.statut = 'publie'
         LIMIT 1"
    );
    $stmt->execute([':id' => $id_article]);
    $article = $stmt->fetch();

    // Si l'article n'existe pas → redirige vers la liste
    if (!$article) {
        header('Location: actualites.php');
        exit();
    }

    // Articles liés (même catégorie, excluant l'actuel)
    $stmt_lies = $pdo->prepare(
        "SELECT id, titre, image, categorie, cree_le
         FROM actualites
         WHERE statut = 'publie'
           AND categorie = :cat
           AND id != :id
         ORDER BY cree_le DESC
         LIMIT 3"
    );
    $stmt_lies->execute([
        ':cat' => $article['categorie'],
        ':id'  => $id_article
    ]);
    $articles_lies = $stmt_lies->fetchAll();
}

// ============================================================
//  MODE LISTE — affiche les articles paginés + filtres
// ============================================================
if ($mode === 'liste') {

    // Catégories disponibles
    $categories_dispo = ['culture', 'politique', 'sport', 'societe', 'autre'];

    // Filtre catégorie
    $cat_filtre = '';
    if (isset($_GET['categorie']) && in_array($_GET['categorie'], $categories_dispo, true)) {
        $cat_filtre = $_GET['categorie'];
    }

    // Pagination — 6 articles minimum par page
    $par_page = 6;
    $page_num = max(1, (int)($_GET['page'] ?? 1));
    $offset   = ($page_num - 1) * $par_page;

    // Requêtes avec ou sans filtre catégorie
    if (!empty($cat_filtre)) {

        $stmt_count = $pdo->prepare(
            "SELECT COUNT(*) FROM actualites WHERE statut='publie' AND categorie=:cat"
        );
        $stmt_count->execute([':cat' => $cat_filtre]);

        $stmt = $pdo->prepare(
            "SELECT id, titre, resume, image, categorie, cree_le
             FROM actualites
             WHERE statut='publie' AND categorie=:cat
             ORDER BY cree_le DESC
             LIMIT :limite OFFSET :offset"
        );
        $stmt->bindValue(':cat',    $cat_filtre, PDO::PARAM_STR);
        $stmt->bindValue(':limite', $par_page,   PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,     PDO::PARAM_INT);
        $stmt->execute();

    } else {

        $stmt_count = $pdo->prepare(
            "SELECT COUNT(*) FROM actualites WHERE statut='publie'"
        );
        $stmt_count->execute();

        $stmt = $pdo->prepare(
            "SELECT id, titre, resume, image, categorie, cree_le
             FROM actualites
             WHERE statut='publie'
             ORDER BY cree_le DESC
             LIMIT :limite OFFSET :offset"
        );
        $stmt->bindValue(':limite', $par_page, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
        $stmt->execute();
    }

    $total_articles = (int)$stmt_count->fetchColumn();
    $actualites     = $stmt->fetchAll();
    $total_pages    = (int)ceil($total_articles / $par_page);

    // Article en vedette (le plus récent toutes catégories)
    $stmt_vedette = $pdo->prepare(
        "SELECT id, titre, resume, image, categorie, cree_le
         FROM actualites
         WHERE statut='publie'
         ORDER BY cree_le DESC
         LIMIT 1"
    );
    $stmt_vedette->execute();
    $actu_vedette = $stmt_vedette->fetch();

    // Compteurs par catégorie
    $stmt_cats = $pdo->query(
        "SELECT categorie, COUNT(*) as nb FROM actualites WHERE statut='publie' GROUP BY categorie"
    );
    $compteurs_cats = [];
    foreach ($stmt_cats->fetchAll() as $row) {
        $compteurs_cats[$row['categorie']] = (int)$row['nb'];
    }
    $total_toutes = array_sum($compteurs_cats);
}

// Fonction lien pagination (conserve filtre)
function lien_page_actu(int $page, string $cat): string {
    $params = [];
    if ($cat !== '') $params['categorie'] = $cat;
    $params['page'] = $page;
    return 'actualites.php?' . http_build_query($params);
}

// Icônes par catégorie
function icone_cat(string $cat): string {
    $icones = [
        'culture'   => '🎭',
        'politique' => '🏛️',
        'sport'     => '⚽',
        'societe'   => '👥',
        'autre'     => '📌',
    ];
    return $icones[$cat] ?? '📰';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php if ($mode === 'detail' && $article) : ?>
            <?= htmlspecialchars($article['titre'], ENT_QUOTES, 'UTF-8') ?> — Bambey Sérère TV
        <?php else : ?>
            Actualités — Bambey Sérère TV
        <?php endif; ?>
    </title>
    <meta name="description" content="Toutes les actualités de Bambey Sérère TV — culture, politique, sport et société Sérères.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        /* ===== Article vedette (liste) ===== */
        .vedette-actu {
            background   : white;
            border-radius: 16px;
            overflow     : hidden;
            border       : 1px solid #eaecf4;
            box-shadow   : 0 4px 24px rgba(0,0,0,0.07);
            margin-bottom: 50px;
            transition   : box-shadow 0.3s;
        }
        .vedette-actu:hover { box-shadow: 0 10px 40px rgba(0,0,0,0.12); }

        .vedette-actu-img {
            width       : 100%;
            aspect-ratio: 21/8;
            object-fit  : cover;
        }

        .vedette-actu-placeholder {
            width          : 100%;
            aspect-ratio   : 21/8;
            background     : linear-gradient(135deg,#0D47A1,#1565C0);
            display        : flex;
            align-items    : center;
            justify-content: center;
            font-size      : 5rem;
            color          : rgba(255,255,255,0.2);
        }

        .vedette-actu-body { padding: 32px; }

        .vedette-actu-cat {
            font-size     : 0.72rem;
            font-weight   : 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color         : #E53935;
            margin-bottom : 12px;
        }

        .vedette-actu-titre {
            font-family  : 'Oswald', sans-serif;
            font-size    : 1.9rem;
            font-weight  : 700;
            color        : #0a0e1a;
            line-height  : 1.2;
            margin-bottom: 14px;
        }

        .vedette-actu-resume {
            color      : #6a7a99;
            font-size  : 1rem;
            line-height: 1.7;
            margin-bottom: 20px;
        }

        /* ===== Cartes actualités (liste) ===== */
        .actu-list-section { background: #f4f6f9; padding: 60px 0; }

        /* ===== PAGE DÉTAIL ===== */
        .detail-section { background: white; padding: 60px 0; }

        .detail-img {
            width        : 100%;
            aspect-ratio : 16/7;
            object-fit   : cover;
            border-radius: 14px;
            margin-bottom: 36px;
            box-shadow   : 0 8px 32px rgba(0,0,0,0.1);
        }

        .detail-img-placeholder {
            width          : 100%;
            aspect-ratio   : 16/7;
            background     : linear-gradient(135deg,#0D47A1,#1565C0);
            border-radius  : 14px;
            display        : flex;
            align-items    : center;
            justify-content: center;
            font-size      : 5rem;
            color          : rgba(255,255,255,0.2);
            margin-bottom  : 36px;
        }

        .detail-cat {
            font-size     : 0.72rem;
            font-weight   : 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color         : #E53935;
            margin-bottom : 12px;
        }

        .detail-titre {
            font-family  : 'Oswald', sans-serif;
            font-size    : 2.4rem;
            font-weight  : 700;
            color        : #0a0e1a;
            line-height  : 1.15;
            margin-bottom: 20px;
        }

        .detail-meta {
            display      : flex;
            align-items  : center;
            gap          : 20px;
            flex-wrap    : wrap;
            padding      : 16px 0;
            border-top   : 1px solid #eaecf4;
            border-bottom: 1px solid #eaecf4;
            margin-bottom: 32px;
        }

        .detail-meta span {
            font-size  : 0.85rem;
            color      : #9aa0b0;
            display    : flex;
            align-items: center;
            gap        : 6px;
        }

        /* Contenu de l'article (HTML depuis la BDD) */
        .detail-contenu {
            font-size  : 1.05rem;
            line-height: 1.85;
            color      : #2a3a4a;
        }

        .detail-contenu p    { margin-bottom: 1.2em; }
        .detail-contenu h2   { font-family:'Oswald',sans-serif; font-size:1.5rem; margin:28px 0 14px; color:#0a0e1a; }
        .detail-contenu h3   { font-family:'Oswald',sans-serif; font-size:1.2rem; margin:22px 0 10px; color:#0a0e1a; }
        .detail-contenu img  { max-width:100%; border-radius:8px; margin:16px 0; }
        .detail-contenu ul,
        .detail-contenu ol   { padding-left:24px; margin-bottom:1em; }
        .detail-contenu li   { margin-bottom:6px; }
        .detail-contenu blockquote {
            border-left: 4px solid #E53935;
            padding    : 12px 20px;
            margin     : 20px 0;
            background : #f8f9fc;
            border-radius: 0 8px 8px 0;
            color      : #6a7a99;
            font-style : italic;
        }

        /* Partage social */
        .share-bar {
            background   : #f8f9fc;
            border       : 1px solid #eaecf4;
            border-radius: 12px;
            padding      : 18px 24px;
            margin-top   : 40px;
            display      : flex;
            align-items  : center;
            gap          : 12px;
            flex-wrap    : wrap;
        }

        .share-label {
            font-family  : 'Oswald',sans-serif;
            font-size    : 0.88rem;
            font-weight  : 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color        : #6a7a99;
        }

        .share-btn {
            display        : flex;
            align-items    : center;
            gap            : 6px;
            padding        : 7px 16px;
            border-radius  : 50px;
            font-size      : 0.82rem;
            font-weight    : 600;
            text-decoration: none;
            transition     : all 0.2s;
            border         : none;
            cursor         : pointer;
        }

        .share-btn.facebook { background:#1877F2; color:white; }
        .share-btn.facebook:hover { background:#1457c0; color:white; }
        .share-btn.whatsapp { background:#25D366; color:white; }
        .share-btn.whatsapp:hover { background:#1ca850; color:white; }
        .share-btn.copy     { background:#f4f6f9; color:#6a7a99; border:1px solid #dde2ee; }
        .share-btn.copy:hover { background:#eaecf4; color:#3a4a6a; }

        /* Articles liés */
        .articles-lies-section { background:#f4f6f9; padding:60px 0; }

        .lie-card {
            background   : white;
            border-radius: 12px;
            overflow     : hidden;
            border       : 1px solid #eaecf4;
            transition   : transform 0.3s, box-shadow 0.3s;
            display      : flex;
            flex-direction: column;
            height       : 100%;
        }

        .lie-card:hover { transform:translateY(-4px); box-shadow:0 8px 28px rgba(0,0,0,0.1); }

        .lie-img {
            width       : 100%;
            aspect-ratio: 16/8;
            object-fit  : cover;
        }

        .lie-placeholder {
            width          : 100%;
            aspect-ratio   : 16/8;
            background     : linear-gradient(135deg,#0D47A1,#1565C0);
            display        : flex;
            align-items    : center;
            justify-content: center;
            font-size      : 2rem;
            color          : rgba(255,255,255,0.25);
        }

        .lie-body { padding:16px; flex:1; display:flex; flex-direction:column; }

        .lie-cat {
            font-size     : 0.65rem;
            font-weight   : 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color         : #E53935;
            margin-bottom : 6px;
        }

        .lie-titre {
            font-family      : 'Oswald',sans-serif;
            font-size        : 0.95rem;
            font-weight      : 600;
            color            : #0a0e1a;
            line-height      : 1.3;
            display          : -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp       : 2;
            -webkit-box-orient: vertical;
            overflow         : hidden;
            margin-bottom    : 10px;
            flex             : 1;
        }

        .lie-lire {
            font-size      : 0.78rem;
            font-weight    : 600;
            color          : #1565C0;
            text-decoration: none;
            display        : flex;
            align-items    : center;
            gap            : 4px;
            transition     : gap 0.2s, color 0.2s;
        }

        .lie-lire:hover { gap:8px; color:#E53935; }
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
                <li class="nav-item"><a class="nav-link" href="videos.php"><i class="bi bi-play-circle-fill me-1 d-lg-none"></i>Vidéos</a></li>
                <!-- active sur Actualités -->
                <li class="nav-item"><a class="nav-link active" href="actualites.php"><i class="bi bi-newspaper me-1 d-lg-none"></i>Actualités</a></li>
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
                <li class="breadcrumb-item">
                    <a href="index.php"><i class="bi bi-house-fill me-1"></i>Accueil</a>
                </li>
                <?php if ($mode === 'detail' && $article) : ?>
                    <li class="breadcrumb-item">
                        <a href="actualites.php">Actualités</a>
                    </li>
                    <li class="breadcrumb-item active" style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <?= htmlspecialchars($article['titre'], ENT_QUOTES, 'UTF-8') ?>
                    </li>
                <?php else : ?>
                    <li class="breadcrumb-item active">Actualités</li>
                <?php endif; ?>
            </ol>
        </nav>
        <h1>
            <i class="bi bi-newspaper me-3" style="color:#E53935;"></i>
            <?php if ($mode === 'detail' && $article) : ?>
                <?= htmlspecialchars($article['titre'], ENT_QUOTES, 'UTF-8') ?>
            <?php else : ?>
                Actualités
            <?php endif; ?>
        </h1>
        <?php if ($mode === 'liste') : ?>
            <p class="mt-2">
                <?= $total_toutes ?> article<?= $total_toutes > 1 ? 's' : '' ?> publié<?= $total_toutes > 1 ? 's' : '' ?> par l'équipe BSTV
            </p>
        <?php endif; ?>
    </div>
</div>


<?php if ($mode === 'liste') : ?>
<!-- ============================================================
     MODE LISTE
     ============================================================ -->

    <!-- Article vedette -->
    <?php if ($actu_vedette && empty($cat_filtre) && $page_num === 1) : ?>
    <section style="background:white; padding:50px 0 0;">
        <div class="container">
            <div class="mb-3">
                <span class="section-label">📰 À la une</span>
            </div>
            <a href="actualites.php?id=<?= (int)$actu_vedette['id'] ?>"
               style="text-decoration:none;" class="d-block">
                <div class="vedette-actu">

                    <?php if (!empty($actu_vedette['image'])) : ?>
                        <img class="vedette-actu-img"
                             src="../assets/images/<?= htmlspecialchars($actu_vedette['image'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($actu_vedette['titre'], ENT_QUOTES, 'UTF-8') ?>"
                             loading="eager">
                    <?php else : ?>
                        <div class="vedette-actu-placeholder">
                            <?= icone_cat($actu_vedette['categorie']) ?>
                        </div>
                    <?php endif; ?>

                    <div class="vedette-actu-body">
                        <div class="vedette-actu-cat">
                            <?= icone_cat($actu_vedette['categorie']) ?>
                            <?= htmlspecialchars(ucfirst($actu_vedette['categorie']), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <h2 class="vedette-actu-titre">
                            <?= htmlspecialchars($actu_vedette['titre'], ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <?php if (!empty($actu_vedette['resume'])) : ?>
                            <p class="vedette-actu-resume">
                                <?= htmlspecialchars($actu_vedette['resume'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
                            <span style="font-size:.82rem;color:#9aa0b0;display:flex;align-items:center;gap:5px;">
                                <i class="bi bi-calendar3"></i>
                                <?= date('d/m/Y', strtotime($actu_vedette['cree_le'])) ?>
                            </span>
                            <span class="actu-lire" style="font-weight:600;color:#1565C0;display:flex;align-items:center;gap:4px;">
                                Lire l'article <i class="bi bi-arrow-right"></i>
                            </span>
                        </div>
                    </div>

                </div>
            </a>
        </div>
    </section>
    <?php endif; ?>


    <!-- Barre filtres -->
    <div class="filter-bar">
        <div class="container">
            <div class="d-flex gap-2 flex-wrap align-items-center justify-content-between">
                <div class="d-flex gap-2 flex-wrap">
                    <a href="actualites.php"
                       class="filter-btn <?= empty($cat_filtre) ? 'active' : '' ?>">
                        Toutes <span style="font-size:.72rem;opacity:.7;">(<?= $total_toutes ?>)</span>
                    </a>
                    <?php foreach ($categories_dispo as $cat) :
                        $nb = $compteurs_cats[$cat] ?? 0;
                        if ($nb === 0) continue;
                    ?>
                        <a href="actualites.php?categorie=<?= urlencode($cat) ?>"
                           class="filter-btn <?= $cat_filtre === $cat ? 'active' : '' ?>">
                            <?= icone_cat($cat) ?> <?= ucfirst($cat) ?>
                            <span style="font-size:.72rem;opacity:.7;">(<?= $nb ?>)</span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="results-info d-flex align-items-center gap-2" style="font-size:.85rem;color:#9aa0b0;">
                    <i class="bi bi-newspaper"></i>
                    <?= $total_articles ?> article<?= $total_articles > 1 ? 's' : '' ?>
                    <?php if (!empty($cat_filtre)) : ?>
                        — <strong><?= ucfirst($cat_filtre) ?></strong>
                    <?php endif; ?>
                    &nbsp;• Page <?= $page_num ?>/<?= max(1, $total_pages) ?>
                </div>
            </div>
        </div>
    </div>


    <!-- Grille articles — 6 minimum si l'admin publie -->
    <section class="actu-list-section">
        <div class="container">

            <?php if (!empty($actualites)) : ?>

                <div class="row g-4">
                    <?php foreach ($actualites as $a) :
                        $date_a = date('d/m/Y', strtotime($a['cree_le']));
                    ?>
                    <div class="col-lg-4 col-md-6 fade-in-up">
                        <div class="actu-card" style="height:100%;">

                            <!-- Image ou placeholder -->
                            <?php if (!empty($a['image'])) : ?>
                                <img class="actu-img"
                                     src="../assets/images/<?= htmlspecialchars($a['image'], ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($a['titre'], ENT_QUOTES, 'UTF-8') ?>"
                                     loading="lazy">
                            <?php else : ?>
                                <div class="actu-img-placeholder">
                                    <?= icone_cat($a['categorie']) ?>
                                </div>
                            <?php endif; ?>

                            <!-- Corps -->
                            <div class="actu-body">
                                <div class="actu-cat">
                                    <?= icone_cat($a['categorie']) ?>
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
                                    <!-- Lien vers le détail de l'article — FONCTIONNEL -->
                                    <a href="actualites.php?id=<?= (int)$a['id'] ?>" class="actu-lire">
                                        Lire <i class="bi bi-arrow-right"></i>
                                    </a>
                                </div>
                            </div>

                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>


                <!-- Pagination fonctionnelle -->
                <?php if ($total_pages > 1) : ?>
                    <nav class="mt-5 d-flex justify-content-center" aria-label="Pagination">
                        <ul class="pagination pagination-bstv gap-1 flex-wrap">

                            <!-- Précédent -->
                            <li class="page-item <?= $page_num <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link"
                                   href="<?= lien_page_actu($page_num - 1, $cat_filtre) ?>"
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
                                    <a class="page-link" href="<?= lien_page_actu(1, $cat_filtre) ?>">1</a>
                                </li>
                                <?php if ($debut > 2) : ?>
                                    <li class="page-item disabled"><span class="page-link">…</span></li>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php for ($i = $debut; $i <= $fin; $i++) : ?>
                                <li class="page-item <?= $i === $page_num ? 'active' : '' ?>">
                                    <a class="page-link"
                                       href="<?= lien_page_actu($i, $cat_filtre) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($fin < $total_pages) : ?>
                                <?php if ($fin < $total_pages - 1) : ?>
                                    <li class="page-item disabled"><span class="page-link">…</span></li>
                                <?php endif; ?>
                                <li class="page-item">
                                    <a class="page-link"
                                       href="<?= lien_page_actu($total_pages, $cat_filtre) ?>">
                                        <?= $total_pages ?>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <!-- Suivant -->
                            <li class="page-item <?= $page_num >= $total_pages ? 'disabled' : '' ?>">
                                <a class="page-link"
                                   href="<?= lien_page_actu($page_num + 1, $cat_filtre) ?>"
                                   aria-label="Suivant">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>

                        </ul>
                    </nav>

                    <p class="text-center mt-3" style="font-size:.82rem;color:#9aa0b0;">
                        Articles <?= ($offset + 1) ?>–<?= min($offset + $par_page, $total_articles) ?>
                        sur <?= $total_articles ?>
                    </p>
                <?php endif; ?>


            <?php else : ?>
                <!-- État vide -->
                <div class="empty-state">
                    <i class="bi bi-newspaper"></i>
                    <h3>Aucun article disponible</h3>
                    <?php if (!empty($cat_filtre)) : ?>
                        <p>Aucun article dans la catégorie <strong><?= ucfirst($cat_filtre) ?></strong>.</p>
                        <a href="actualites.php" class="btn-bstv-bleu mt-3">
                            <i class="bi bi-grid"></i> Toutes les actualités
                        </a>
                    <?php else : ?>
                        <p>L'administrateur n'a pas encore publié d'article. Revenez bientôt !</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </section>


<?php elseif ($mode === 'detail' && $article) : ?>
<!-- ============================================================
     MODE DÉTAIL — affiche l'article complet
     ============================================================ -->
<section class="detail-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">

                <!-- Image principale -->
                <?php if (!empty($article['image'])) : ?>
                    <img class="detail-img"
                         src="../assets/images/<?= htmlspecialchars($article['image'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($article['titre'], ENT_QUOTES, 'UTF-8') ?>"
                         loading="eager">
                <?php else : ?>
                    <div class="detail-img-placeholder">
                        <?= icone_cat($article['categorie']) ?>
                    </div>
                <?php endif; ?>

                <!-- Catégorie -->
                <div class="detail-cat">
                    <?= icone_cat($article['categorie']) ?>
                    <?= htmlspecialchars(ucfirst($article['categorie']), ENT_QUOTES, 'UTF-8') ?>
                </div>

                <!-- Titre -->
                <h1 class="detail-titre">
                    <?= htmlspecialchars($article['titre'], ENT_QUOTES, 'UTF-8') ?>
                </h1>

                <!-- Métadonnées -->
                <div class="detail-meta">
                    <span>
                        <i class="bi bi-calendar3"></i>
                        <?= date('d/m/Y à H\hi', strtotime($article['cree_le'])) ?>
                    </span>
                    <?php if (!empty($article['auteur'])) : ?>
                        <span>
                            <i class="bi bi-person-fill"></i>
                            <?= htmlspecialchars($article['auteur'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($article['modifie_le'] !== $article['cree_le']) : ?>
                        <span>
                            <i class="bi bi-pencil-fill"></i>
                            Mis à jour le <?= date('d/m/Y', strtotime($article['modifie_le'])) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Résumé en chapô si disponible -->
                <?php if (!empty($article['resume'])) : ?>
                    <p style="font-size:1.1rem;color:#3a4a6a;line-height:1.8;
                              font-weight:600;margin-bottom:28px;
                              padding:16px 20px;background:#f8f9fc;
                              border-left:4px solid #E53935;border-radius:0 8px 8px 0;">
                        <?= htmlspecialchars($article['resume'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

                <!-- Contenu complet de l'article
                     ⚠️  Le contenu peut contenir du HTML (balises p, h2, img...)
                     Il a été saisi par l'admin dans un éditeur.
                     On affiche donc le HTML brut (pas de htmlspecialchars ici). -->
                <div class="detail-contenu">
                    <?= $article['contenu'] ?>
                </div>

                <!-- Barre de partage -->
                <?php
                $url_article = 'https://' . $_SERVER['HTTP_HOST']
                              . '/public/actualites.php?id=' . (int)$article['id'];
                $titre_encode = urlencode($article['titre']);
                $url_encode   = urlencode($url_article);
                ?>
                <div class="share-bar">
                    <span class="share-label">Partager :</span>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $url_encode ?>"
                       class="share-btn facebook" target="_blank" rel="noopener">
                        <i class="bi bi-facebook"></i> Facebook
                    </a>
                    <a href="https://api.whatsapp.com/send?text=<?= $titre_encode ?>%20<?= $url_encode ?>"
                       class="share-btn whatsapp" target="_blank" rel="noopener">
                        <i class="bi bi-whatsapp"></i> WhatsApp
                    </a>
                    <button class="share-btn copy" id="btnCopier"
                            onclick="copierLien('<?= htmlspecialchars($url_article, ENT_QUOTES, 'UTF-8') ?>')">
                        <i class="bi bi-link-45deg"></i> Copier le lien
                    </button>
                </div>

                <!-- Retour à la liste -->
                <div class="mt-4">
                    <a href="actualites.php" class="btn-bstv-outline"
                       style="color:#1565C0;border-color:#1565C0;background:transparent;">
                        <i class="bi bi-arrow-left"></i> Retour aux actualités
                    </a>
                </div>

            </div>
        </div>
    </div>
</section>


<!-- Articles liés -->
<?php if (!empty($articles_lies)) : ?>
<section class="articles-lies-section">
    <div class="container">

        <div class="section-header">
            <span class="section-label">📰 Même catégorie</span>
            <h2 class="section-title">Articles <span>liés</span></h2>
            <div class="section-line"></div>
        </div>

        <div class="row g-4">
            <?php foreach ($articles_lies as $lie) :
                $date_lie = date('d/m/Y', strtotime($lie['cree_le']));
            ?>
            <div class="col-lg-4 col-md-6 fade-in-up">
                <div class="lie-card">
                    <?php if (!empty($lie['image'])) : ?>
                        <img class="lie-img"
                             src="../assets/images/<?= htmlspecialchars($lie['image'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($lie['titre'], ENT_QUOTES, 'UTF-8') ?>"
                             loading="lazy">
                    <?php else : ?>
                        <div class="lie-placeholder"><?= icone_cat($lie['categorie']) ?></div>
                    <?php endif; ?>
                    <div class="lie-body">
                        <div class="lie-cat">
                            <?= icone_cat($lie['categorie']) ?>
                            <?= htmlspecialchars(ucfirst($lie['categorie']), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <h3 class="lie-titre">
                            <?= htmlspecialchars($lie['titre'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:auto;">
                            <span style="font-size:.75rem;color:#9aa0b0;">
                                <i class="bi bi-calendar3"></i> <?= $date_lie ?>
                            </span>
                            <!-- Lien article lié — FONCTIONNEL -->
                            <a href="actualites.php?id=<?= (int)$lie['id'] ?>" class="lie-lire">
                                Lire <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</section>
<?php endif; ?>

<?php endif; ?>
<!-- FIN MODE LISTE / DÉTAIL -->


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
                    Bambey Sérère TV — chaîne culturelle dédiée à la communauté Sérère de Bambey.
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
                    <?php
                    // En mode détail, on n'a pas $compteurs_cats → on fait une requête légère
                    if ($mode === 'detail') {
                        $r = $pdo->query("SELECT categorie, COUNT(*) as nb FROM actualites WHERE statut='publie' GROUP BY categorie");
                        $compteurs_cats = [];
                        foreach ($r->fetchAll() as $row) $compteurs_cats[$row['categorie']] = $row['nb'];
                    }
                    foreach ($categories_dispo as $cat) :
                        $nb = $compteurs_cats[$cat] ?? 0;
                        if ($nb === 0) continue;
                    ?>
                        <li>
                            <a href="actualites.php?categorie=<?= urlencode($cat) ?>">
                                <i class="bi bi-chevron-right"></i>
                                <?= icone_cat($cat) ?> <?= ucfirst($cat) ?>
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


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Retour en haut
const btnTop = document.getElementById('backToTop');
window.addEventListener('scroll', () => {
    btnTop.classList.toggle('visible', window.scrollY > 300);
});

// Animations
const obs = new IntersectionObserver((entries) => {
    entries.forEach((e, i) => {
        if (e.isIntersecting) {
            setTimeout(() => e.target.classList.add('visible'), i * 80);
            obs.unobserve(e.target);
        }
    });
}, { threshold: 0.1 });
document.querySelectorAll('.fade-in-up').forEach(el => obs.observe(el));

// Copier le lien de l'article dans le presse-papiers
function copierLien(url) {
    navigator.clipboard.writeText(url).then(() => {
        const btn = document.getElementById('btnCopier');
        if (btn) {
            const texteOriginal = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check-lg"></i> Copié !';
            btn.style.background = '#d4edda';
            btn.style.color = '#155724';
            setTimeout(() => {
                btn.innerHTML = texteOriginal;
                btn.style.background = '';
                btn.style.color = '';
            }, 2000);
        }
    }).catch(() => {
        alert('Lien : ' + url);
    });
}
</script>

</body>
</html>