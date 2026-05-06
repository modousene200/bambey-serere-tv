<?php
// ============================================================
//  FICHIER  : admin/evenements.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Gestion des événements (CRUD)
// ============================================================

require_once '../includes/auth.php';
require_once '../config/database.php';

$admin_id  = (int)$_SESSION['admin_id'];
$admin_nom = htmlspecialchars($_SESSION['admin_nom'] ?? 'Admin', ENT_QUOTES, 'UTF-8');
$msg_ok    = '';
$msg_err   = '';

// ── Compteurs sidebar ──
$nb_non_lus = (int)$pdo->query("SELECT COUNT(*) FROM messages_contact WHERE statut='non_lu'")->fetchColumn();
$nb_evts    = (int)$pdo->query("SELECT COUNT(*) FROM evenements")->fetchColumn();

// ── Déterminer l'action ──
$action = $_GET['action'] ?? 'liste';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$evt    = null;

// ── Traitement POST ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action   = $_POST['post_action'] ?? '';
    $titre         = trim($_POST['titre'] ?? '');
    $description   = trim($_POST['description'] ?? '');
    $lieu          = trim($_POST['lieu'] ?? '');
    $date_debut    = trim($_POST['date_debut'] ?? '');
    $date_fin      = trim($_POST['date_fin'] ?? '') ?: null;
    $lien_externe  = trim($_POST['lien_externe'] ?? '') ?: null;
    $statut        = $_POST['statut'] ?? 'a_venir';
    $statuts_ok    = ['a_venir', 'en_cours', 'termine', 'annule'];
    $post_id       = (int)($_POST['id'] ?? 0);

    if (!in_array($statut, $statuts_ok, true)) $statut = 'a_venir';

    if ($post_action === 'supprimer' && $post_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM evenements WHERE id = :id");
        $stmt->execute([':id' => $post_id]);
        $msg_ok = "Événement supprimé avec succès.";
        $action = 'liste';
    } elseif (empty($titre) || empty($date_debut)) {
        $msg_err = "Le titre et la date de début sont obligatoires.";
        $action  = ($post_action === 'modifier') ? 'editer' : 'ajouter';
        $id      = $post_id;
    } elseif ($post_action === 'ajouter') {
        $stmt = $pdo->prepare(
            "INSERT INTO evenements (titre, description, lieu, date_debut, date_fin, lien_externe, statut, admin_id)
             VALUES (:titre, :description, :lieu, :date_debut, :date_fin, :lien_externe, :statut, :admin_id)"
        );
        $stmt->execute([
            ':titre'        => $titre,
            ':description'  => $description ?: null,
            ':lieu'         => $lieu ?: null,
            ':date_debut'   => $date_debut,
            ':date_fin'     => $date_fin,
            ':lien_externe' => $lien_externe,
            ':statut'       => $statut,
            ':admin_id'     => $admin_id,
        ]);
        $msg_ok = "Événement ajouté avec succès.";
        $action = 'liste';
    } elseif ($post_action === 'modifier' && $post_id > 0) {
        $stmt = $pdo->prepare(
            "UPDATE evenements SET titre=:titre, description=:description, lieu=:lieu,
             date_debut=:date_debut, date_fin=:date_fin, lien_externe=:lien_externe, statut=:statut
             WHERE id=:id"
        );
        $stmt->execute([
            ':titre'        => $titre,
            ':description'  => $description ?: null,
            ':lieu'         => $lieu ?: null,
            ':date_debut'   => $date_debut,
            ':date_fin'     => $date_fin,
            ':lien_externe' => $lien_externe,
            ':statut'       => $statut,
            ':id'           => $post_id,
        ]);
        $msg_ok = "Événement modifié avec succès.";
        $action = 'liste';
    }
}

