<?php
// ============================================================
//  FICHIER  : admin/videos.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Gestion complète des vidéos (CRUD)
//
//  Actions disponibles via ?action=xxx :
//  - (vide)   → liste toutes les vidéos
//  - ajouter  → formulaire d'ajout
//  - editer   → formulaire de modification (?id=N)
//  - supprimer→ suppression (?id=N)
//  - publier  → change statut en 'publie' (?id=N)
//  - brouillon→ change statut en 'brouillon' (?id=N)
// ============================================================

require_once '../includes/auth.php';
require_once '../config/database.php';

$action  = $_GET['action'] ?? 'liste';
$id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';   // message succès/erreur
$erreurs = [];   // erreurs formulaire
$video   = null; // vidéo en cours d'édition

$admin_id    = (int)$_SESSION['admin_id'];
$admin_nom   = htmlspecialchars($_SESSION['admin_nom']   ?? 'Admin', ENT_QUOTES, 'UTF-8');
$admin_email = htmlspecialchars($_SESSION['admin_email'] ?? '',       ENT_QUOTES, 'UTF-8');

// Catégories disponibles (ENUM BDD)
$categories = ['culture', 'musique', 'evenement', 'actualite', 'autre'];

// ============================================================
//  ACTION : SUPPRIMER
// ============================================================
if ($action === 'supprimer' && $id > 0) {

    // Vérifie que la vidéo existe
    $stmt = $pdo->prepare("SELECT id, miniature FROM videos WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $v_del = $stmt->fetch();

    if ($v_del) {
        // Supprime l'image miniature si elle existe
        if (!empty($v_del['miniature'])) {
            $path_img = '../assets/images/' . $v_del['miniature'];
            if (file_exists($path_img)) {
                unlink($path_img);
            }
        }
        // Supprime en BDD
        $stmt = $pdo->prepare("DELETE FROM videos WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $message = 'success|La vidéo a été supprimée avec succès.';
    }
    $action = 'liste';
}

// ============================================================
//  ACTION : CHANGER STATUT (publier / brouillon)
// ============================================================
if (($action === 'publier' || $action === 'brouillon') && $id > 0) {
    $nouveau_statut = ($action === 'publier') ? 'publie' : 'brouillon';
    $stmt = $pdo->prepare("UPDATE videos SET statut = :statut WHERE id = :id");
    $stmt->execute([':statut' => $nouveau_statut, ':id' => $id]);
    $message = 'success|Statut mis à jour : ' . ($nouveau_statut === 'publie' ? 'Publié ✅' : 'Brouillon 📝');
    $action  = 'liste';
}

// ============================================================
//  ACTION : AJOUTER (POST)
// ============================================================
if ($action === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $titre      = trim($_POST['titre']      ?? '');
    $description= trim($_POST['description']?? '');
    $lien_yt    = trim($_POST['lien_youtube']?? '');
    $categorie  = $_POST['categorie']  ?? 'autre';
    $statut     = $_POST['statut']     ?? 'brouillon';

    // Validation
    if (empty($titre))     $erreurs['titre']    = 'Le titre est requis.';
    if (mb_strlen($titre) > 255) $erreurs['titre'] = 'Titre trop long (255 max).';
    if (!in_array($categorie, $categories, true)) $erreurs['categorie'] = 'Catégorie invalide.';
    if (!in_array($statut, ['publie','brouillon'], true)) $statut = 'brouillon';

    // Upload miniature optionnel
    $miniature = '';
    if (!empty($_FILES['miniature']['name'])) {
        $ext_ok  = ['jpg','jpeg','png','webp'];
        $ext     = strtolower(pathinfo($_FILES['miniature']['name'], PATHINFO_EXTENSION));
        $taille  = $_FILES['miniature']['size'];

        if (!in_array($ext, $ext_ok)) {
            $erreurs['miniature'] = 'Format invalide (jpg, png, webp acceptés).';
        } elseif ($taille > 2 * 1024 * 1024) {
            $erreurs['miniature'] = 'Image trop lourde (2 Mo max).';
        } else {
            $nom_fichier = 'thumb_' . time() . '_' . uniqid() . '.' . $ext;
            $dest        = '../assets/images/' . $nom_fichier;
            if (move_uploaded_file($_FILES['miniature']['tmp_name'], $dest)) {
                $miniature = $nom_fichier;
            } else {
                $erreurs['miniature'] = 'Erreur lors de l\'upload.';
            }
        }
    }

    if (empty($erreurs)) {
        $stmt = $pdo->prepare(
            "INSERT INTO videos (titre, description, lien_youtube, miniature, categorie, statut, admin_id)
             VALUES (:titre, :desc, :lien, :mini, :cat, :statut, :admin)"
        );
        $stmt->execute([
            ':titre'  => $titre,
            ':desc'   => $description,
            ':lien'   => $lien_yt,
            ':mini'   => $miniature,
            ':cat'    => $categorie,
            ':statut' => $statut,
            ':admin'  => $admin_id,
        ]);
        $message = 'success|Vidéo ajoutée avec succès !';
        $action  = 'liste';
    }
}

// ============================================================
//  ACTION : ÉDITER — chargement des données
// ============================================================
if ($action === 'editer' && $id > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare("SELECT * FROM videos WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $video = $stmt->fetch();
    if (!$video) { $action = 'liste'; }
}

// ============================================================
//  ACTION : ÉDITER (POST) — sauvegarde
// ============================================================
if ($action === 'editer' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $titre      = trim($_POST['titre']       ?? '');
    $description= trim($_POST['description'] ?? '');
    $lien_yt    = trim($_POST['lien_youtube']?? '');
    $categorie  = $_POST['categorie']  ?? 'autre';
    $statut     = $_POST['statut']     ?? 'brouillon';

    if (empty($titre))    $erreurs['titre']    = 'Le titre est requis.';
    if (!in_array($categorie, $categories, true)) $erreurs['categorie'] = 'Catégorie invalide.';
    if (!in_array($statut, ['publie','brouillon'], true)) $statut = 'brouillon';

    // Charge vidéo existante pour la miniature
    $stmt = $pdo->prepare("SELECT miniature FROM videos WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $video_actuel = $stmt->fetch();
    $miniature = $video_actuel['miniature'] ?? '';

    // Nouvelle miniature ?
    if (!empty($_FILES['miniature']['name'])) {
        $ext_ok = ['jpg','jpeg','png','webp'];
        $ext    = strtolower(pathinfo($_FILES['miniature']['name'], PATHINFO_EXTENSION));
        $taille = $_FILES['miniature']['size'];

        if (!in_array($ext, $ext_ok)) {
            $erreurs['miniature'] = 'Format invalide (jpg, png, webp).';
        } elseif ($taille > 2 * 1024 * 1024) {
            $erreurs['miniature'] = 'Image trop lourde (2 Mo max).';
        } else {
            $nom_fichier = 'thumb_' . time() . '_' . uniqid() . '.' . $ext;
            $dest        = '../assets/images/' . $nom_fichier;
            if (move_uploaded_file($_FILES['miniature']['tmp_name'], $dest)) {
                // Supprime l'ancienne
                if (!empty($miniature) && file_exists('../assets/images/' . $miniature)) {
                    unlink('../assets/images/' . $miniature);
                }
                $miniature = $nom_fichier;
            } else {
                $erreurs['miniature'] = 'Erreur upload.';
            }
        }
    }

    if (empty($erreurs)) {
        $stmt = $pdo->prepare(
            "UPDATE videos
             SET titre=:titre, description=:desc, lien_youtube=:lien,
                 miniature=:mini, categorie=:cat, statut=:statut
             WHERE id=:id"
        );
        $stmt->execute([
            ':titre'  => $titre,
            ':desc'   => $description,
            ':lien'   => $lien_yt,
            ':mini'   => $miniature,
            ':cat'    => $categorie,
            ':statut' => $statut,
            ':id'     => $id,
        ]);
        $message = 'success|Vidéo modifiée avec succès !';
        $action  = 'liste';
    } else {
        // Recharge les données pour pré-remplir le formulaire
        $video = [
            'id'          => $id,
            'titre'       => $titre,
            'description' => $description,
            'lien_youtube'=> $lien_yt,
            'miniature'   => $miniature,
            'categorie'   => $categorie,
            'statut'      => $statut,
        ];
    }
}

// ============================================================
//  MODE LISTE — pagination + filtre statut
// ============================================================
if ($action === 'liste') {

    $filtre_statut = $_GET['statut'] ?? '';
    if (!in_array($filtre_statut, ['publie','brouillon',''], true)) $filtre_statut = '';

    $par_page = 10;
    $page_num = max(1, (int)($_GET['page'] ?? 1));
    $offset   = ($page_num - 1) * $par_page;

    if (!empty($filtre_statut)) {
        $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM videos WHERE statut=:s");
        $stmt_count->execute([':s' => $filtre_statut]);
        $stmt = $pdo->prepare(
            "SELECT v.*, a.nom AS auteur FROM videos v
             LEFT JOIN admins a ON a.id=v.admin_id
             WHERE v.statut=:s ORDER BY v.cree_le DESC LIMIT :lim OFFSET :off"
        );
        $stmt->bindValue(':s',   $filtre_statut, PDO::PARAM_STR);
        $stmt->bindValue(':lim', $par_page,      PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset,        PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM videos");
        $stmt_count->execute();
        $stmt = $pdo->prepare(
            "SELECT v.*, a.nom AS auteur FROM videos v
             LEFT JOIN admins a ON a.id=v.admin_id
             ORDER BY v.cree_le DESC LIMIT :lim OFFSET :off"
        );
        $stmt->bindValue(':lim', $par_page, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset,   PDO::PARAM_INT);
        $stmt->execute();
    }

    $total_videos = (int)$stmt_count->fetchColumn();
    $videos_liste = $stmt->fetchAll();
    $total_pages  = (int)ceil($total_videos / $par_page);

    // Compteurs pour badges filtres
    $nb_publiees   = (int)$pdo->query("SELECT COUNT(*) FROM videos WHERE statut='publie'")->fetchColumn();
    $nb_brouillons = (int)$pdo->query("SELECT COUNT(*) FROM videos WHERE statut='brouillon'")->fetchColumn();
    $nb_total      = $nb_publiees + $nb_brouillons;
}

// Fonction ID YouTube
function extraire_yt_admin(string $url): string {
    preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m);
    return $m[1] ?? '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vidéos — Admin BSTV</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet">

    <style>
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

        body { font-family:'Source Sans 3',sans-serif; background:var(--gris-clair); color:var(--texte-titre); }

        /* ── Sidebar (identique dashboard) ── */
        .sidebar {
            position:fixed; top:0; left:0; width:var(--sidebar-w); height:100vh;
            background:var(--sidebar-bg); display:flex; flex-direction:column;
            z-index:1000; overflow-y:auto; transition:transform .3s ease;
            border-right:1px solid rgba(255,255,255,.05);
        }

        .sidebar-logo {
            padding:24px 22px; border-bottom:1px solid rgba(255,255,255,.06);
            display:flex; align-items:center; gap:12px; text-decoration:none;
        }

        .sidebar-logo-icon {
            width:44px; height:44px; border-radius:10px; background:var(--bleu);
            display:flex; align-items:center; justify-content:center;
            font-size:1.3rem; color:var(--blanc); flex-shrink:0;
            border:2px solid rgba(255,255,255,.15);
        }

        .sidebar-logo-text { display:flex; flex-direction:column; line-height:1.15; }
        .sidebar-logo-text strong { font-family:'Oswald',sans-serif; font-size:1rem; font-weight:700; color:var(--blanc); }
        .sidebar-logo-text strong span { color:var(--rouge); }
        .sidebar-logo-text small { font-size:.6rem; color:#3A4A68; text-transform:uppercase; letter-spacing:2px; }

        .admin-badge {
            margin:16px 22px; padding:14px 16px;
            background:rgba(30,111,217,.1); border:1px solid rgba(30,111,217,.2);
            border-radius:10px; display:flex; align-items:center; gap:11px;
        }

        .admin-avatar {
            width:38px; height:38px; border-radius:50%;
            background:linear-gradient(135deg,var(--bleu),var(--bleu-clair));
            display:flex; align-items:center; justify-content:center;
            color:var(--blanc); font-size:1rem; flex-shrink:0;
        }

        .admin-info strong { display:block; font-size:.85rem; font-weight:600; color:var(--blanc); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .admin-info small  { font-size:.72rem; color:#4A6A88; }

        .sidebar-nav { padding:10px 0; flex:1; }

        .nav-section-label {
            font-size:.62rem; font-weight:700; text-transform:uppercase;
            letter-spacing:2px; color:#2A3A58; padding:18px 22px 6px;
        }

        .sidebar-link {
            display:flex; align-items:center; gap:12px; padding:11px 22px;
            text-decoration:none; color:#5A6A88; font-size:.9rem; font-weight:500;
            transition:all .2s; position:relative;
        }

        .sidebar-link .bi { font-size:1.05rem; flex-shrink:0; }

        .sidebar-link:hover  { color:var(--blanc); background:rgba(30,111,217,.12); }
        .sidebar-link.active { color:var(--blanc); background:rgba(30,111,217,.18); }

        .sidebar-link.active::before {
            content:''; position:absolute; left:0; top:6px; bottom:6px;
            width:3px; background:var(--rouge); border-radius:0 3px 3px 0;
        }

        .nav-badge {
            margin-left:auto; background:var(--rouge); color:var(--blanc);
            font-size:.62rem; font-weight:700; padding:2px 7px;
            border-radius:50px; min-width:20px; text-align:center;
        }

        .sidebar-logout { margin:0 14px 20px; }
        .sidebar-logout a {
            display:flex; align-items:center; gap:8px; padding:10px 16px;
            background:rgba(212,43,43,.1); border:1px solid rgba(212,43,43,.2);
            border-radius:8px; color:#FF8A80; text-decoration:none;
            font-size:.86rem; font-weight:600; transition:all .2s;
        }
        .sidebar-logout a:hover { background:rgba(212,43,43,.2); color:var(--blanc); }

        /* ── Layout principal ── */
        .main-content { margin-left:var(--sidebar-w); min-height:100vh; display:flex; flex-direction:column; }

        .admin-topbar {
            background:var(--blanc); border-bottom:1px solid var(--bordure);
            padding:14px 28px; display:flex; align-items:center;
            justify-content:space-between; gap:16px;
            position:sticky; top:0; z-index:100;
            box-shadow:0 2px 10px rgba(0,0,0,.05);
        }

        .topbar-title { font-family:'Oswald',sans-serif; font-size:1.2rem; font-weight:600; color:var(--texte-titre); display:flex; align-items:center; gap:10px; }
        .topbar-title .bi { color:var(--bleu); }

        .btn-menu-toggle { background:none; border:none; font-size:1.4rem; color:var(--texte-sec); cursor:pointer; display:none; }

        .page-content { padding:28px; flex:1; }

        /* ── Filtres ── */
        .filter-tabs { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px; }

        .filter-tab {
            font-family:'Oswald',sans-serif; font-size:.8rem; font-weight:600;
            letter-spacing:.8px; text-transform:uppercase; padding:7px 18px;
            border-radius:50px; border:2px solid var(--bordure); color:var(--texte-sec);
            background:var(--blanc); text-decoration:none; transition:all .2s;
            display:inline-flex; align-items:center; gap:6px;
        }

        .filter-tab:hover, .filter-tab.active { background:var(--bleu); border-color:var(--bleu); color:var(--blanc); }

        /* ── Table vidéos ── */
        .table-card {
            background:var(--blanc); border-radius:14px;
            border:1px solid var(--bordure); overflow:hidden;
        }

        .table-card-header {
            padding:18px 22px; border-bottom:1px solid var(--bordure);
            display:flex; align-items:center; justify-content:space-between; gap:12px;
        }

        .table-title { font-family:'Oswald',sans-serif; font-size:1rem; font-weight:600; color:var(--texte-titre); display:flex; align-items:center; gap:8px; }
        .table-title .bi { color:var(--bleu); }

        .btn-ajouter {
            display:inline-flex; align-items:center; gap:7px;
            padding:9px 20px; background:var(--bleu); color:var(--blanc);
            border-radius:50px; font-family:'Oswald',sans-serif; font-size:.84rem;
            font-weight:700; letter-spacing:.5px; text-decoration:none;
            transition:all .22s; box-shadow:0 4px 14px rgba(30,111,217,.35);
            border:none; cursor:pointer;
        }

        .btn-ajouter:hover { background:var(--bleu-fonce); color:var(--blanc); transform:translateY(-2px); }

        /* Lignes table */
        .video-row {
            display:flex; align-items:center; gap:14px;
            padding:14px 22px; border-bottom:1px solid var(--bordure);
            transition:background .15s;
        }

        .video-row:last-child { border-bottom:none; }
        .video-row:hover      { background:#FAFBFF; }

        /* Miniature */
        .video-thumb-mini {
            width:80px; height:45px; border-radius:6px; object-fit:cover;
            background:linear-gradient(135deg,var(--bleu-fonce),var(--bleu));
            flex-shrink:0; display:flex; align-items:center; justify-content:center;
            color:rgba(255,255,255,.4); font-size:1.2rem; overflow:hidden;
        }

        .video-thumb-mini img { width:100%; height:100%; object-fit:cover; border-radius:6px; }

        .video-info { flex:1; min-width:0; }

        .video-titre-admin {
            font-size:.9rem; font-weight:600; color:var(--texte-titre);
            white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
            margin-bottom:3px;
        }

        .video-meta-admin {
            font-size:.74rem; color:var(--texte-muted);
            display:flex; align-items:center; gap:8px; flex-wrap:wrap;
        }

        .video-meta-admin .bi { font-size:.74rem; }

        /* Badges statut */
        .badge-statut { font-size:.62rem; font-weight:700; letter-spacing:1px; text-transform:uppercase; padding:3px 10px; border-radius:50px; white-space:nowrap; }
        .badge-publie    { background:rgba(22,163,74,.1);  color:#16A34A; }
        .badge-brouillon { background:rgba(217,119,6,.1);  color:#D97706; }

        /* Boutons actions */
        .action-btns { display:flex; gap:6px; flex-shrink:0; }

        .btn-action {
            width:32px; height:32px; border-radius:7px; border:1px solid var(--bordure);
            background:var(--blanc); display:flex; align-items:center; justify-content:center;
            font-size:.9rem; text-decoration:none; transition:all .2s; cursor:pointer;
            color:var(--texte-sec);
        }

        .btn-action:hover        { color:var(--bleu); border-color:var(--bleu); background:var(--bleu-pale); }
        .btn-action.danger:hover { color:var(--rouge); border-color:var(--rouge); background:rgba(212,43,43,.08); }
        .btn-action.success:hover{ color:var(--vert); border-color:var(--vert); background:rgba(22,163,74,.08); }

        /* ── Formulaire ajout/édition ── */
        .form-card {
            background:var(--blanc); border-radius:14px;
            border:1px solid var(--bordure); overflow:hidden;
        }

        .form-card-header {
            padding:20px 28px; border-bottom:1px solid var(--bordure);
            display:flex; align-items:center; gap:12px;
            background:linear-gradient(135deg,var(--bleu-fonce),var(--bleu));
        }

        .form-card-title { font-family:'Oswald',sans-serif; font-size:1.2rem; font-weight:700; color:var(--blanc); display:flex; align-items:center; gap:10px; }

        .form-body { padding:32px; }

        .field-group { margin-bottom:22px; }

        .field-label {
            font-family:'Oswald',sans-serif; font-size:.8rem; font-weight:600;
            text-transform:uppercase; letter-spacing:1px; color:var(--texte-titre);
            margin-bottom:7px; display:flex; align-items:center; gap:6px;
        }

        .field-label .bi { color:var(--bleu); }
        .field-label .req { color:var(--rouge); margin-left:2px; }

        .field-input {
            width:100%; border:2px solid var(--bordure); border-radius:9px;
            padding:11px 14px; font-size:.95rem; font-family:'Source Sans 3',sans-serif;
            color:var(--texte-titre); background:#FAFBFF;
            transition:border-color .2s, box-shadow .2s; outline:none;
        }

        .field-input:focus { border-color:var(--bleu); background:var(--blanc); box-shadow:0 0 0 4px rgba(30,111,217,.1); }
        .field-input.error { border-color:var(--rouge); }

        textarea.field-input { resize:vertical; min-height:120px; }
        select.field-input   { cursor:pointer; appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='%231E6FD9' d='M7.247 11.14L2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 12px center; background-size:14px; padding-right:36px; }

        .field-error { font-size:.78rem; color:var(--rouge); margin-top:5px; display:flex; align-items:center; gap:4px; }

        /* Aperçu miniature */
        .thumb-preview {
            width:160px; height:90px; border-radius:8px; overflow:hidden;
            border:2px dashed var(--bordure); display:flex; align-items:center;
            justify-content:center; background:#FAFBFF; margin-top:10px;
            position:relative;
        }

        .thumb-preview img { width:100%; height:100%; object-fit:cover; }
        .thumb-preview-placeholder { font-size:2rem; color:var(--texte-muted); }

        /* Alertes */
        .alert-admin {
            padding:14px 18px; border-radius:9px; font-size:.9rem;
            display:flex; align-items:center; gap:10px;
            margin-bottom:22px; border:none;
        }

        .alert-admin.success { background:rgba(22,163,74,.08); color:#16A34A; border-left:4px solid #16A34A; }
        .alert-admin.error   { background:rgba(212,43,43,.08);  color:var(--rouge); border-left:4px solid var(--rouge); }

        /* Pagination */
        .pag-link {
            display:inline-flex; align-items:center; justify-content:center;
            width:34px; height:34px; border-radius:7px; font-family:'Oswald',sans-serif;
            font-weight:600; font-size:.88rem; text-decoration:none; color:var(--bleu);
            border:1.5px solid var(--bordure); transition:all .2s; margin:0 2px;
        }

        .pag-link:hover, .pag-link.active { background:var(--bleu); color:var(--blanc); border-color:var(--bleu); }
        .pag-link.disabled { color:var(--texte-muted); pointer-events:none; }

        /* Lien vignette YouTube */
        .yt-id-preview {
            display:flex; align-items:center; gap:8px; margin-top:8px;
            font-size:.8rem; color:var(--texte-muted);
        }

        .yt-thumb-preview {
            width:80px; height:45px; border-radius:5px; object-fit:cover;
            border:1px solid var(--bordure);
        }

        /* Responsive */
        @media(max-width:991.98px){
            .sidebar { transform:translateX(-100%); }
            .sidebar.open { transform:translateX(0); }
            .main-content { margin-left:0; }
            .btn-menu-toggle { display:block; }
            .page-content { padding:16px; }
            .video-thumb-mini { display:none; }
        }

        .sidebar-overlay {
            display:none; position:fixed; inset:0;
            background:rgba(0,0,0,.5); z-index:999;
        }

        .sidebar-overlay.active { display:block; }
    </style>
</head>
<body>


<!-- ============================================================
     SIDEBAR
     ============================================================ -->
<aside class="sidebar" id="sidebar">

    <a class="sidebar-logo" href="../public/index.php" target="_blank">
        <div class="sidebar-logo-icon"><i class="bi bi-tv-fill"></i></div>
        <div class="sidebar-logo-text">
            <strong>BSTV <span>Admin</span></strong>
            <small>Espace administration</small>
        </div>
    </a>

    <div class="admin-badge">
        <div class="admin-avatar"><i class="bi bi-person-fill"></i></div>
        <div class="admin-info">
            <strong><?= $admin_nom ?></strong>
            <small><?= $admin_email ?></small>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Tableau de bord</div>
        <a href="dashboard.php" class="sidebar-link">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <div class="nav-section-label">Contenus</div>
        <a href="videos.php" class="sidebar-link active">
            <i class="bi bi-play-circle-fill"></i> Vidéos
        </a>
        <a href="actualites.php" class="sidebar-link">
            <i class="bi bi-newspaper"></i> Actualités
        </a>
        <a href="evenements.php" class="sidebar-link">
            <i class="bi bi-calendar-event-fill"></i> Événements
        </a>

        <div class="nav-section-label">Communication</div>
        <a href="messages.php" class="sidebar-link">
            <i class="bi bi-envelope-fill"></i> Messages
        </a>

        <div class="nav-section-label">Site public</div>
        <a href="../public/index.php" target="_blank" class="sidebar-link">
            <i class="bi bi-box-arrow-up-right"></i> Voir le site
        </a>
    </nav>

    <div class="sidebar-logout">
        <a href="logout.php" onclick="return confirm('Se déconnecter ?')">
            <i class="bi bi-box-arrow-left"></i> Se déconnecter
        </a>
    </div>
</aside>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>


<!-- ============================================================
     CONTENU PRINCIPAL
     ============================================================ -->
<div class="main-content">

    <header class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn-menu-toggle" onclick="toggleSidebar()">
                <i class="bi bi-list"></i>
            </button>
            <div class="topbar-title">
                <i class="bi bi-play-circle-fill"></i>
                Gestion des Vidéos
            </div>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <?php if ($action !== 'ajouter' && $action !== 'editer') : ?>
                <a href="videos.php?action=ajouter" class="btn-ajouter">
                    <i class="bi bi-plus-circle-fill"></i> Ajouter
                </a>
            <?php else : ?>
                <a href="videos.php" class="btn-ajouter" style="background:var(--texte-sec);">
                    <i class="bi bi-arrow-left"></i> Retour
                </a>
            <?php endif; ?>
        </div>
    </header>


    <div class="page-content">

        <!-- Message succès / erreur -->
        <?php if (!empty($message)) :
            [$type, $texte] = explode('|', $message, 2);
        ?>
            <div class="alert-admin <?= $type ?>">
                <i class="bi bi-<?= $type === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
                <?= htmlspecialchars($texte, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>


        <!-- ============================================================
             MODE LISTE
             ============================================================ -->
        <?php if ($action === 'liste') : ?>

            <!-- Filtres -->
            <div class="filter-tabs">
                <a href="videos.php"
                   class="filter-tab <?= empty($filtre_statut) ? 'active' : '' ?>">
                    <i class="bi bi-grid-3x3-gap-fill"></i>
                    Toutes (<?= $nb_total ?>)
                </a>
                <a href="videos.php?statut=publie"
                   class="filter-tab <?= $filtre_statut === 'publie' ? 'active' : '' ?>">
                    <i class="bi bi-check-circle-fill"></i>
                    Publiées (<?= $nb_publiees ?>)
                </a>
                <a href="videos.php?statut=brouillon"
                   class="filter-tab <?= $filtre_statut === 'brouillon' ? 'active' : '' ?>">
                    <i class="bi bi-pencil-fill"></i>
                    Brouillons (<?= $nb_brouillons ?>)
                </a>
            </div>

            <div class="table-card">
                <div class="table-card-header">
                    <div class="table-title">
                        <i class="bi bi-play-circle-fill"></i>
                        <?= $total_videos ?> vidéo<?= $total_videos > 1 ? 's' : '' ?>
                        <?php if (!empty($filtre_statut)) : ?>
                            — <?= $filtre_statut === 'publie' ? 'Publiées' : 'Brouillons' ?>
                        <?php endif; ?>
                    </div>
                    <a href="videos.php?action=ajouter" class="btn-ajouter">
                        <i class="bi bi-plus-circle-fill"></i> Nouvelle vidéo
                    </a>
                </div>

                <?php if (!empty($videos_liste)) : ?>
                    <?php foreach ($videos_liste as $v) :
                        $yt_id  = !empty($v['lien_youtube']) ? extraire_yt_admin($v['lien_youtube']) : '';
                        $thumb  = $yt_id ? "https://img.youtube.com/vi/{$yt_id}/mqdefault.jpg"
                                         : (!empty($v['miniature']) ? '../assets/images/' . htmlspecialchars($v['miniature'], ENT_QUOTES, 'UTF-8') : '');
                    ?>
                    <div class="video-row">

                        <!-- Miniature -->
                        <div class="video-thumb-mini">
                            <?php if ($thumb) : ?>
                                <img src="<?= $thumb ?>" alt="<?= htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                            <?php else : ?>
                                <i class="bi bi-play-circle-fill"></i>
                            <?php endif; ?>
                        </div>

                        <!-- Infos -->
                        <div class="video-info">
                            <div class="video-titre-admin">
                                <?= htmlspecialchars($v['titre'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <div class="video-meta-admin">
                                <span><i class="bi bi-tag-fill"></i> <?= ucfirst($v['categorie']) ?></span>
                                <span>•</span>
                                <span><i class="bi bi-eye-fill"></i> <?= number_format((int)$v['vues']) ?> vues</span>
                                <span>•</span>
                                <span><i class="bi bi-person-fill"></i> <?= htmlspecialchars($v['auteur'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></span>
                                <span>•</span>
                                <span><i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($v['cree_le'])) ?></span>
                            </div>
                        </div>

                        <!-- Statut -->
                        <span class="badge-statut badge-<?= $v['statut'] === 'publie' ? 'publie' : 'brouillon' ?>">
                            <?= $v['statut'] === 'publie' ? 'Publié' : 'Brouillon' ?>
                        </span>

                        <!-- Actions -->
                        <div class="action-btns">

                            <!-- Voir sur YouTube -->
                            <?php if (!empty($v['lien_youtube'])) : ?>
                                <a href="<?= htmlspecialchars($v['lien_youtube'], ENT_QUOTES, 'UTF-8') ?>"
                                   target="_blank" rel="noopener" class="btn-action" title="Voir sur YouTube">
                                    <i class="bi bi-youtube"></i>
                                </a>
                            <?php endif; ?>

                            <!-- Publier / Dépublier -->
                            <?php if ($v['statut'] === 'brouillon') : ?>
                                <a href="videos.php?action=publier&id=<?= (int)$v['id'] ?>"
                                   class="btn-action success" title="Publier"
                                   onclick="return confirm('Publier cette vidéo ?')">
                                    <i class="bi bi-check-circle-fill"></i>
                                </a>
                            <?php else : ?>
                                <a href="videos.php?action=brouillon&id=<?= (int)$v['id'] ?>"
                                   class="btn-action" title="Passer en brouillon"
                                   onclick="return confirm('Passer en brouillon ?')">
                                    <i class="bi bi-arrow-down-circle-fill"></i>
                                </a>
                            <?php endif; ?>

                            <!-- Modifier -->
                            <a href="videos.php?action=editer&id=<?= (int)$v['id'] ?>"
                               class="btn-action" title="Modifier">
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <!-- Supprimer -->
                            <a href="videos.php?action=supprimer&id=<?= (int)$v['id'] ?>"
                               class="btn-action danger" title="Supprimer"
                               onclick="return confirm('Supprimer définitivement cette vidéo ?')">
                                <i class="bi bi-trash3-fill"></i>
                            </a>
                        </div>

                    </div>
                    <?php endforeach; ?>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1) : ?>
                        <div style="padding:16px 22px; display:flex; justify-content:center; gap:4px; border-top:1px solid var(--bordure);">
                            <?php
                            $params_base = [];
                            if (!empty($filtre_statut)) $params_base['statut'] = $filtre_statut;

                            // Précédent
                            $prev_params = array_merge($params_base, ['page' => $page_num - 1]);
                            echo '<a href="videos.php?' . http_build_query($prev_params) . '" class="pag-link ' . ($page_num <= 1 ? 'disabled' : '') . '"><i class="bi bi-chevron-left"></i></a>';

                            for ($i = max(1, $page_num - 2); $i <= min($total_pages, $page_num + 2); $i++) {
                                $p_params = array_merge($params_base, ['page' => $i]);
                                echo '<a href="videos.php?' . http_build_query($p_params) . '" class="pag-link ' . ($i === $page_num ? 'active' : '') . '">' . $i . '</a>';
                            }

                            // Suivant
                            $next_params = array_merge($params_base, ['page' => $page_num + 1]);
                            echo '<a href="videos.php?' . http_build_query($next_params) . '" class="pag-link ' . ($page_num >= $total_pages ? 'disabled' : '') . '"><i class="bi bi-chevron-right"></i></a>';
                            ?>
                        </div>
                    <?php endif; ?>

                <?php else : ?>
                    <div style="padding:60px;text-align:center;color:var(--texte-muted);">
                        <i class="bi bi-camera-video-off" style="font-size:3rem;opacity:.28;display:block;margin-bottom:14px;"></i>
                        <p style="font-size:.92rem;margin-bottom:16px;">Aucune vidéo trouvée.</p>
                        <a href="videos.php?action=ajouter" class="btn-ajouter" style="width:auto;display:inline-flex;">
                            <i class="bi bi-plus-circle-fill"></i> Ajouter la première vidéo
                        </a>
                    </div>
                <?php endif; ?>

            </div>
            <!-- FIN TABLE CARD -->


        <!-- ============================================================
             MODE AJOUTER / EDITER
             ============================================================ -->
        <?php elseif ($action === 'ajouter' || $action === 'editer') : ?>

            <!-- Fil d'ariane -->
            <nav style="font-size:.82rem;margin-bottom:20px;">
                <a href="videos.php" style="color:var(--bleu);text-decoration:none;">
                    <i class="bi bi-play-circle-fill me-1"></i>Vidéos
                </a>
                <span style="color:var(--texte-muted);margin:0 8px;">/</span>
                <span style="color:var(--texte-sec);">
                    <?= $action === 'ajouter' ? 'Ajouter une vidéo' : 'Modifier la vidéo' ?>
                </span>
            </nav>

            <div class="form-card">

                <!-- Header formulaire -->
                <div class="form-card-header">
                    <div class="form-card-title">
                        <i class="bi bi-<?= $action === 'ajouter' ? 'plus-circle-fill' : 'pencil-square' ?>"></i>
                        <?= $action === 'ajouter' ? 'Ajouter une nouvelle vidéo' : 'Modifier la vidéo' ?>
                    </div>
                </div>

                <div class="form-body">

                    <!-- Erreurs globales -->
                    <?php if (!empty($erreurs)) : ?>
                        <div class="alert-admin error">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            Veuillez corriger les erreurs ci-dessous avant de continuer.
                        </div>
                    <?php endif; ?>

                    <form method="POST"
                          action="videos.php?action=<?= $action ?><?= $action === 'editer' ? '&id=' . (int)$id : '' ?>"
                          enctype="multipart/form-data"
                          novalidate>

                        <div class="row g-4">

                            <!-- Colonne gauche -->
                            <div class="col-lg-8">

                                <!-- Titre -->
                                <div class="field-group">
                                    <label class="field-label" for="titre">
                                        <i class="bi bi-fonts"></i>
                                        Titre de la vidéo <span class="req">*</span>
                                    </label>
                                    <input
                                        type="text" id="titre" name="titre"
                                        class="field-input <?= isset($erreurs['titre']) ? 'error' : '' ?>"
                                        placeholder="Ex : Cérémonie Initiatique Sérère — Bambey 2024"
                                        value="<?= htmlspecialchars($video['titre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        maxlength="255"
                                    >
                                    <?php if (isset($erreurs['titre'])) : ?>
                                        <div class="field-error">
                                            <i class="bi bi-exclamation-circle-fill"></i>
                                            <?= htmlspecialchars($erreurs['titre'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Lien YouTube -->
                                <div class="field-group">
                                    <label class="field-label" for="lien_youtube">
                                        <i class="bi bi-youtube"></i>
                                        Lien YouTube
                                    </label>
                                    <input
                                        type="url" id="lien_youtube" name="lien_youtube"
                                        class="field-input"
                                        placeholder="https://www.youtube.com/watch?v=XXXXXXXXXXX"
                                        value="<?= htmlspecialchars($video['lien_youtube'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                    <!-- Aperçu miniature YouTube dynamique -->
                                    <div id="ytPreview" class="yt-id-preview" style="display:none;">
                                        <img id="ytThumb" class="yt-thumb-preview" src="" alt="Aperçu">
                                        <span id="ytId" style="font-size:.78rem;color:var(--texte-muted);"></span>
                                    </div>
                                    <?php
                                    // Si édition et lien YouTube existant → montre l'aperçu
                                    if (!empty($video['lien_youtube'])) :
                                        $yt_preview = extraire_yt_admin($video['lien_youtube']);
                                    ?>
                                        <?php if ($yt_preview) : ?>
                                            <div class="yt-id-preview">
                                                <img class="yt-thumb-preview"
                                                     src="https://img.youtube.com/vi/<?= $yt_preview ?>/mqdefault.jpg"
                                                     alt="Miniature YouTube">
                                                <span style="font-size:.78rem;color:var(--texte-muted);">
                                                    ID YouTube : <?= $yt_preview ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>

                                <!-- Description -->
                                <div class="field-group">
                                    <label class="field-label" for="description">
                                        <i class="bi bi-text-paragraph"></i>
                                        Description
                                    </label>
                                    <textarea
                                        id="description" name="description"
                                        class="field-input"
                                        placeholder="Décrivez le contenu de la vidéo…"
                                        rows="5"
                                    ><?= htmlspecialchars($video['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                            </div>

                            <!-- Colonne droite -->
                            <div class="col-lg-4">

                                <!-- Catégorie -->
                                <div class="field-group">
                                    <label class="field-label" for="categorie">
                                        <i class="bi bi-tag-fill"></i>
                                        Catégorie <span class="req">*</span>
                                    </label>
                                    <select id="categorie" name="categorie"
                                            class="field-input <?= isset($erreurs['categorie']) ? 'error' : '' ?>">
                                        <?php foreach ($categories as $cat) :
                                            $sel = (($video['categorie'] ?? 'autre') === $cat) ? 'selected' : '';
                                        ?>
                                            <option value="<?= $cat ?>" <?= $sel ?>>
                                                <?= ucfirst($cat) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Statut -->
                                <div class="field-group">
                                    <label class="field-label" for="statut">
                                        <i class="bi bi-toggle-on"></i>
                                        Statut de publication
                                    </label>
                                    <select id="statut" name="statut" class="field-input">
                                        <option value="brouillon" <?= (($video['statut'] ?? 'brouillon') === 'brouillon') ? 'selected' : '' ?>>
                                            📝 Brouillon (non visible)
                                        </option>
                                        <option value="publie" <?= (($video['statut'] ?? '') === 'publie') ? 'selected' : '' ?>>
                                            ✅ Publié (visible sur le site)
                                        </option>
                                    </select>
                                </div>

                                <!-- Miniature upload -->
                                <div class="field-group">
                                    <label class="field-label" for="miniature">
                                        <i class="bi bi-image-fill"></i>
                                        Miniature personnalisée
                                    </label>
                                    <input
                                        type="file" id="miniature" name="miniature"
                                        class="field-input <?= isset($erreurs['miniature']) ? 'error' : '' ?>"
                                        accept="image/jpeg,image/png,image/webp"
                                        style="padding:8px;"
                                    >
                                    <p style="font-size:.74rem;color:var(--texte-muted);margin-top:5px;">
                                        <i class="bi bi-info-circle me-1"></i>
                                        JPG, PNG, WebP — 2 Mo max
                                        (optionnel si lien YouTube)
                                    </p>
                                    <?php if (isset($erreurs['miniature'])) : ?>
                                        <div class="field-error">
                                            <i class="bi bi-exclamation-circle-fill"></i>
                                            <?= htmlspecialchars($erreurs['miniature'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Aperçu miniature existante -->
                                    <?php if (!empty($video['miniature'])) : ?>
                                        <div style="margin-top:10px;">
                                            <p style="font-size:.74rem;color:var(--texte-muted);margin-bottom:6px;">
                                                Miniature actuelle :
                                            </p>
                                            <div class="thumb-preview">
                                                <img src="../assets/images/<?= htmlspecialchars($video['miniature'], ENT_QUOTES, 'UTF-8') ?>" alt="Miniature">
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Boutons submit -->
                                <div style="display:flex;flex-direction:column;gap:10px;margin-top:10px;">
                                    <button type="submit" class="btn-ajouter" style="width:100%;justify-content:center;border-radius:9px;padding:13px;">
                                        <i class="bi bi-<?= $action === 'ajouter' ? 'plus-circle-fill' : 'check-circle-fill' ?>"></i>
                                        <?= $action === 'ajouter' ? 'Ajouter la vidéo' : 'Enregistrer les modifications' ?>
                                    </button>
                                    <a href="videos.php" style="display:flex;align-items:center;justify-content:center;gap:7px;
                                       padding:12px;border-radius:9px;background:var(--gris-clair);color:var(--texte-sec);
                                       text-decoration:none;font-size:.88rem;font-weight:600;transition:background .2s;border:1px solid var(--bordure);"
                                       onmouseover="this.style.background='var(--bordure)'"
                                       onmouseout="this.style.background='var(--gris-clair)'">
                                        <i class="bi bi-x-circle-fill"></i> Annuler
                                    </a>
                                </div>

                            </div>
                        </div>

                    </form>
                </div>
            </div>

        <?php endif; ?>

    </div><!-- FIN page-content -->
</div><!-- FIN main-content -->


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Toggle sidebar mobile
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('active');
}

// Aperçu miniature YouTube en temps réel
const ytInput = document.getElementById('lien_youtube');
const ytPreview = document.getElementById('ytPreview');
const ytThumb   = document.getElementById('ytThumb');
const ytIdSpan  = document.getElementById('ytId');

if (ytInput) {
    ytInput.addEventListener('input', function () {
        const url = this.value.trim();
        const match = url.match(/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
        if (match) {
            const ytId = match[1];
            ytThumb.src = `https://img.youtube.com/vi/${ytId}/mqdefault.jpg`;
            ytIdSpan.textContent = 'ID YouTube : ' + ytId;
            ytPreview.style.display = 'flex';
        } else {
            ytPreview.style.display = 'none';
        }
    });
}
</script>

</body>
</html>