<?php
// ============================================================
//  FICHIER  : admin/messages.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Consultation et gestion des messages de contact
// ============================================================

require_once '../includes/auth.php';
require_once '../config/database.php';

$msg_ok  = '';
$msg_err = '';

// ── Compteurs sidebar ──
$nb_non_lus = (int)$pdo->query("SELECT COUNT(*) FROM messages_contact WHERE statut='non_lu'")->fetchColumn();
$admin_nom  = htmlspecialchars($_SESSION['admin_nom'] ?? 'Admin', ENT_QUOTES, 'UTF-8');

// ── Changer le statut d'un message ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['post_action'] ?? '';
    $post_id     = (int)($_POST['id'] ?? 0);

    if ($post_action === 'supprimer' && $post_id > 0) {
        $pdo->prepare("DELETE FROM messages_contact WHERE id = :id")->execute([':id' => $post_id]);
        $msg_ok = "Message supprimé.";
    } elseif (in_array($post_action, ['marquer_lu', 'marquer_repondu'], true) && $post_id > 0) {
        $nouveau_statut = $post_action === 'marquer_lu' ? 'lu' : 'repondu';
        $pdo->prepare("UPDATE messages_contact SET statut = :statut WHERE id = :id")
            ->execute([':statut' => $nouveau_statut, ':id' => $post_id]);
        $msg_ok = "Statut mis à jour.";
        // Recalcule le compteur après la mise à jour
        $nb_non_lus = (int)$pdo->query("SELECT COUNT(*) FROM messages_contact WHERE statut='non_lu'")->fetchColumn();
    }
}

// ── Filtre statut ──
$filtre = $_GET['filtre'] ?? '';
$filtres_ok = ['non_lu', 'lu', 'repondu'];
if (!in_array($filtre, $filtres_ok, true)) $filtre = '';

// ── Mode détail ──
$mode    = 'liste';
$message = null;
if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $mode = 'detail';
    $id_msg = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM messages_contact WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id_msg]);
    $message = $stmt->fetch();
    if (!$message) { $mode = 'liste'; }
    // Marquer comme lu automatiquement si non lu
    if ($message && $message['statut'] === 'non_lu') {
        $pdo->prepare("UPDATE messages_contact SET statut='lu' WHERE id=:id")->execute([':id' => $id_msg]);
        $message['statut'] = 'lu';
        $nb_non_lus = max(0, $nb_non_lus - 1);
    }
}

// ── Liste des messages ──
$messages = [];
if ($mode === 'liste') {
    if (!empty($filtre)) {
        $stmt = $pdo->prepare(
            "SELECT id, nom, email, sujet, message, statut, cree_le
             FROM messages_contact WHERE statut = :statut
             ORDER BY cree_le DESC"
        );
        $stmt->execute([':statut' => $filtre]);
    } else {
        $stmt = $pdo->prepare(
            "SELECT id, nom, email, sujet, message, statut, cree_le
             FROM messages_contact ORDER BY cree_le DESC"
        );
        $stmt->execute();
    }
    $messages = $stmt->fetchAll();
}

