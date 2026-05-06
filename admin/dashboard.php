<?php
// ============================================================
//  FICHIER  : admin/dashboard.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Tableau de bord administrateur
//
//  Affiche :
//  - Statistiques globales (vidéos, actus, événements, messages)
//  - Derniers messages de contact non lus
//  - Dernières vidéos ajoutées
//  - Dernières actualités
//  - Activité récente
// ============================================================

// Protection : redirige si non connecté
require_once '../includes/auth.php';

// Connexion base de données
require_once '../config/database.php';

// ── Statistiques globales ──
$nb_videos   = (int)$pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn();
$nb_publiees = (int)$pdo->query("SELECT COUNT(*) FROM videos WHERE statut='publie'")->fetchColumn();
$nb_actus    = (int)$pdo->query("SELECT COUNT(*) FROM actualites")->fetchColumn();
$nb_evts     = (int)$pdo->query("SELECT COUNT(*) FROM evenements")->fetchColumn();
$nb_msgs     = (int)$pdo->query("SELECT COUNT(*) FROM messages_contact")->fetchColumn();
$nb_non_lus  = (int)$pdo->query("SELECT COUNT(*) FROM messages_contact WHERE statut='non_lu'")->fetchColumn();
$nb_admins   = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
$total_vues  = (int)$pdo->query("SELECT COALESCE(SUM(vues),0) FROM videos WHERE statut='publie'")->fetchColumn();

// ── 5 derniers messages non lus ──
$stmt = $pdo->prepare(
    "SELECT id, nom, email, sujet, message, statut, cree_le
     FROM messages_contact
     ORDER BY cree_le DESC
     LIMIT 5"
);
$stmt->execute();
$derniers_messages = $stmt->fetchAll();

// ── 5 dernières vidéos ──
$stmt = $pdo->prepare(
    "SELECT v.id, v.titre, v.categorie, v.statut, v.vues, v.cree_le,
            a.nom AS auteur
     FROM videos v
     LEFT JOIN admins a ON a.id = v.admin_id
     ORDER BY v.cree_le DESC
     LIMIT 5"
);
$stmt->execute();
$dernieres_videos = $stmt->fetchAll();

// ── 5 dernières actualités ──
$stmt = $pdo->prepare(
    "SELECT id, titre, categorie, statut, cree_le
     FROM actualites
     ORDER BY cree_le DESC
     LIMIT 5"
);
$stmt->execute();
$dernieres_actus = $stmt->fetchAll();

// ── 5 prochains événements ──
$stmt = $pdo->prepare(
    "SELECT id, titre, lieu, date_debut, statut
     FROM evenements
     ORDER BY date_debut DESC
     LIMIT 5"
);
$stmt->execute();
$prochains_evts = $stmt->fetchAll();