// ── Charger un événement pour édition ──
if (($action === 'editer') && $id > 0 && !$evt) {
    $stmt = $pdo->prepare("SELECT * FROM evenements WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $evt = $stmt->fetch();
    if (!$evt) { $action = 'liste'; }
}

// ── Liste des événements ──
$evenements = [];
if ($action === 'liste') {
    $stmt = $pdo->prepare(
        "SELECT id, titre, lieu, date_debut, statut, cree_le
         FROM evenements ORDER BY date_debut DESC"
    );
    $stmt->execute();
    $evenements = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Événements — Admin BSTV</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bleu:#1E6FD9; --bleu-fonce:#1455A8; --bleu-clair:#3D8EF0; --bleu-pale:#EAF2FF;
            --rouge:#D42B2B; --rouge-fonce:#A81E1E; --noir:#0A0A0A; --sidebar-bg:#0D1120;
            --sidebar-w:260px; --gris-clair:#F2F5FB; --blanc:#FFFFFF; --bordure:#E2E8F5;
            --texte-titre:#0D1225; --texte-sec:#6B7A99; --texte-muted:#9BAABE;
            --vert:#16A34A; --orange:#D97706;
        }
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Source Sans 3',sans-serif;background:var(--gris-clair);color:var(--texte-titre);}
        .sidebar{position:fixed;top:0;left:0;width:var(--sidebar-w);height:100vh;background:var(--sidebar-bg);
            display:flex;flex-direction:column;z-index:1000;overflow-y:auto;transition:transform .3s;
            border-right:1px solid rgba(255,255,255,.05);}
        .sidebar-logo{padding:24px 22px;border-bottom:1px solid rgba(255,255,255,.06);display:flex;
            align-items:center;gap:12px;text-decoration:none;}
        .sidebar-logo-icon{width:44px;height:44px;border-radius:10px;background:var(--bleu);
            display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:var(--blanc);
            flex-shrink:0;border:2px solid rgba(255,255,255,.15);}
        .sidebar-logo-text{display:flex;flex-direction:column;line-height:1.15;}
        .sidebar-logo-text strong{font-family:'Oswald',sans-serif;font-size:1rem;font-weight:700;color:var(--blanc);}
        .sidebar-logo-text strong span{color:var(--rouge);}
        .sidebar-logo-text small{font-size:.6rem;color:#3A4A68;text-transform:uppercase;letter-spacing:2px;}
        .sidebar-nav{padding:10px 0;flex:1;}
        .nav-section-label{font-size:.62rem;font-weight:700;text-transform:uppercase;letter-spacing:2px;
            color:#2A3A58;padding:18px 22px 6px;}
        .sidebar-link{display:flex;align-items:center;gap:12px;padding:11px 22px;text-decoration:none;
            color:#5A6A88;font-size:.9rem;font-weight:500;transition:all .2s;position:relative;}
        .sidebar-link .bi{font-size:1.05rem;flex-shrink:0;}
        .sidebar-link:hover{color:var(--blanc);background:rgba(30,111,217,.12);}
        .sidebar-link.active{color:var(--blanc);background:rgba(30,111,217,.18);}
        .sidebar-link.active::before{content:'';position:absolute;left:0;top:6px;bottom:6px;
            width:3px;background:var(--rouge);border-radius:0 3px 3px 0;}
        .nav-badge{margin-left:auto;background:var(--rouge);color:var(--blanc);font-size:.62rem;
            font-weight:700;padding:2px 7px;border-radius:50px;}
        .sidebar-logout{margin:0 14px 20px;}
        .sidebar-logout a{display:flex;align-items:center;gap:8px;padding:10px 16px;
            background:rgba(212,43,43,.1);border:1px solid rgba(212,43,43,.2);border-radius:8px;
            color:#FF8A80;text-decoration:none;font-size:.86rem;font-weight:600;transition:all .2s;}
        .sidebar-logout a:hover{background:rgba(212,43,43,.2);color:var(--blanc);}
        .main-content{margin-left:var(--sidebar-w);min-height:100vh;display:flex;flex-direction:column;}
        .admin-topbar{background:var(--blanc);border-bottom:1px solid var(--bordure);padding:14px 28px;
            display:flex;align-items:center;justify-content:space-between;gap:16px;
            position:sticky;top:0;z-index:100;box-shadow:0 2px 10px rgba(0,0,0,.05);}
        .topbar-title{font-family:'Oswald',sans-serif;font-size:1.2rem;font-weight:600;
            color:var(--texte-titre);display:flex;align-items:center;gap:10px;}
        .topbar-title .bi{color:var(--bleu);}
        .btn-menu-toggle{background:none;border:none;font-size:1.4rem;color:var(--texte-sec);cursor:pointer;display:none;}
        .page-content{padding:30px 28px;flex:1;}
        .card-admin{background:var(--blanc);border-radius:14px;border:1px solid var(--bordure);overflow:hidden;}
        .card-admin-header{padding:18px 22px;border-bottom:1px solid var(--bordure);
            display:flex;align-items:center;justify-content:space-between;gap:12px;}
        .card-admin-title{font-family:'Oswald',sans-serif;font-size:1rem;font-weight:600;
            color:var(--texte-titre);display:flex;align-items:center;gap:8px;}
        .card-admin-title .bi{color:var(--bleu);}
        .btn-ajouter{display:inline-flex;align-items:center;gap:7px;padding:9px 20px;
            background:var(--bleu);color:var(--blanc);border-radius:50px;font-size:.84rem;
            font-weight:700;font-family:'Oswald',sans-serif;text-decoration:none;
            transition:all .2s;border:none;cursor:pointer;}
        .btn-ajouter:hover{background:var(--bleu-fonce);color:var(--blanc);}
        .table-responsive{overflow-x:auto;}
        table{width:100%;border-collapse:collapse;}
        th{padding:12px 16px;text-align:left;font-size:.72rem;font-weight:700;text-transform:uppercase;
            letter-spacing:1px;color:var(--texte-muted);background:var(--gris-clair);border-bottom:1px solid var(--bordure);}
        td{padding:14px 16px;font-size:.88rem;border-bottom:1px solid var(--bordure);color:var(--texte-titre);}
        tr:last-child td{border-bottom:none;}
        tr:hover td{background:#FAFBFF;}
        .badge-statut{font-size:.62rem;font-weight:700;letter-spacing:1px;text-transform:uppercase;
            padding:3px 9px;border-radius:50px;}
        .badge-a_venir{background:rgba(30,111,217,.1);color:var(--bleu);}
        .badge-en_cours{background:rgba(212,43,43,.1);color:var(--rouge);}
        .badge-termine{background:rgba(0,0,0,.06);color:#888;}
        .badge-annule{background:rgba(212,43,43,.06);color:#c44;}
        .btn-action{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:6px;
            font-size:.78rem;font-weight:600;text-decoration:none;transition:all .2s;cursor:pointer;border:none;}
        .btn-edit{background:var(--bleu-pale);color:var(--bleu);}
        .btn-edit:hover{background:var(--bleu);color:var(--blanc);}
        .btn-delete{background:rgba(212,43,43,.07);color:var(--rouge);}
        .btn-delete:hover{background:var(--rouge);color:var(--blanc);}
        .form-section{padding:24px;}
        label{font-size:.85rem;font-weight:600;color:var(--texte-titre);margin-bottom:5px;display:block;}
        .form-control,.form-select{border:1px solid var(--bordure);border-radius:8px;padding:10px 14px;
            font-size:.9rem;width:100%;background:#fff;color:var(--texte-titre);transition:border .2s;}
        .form-control:focus,.form-select:focus{outline:none;border-color:var(--bleu);box-shadow:0 0 0 3px rgba(30,111,217,.1);}
        .form-text{font-size:.75rem;color:var(--texte-muted);margin-top:4px;}
        .btn-save{padding:11px 28px;background:linear-gradient(135deg,var(--bleu),var(--bleu-clair));
            color:#fff;border:none;border-radius:8px;font-weight:700;font-family:'Oswald',sans-serif;
            font-size:.9rem;cursor:pointer;transition:opacity .2s;}
        .btn-save:hover{opacity:.88;}
        .btn-cancel{padding:11px 20px;background:var(--gris-clair);color:var(--texte-sec);border:1px solid var(--bordure);
            border-radius:8px;font-weight:600;font-size:.9rem;text-decoration:none;transition:all .2s;}
        .btn-cancel:hover{background:var(--bordure);}
        .alert-ok{background:rgba(22,163,74,.1);border:1px solid rgba(22,163,74,.2);color:#16A34A;
            padding:12px 18px;border-radius:8px;font-size:.88rem;display:flex;align-items:center;gap:8px;}
        .alert-err{background:rgba(212,43,43,.08);border:1px solid rgba(212,43,43,.2);color:var(--rouge);
            padding:12px 18px;border-radius:8px;font-size:.88rem;display:flex;align-items:center;gap:8px;}
        .empty-row td{text-align:center;padding:50px;color:var(--texte-muted);}
        @media(max-width:991.98px){
            .sidebar{transform:translateX(-100%);}
            .sidebar.open{transform:translateX(0);}
            .main-content{margin-left:0;}
            .btn-menu-toggle{display:block;}
            .page-content{padding:20px 16px;}
        }
        .sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;}
        .sidebar-overlay.active{display:block;}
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
        <a href="evenements.php" class="sidebar-link active"><i class="bi bi-calendar-event-fill"></i> Événements</a>
        <div class="nav-section-label">Communication</div>
        <a href="messages.php" class="sidebar-link">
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
                <i class="bi bi-calendar-event-fill"></i>
                <?= $action === 'ajouter' ? 'Nouvel événement' : ($action === 'editer' ? 'Modifier l\'événement' : 'Gestion des événements') ?>
            </div>
        </div>
        <a href="../public/index.php" target="_blank"
           style="display:inline-flex;align-items:center;gap:7px;padding:8px 18px;background:#EAF2FF;
                  color:#1E6FD9;border:1px solid rgba(30,111,217,.25);border-radius:50px;font-size:.84rem;
                  font-weight:600;text-decoration:none;transition:all .2s;font-family:'Oswald',sans-serif;">
            <i class="bi bi-box-arrow-up-right"></i><span class="d-none d-md-inline">Voir le site</span>
        </a>
    </header>

    <div class="page-content">

        <?php if (!empty($msg_ok)) : ?>
            <div class="alert-ok mb-4"><i class="bi bi-check-circle-fill"></i><?= htmlspecialchars($msg_ok, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if (!empty($msg_err)) : ?>
            <div class="alert-err mb-4"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($msg_err, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>


        <!-- ── LISTE ── -->
        <?php if ($action === 'liste') : ?>
        <div class="card-admin">
            <div class="card-admin-header">
                <div class="card-admin-title"><i class="bi bi-calendar-event-fill"></i> Tous les événements (<?= count($evenements) ?>)</div>
                <a href="evenements.php?action=ajouter" class="btn-ajouter"><i class="bi bi-plus-circle-fill"></i> Nouvel événement</a>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Lieu</th>
                            <th>Date de début</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($evenements)) : ?>
                            <?php foreach ($evenements as $e) :
                                $badge_class = 'badge-' . $e['statut'];
                                $badge_label = match($e['statut']) {
                                    'a_venir'  => 'À venir',
                                    'en_cours' => 'En cours',
                                    'termine'  => 'Terminé',
                                    'annule'   => 'Annulé',
                                    default    => 'À venir',
                                };
                            ?>
                            <tr>
                                <td style="max-width:280px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    <strong><?= htmlspecialchars($e['titre'], ENT_QUOTES, 'UTF-8') ?></strong>
                                </td>
                                <td><?= htmlspecialchars($e['lieu'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($e['date_debut'])) ?></td>
                                <td><span class="badge-statut <?= $badge_class ?>"><?= $badge_label ?></span></td>
                                <td>
                                    <div style="display:flex;gap:8px;">
                                        <a href="evenements.php?action=editer&id=<?= (int)$e['id'] ?>" class="btn-action btn-edit">
                                            <i class="bi bi-pencil-square"></i> Modifier
                                        </a>
                                        <form method="POST" onsubmit="return confirm('Supprimer cet événement ?')">
                                            <input type="hidden" name="post_action" value="supprimer">
                                            <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
                                            <button type="submit" class="btn-action btn-delete">
                                                <i class="bi bi-trash3-fill"></i> Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr><td colspan="5" class="empty-row" style="text-align:center;padding:50px;color:#9BAABE;">
                                <i class="bi bi-calendar-x" style="font-size:2.5rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                                Aucun événement. <a href="evenements.php?action=ajouter" style="color:#1E6FD9;font-weight:600;">Créer le premier</a>
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>


        <!-- ── FORMULAIRE AJOUT / ÉDITION ── -->
        <?php elseif ($action === 'ajouter' || $action === 'editer') :
            $is_edit   = ($action === 'editer' && $evt);
            $form_titre       = $is_edit ? htmlspecialchars($evt['titre'],        ENT_QUOTES, 'UTF-8') : '';
            $form_description = $is_edit ? htmlspecialchars($evt['description'] ?? '', ENT_QUOTES, 'UTF-8') : '';
            $form_lieu        = $is_edit ? htmlspecialchars($evt['lieu'] ?? '',   ENT_QUOTES, 'UTF-8') : '';
            $form_date_debut  = $is_edit ? date('Y-m-d\TH:i', strtotime($evt['date_debut'])) : '';
            $form_date_fin    = ($is_edit && !empty($evt['date_fin'])) ? date('Y-m-d\TH:i', strtotime($evt['date_fin'])) : '';
            $form_lien        = $is_edit ? htmlspecialchars($evt['lien_externe'] ?? '', ENT_QUOTES, 'UTF-8') : '';
            $form_statut      = $is_edit ? $evt['statut'] : 'a_venir';
        ?>
        <div class="card-admin">
            <div class="card-admin-header">
                <div class="card-admin-title">
                    <i class="bi bi-<?= $is_edit ? 'pencil-square' : 'plus-circle-fill' ?>"></i>
                    <?= $is_edit ? 'Modifier l\'événement' : 'Nouvel événement' ?>
                </div>
                <a href="evenements.php" class="btn-cancel"><i class="bi bi-arrow-left me-1"></i>Retour</a>
            </div>
            <div class="form-section">
                <form method="POST">
                    <input type="hidden" name="post_action" value="<?= $is_edit ? 'modifier' : 'ajouter' ?>">
                    <?php if ($is_edit) : ?>
                        <input type="hidden" name="id" value="<?= (int)$evt['id'] ?>">
                    <?php endif; ?>

                    <div class="row g-3">

                        <div class="col-12">
                            <label for="titre">Titre de l'événement <span style="color:var(--rouge);">*</span></label>
                            <input type="text" id="titre" name="titre" class="form-control"
                                   placeholder="Ex: Festival Culturel Sérère de Bambey"
                                   value="<?= $form_titre ?>" required>
                        </div>

                        <div class="col-12">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control"
                                      rows="4" placeholder="Description détaillée de l'événement…"><?= $form_description ?></textarea>
                        </div>

                        <div class="col-md-6">
                            <label for="date_debut">Date et heure de début <span style="color:var(--rouge);">*</span></label>
                            <input type="datetime-local" id="date_debut" name="date_debut" class="form-control"
                                   value="<?= $form_date_debut ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="date_fin">Date et heure de fin</label>
                            <input type="datetime-local" id="date_fin" name="date_fin" class="form-control"
                                   value="<?= $form_date_fin ?>">
                            <span class="form-text">Laisser vide si la fin n'est pas connue</span>
                        </div>

                        <div class="col-md-6">
                            <label for="lieu">Lieu</label>
                            <input type="text" id="lieu" name="lieu" class="form-control"
                                   placeholder="Ex: Place de la Mairie, Bambey"
                                   value="<?= $form_lieu ?>">
                        </div>

                        <div class="col-md-6">
                            <label for="statut">Statut</label>
                            <select id="statut" name="statut" class="form-select">
                                <option value="a_venir"  <?= $form_statut === 'a_venir'  ? 'selected' : '' ?>>À venir</option>
                                <option value="en_cours" <?= $form_statut === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                                <option value="termine"  <?= $form_statut === 'termine'  ? 'selected' : '' ?>>Terminé</option>
                                <option value="annule"   <?= $form_statut === 'annule'   ? 'selected' : '' ?>>Annulé</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="lien_externe">Lien externe (billetterie, plus d'infos…)</label>
                            <input type="url" id="lien_externe" name="lien_externe" class="form-control"
                                   placeholder="https://..."
                                   value="<?= $form_lien ?>">
                        </div>

                        <div class="col-12 d-flex gap-3 mt-2">
                            <button type="submit" class="btn-save">
                                <i class="bi bi-<?= $is_edit ? 'floppy-fill' : 'plus-circle-fill' ?> me-2"></i>
                                <?= $is_edit ? 'Enregistrer les modifications' : 'Créer l\'événement' ?>
                            </button>
                            <a href="evenements.php" class="btn-cancel">Annuler</a>
                        </div>

                    </div>
                </form>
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