$total_msgs = (int)$pdo->query("SELECT COUNT(*) FROM messages_contact")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages — Admin BSTV</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root{--bleu:#1E6FD9;--bleu-fonce:#1455A8;--bleu-clair:#3D8EF0;--bleu-pale:#EAF2FF;
            --rouge:#D42B2B;--sidebar-bg:#0D1120;--sidebar-w:260px;--gris-clair:#F2F5FB;
            --blanc:#FFFFFF;--bordure:#E2E8F5;--texte-titre:#0D1225;--texte-sec:#6B7A99;--texte-muted:#9BAABE;
            --vert:#16A34A;}
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Source Sans 3',sans-serif;background:var(--gris-clair);color:var(--texte-titre);}
        .sidebar{position:fixed;top:0;left:0;width:var(--sidebar-w);height:100vh;background:var(--sidebar-bg);
            display:flex;flex-direction:column;z-index:1000;overflow-y:auto;transition:transform .3s;
            border-right:1px solid rgba(255,255,255,.05);}
        .sidebar-logo{padding:24px 22px;border-bottom:1px solid rgba(255,255,255,.06);display:flex;
            align-items:center;gap:12px;text-decoration:none;}
        .sidebar-logo-icon{width:44px;height:44px;border-radius:10px;background:var(--bleu);display:flex;
            align-items:center;justify-content:center;font-size:1.3rem;color:var(--blanc);flex-shrink:0;
            border:2px solid rgba(255,255,255,.15);}
        .sidebar-logo-text{display:flex;flex-direction:column;line-height:1.15;}
        .sidebar-logo-text strong{font-family:'Oswald',sans-serif;font-size:1rem;font-weight:700;color:var(--blanc);}
        .sidebar-logo-text strong span{color:var(--rouge);}
        .sidebar-logo-text small{font-size:.6rem;color:#3A4A68;text-transform:uppercase;letter-spacing:2px;}
        .sidebar-nav{padding:10px 0;flex:1;}
        .nav-section-label{font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:2px;color:#2A3A58;padding:18px 22px 6px;}
        .sidebar-link{display:flex;align-items:center;gap:12px;padding:11px 22px;text-decoration:none;
            color:#5A6A88;font-size:.9rem;font-weight:500;transition:all .2s;position:relative;}
        .sidebar-link .bi{font-size:1.05rem;flex-shrink:0;}
        .sidebar-link:hover{color:var(--blanc);background:rgba(30,111,217,.12);}
        .sidebar-link.active{color:var(--blanc);background:rgba(30,111,217,.18);}
        .sidebar-link.active::before{content:'';position:absolute;left:0;top:6px;bottom:6px;width:3px;background:var(--rouge);border-radius:0 3px 3px 0;}
        .nav-badge{margin-left:auto;background:var(--rouge);color:var(--blanc);font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:50px;animation:pulse-badge 2s infinite;}
        @keyframes pulse-badge{0%,100%{opacity:1}50%{opacity:.65}}
        .sidebar-logout{margin:0 14px 20px;}
        .sidebar-logout a{display:flex;align-items:center;gap:8px;padding:10px 16px;background:rgba(212,43,43,.1);
            border:1px solid rgba(212,43,43,.2);border-radius:8px;color:#FF8A80;text-decoration:none;font-size:.86rem;font-weight:600;transition:all .2s;}
        .sidebar-logout a:hover{background:rgba(212,43,43,.2);color:var(--blanc);}
        .main-content{margin-left:var(--sidebar-w);min-height:100vh;display:flex;flex-direction:column;}
        .admin-topbar{background:var(--blanc);border-bottom:1px solid var(--bordure);padding:14px 28px;
            display:flex;align-items:center;justify-content:space-between;gap:16px;
            position:sticky;top:0;z-index:100;box-shadow:0 2px 10px rgba(0,0,0,.05);}
        .topbar-title{font-family:'Oswald',sans-serif;font-size:1.2rem;font-weight:600;color:var(--texte-titre);display:flex;align-items:center;gap:10px;}
        .topbar-title .bi{color:var(--bleu);}
        .btn-menu-toggle{background:none;border:none;font-size:1.4rem;color:var(--texte-sec);cursor:pointer;display:none;}
        .page-content{padding:30px 28px;flex:1;}
        .card-admin{background:var(--blanc);border-radius:14px;border:1px solid var(--bordure);overflow:hidden;}
        .card-admin-header{padding:18px 22px;border-bottom:1px solid var(--bordure);display:flex;align-items:center;justify-content:space-between;gap:12px;}
        .card-admin-title{font-family:'Oswald',sans-serif;font-size:1rem;font-weight:600;color:var(--texte-titre);display:flex;align-items:center;gap:8px;}
        .card-admin-title .bi{color:var(--bleu);}
        .filter-bar{display:flex;flex-wrap:wrap;gap:8px;}
        .filter-btn{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:50px;
            font-size:.78rem;font-weight:600;text-decoration:none;color:var(--texte-sec);
            background:var(--gris-clair);border:1px solid var(--bordure);transition:all .2s;}
        .filter-btn:hover,.filter-btn.active{background:var(--bleu);color:var(--blanc);border-color:var(--bleu);}
        table{width:100%;border-collapse:collapse;}
        th{padding:12px 16px;text-align:left;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--texte-muted);background:var(--gris-clair);border-bottom:1px solid var(--bordure);}
        td{padding:13px 16px;font-size:.87rem;border-bottom:1px solid var(--bordure);color:var(--texte-titre);}
        tr:last-child td{border-bottom:none;}
        tr:hover td{background:#FAFBFF;}
        .msg-row-nonlu td{background:rgba(30,111,217,.02);}
        .msg-row-nonlu .msg-nom{font-weight:700;}
        .badge-statut{font-size:.62rem;font-weight:700;letter-spacing:1px;text-transform:uppercase;padding:3px 9px;border-radius:50px;}
        .badge-non-lu{background:rgba(212,43,43,.1);color:var(--rouge);}
        .badge-lu{background:rgba(30,111,217,.1);color:var(--bleu);}
        .badge-repondu{background:rgba(22,163,74,.1);color:#16A34A;}
        .btn-action{display:inline-flex;align-items:center;gap:5px;padding:5px 11px;border-radius:6px;font-size:.75rem;font-weight:600;text-decoration:none;transition:all .2s;cursor:pointer;border:none;}
        .btn-view{background:var(--bleu-pale);color:var(--bleu);}
        .btn-view:hover{background:var(--bleu);color:var(--blanc);}
        .btn-delete{background:rgba(212,43,43,.07);color:var(--rouge);}
        .btn-delete:hover{background:var(--rouge);color:var(--blanc);}
        .btn-status{background:rgba(22,163,74,.08);color:#16A34A;}
        .btn-status:hover{background:#16A34A;color:var(--blanc);}
        .alert-ok{background:rgba(22,163,74,.1);border:1px solid rgba(22,163,74,.2);color:#16A34A;padding:12px 18px;border-radius:8px;font-size:.88rem;display:flex;align-items:center;gap:8px;}
        /* Detail */
        .msg-detail{padding:28px;}
        .msg-detail-header{margin-bottom:24px;padding-bottom:20px;border-bottom:1px solid var(--bordure);}
        .msg-detail-nom{font-family:'Oswald',sans-serif;font-size:1.3rem;font-weight:700;color:var(--texte-titre);}
        .msg-detail-meta{font-size:.84rem;color:var(--texte-muted);display:flex;flex-wrap:wrap;gap:14px;margin-top:8px;}
        .msg-detail-meta span{display:flex;align-items:center;gap:5px;}
        .msg-detail-meta .bi{color:var(--bleu);font-size:.84rem;}
        .msg-detail-sujet{font-size:1rem;font-weight:600;color:var(--texte-titre);margin:16px 0 10px;}
        .msg-detail-body{background:var(--gris-clair);border-radius:10px;padding:20px;font-size:.93rem;line-height:1.7;color:var(--texte-titre);white-space:pre-wrap;word-break:break-word;}
        .btn-back{display:inline-flex;align-items:center;gap:7px;padding:9px 18px;background:var(--gris-clair);color:var(--texte-sec);border:1px solid var(--bordure);border-radius:8px;font-weight:600;font-size:.88rem;text-decoration:none;transition:all .2s;}
        .btn-back:hover{background:var(--bordure);}
        @media(max-width:991.98px){.sidebar{transform:translateX(-100%);}.sidebar.open{transform:translateX(0);}.main-content{margin-left:0;}.btn-menu-toggle{display:block;}.page-content{padding:20px 16px;}}
        .sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;}
        .sidebar-overlay.active{display:block;}
        .table-responsive{overflow-x:auto;}
    </style>
</head>
<body>

<aside class="sidebar" id="sidebar">
    <a class="sidebar-logo" href="../public/index.php" target="_blank">
        <div class="sidebar-logo-icon"><i class="bi bi-tv-fill"></i></div>
        <div class="sidebar-logo-text">
            <strong>BSTV <span>Admin</span></strong>
            <small>Espace administration</small>
        </div>
    </a>
    <nav class="sidebar-nav">
        <div class="nav-section-label">Tableau de bord</div>
        <a href="dashboard.php" class="sidebar-link"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <div class="nav-section-label">Contenus</div>
        <a href="videos.php" class="sidebar-link"><i class="bi bi-play-circle-fill"></i> Vidéos</a>
        <a href="actualites.php" class="sidebar-link"><i class="bi bi-newspaper"></i> Actualités</a>
        <a href="evenements.php" class="sidebar-link"><i class="bi bi-calendar-event-fill"></i> Événements</a>
        <div class="nav-section-label">Communication</div>
        <a href="messages.php" class="sidebar-link active">
            <i class="bi bi-envelope-fill"></i> Messages
            <?php if ($nb_non_lus > 0) : ?><span class="nav-badge"><?= $nb_non_lus ?></span><?php endif; ?>
        </a>
        <div class="nav-section-label">Site public</div>
        <a href="../public/index.php" target="_blank" class="sidebar-link"><i class="bi bi-box-arrow-up-right"></i> Voir le site</a>
    </nav>
    <div class="sidebar-logout">
        <a href="logout.php" onclick="return confirm('Voulez-vous vous déconnecter ?')">
            <i class="bi bi-box-arrow-left"></i> Se déconnecter
        </a>
    </div>
</aside>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<div class="main-content">
    <header class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn-menu-toggle" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
            <div class="topbar-title">
                <i class="bi bi-envelope-fill"></i>
                <?= $mode === 'detail' ? 'Détail du message' : 'Messages reçus' ?>
            </div>
        </div>
        <a href="../public/index.php" target="_blank"
           style="display:inline-flex;align-items:center;gap:7px;padding:8px 18px;background:#EAF2FF;
                  color:#1E6FD9;border:1px solid rgba(30,111,217,.25);border-radius:50px;font-size:.84rem;
                  font-weight:600;text-decoration:none;font-family:'Oswald',sans-serif;">
            <i class="bi bi-box-arrow-up-right"></i><span class="d-none d-md-inline">Voir le site</span>
        </a>
    </header>

    <div class="page-content">

        <?php if (!empty($msg_ok)) : ?>
            <div class="alert-ok mb-4"><i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($msg_ok, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>


        <!-- ── LISTE ── -->
        <?php if ($mode === 'liste') : ?>
        <div class="card-admin">
            <div class="card-admin-header">
                <div class="card-admin-title">
                    <i class="bi bi-envelope-fill"></i>
                    Messages (<?= $total_msgs ?>)
                    <?php if ($nb_non_lus > 0) : ?>
                        <span style="background:var(--rouge);color:white;font-size:.6rem;font-weight:700;padding:2px 8px;border-radius:50px;">
                            <?= $nb_non_lus ?> non lus
                        </span>
                    <?php endif; ?>
                </div>
                <div class="filter-bar">
                    <a href="messages.php" class="filter-btn <?= empty($filtre) ? 'active' : '' ?>">Tous</a>
                    <a href="messages.php?filtre=non_lu"  class="filter-btn <?= $filtre === 'non_lu'  ? 'active' : '' ?>">Non lus</a>
                    <a href="messages.php?filtre=lu"      class="filter-btn <?= $filtre === 'lu'      ? 'active' : '' ?>">Lus</a>
                    <a href="messages.php?filtre=repondu" class="filter-btn <?= $filtre === 'repondu' ? 'active' : '' ?>">Répondus</a>
                </div>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Expéditeur</th>
                            <th>Sujet</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($messages)) : ?>
                            <?php foreach ($messages as $m) :
                                $badge = match($m['statut']) {
                                    'non_lu'  => ['class' => 'badge-non-lu',  'label' => 'Non lu'],
                                    'lu'      => ['class' => 'badge-lu',      'label' => 'Lu'],
                                    'repondu' => ['class' => 'badge-repondu', 'label' => 'Répondu'],
                                    default   => ['class' => 'badge-lu',      'label' => 'Lu'],
                                };
                            ?>
                            <tr class="<?= $m['statut'] === 'non_lu' ? 'msg-row-nonlu' : '' ?>">
                                <td>
                                    <div class="msg-nom" style="font-weight:<?= $m['statut'] === 'non_lu' ? '700' : '400' ?>;">
                                        <?= htmlspecialchars($m['nom'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div style="font-size:.75rem;color:var(--texte-muted);">
                                        <?= htmlspecialchars($m['email'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </td>
                                <td style="max-width:260px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    <?= htmlspecialchars($m['sujet'] ?: '(sans sujet)', ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td><span class="badge-statut <?= $badge['class'] ?>"><?= $badge['label'] ?></span></td>
                                <td style="white-space:nowrap;"><?= date('d/m/Y H:i', strtotime($m['cree_le'])) ?></td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                        <a href="messages.php?id=<?= (int)$m['id'] ?>" class="btn-action btn-view">
                                            <i class="bi bi-eye-fill"></i> Lire
                                        </a>
                                        <?php if ($m['statut'] === 'non_lu') : ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="post_action" value="marquer_lu">
                                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                            <button type="submit" class="btn-action btn-status">
                                                <i class="bi bi-check-lg"></i> Marquer lu
                                            </button>
                                        </form>
                                        <?php elseif ($m['statut'] === 'lu') : ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="post_action" value="marquer_repondu">
                                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                            <button type="submit" class="btn-action btn-status">
                                                <i class="bi bi-reply-fill"></i> Répondu
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ce message ?')">
                                            <input type="hidden" name="post_action" value="supprimer">
                                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                            <button type="submit" class="btn-action btn-delete">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr><td colspan="5" style="text-align:center;padding:50px;color:var(--texte-muted);">
                                <i class="bi bi-inbox" style="font-size:2.5rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                                Aucun message<?= !empty($filtre) ? ' avec ce filtre' : '' ?>.
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>


        <!-- ── DETAIL ── -->
        <?php elseif ($mode === 'detail' && $message) :
            $badge_d = match($message['statut']) {
                'non_lu'  => ['class' => 'badge-non-lu',  'label' => 'Non lu'],
                'lu'      => ['class' => 'badge-lu',      'label' => 'Lu'],
                'repondu' => ['class' => 'badge-repondu', 'label' => 'Répondu'],
                default   => ['class' => 'badge-lu',      'label' => 'Lu'],
            };
        ?>
        <div class="card-admin">
            <div class="card-admin-header">
                <div class="card-admin-title"><i class="bi bi-envelope-open-fill"></i> Détail du message</div>
                <a href="messages.php" class="btn-back"><i class="bi bi-arrow-left"></i> Retour</a>
            </div>
            <div class="msg-detail">

                <div class="msg-detail-header">
                    <div class="d-flex align-items-start justify-content-between gap-12 flex-wrap">
                        <div>
                            <div class="msg-detail-nom"><?= htmlspecialchars($message['nom'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="msg-detail-meta">
                                <span><i class="bi bi-envelope-fill"></i>
                                    <a href="mailto:<?= htmlspecialchars($message['email'], ENT_QUOTES, 'UTF-8') ?>"
                                       style="color:var(--bleu);text-decoration:none;">
                                        <?= htmlspecialchars($message['email'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </span>
                                <span><i class="bi bi-calendar3"></i><?= date('d/m/Y à H:i', strtotime($message['cree_le'])) ?></span>
                                <?php if (!empty($message['ip_expediteur'])) : ?>
                                <span><i class="bi bi-geo-alt-fill"></i>IP : <?= htmlspecialchars($message['ip_expediteur'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="badge-statut <?= $badge_d['class'] ?>"><?= $badge_d['label'] ?></span>
                    </div>
                </div>

                <?php if (!empty($message['sujet'])) : ?>
                    <div class="msg-detail-sujet">Sujet : <?= htmlspecialchars($message['sujet'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <div class="msg-detail-body"><?= htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8') ?></div>

                <!-- Actions -->
                <div class="d-flex gap-3 flex-wrap mt-4">
                    <a href="mailto:<?= htmlspecialchars($message['email'], ENT_QUOTES, 'UTF-8') ?>?subject=Re: <?= urlencode($message['sujet'] ?? 'Votre message') ?>"
                       style="display:inline-flex;align-items:center;gap:7px;padding:10px 22px;
                              background:linear-gradient(135deg,var(--bleu),var(--bleu-clair));
                              color:#fff;border-radius:8px;font-weight:700;text-decoration:none;
                              font-family:'Oswald',sans-serif;font-size:.9rem;transition:opacity .2s;"
                       onmouseover="this.style.opacity='.88'" onmouseout="this.style.opacity='1'">
                        <i class="bi bi-reply-fill"></i> Répondre par email
                    </a>
                    <?php if ($message['statut'] !== 'repondu') : ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="post_action" value="marquer_repondu">
                        <input type="hidden" name="id" value="<?= (int)$message['id'] ?>">
                        <button type="submit" style="display:inline-flex;align-items:center;gap:7px;
                                padding:10px 20px;background:rgba(22,163,74,.08);color:#16A34A;
                                border:1px solid rgba(22,163,74,.2);border-radius:8px;font-weight:600;
                                font-size:.88rem;cursor:pointer;transition:all .2s;">
                            <i class="bi bi-check-circle-fill"></i> Marquer comme répondu
                        </button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ce message définitivement ?')">
                        <input type="hidden" name="post_action" value="supprimer">
                        <input type="hidden" name="id" value="<?= (int)$message['id'] ?>">
                        <button type="submit" style="display:inline-flex;align-items:center;gap:7px;
                                padding:10px 18px;background:rgba(212,43,43,.07);color:var(--rouge);
                                border:1px solid rgba(212,43,43,.2);border-radius:8px;font-weight:600;
                                font-size:.88rem;cursor:pointer;transition:all .2s;">
                            <i class="bi bi-trash3-fill"></i> Supprimer
                        </button>
                    </form>
                </div>

            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('active');
}
</script>
</body>
</html>