// ── Nom de l'admin connecté ──
$admin_nom   = htmlspecialchars($_SESSION['admin_nom']   ?? 'Admin', ENT_QUOTES, 'UTF-8');
$admin_email = htmlspecialchars($_SESSION['admin_email'] ?? '',       ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Admin BSTV</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet">

    <style>
        /* ── Variables couleurs logo BSTV ── */
        :root {
            --bleu        : #1E6FD9;
            --bleu-fonce  : #1455A8;
            --bleu-clair  : #3D8EF0;
            --bleu-pale   : #EAF2FF;
            --rouge       : #D42B2B;
            --rouge-fonce : #A81E1E;
            --noir        : #0A0A0A;
            --sidebar-bg  : #0D1120;
            --sidebar-w   : 260px;
            --gris-fonce  : #141824;
            --gris-moyen  : #1F2637;
            --gris-clair  : #F2F5FB;
            --blanc       : #FFFFFF;
            --bordure     : #E2E8F5;
            --texte-titre : #0D1225;
            --texte-sec   : #6B7A99;
            --texte-muted : #9BAABE;
            --vert        : #16A34A;
            --orange      : #D97706;
        }

        * { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Source Sans 3', sans-serif;
            background : var(--gris-clair);
            color      : var(--texte-titre);
        }

        /* ════════════════════════════════
           SIDEBAR
        ════════════════════════════════ */
        .sidebar {
            position  : fixed;
            top       : 0;
            left      : 0;
            width     : var(--sidebar-w);
            height    : 100vh;
            background: var(--sidebar-bg);
            display   : flex;
            flex-direction: column;
            z-index   : 1000;
            overflow-y: auto;
            transition: transform 0.3s ease;
            border-right: 1px solid rgba(255,255,255,0.05);
        }

        /* Logo sidebar */
        .sidebar-logo {
            padding      : 24px 22px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            display      : flex;
            align-items  : center;
            gap          : 12px;
            text-decoration: none;
        }

        .sidebar-logo-icon {
            width          : 44px;
            height         : 44px;
            border-radius  : 10px;
            background     : var(--bleu);
            display        : flex;
            align-items    : center;
            justify-content: center;
            font-size      : 1.3rem;
            color          : var(--blanc);
            flex-shrink    : 0;
            border         : 2px solid rgba(255,255,255,0.15);
        }

        .sidebar-logo-text { display: flex; flex-direction: column; line-height: 1.15; }

        .sidebar-logo-text strong {
            font-family: 'Oswald', sans-serif;
            font-size  : 1rem;
            font-weight: 700;
            color      : var(--blanc);
        }

        .sidebar-logo-text strong span { color: var(--rouge); }

        .sidebar-logo-text small {
            font-size     : 0.6rem;
            color         : #3A4A68;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        /* Badge Admin */
        .admin-badge {
            margin  : 16px 22px;
            padding : 14px 16px;
            background   : rgba(30,111,217,0.1);
            border       : 1px solid rgba(30,111,217,0.2);
            border-radius: 10px;
            display      : flex;
            align-items  : center;
            gap          : 11px;
        }

        .admin-avatar {
            width          : 38px;
            height         : 38px;
            border-radius  : 50%;
            background     : linear-gradient(135deg, var(--bleu), var(--bleu-clair));
            display        : flex;
            align-items    : center;
            justify-content: center;
            color          : var(--blanc);
            font-size      : 1rem;
            flex-shrink    : 0;
        }

        .admin-info { overflow: hidden; }

        .admin-info strong {
            display      : block;
            font-size    : 0.85rem;
            font-weight  : 600;
            color        : var(--blanc);
            white-space  : nowrap;
            overflow     : hidden;
            text-overflow: ellipsis;
        }

        .admin-info small {
            font-size: 0.72rem;
            color    : #4A6A88;
        }

        /* Navigation sidebar */
        .sidebar-nav { padding: 10px 0; flex: 1; }

        .nav-section-label {
            font-size     : 0.62rem;
            font-weight   : 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            color         : #2A3A58;
            padding       : 18px 22px 6px;
        }

        .sidebar-link {
            display        : flex;
            align-items    : center;
            gap            : 12px;
            padding        : 11px 22px;
            text-decoration: none;
            color          : #5A6A88;
            font-size      : 0.9rem;
            font-weight    : 500;
            transition     : all 0.2s;
            position       : relative;
            border-radius  : 0;
        }

        .sidebar-link .bi { font-size: 1.05rem; flex-shrink: 0; }

        .sidebar-link:hover {
            color     : var(--blanc);
            background: rgba(30,111,217,0.12);
        }

        .sidebar-link.active {
            color     : var(--blanc);
            background: rgba(30,111,217,0.18);
        }

        /* Ligne rouge à gauche du lien actif */
        .sidebar-link.active::before {
            content      : '';
            position     : absolute;
            left         : 0;
            top          : 6px;
            bottom       : 6px;
            width        : 3px;
            background   : var(--rouge);
            border-radius: 0 3px 3px 0;
        }

        /* Badge compteur (messages non lus) */
        .nav-badge {
            margin-left  : auto;
            background   : var(--rouge);
            color        : var(--blanc);
            font-size    : 0.62rem;
            font-weight  : 700;
            padding      : 2px 7px;
            border-radius: 50px;
            min-width    : 20px;
            text-align   : center;
            animation    : pulse-badge 2s infinite;
        }

        @keyframes pulse-badge {
            0%,100% { opacity:1; }
            50%     { opacity:0.65; }
        }

        /* Bouton déconnexion sidebar */
        .sidebar-logout {
            margin : 0 14px 20px;
        }

        .sidebar-logout a {
            display        : flex;
            align-items    : center;
            gap            : 8px;
            padding        : 10px 16px;
            background     : rgba(212,43,43,0.1);
            border         : 1px solid rgba(212,43,43,0.2);
            border-radius  : 8px;
            color          : #FF8A80;
            text-decoration: none;
            font-size      : 0.86rem;
            font-weight    : 600;
            transition     : all 0.2s;
        }

        .sidebar-logout a:hover {
            background: rgba(212,43,43,0.2);
            color     : var(--blanc);
        }

        /* ════════════════════════════════
           CONTENU PRINCIPAL
        ════════════════════════════════ */
        .main-content {
            margin-left: var(--sidebar-w);
            min-height : 100vh;
            display    : flex;
            flex-direction: column;
        }

        /* Topbar admin */
        .admin-topbar {
            background   : var(--blanc);
            border-bottom: 1px solid var(--bordure);
            padding      : 14px 28px;
            display      : flex;
            align-items  : center;
            justify-content: space-between;
            gap          : 16px;
            position     : sticky;
            top          : 0;
            z-index      : 100;
            box-shadow   : 0 2px 10px rgba(0,0,0,0.05);
        }

        .topbar-title {
            font-family: 'Oswald', sans-serif;
            font-size  : 1.2rem;
            font-weight: 600;
            color      : var(--texte-titre);
            display    : flex;
            align-items: center;
            gap        : 10px;
        }

        .topbar-title .bi { color: var(--bleu); }

        .topbar-actions { display: flex; align-items: center; gap: 12px; }

        /* Bouton menu mobile */
        .btn-menu-toggle {
            background: none;
            border    : none;
            font-size : 1.4rem;
            color     : var(--texte-sec);
            cursor    : pointer;
            display   : none;
        }

        /* Bouton voir le site */
        .btn-voir-site {
            display        : inline-flex;
            align-items    : center;
            gap            : 7px;
            padding        : 8px 18px;
            background     : var(--bleu-pale);
            color          : var(--bleu);
            border         : 1px solid rgba(30,111,217,0.25);
            border-radius  : 50px;
            font-size      : 0.84rem;
            font-weight    : 600;
            text-decoration: none;
            transition     : all 0.2s;
            font-family    : 'Oswald', sans-serif;
            letter-spacing : 0.5px;
        }

        .btn-voir-site:hover {
            background: var(--bleu);
            color     : var(--blanc);
        }

        /* Date/heure */
        .topbar-datetime {
            font-size: 0.8rem;
            color    : var(--texte-muted);
            display  : flex;
            align-items: center;
            gap      : 5px;
        }

        /* ════════════════════════════════
           PAGE CONTENT
        ════════════════════════════════ */
        .page-content { padding: 30px 28px; flex: 1; }

        /* ── Cartes stats ── */
        .stat-card {
            background   : var(--blanc);
            border-radius: 14px;
            padding      : 24px;
            border       : 1px solid var(--bordure);
            display      : flex;
            align-items  : center;
            gap          : 18px;
            transition   : transform 0.25s, box-shadow 0.25s;
            height       : 100%;
        }

        .stat-card:hover {
            transform : translateY(-4px);
            box-shadow: 0 8px 28px rgba(0,0,0,0.1);
        }

        .stat-icon {
            width          : 58px;
            height         : 58px;
            border-radius  : 14px;
            display        : flex;
            align-items    : center;
            justify-content: center;
            font-size      : 1.5rem;
            color          : var(--blanc);
            flex-shrink    : 0;
        }

        .stat-icon .bi { font-size: 1.5rem; }

        .stat-icon.bleu   { background: linear-gradient(135deg, var(--bleu),   var(--bleu-clair)); box-shadow: 0 4px 16px rgba(30,111,217,0.32); }
        .stat-icon.rouge  { background: linear-gradient(135deg, var(--rouge),  var(--rouge-fonce)); box-shadow: 0 4px 16px rgba(212,43,43,0.32); }
        .stat-icon.vert   { background: linear-gradient(135deg, #16A34A, #22C55E); box-shadow: 0 4px 16px rgba(22,163,74,0.32); }
        .stat-icon.orange { background: linear-gradient(135deg, #D97706, #F59E0B); box-shadow: 0 4px 16px rgba(217,119,6,0.32); }
        .stat-icon.violet { background: linear-gradient(135deg, #7C3AED, #A78BFA); box-shadow: 0 4px 16px rgba(124,58,237,0.32); }
        .stat-icon.cyan   { background: linear-gradient(135deg, #0891B2, #22D3EE); box-shadow: 0 4px 16px rgba(8,145,178,0.32); }

        .stat-info { flex: 1; min-width: 0; }

        .stat-number {
            font-family: 'Oswald', sans-serif;
            font-size  : 2rem;
            font-weight: 700;
            color      : var(--texte-titre);
            line-height: 1;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size  : 0.82rem;
            color      : var(--texte-sec);
            font-weight: 500;
        }

        .stat-sub {
            font-size  : 0.72rem;
            color      : var(--texte-muted);
            margin-top : 4px;
            display    : flex;
            align-items: center;
            gap        : 4px;
        }

        .stat-sub .bi { font-size: 0.72rem; }

        /* ── Blocs sections ── */
        .section-card {
            background   : var(--blanc);
            border-radius: 14px;
            border       : 1px solid var(--bordure);
            overflow     : hidden;
        }

        .section-card-header {
            padding      : 18px 22px;
            border-bottom: 1px solid var(--bordure);
            display      : flex;
            align-items  : center;
            justify-content: space-between;
            gap          : 12px;
        }

        .section-card-title {
            font-family: 'Oswald', sans-serif;
            font-size  : 1rem;
            font-weight: 600;
            color      : var(--texte-titre);
            display    : flex;
            align-items: center;
            gap        : 8px;
        }

        .section-card-title .bi { color: var(--bleu); }

        .btn-voir-tout-admin {
            font-size      : 0.78rem;
            font-weight    : 600;
            color          : var(--bleu);
            text-decoration: none;
            display        : flex;
            align-items    : center;
            gap            : 4px;
            transition     : gap 0.2s, color 0.2s;
            white-space    : nowrap;
        }

        .btn-voir-tout-admin:hover { gap: 8px; color: var(--rouge); }

        /* ── Lignes tableau ── */
        .table-row {
            display    : flex;
            align-items: center;
            gap        : 14px;
            padding    : 14px 22px;
            border-bottom: 1px solid var(--bordure);
            transition : background 0.15s;
        }

        .table-row:last-child { border-bottom: none; }
        .table-row:hover      { background: #FAFBFF; }

        /* Icône ligne */
        .row-icon {
            width          : 38px;
            height         : 38px;
            border-radius  : 8px;
            display        : flex;
            align-items    : center;
            justify-content: center;
            font-size      : 0.95rem;
            flex-shrink    : 0;
        }

        .row-icon .bi { font-size: 0.95rem; }

        .row-icon.bleu   { background: var(--bleu-pale);               color: var(--bleu); }
        .row-icon.rouge  { background: rgba(212,43,43,0.08);           color: var(--rouge); }
        .row-icon.vert   { background: rgba(22,163,74,0.08);           color: #16A34A; }
        .row-icon.orange { background: rgba(217,119,6,0.08);           color: #D97706; }

        .row-content { flex: 1; min-width: 0; }

        .row-titre {
            font-size    : 0.88rem;
            font-weight  : 600;
            color        : var(--texte-titre);
            white-space  : nowrap;
            overflow     : hidden;
            text-overflow: ellipsis;
        }

        .row-meta {
            font-size  : 0.74rem;
            color      : var(--texte-muted);
            margin-top : 2px;
            display    : flex;
            align-items: center;
            gap        : 6px;
            flex-wrap  : wrap;
        }

        .row-meta .bi { font-size: 0.74rem; }

        /* Badges statut */
        .badge-statut {
            font-size     : 0.62rem;
            font-weight   : 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding       : 3px 9px;
            border-radius : 50px;
            white-space   : nowrap;
        }

        .badge-publie   { background: rgba(22,163,74,0.1);   color: #16A34A; }
        .badge-brouillon{ background: rgba(217,119,6,0.1);   color: #D97706; }
        .badge-non-lu   { background: rgba(212,43,43,0.1);   color: var(--rouge); }
        .badge-lu       { background: rgba(30,111,217,0.1);  color: var(--bleu); }
        .badge-repondu  { background: rgba(22,163,74,0.1);   color: #16A34A; }
        .badge-a_venir  { background: rgba(30,111,217,0.1);  color: var(--bleu); }
        .badge-en_cours { background: rgba(212,43,43,0.1);   color: var(--rouge); }
        .badge-termine  { background: rgba(0,0,0,0.06);      color: #888; }
        .badge-annule   { background: rgba(212,43,43,0.06);  color: #C44; }

        /* ── Actions rapides ── */
        .quick-actions { display: flex; flex-direction: column; gap: 10px; }

        .quick-btn {
            display        : flex;
            align-items    : center;
            gap            : 12px;
            padding        : 14px 18px;
            border-radius  : 10px;
            text-decoration: none;
            font-size      : 0.9rem;
            font-weight    : 600;
            font-family    : 'Oswald', sans-serif;
            letter-spacing : 0.5px;
            transition     : all 0.22s;
            border         : 1px solid transparent;
        }

        .quick-btn .bi { font-size: 1.1rem; flex-shrink: 0; }

        .quick-btn.bleu {
            background : var(--bleu-pale);
            color      : var(--bleu);
            border-color: rgba(30,111,217,0.2);
        }

        .quick-btn.bleu:hover {
            background: var(--bleu);
            color     : var(--blanc);
            transform : translateX(4px);
        }

        .quick-btn.rouge {
            background : rgba(212,43,43,0.07);
            color      : var(--rouge);
            border-color: rgba(212,43,43,0.2);
        }

        .quick-btn.rouge:hover {
            background: var(--rouge);
            color     : var(--blanc);
            transform : translateX(4px);
        }

        .quick-btn.vert {
            background : rgba(22,163,74,0.07);
            color      : #16A34A;
            border-color: rgba(22,163,74,0.2);
        }

        .quick-btn.vert:hover {
            background: #16A34A;
            color     : var(--blanc);
            transform : translateX(4px);
        }

        .quick-btn.orange {
            background : rgba(217,119,6,0.07);
            color      : #D97706;
            border-color: rgba(217,119,6,0.2);
        }

        .quick-btn.orange:hover {
            background: #D97706;
            color     : var(--blanc);
            transform : translateX(4px);
        }

        /* ── Message preview ── */
        .msg-preview {
            font-size        : 0.78rem;
            color            : var(--texte-muted);
            display          : -webkit-box;
            line-clamp       : 1;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow         : hidden;
        }

        /* ── Responsive mobile ── */
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .btn-menu-toggle {
                display: block;
            }

            .page-content {
                padding: 20px 16px;
            }
        }

        /* Overlay mobile */
        .sidebar-overlay {
            display   : none;
            position  : fixed;
            inset     : 0;
            background: rgba(0,0,0,0.5);
            z-index   : 999;
        }

        .sidebar-overlay.active { display: block; }
    </style>
</head>
<body>


<!-- ============================================================
     SIDEBAR
     ============================================================ -->
<aside class="sidebar" id="sidebar">

    <!-- Logo -->
    <a class="sidebar-logo" href="../public/index.php" target="_blank">
        <div class="sidebar-logo-icon">
            <i class="bi bi-tv-fill"></i>
        </div>
        <div class="sidebar-logo-text">
            <strong>BSTV <span>Admin</span></strong>
            <small>Espace administration</small>
        </div>
    </a>

    <!-- Info admin connecté -->
    <div class="admin-badge">
        <div class="admin-avatar">
            <i class="bi bi-person-fill"></i>
        </div>
        <div class="admin-info">
            <strong><?= $admin_nom ?></strong>
            <small><?= $admin_email ?></small>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">

        <div class="nav-section-label">Tableau de bord</div>

        <a href="dashboard.php" class="sidebar-link active">
            <i class="bi bi-speedometer2"></i>
            Dashboard
        </a>

        <div class="nav-section-label">Contenus</div>

        <a href="videos.php" class="sidebar-link">
            <i class="bi bi-play-circle-fill"></i>
            Vidéos
            <span class="ms-auto" style="font-size:.72rem;color:#3A4A68;"><?= $nb_videos ?></span>
        </a>

        <a href="actualites.php" class="sidebar-link">
            <i class="bi bi-newspaper"></i>
            Actualités
            <span class="ms-auto" style="font-size:.72rem;color:#3A4A68;"><?= $nb_actus ?></span>
        </a>

        <a href="evenements.php" class="sidebar-link">
            <i class="bi bi-calendar-event-fill"></i>
            Événements
            <span class="ms-auto" style="font-size:.72rem;color:#3A4A68;"><?= $nb_evts ?></span>
        </a>

        <div class="nav-section-label">Communication</div>

        <a href="messages.php" class="sidebar-link">
            <i class="bi bi-envelope-fill"></i>
            Messages
            <?php if ($nb_non_lus > 0) : ?>
                <span class="nav-badge"><?= $nb_non_lus ?></span>
            <?php endif; ?>
        </a>

        <div class="nav-section-label">Site public</div>

        <a href="../public/index.php" target="_blank" class="sidebar-link">
            <i class="bi bi-box-arrow-up-right"></i>
            Voir le site
        </a>

    </nav>

    <!-- Déconnexion -->
    <div class="sidebar-logout">
        <a href="logout.php" onclick="return confirm('Voulez-vous vous déconnecter ?')">
            <i class="bi bi-box-arrow-left"></i>
            Se déconnecter
        </a>
    </div>

</aside>

<!-- Overlay mobile -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>


<!-- ============================================================
     CONTENU PRINCIPAL
     ============================================================ -->
<div class="main-content">

    <!-- Topbar admin -->
    <header class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <!-- Bouton menu mobile -->
            <button class="btn-menu-toggle" onclick="toggleSidebar()" aria-label="Menu">
                <i class="bi bi-list"></i>
            </button>
            <div class="topbar-title">
                <i class="bi bi-speedometer2"></i>
                Tableau de bord
            </div>
        </div>

        <div class="topbar-actions">
            <!-- Date/heure -->
            <div class="topbar-datetime d-none d-md-flex">
                <i class="bi bi-calendar3"></i>
                <span id="datetimeDisplay"><?= date('d/m/Y') ?></span>
            </div>

            <!-- Voir le site public -->
            <a href="../public/index.php" target="_blank" class="btn-voir-site">
                <i class="bi bi-box-arrow-up-right"></i>
                <span class="d-none d-md-inline">Voir le site</span>
            </a>
        </div>
    </header>


    <!-- Page content -->
    <div class="page-content">

        <!-- Bienvenue -->
        <div class="mb-4" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div>
                <h1 style="font-family:'Oswald',sans-serif;font-size:1.6rem;font-weight:700;color:var(--texte-titre);">
                    Bonjour, <?= $admin_nom ?> 👋
                </h1>
                <p style="font-size:0.88rem;color:var(--texte-sec);margin-top:3px;">
                    Voici un aperçu de votre activité sur Bambey Sérère TV
                </p>
            </div>
            <!-- Bouton ajout rapide -->
            <div class="d-flex gap-2 flex-wrap">
                <a href="videos.php?action=ajouter" style="display:inline-flex;align-items:center;gap:7px;
                   padding:9px 18px;background:var(--bleu);color:var(--blanc);border-radius:50px;
                   font-size:0.84rem;font-weight:700;font-family:'Oswald',sans-serif;letter-spacing:.5px;
                   text-decoration:none;transition:all .22s;box-shadow:0 4px 14px rgba(30,111,217,.4);"
                   onmouseover="this.style.background='var(--bleu-fonce)'"
                   onmouseout="this.style.background='var(--bleu)'">
                    <i class="bi bi-plus-circle-fill"></i> Ajouter une vidéo
                </a>
            </div>
        </div>


        <!-- ════════════════════════════════
             CARTES STATISTIQUES
        ════════════════════════════════ -->
        <div class="row g-3 mb-4">

            <!-- Total vidéos -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon bleu">
                        <i class="bi bi-play-circle-fill"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-number"><?= $nb_videos ?></div>
                        <div class="stat-label">Vidéos</div>
                        <div class="stat-sub">
                            <i class="bi bi-check-circle-fill" style="color:#16A34A;"></i>
                            <?= $nb_publiees ?> publiées
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actualités -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon rouge">
                        <i class="bi bi-newspaper"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-number"><?= $nb_actus ?></div>
                        <div class="stat-label">Actualités</div>
                        <div class="stat-sub">
                            <i class="bi bi-pencil-fill"></i> Articles
                        </div>
                    </div>
                </div>
            </div>

            <!-- Événements -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon vert">
                        <i class="bi bi-calendar-event-fill"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-number"><?= $nb_evts ?></div>
                        <div class="stat-label">Événements</div>
                        <div class="stat-sub">
                            <i class="bi bi-calendar3"></i> Agenda
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="bi bi-envelope-fill"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-number"><?= $nb_msgs ?></div>
                        <div class="stat-label">Messages</div>
                        <div class="stat-sub" style="<?= $nb_non_lus > 0 ? 'color:var(--rouge);font-weight:600;' : '' ?>">
                            <i class="bi bi-circle-fill" style="font-size:.5rem;"></i>
                            <?= $nb_non_lus ?> non lus
                        </div>
                    </div>
                </div>
            </div>

            <!-- Vues totales -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon violet">
                        <i class="bi bi-eye-fill"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-number"><?= number_format($total_vues) ?></div>
                        <div class="stat-label">Vues totales</div>
                        <div class="stat-sub">
                            <i class="bi bi-graph-up-arrow"></i> Toutes vidéos
                        </div>
                    </div>
                </div>
            </div>

            <!-- Admins -->
            <div class="col-6 col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="stat-icon cyan">
                        <i class="bi bi-shield-fill-check"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-number"><?= $nb_admins ?></div>
                        <div class="stat-label">Admins</div>
                        <div class="stat-sub">
                            <i class="bi bi-person-fill"></i> Comptes actifs
                        </div>
                    </div>
                </div>
            </div>

        </div>


        <!-- ════════════════════════════════
             LIGNE PRINCIPALE : Vidéos + Actions rapides
        ════════════════════════════════ -->
        <div class="row g-3 mb-3">

            <!-- Dernières vidéos -->
            <div class="col-lg-8">
                <div class="section-card">
                    <div class="section-card-header">
                        <div class="section-card-title">
                            <i class="bi bi-play-circle-fill"></i>
                            Dernières vidéos ajoutées
                        </div>
                        <a href="videos.php" class="btn-voir-tout-admin">
                            Tout voir <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    <?php if (!empty($dernieres_videos)) : ?>
                        <?php foreach ($dernieres_videos as $v) :
                            $badge = $v['statut'] === 'publie' ? 'publie' : 'brouillon';
                        ?>
                        <div class="table-row">
                            <div class="row-icon bleu">
                                <i class="bi bi-play-fill"></i>
                            </div>
                            <div class="row-content">
                                <div class="row-titre"><?= htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="row-meta">
                                    <span><i class="bi bi-tag-fill"></i> <?= ucfirst($v['categorie']) ?></span>
                                    <span>•</span>
                                    <span><i class="bi bi-eye-fill"></i> <?= number_format((int)$v['vues']) ?> vues</span>
                                    <span>•</span>
                                    <span><i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($v['cree_le'])) ?></span>
                                </div>
                            </div>
                            <span class="badge-statut badge-<?= $badge ?>">
                                <?= $badge === 'publie' ? 'Publié' : 'Brouillon' ?>
                            </span>
                            <a href="videos.php?action=editer&id=<?= (int)$v['id'] ?>"
                               style="color:var(--texte-muted);font-size:1rem;text-decoration:none;transition:color .2s;"
                               onmouseover="this.style.color='var(--bleu)'"
                               onmouseout="this.style.color='var(--texte-muted)'"
                               title="Modifier">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <div style="padding:40px;text-align:center;color:var(--texte-muted);">
                            <i class="bi bi-camera-video-off" style="font-size:2.5rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                            <p style="font-size:.9rem;">Aucune vidéo ajoutée pour le moment.</p>
                            <a href="videos.php?action=ajouter" style="font-size:.84rem;color:var(--bleu);font-weight:600;text-decoration:none;">
                                <i class="bi bi-plus-circle-fill me-1"></i> Ajouter une vidéo
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions rapides -->
            <div class="col-lg-4">
                <div class="section-card" style="height:100%;">
                    <div class="section-card-header">
                        <div class="section-card-title">
                            <i class="bi bi-lightning-fill"></i>
                            Actions rapides
                        </div>
                    </div>
                    <div style="padding:18px;">
                        <div class="quick-actions">
                            <a href="videos.php?action=ajouter" class="quick-btn bleu">
                                <i class="bi bi-plus-circle-fill"></i>
                                Ajouter une vidéo
                            </a>
                            <a href="actualites.php?action=ajouter" class="quick-btn rouge">
                                <i class="bi bi-plus-circle-fill"></i>
                                Nouvelle actualité
                            </a>
                            <a href="evenements.php?action=ajouter" class="quick-btn vert">
                                <i class="bi bi-plus-circle-fill"></i>
                                Nouvel événement
                            </a>
                            <a href="messages.php" class="quick-btn orange">
                                <i class="bi bi-envelope-fill"></i>
                                Voir les messages
                                <?php if ($nb_non_lus > 0) : ?>
                                    <span style="margin-left:auto;background:var(--rouge);color:white;
                                                 font-size:.62rem;font-weight:700;padding:2px 7px;
                                                 border-radius:50px;"><?= $nb_non_lus ?></span>
                                <?php endif; ?>
                            </a>
                            <a href="../public/index.php" target="_blank" class="quick-btn"
                               style="background:rgba(30,111,217,0.05);color:var(--texte-sec);
                                      border:1px solid var(--bordure);">
                                <i class="bi bi-box-arrow-up-right"></i>
                                Voir le site public
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>


        <!-- ════════════════════════════════
             LIGNE 2 : Messages + Actualités + Événements
        ════════════════════════════════ -->
        <div class="row g-3">

            <!-- Derniers messages -->
            <div class="col-lg-4">
                <div class="section-card">
                    <div class="section-card-header">
                        <div class="section-card-title">
                            <i class="bi bi-envelope-fill"></i>
                            Messages reçus
                            <?php if ($nb_non_lus > 0) : ?>
                                <span style="background:var(--rouge);color:white;font-size:.6rem;
                                             font-weight:700;padding:2px 7px;border-radius:50px;">
                                    <?= $nb_non_lus ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <a href="messages.php" class="btn-voir-tout-admin">
                            Tout voir <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    <?php if (!empty($derniers_messages)) : ?>
                        <?php foreach ($derniers_messages as $msg) :
                            $badge_msg = match($msg['statut']) {
                                'non_lu'  => 'non-lu',
                                'lu'      => 'lu',
                                'repondu' => 'repondu',
                                default   => 'lu'
                            };
                        ?>
                        <div class="table-row">
                            <div class="row-icon <?= $msg['statut'] === 'non_lu' ? 'rouge' : 'bleu' ?>">
                                <i class="bi bi-<?= $msg['statut'] === 'non_lu' ? 'envelope-fill' : 'envelope-open-fill' ?>"></i>
                            </div>
                            <div class="row-content">
                                <div class="row-titre"><?= htmlspecialchars($msg['nom'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="msg-preview">
                                    <?= htmlspecialchars($msg['sujet'] ?: $msg['message'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="row-meta">
                                    <span><i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($msg['cree_le'])) ?></span>
                                </div>
                            </div>
                            <span class="badge-statut badge-<?= $badge_msg ?>">
                                <?= ucfirst(str_replace('_', ' ', $msg['statut'])) ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <div style="padding:30px;text-align:center;color:var(--texte-muted);">
                            <i class="bi bi-inbox" style="font-size:2rem;opacity:.3;display:block;margin-bottom:10px;"></i>
                            <p style="font-size:.88rem;">Aucun message reçu.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Dernières actualités -->
            <div class="col-lg-4">
                <div class="section-card">
                    <div class="section-card-header">
                        <div class="section-card-title">
                            <i class="bi bi-newspaper"></i>
                            Actualités récentes
                        </div>
                        <a href="actualites.php" class="btn-voir-tout-admin">
                            Tout voir <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    <?php if (!empty($dernieres_actus)) : ?>
                        <?php foreach ($dernieres_actus as $a) :
                            $badge_a = $a['statut'] === 'publie' ? 'publie' : 'brouillon';
                        ?>
                        <div class="table-row">
                            <div class="row-icon rouge">
                                <i class="bi bi-file-text-fill"></i>
                            </div>
                            <div class="row-content">
                                <div class="row-titre"><?= htmlspecialchars($a['titre'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="row-meta">
                                    <span><i class="bi bi-tag-fill"></i> <?= ucfirst($a['categorie']) ?></span>
                                    <span>•</span>
                                    <span><i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($a['cree_le'])) ?></span>
                                </div>
                            </div>
                            <span class="badge-statut badge-<?= $badge_a ?>">
                                <?= $badge_a === 'publie' ? 'Publié' : 'Brouillon' ?>
                            </span>
                            <a href="actualites.php?action=editer&id=<?= (int)$a['id'] ?>"
                               style="color:var(--texte-muted);font-size:1rem;text-decoration:none;transition:color .2s;"
                               onmouseover="this.style.color='var(--bleu)'"
                               onmouseout="this.style.color='var(--texte-muted)'"
                               title="Modifier">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <div style="padding:30px;text-align:center;color:var(--texte-muted);">
                            <i class="bi bi-newspaper" style="font-size:2rem;opacity:.3;display:block;margin-bottom:10px;"></i>
                            <p style="font-size:.88rem;">Aucune actualité.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Événements récents -->
            <div class="col-lg-4">
                <div class="section-card">
                    <div class="section-card-header">
                        <div class="section-card-title">
                            <i class="bi bi-calendar-event-fill"></i>
                            Événements récents
                        </div>
                        <a href="evenements.php" class="btn-voir-tout-admin">
                            Tout voir <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    <?php if (!empty($prochains_evts)) : ?>
                        <?php foreach ($prochains_evts as $e) :
                            $badge_e = match($e['statut']) {
                                'a_venir'  => 'a_venir',
                                'en_cours' => 'en_cours',
                                'termine'  => 'termine',
                                'annule'   => 'annule',
                                default    => 'a_venir'
                            };
                            $libelle_e = match($e['statut']) {
                                'a_venir'  => 'À venir',
                                'en_cours' => 'En cours',
                                'termine'  => 'Terminé',
                                'annule'   => 'Annulé',
                                default    => 'À venir'
                            };
                        ?>
                        <div class="table-row">
                            <div class="row-icon vert">
                                <i class="bi bi-calendar3"></i>
                            </div>
                            <div class="row-content">
                                <div class="row-titre"><?= htmlspecialchars($e['titre'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="row-meta">
                                    <?php if (!empty($e['lieu'])) : ?>
                                        <span><i class="bi bi-geo-alt-fill"></i> <?= htmlspecialchars($e['lieu'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span>•</span>
                                    <?php endif; ?>
                                    <span><i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($e['date_debut'])) ?></span>
                                </div>
                            </div>
                            <span class="badge-statut badge-<?= $badge_e ?>">
                                <?= $libelle_e ?>
                            </span>
                            <a href="evenements.php?action=editer&id=<?= (int)$e['id'] ?>"
                               style="color:var(--texte-muted);font-size:1rem;text-decoration:none;transition:color .2s;"
                               onmouseover="this.style.color='var(--bleu)'"
                               onmouseout="this.style.color='var(--texte-muted)'"
                               title="Modifier">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <div style="padding:30px;text-align:center;color:var(--texte-muted);">
                            <i class="bi bi-calendar-x" style="font-size:2rem;opacity:.3;display:block;margin-bottom:10px;"></i>
                            <p style="font-size:.88rem;">Aucun événement.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
        <!-- FIN LIGNE 2 -->

    </div>
    <!-- FIN page-content -->

</div>
<!-- FIN main-content -->


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ── Toggle sidebar mobile ──
function toggleSidebar() {
    const sidebar  = document.getElementById('sidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
}

// ── Horloge temps réel ──
function majHeure() {
    const el = document.getElementById('datetimeDisplay');
    if (!el) return;
    const now = new Date();
    const pad = n => String(n).padStart(2, '0');
    el.textContent =
        pad(now.getDate()) + '/' +
        pad(now.getMonth() + 1) + '/' +
        now.getFullYear() + ' ' +
        pad(now.getHours()) + ':' +
        pad(now.getMinutes()) + ':' +
        pad(now.getSeconds());
}

majHeure();
setInterval(majHeure, 1000);
</script>

</body>
</html>