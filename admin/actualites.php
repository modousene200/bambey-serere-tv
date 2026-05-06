<?php
// ============================================================
//  FICHIER  : admin/actualites.php
//  PROJET   : Bambey Sérère TV
//  RÔLE     : Gestion complète des actualités (CRUD)
//
//  Actions via ?action=xxx :
//  - (vide)    → liste toutes les actualités
//  - ajouter   → formulaire d'ajout
//  - editer    → formulaire modification (?id=N)
//  - supprimer → suppression (?id=N)
//  - publier   → change statut en 'publie' (?id=N)
//  - brouillon → change statut en 'brouillon' (?id=N)
// ============================================================

require_once '../includes/auth.php';
require_once '../config/database.php';

$action      = $_GET['action'] ?? 'liste';
$id          = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message     = '';
$erreurs     = [];
$actu        = null;

$admin_id    = (int)$_SESSION['admin_id'];
$admin_nom   = htmlspecialchars($_SESSION['admin_nom']   ?? 'Admin', ENT_QUOTES, 'UTF-8');
$admin_email = htmlspecialchars($_SESSION['admin_email'] ?? '',       ENT_QUOTES, 'UTF-8');

$categories = ['culture', 'politique', 'sport', 'societe', 'autre'];

// ============================================================
//  ACTION : SUPPRIMER
// ============================================================
if ($action === 'supprimer' && $id > 0) {
    $stmt = $pdo->prepare("SELECT id, image FROM actualites WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $a_del = $stmt->fetch();

    if ($a_del) {
        if (!empty($a_del['image'])) {
            $path = '../assets/images/' . $a_del['image'];
            if (file_exists($path)) unlink($path);
        }
        $stmt = $pdo->prepare("DELETE FROM actualites WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $message = 'success|Article supprimé avec succès.';
    }
    $action = 'liste';
}

// ============================================================
//  ACTION : CHANGER STATUT
// ============================================================
if (($action === 'publier' || $action === 'brouillon') && $id > 0) {
    $nouveau = ($action === 'publier') ? 'publie' : 'brouillon';
    $stmt = $pdo->prepare("UPDATE actualites SET statut = :s WHERE id = :id");
    $stmt->execute([':s' => $nouveau, ':id' => $id]);
    $message = 'success|Statut mis à jour : ' . ($nouveau === 'publie' ? 'Publié ✅' : 'Brouillon 📝');
    $action  = 'liste';
}

// ============================================================
//  FONCTION : upload image article
// ============================================================
function upload_image_actu(array $file, string $ancienne = ''): array {
    $ext_ok = ['jpg','jpeg','png','webp'];
    $ext    = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $taille = $file['size'];

    if (!in_array($ext, $ext_ok)) {
        return ['erreur' => 'Format invalide (jpg, png, webp).'];
    }
    if ($taille > 3 * 1024 * 1024) {
        return ['erreur' => 'Image trop lourde (3 Mo max).'];
    }

    $nom  = 'actu_' . time() . '_' . uniqid() . '.' . $ext;
    $dest = '../assets/images/' . $nom;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['erreur' => 'Erreur lors de l\'upload.'];
    }

    // Supprime l'ancienne image
    if (!empty($ancienne) && file_exists('../assets/images/' . $ancienne)) {
        unlink('../assets/images/' . $ancienne);
    }

    return ['nom' => $nom];
}

// ============================================================
//  ACTION : AJOUTER (POST)
// ============================================================
if ($action === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $titre    = trim($_POST['titre']    ?? '');
    $resume   = trim($_POST['resume']   ?? '');
    $contenu  = $_POST['contenu']       ?? '';
    $categorie= $_POST['categorie']     ?? 'autre';
    $statut   = $_POST['statut']        ?? 'brouillon';
    $image    = '';

    if (empty($titre))   $erreurs['titre']   = 'Le titre est requis.';
    if (empty($contenu)) $erreurs['contenu'] = 'Le contenu est requis.';
    if (!in_array($categorie, $categories, true)) $erreurs['categorie'] = 'Catégorie invalide.';
    if (!in_array($statut, ['publie','brouillon'], true)) $statut = 'brouillon';

    if (!empty($_FILES['image']['name'])) {
        $res = upload_image_actu($_FILES['image']);
        if (isset($res['erreur'])) {
            $erreurs['image'] = $res['erreur'];
        } else {
            $image = $res['nom'];
        }
    }

    if (empty($erreurs)) {
        $stmt = $pdo->prepare(
            "INSERT INTO actualites (titre, resume, contenu, image, categorie, statut, admin_id)
             VALUES (:titre, :resume, :contenu, :image, :cat, :statut, :admin)"
        );
        $stmt->execute([
            ':titre'  => $titre,
            ':resume' => $resume,
            ':contenu'=> $contenu,
            ':image'  => $image,
            ':cat'    => $categorie,
            ':statut' => $statut,
            ':admin'  => $admin_id,
        ]);
        $message = 'success|Article ajouté avec succès !';
        $action  = 'liste';
    }
}

// ============================================================
//  ACTION : ÉDITER — chargement
// ============================================================
if ($action === 'editer' && $id > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare("SELECT * FROM actualites WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $actu = $stmt->fetch();
    if (!$actu) { $action = 'liste'; }
}

// ============================================================
//  ACTION : ÉDITER (POST) — sauvegarde
// ============================================================
if ($action === 'editer' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $titre    = trim($_POST['titre']    ?? '');
    $resume   = trim($_POST['resume']   ?? '');
    $contenu  = $_POST['contenu']       ?? '';
    $categorie= $_POST['categorie']     ?? 'autre';
    $statut   = $_POST['statut']        ?? 'brouillon';

    if (empty($titre))   $erreurs['titre']   = 'Le titre est requis.';
    if (empty($contenu)) $erreurs['contenu'] = 'Le contenu est requis.';
    if (!in_array($categorie, $categories, true)) $erreurs['categorie'] = 'Catégorie invalide.';

    $stmt_img = $pdo->prepare("SELECT image FROM actualites WHERE id = :id");
    $stmt_img->execute([':id' => $id]);
    $img_actuelle = $stmt_img->fetchColumn() ?? '';
    $image = $img_actuelle;

    if (!empty($_FILES['image']['name'])) {
        $res = upload_image_actu($_FILES['image'], $img_actuelle);
        if (isset($res['erreur'])) {
            $erreurs['image'] = $res['erreur'];
        } else {
            $image = $res['nom'];
        }
    }

    // Suppression image si demandée
    if (!empty($_POST['supprimer_image']) && !empty($img_actuelle)) {
        if (file_exists('../assets/images/' . $img_actuelle)) {
            unlink('../assets/images/' . $img_actuelle);
        }
        $image = '';
    }

    if (empty($erreurs)) {
        $stmt = $pdo->prepare(
            "UPDATE actualites
             SET titre=:titre, resume=:resume, contenu=:contenu,
                 image=:image, categorie=:cat, statut=:statut
             WHERE id=:id"
        );
        $stmt->execute([
            ':titre'  => $titre,
            ':resume' => $resume,
            ':contenu'=> $contenu,
            ':image'  => $image,
            ':cat'    => $categorie,
            ':statut' => $statut,
            ':id'     => $id,
        ]);
        $message = 'success|Article modifié avec succès !';
        $action  = 'liste';
    } else {
        $actu = [
            'id'       => $id,
            'titre'    => $titre,
            'resume'   => $resume,
            'contenu'  => $contenu,
            'image'    => $image,
            'categorie'=> $categorie,
            'statut'   => $statut,
        ];
    }
}

// ============================================================
//  MODE LISTE
// ============================================================
if ($action === 'liste') {

    $filtre_statut = $_GET['statut'] ?? '';
    if (!in_array($filtre_statut, ['publie','brouillon',''], true)) $filtre_statut = '';

    $par_page = 10;
    $page_num = max(1, (int)($_GET['page'] ?? 1));
    $offset   = ($page_num - 1) * $par_page;

    if (!empty($filtre_statut)) {
        $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM actualites WHERE statut=:s");
        $stmt_count->execute([':s' => $filtre_statut]);
        $stmt = $pdo->prepare(
            "SELECT a.*, adm.nom AS auteur FROM actualites a
             LEFT JOIN admins adm ON adm.id=a.admin_id
             WHERE a.statut=:s ORDER BY a.cree_le DESC
             LIMIT :lim OFFSET :off"
        );
        $stmt->bindValue(':s',   $filtre_statut, PDO::PARAM_STR);
        $stmt->bindValue(':lim', $par_page,      PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset,        PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM actualites");
        $stmt_count->execute();
        $stmt = $pdo->prepare(
            "SELECT a.*, adm.nom AS auteur FROM actualites a
             LEFT JOIN admins adm ON adm.id=a.admin_id
             ORDER BY a.cree_le DESC
             LIMIT :lim OFFSET :off"
        );
        $stmt->bindValue(':lim', $par_page, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset,   PDO::PARAM_INT);
        $stmt->execute();
    }

    $total_actus  = (int)$stmt_count->fetchColumn();
    $actus_liste  = $stmt->fetchAll();
    $total_pages  = (int)ceil($total_actus / $par_page);

    $nb_publiees   = (int)$pdo->query("SELECT COUNT(*) FROM actualites WHERE statut='publie'")->fetchColumn();
    $nb_brouillons = (int)$pdo->query("SELECT COUNT(*) FROM actualites WHERE statut='brouillon'")->fetchColumn();
    $nb_total      = $nb_publiees + $nb_brouillons;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Actualités — Admin BSTV</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --bleu       : #1E6FD9;
            --bleu-fonce : #1455A8;
            --bleu-clair : #3D8EF0;
            --bleu-pale  : #EAF2FF;
            --rouge      : #D42B2B;
            --rouge-fonce: #A81E1E;
            --noir       : #0A0A0A;
            --sidebar-bg : #0D1120;
            --sidebar-w  : 260px;
            --gris-clair : #F2F5FB;
            --blanc      : #FFFFFF;
            --bordure    : #E2E8F5;
            --texte-titre: #0D1225;
            --texte-sec  : #6B7A99;
            --texte-muted: #9BAABE;
            --vert       : #16A34A;
            --orange     : #D97706;
        }

        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Source Sans 3',sans-serif; background:var(--gris-clair); color:var(--texte-titre); }

        /* ── Sidebar ── */
        .sidebar {
            position:fixed; top:0; left:0; width:var(--sidebar-w); height:100vh;
            background:var(--sidebar-bg); display:flex; flex-direction:column;
            z-index:1000; overflow-y:auto; transition:transform .3s;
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
        .nav-section-label { font-size:.62rem; font-weight:700; text-transform:uppercase; letter-spacing:2px; color:#2A3A58; padding:18px 22px 6px; }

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

        .sidebar-logout { margin:0 14px 20px; }
        .sidebar-logout a {
            display:flex; align-items:center; gap:8px; padding:10px 16px;
            background:rgba(212,43,43,.1); border:1px solid rgba(212,43,43,.2);
            border-radius:8px; color:#FF8A80; text-decoration:none;
            font-size:.86rem; font-weight:600; transition:all .2s;
        }
        .sidebar-logout a:hover { background:rgba(212,43,43,.2); color:var(--blanc); }

        /* ── Layout ── */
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

        /* ── Table ── */
        .table-card { background:var(--blanc); border-radius:14px; border:1px solid var(--bordure); overflow:hidden; }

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

        /* Ligne article */
        .actu-row {
            display:flex; align-items:center; gap:14px;
            padding:14px 22px; border-bottom:1px solid var(--bordure);
            transition:background .15s;
        }
        .actu-row:last-child { border-bottom:none; }
        .actu-row:hover { background:#FAFBFF; }

        .actu-img-mini {
            width:70px; height:46px; border-radius:6px;
            background:linear-gradient(135deg,var(--bleu-fonce),var(--bleu));
            flex-shrink:0; overflow:hidden; display:flex;
            align-items:center; justify-content:center;
            color:rgba(255,255,255,.35); font-size:1.1rem;
        }
        .actu-img-mini img { width:100%; height:100%; object-fit:cover; }

        .actu-info { flex:1; min-width:0; }
        .actu-titre-admin {
            font-size:.9rem; font-weight:600; color:var(--texte-titre);
            white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-bottom:3px;
        }
        .actu-meta {
            font-size:.74rem; color:var(--texte-muted);
            display:flex; align-items:center; gap:8px; flex-wrap:wrap;
        }
        .actu-meta .bi { font-size:.74rem; }

        /* Badges */
        .badge-statut { font-size:.62rem; font-weight:700; letter-spacing:1px; text-transform:uppercase; padding:3px 10px; border-radius:50px; white-space:nowrap; }
        .badge-publie    { background:rgba(22,163,74,.1);  color:#16A34A; }
        .badge-brouillon { background:rgba(217,119,6,.1);  color:#D97706; }

        /* Actions */
        .action-btns { display:flex; gap:6px; flex-shrink:0; }
        .btn-action {
            width:32px; height:32px; border-radius:7px; border:1px solid var(--bordure);
            background:var(--blanc); display:flex; align-items:center; justify-content:center;
            font-size:.9rem; text-decoration:none; transition:all .2s; cursor:pointer; color:var(--texte-sec);
        }
        .btn-action:hover        { color:var(--bleu);  border-color:var(--bleu);  background:var(--bleu-pale); }
        .btn-action.danger:hover { color:var(--rouge); border-color:var(--rouge); background:rgba(212,43,43,.08); }
        .btn-action.success:hover{ color:var(--vert);  border-color:var(--vert);  background:rgba(22,163,74,.08); }

        /* ── Formulaire ── */
        .form-card { background:var(--blanc); border-radius:14px; border:1px solid var(--bordure); overflow:hidden; }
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
        textarea.field-input { resize:vertical; }
        select.field-input {
            cursor:pointer; appearance:none;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='%231E6FD9' d='M7.247 11.14L2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat:no-repeat; background-position:right 12px center; background-size:14px; padding-right:36px;
        }

        .field-error { font-size:.78rem; color:var(--rouge); margin-top:5px; display:flex; align-items:center; gap:4px; }

        /* Zone de contenu riche */
        .contenu-toolbar {
            display:flex; gap:6px; flex-wrap:wrap; padding:10px 12px;
            background:#F8FAFF; border:2px solid var(--bordure);
            border-bottom:none; border-radius:9px 9px 0 0;
        }

        .toolbar-btn {
            width:30px; height:30px; border:1px solid var(--bordure);
            border-radius:5px; background:var(--blanc); color:var(--texte-sec);
            display:flex; align-items:center; justify-content:center;
            font-size:.82rem; cursor:pointer; transition:all .18s;
        }
        .toolbar-btn:hover { background:var(--bleu); color:var(--blanc); border-color:var(--bleu); }

        /* Aperçu image */
        .img-preview {
            width:140px; height:88px; border-radius:8px; overflow:hidden;
            border:2px dashed var(--bordure); display:flex; align-items:center;
            justify-content:center; background:#FAFBFF; margin-top:10px;
        }
        .img-preview img { width:100%; height:100%; object-fit:cover; }
        .img-preview .bi { font-size:1.8rem; color:var(--texte-muted); }

        /* Alertes */
        .alert-admin { padding:14px 18px; border-radius:9px; font-size:.9rem; display:flex; align-items:center; gap:10px; margin-bottom:22px; }
        .alert-admin.success { background:rgba(22,163,74,.08);  color:#16A34A;       border-left:4px solid #16A34A; }
        .alert-admin.error   { background:rgba(212,43,43,.08);  color:var(--rouge);  border-left:4px solid var(--rouge); }

        /* Pagination */
        .pag-link {
            display:inline-flex; align-items:center; justify-content:center;
            width:34px; height:34px; border-radius:7px; font-family:'Oswald',sans-serif;
            font-weight:600; font-size:.88rem; text-decoration:none; color:var(--bleu);
            border:1.5px solid var(--bordure); transition:all .2s; margin:0 2px;
        }
        .pag-link:hover, .pag-link.active { background:var(--bleu); color:var(--blanc); border-color:var(--bleu); }
        .pag-link.disabled { color:var(--texte-muted); pointer-events:none; }

        /* Compteur caractères */
        .char-count { text-align:right; font-size:.72rem; color:var(--texte-muted); margin-top:4px; }

        /* Responsive */
        @media(max-width:991.98px) {
            .sidebar { transform:translateX(-100%); }
            .sidebar.open { transform:translateX(0); }
            .main-content { margin-left:0; }
            .btn-menu-toggle { display:block; }
            .page-content { padding:16px; }
            .actu-img-mini { display:none; }
        }

        .sidebar-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:999; }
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
        <a href="videos.php" class="sidebar-link">
            <i class="bi bi-play-circle-fill"></i> Vidéos
        </a>
        <a href="actualites.php" class="sidebar-link active">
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
                <i class="bi bi-newspaper"></i>
                Gestion des Actualités
            </div>
        </div>
        <div class="d-flex gap-2">
            <?php if ($action !== 'ajouter' && $action !== 'editer') : ?>
                <a href="actualites.php?action=ajouter" class="btn-ajouter">
                    <i class="bi bi-plus-circle-fill"></i> Ajouter
                </a>
            <?php else : ?>
                <a href="actualites.php" class="btn-ajouter" style="background:var(--texte-sec);">
                    <i class="bi bi-arrow-left"></i> Retour
                </a>
            <?php endif; ?>
        </div>
    </header>


    <div class="page-content">

        <!-- Alerte -->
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

            <div class="filter-tabs">
                <a href="actualites.php" class="filter-tab <?= empty($filtre_statut) ? 'active' : '' ?>">
                    <i class="bi bi-grid-3x3-gap-fill"></i> Toutes (<?= $nb_total ?>)
                </a>
                <a href="actualites.php?statut=publie" class="filter-tab <?= $filtre_statut === 'publie' ? 'active' : '' ?>">
                    <i class="bi bi-check-circle-fill"></i> Publiées (<?= $nb_publiees ?>)
                </a>
                <a href="actualites.php?statut=brouillon" class="filter-tab <?= $filtre_statut === 'brouillon' ? 'active' : '' ?>">
                    <i class="bi bi-pencil-fill"></i> Brouillons (<?= $nb_brouillons ?>)
                </a>
            </div>

            <div class="table-card">
                <div class="table-card-header">
                    <div class="table-title">
                        <i class="bi bi-newspaper"></i>
                        <?= $total_actus ?> article<?= $total_actus > 1 ? 's' : '' ?>
                    </div>
                    <a href="actualites.php?action=ajouter" class="btn-ajouter">
                        <i class="bi bi-plus-circle-fill"></i> Nouvel article
                    </a>
                </div>

                <?php if (!empty($actus_liste)) : ?>
                    <?php foreach ($actus_liste as $a) : ?>
                    <div class="actu-row">

                        <!-- Image miniature -->
                        <div class="actu-img-mini">
                            <?php if (!empty($a['image'])) : ?>
                                <img src="../assets/images/<?= htmlspecialchars($a['image'], ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($a['titre'], ENT_QUOTES, 'UTF-8') ?>"
                                     loading="lazy">
                            <?php else : ?>
                                <i class="bi bi-image"></i>
                            <?php endif; ?>
                        </div>

                        <!-- Infos -->
                        <div class="actu-info">
                            <div class="actu-titre-admin">
                                <?= htmlspecialchars($a['titre'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <div class="actu-meta">
                                <span><i class="bi bi-tag-fill"></i> <?= ucfirst($a['categorie']) ?></span>
                                <span>•</span>
                                <span><i class="bi bi-person-fill"></i> <?= htmlspecialchars($a['auteur'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></span>
                                <span>•</span>
                                <span><i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($a['cree_le'])) ?></span>
                            </div>
                        </div>

                        <!-- Statut -->
                        <span class="badge-statut badge-<?= $a['statut'] === 'publie' ? 'publie' : 'brouillon' ?>">
                            <?= $a['statut'] === 'publie' ? 'Publié' : 'Brouillon' ?>
                        </span>

                        <!-- Actions -->
                        <div class="action-btns">

                            <!-- Voir sur le site -->
                            <a href="../public/actualites.php?id=<?= (int)$a['id'] ?>"
                               target="_blank" class="btn-action" title="Voir sur le site">
                                <i class="bi bi-box-arrow-up-right"></i>
                            </a>

                            <!-- Publier / Brouillon -->
                            <?php if ($a['statut'] === 'brouillon') : ?>
                                <a href="actualites.php?action=publier&id=<?= (int)$a['id'] ?>"
                                   class="btn-action success" title="Publier"
                                   onclick="return confirm('Publier cet article ?')">
                                    <i class="bi bi-check-circle-fill"></i>
                                </a>
                            <?php else : ?>
                                <a href="actualites.php?action=brouillon&id=<?= (int)$a['id'] ?>"
                                   class="btn-action" title="Passer en brouillon"
                                   onclick="return confirm('Passer en brouillon ?')">
                                    <i class="bi bi-arrow-down-circle-fill"></i>
                                </a>
                            <?php endif; ?>

                            <!-- Modifier -->
                            <a href="actualites.php?action=editer&id=<?= (int)$a['id'] ?>"
                               class="btn-action" title="Modifier">
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <!-- Supprimer -->
                            <a href="actualites.php?action=supprimer&id=<?= (int)$a['id'] ?>"
                               class="btn-action danger" title="Supprimer"
                               onclick="return confirm('Supprimer définitivement cet article ?')">
                                <i class="bi bi-trash3-fill"></i>
                            </a>
                        </div>

                    </div>
                    <?php endforeach; ?>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1) : ?>
                        <div style="padding:16px 22px;display:flex;justify-content:center;gap:4px;border-top:1px solid var(--bordure);">
                            <?php
                            $base = !empty($filtre_statut) ? ['statut' => $filtre_statut] : [];
                            echo '<a href="actualites.php?' . http_build_query(array_merge($base, ['page' => $page_num - 1])) . '" class="pag-link ' . ($page_num <= 1 ? 'disabled' : '') . '"><i class="bi bi-chevron-left"></i></a>';
                            for ($i = max(1, $page_num - 2); $i <= min($total_pages, $page_num + 2); $i++) {
                                echo '<a href="actualites.php?' . http_build_query(array_merge($base, ['page' => $i])) . '" class="pag-link ' . ($i === $page_num ? 'active' : '') . '">' . $i . '</a>';
                            }
                            echo '<a href="actualites.php?' . http_build_query(array_merge($base, ['page' => $page_num + 1])) . '" class="pag-link ' . ($page_num >= $total_pages ? 'disabled' : '') . '"><i class="bi bi-chevron-right"></i></a>';
                            ?>
                        </div>
                    <?php endif; ?>

                <?php else : ?>
                    <div style="padding:60px;text-align:center;color:var(--texte-muted);">
                        <i class="bi bi-newspaper" style="font-size:3rem;opacity:.28;display:block;margin-bottom:14px;"></i>
                        <p style="font-size:.92rem;margin-bottom:16px;">Aucun article trouvé.</p>
                        <a href="actualites.php?action=ajouter" class="btn-ajouter" style="display:inline-flex;">
                            <i class="bi bi-plus-circle-fill"></i> Rédiger le premier article
                        </a>
                    </div>
                <?php endif; ?>

            </div>


        <!-- ============================================================
             MODE AJOUTER / EDITER
             ============================================================ -->
        <?php elseif ($action === 'ajouter' || $action === 'editer') : ?>

            <!-- Fil d'ariane -->
            <nav style="font-size:.82rem;margin-bottom:20px;">
                <a href="actualites.php" style="color:var(--bleu);text-decoration:none;">
                    <i class="bi bi-newspaper me-1"></i>Actualités
                </a>
                <span style="color:var(--texte-muted);margin:0 8px;">/</span>
                <span style="color:var(--texte-sec);">
                    <?= $action === 'ajouter' ? 'Nouvel article' : 'Modifier l\'article' ?>
                </span>
            </nav>

            <div class="form-card">

                <div class="form-card-header">
                    <div class="form-card-title">
                        <i class="bi bi-<?= $action === 'ajouter' ? 'plus-circle-fill' : 'pencil-square' ?>"></i>
                        <?= $action === 'ajouter' ? 'Rédiger un nouvel article' : 'Modifier l\'article' ?>
                    </div>
                </div>

                <div class="form-body">

                    <?php if (!empty($erreurs)) : ?>
                        <div class="alert-admin error">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            Veuillez corriger les erreurs ci-dessous.
                        </div>
                    <?php endif; ?>

                    <form method="POST"
                          action="actualites.php?action=<?= $action ?><?= $action === 'editer' ? '&id=' . (int)$id : '' ?>"
                          enctype="multipart/form-data"
                          novalidate>

                        <div class="row g-4">

                            <!-- Colonne principale -->
                            <div class="col-lg-8">

                                <!-- Titre -->
                                <div class="field-group">
                                    <label class="field-label" for="titre">
                                        <i class="bi bi-fonts"></i>
                                        Titre de l'article <span class="req">*</span>
                                    </label>
                                    <input type="text" id="titre" name="titre"
                                           class="field-input <?= isset($erreurs['titre']) ? 'error' : '' ?>"
                                           placeholder="Ex : Festival Sérère de Bambey 2024"
                                           value="<?= htmlspecialchars($actu['titre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                           maxlength="255">
                                    <?php if (isset($erreurs['titre'])) : ?>
                                        <div class="field-error"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($erreurs['titre'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </div>

                                <!-- Résumé -->
                                <div class="field-group">
                                    <label class="field-label" for="resume">
                                        <i class="bi bi-card-text"></i>
                                        Résumé / Chapô
                                        <span style="font-size:.72rem;color:var(--texte-muted);font-weight:400;text-transform:none;">(affiché dans les listes)</span>
                                    </label>
                                    <textarea id="resume" name="resume" class="field-input"
                                              placeholder="Résumé court de l'article (150 mots max)…"
                                              rows="3" maxlength="500"
                                              oninput="majCompte('resume','compteResume',500)"
                                    ><?= htmlspecialchars($actu['resume'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                    <div class="char-count"><span id="compteResume">0</span>/500</div>
                                </div>

                                <!-- Contenu -->
                                <div class="field-group">
                                    <label class="field-label" for="contenu">
                                        <i class="bi bi-text-paragraph"></i>
                                        Contenu complet <span class="req">*</span>
                                    </label>

                                    <!-- Barre d'outils mini -->
                                    <div class="contenu-toolbar">
                                        <button type="button" class="toolbar-btn" onclick="insererBalise('contenu','<strong>','</strong>')" title="Gras"><i class="bi bi-type-bold"></i></button>
                                        <button type="button" class="toolbar-btn" onclick="insererBalise('contenu','<em>','</em>')" title="Italique"><i class="bi bi-type-italic"></i></button>
                                        <button type="button" class="toolbar-btn" onclick="insererBalise('contenu','<u>','</u>')" title="Souligné"><i class="bi bi-type-underline"></i></button>
                                        <button type="button" class="toolbar-btn" onclick="insererBalise('contenu','<h2>','</h2>')" title="Titre H2"><i class="bi bi-type-h2"></i></button>
                                        <button type="button" class="toolbar-btn" onclick="insererBalise('contenu','<h3>','</h3>')" title="Titre H3"><i class="bi bi-type-h3"></i></button>
                                        <button type="button" class="toolbar-btn" onclick="insererBalise('contenu','<p>','</p>')" title="Paragraphe"><i class="bi bi-paragraph"></i></button>
                                        <button type="button" class="toolbar-btn" onclick="insererBalise('contenu','<ul>\n<li>','</li>\n</ul>')" title="Liste"><i class="bi bi-list-ul"></i></button>
                                        <button type="button" class="toolbar-btn" onclick="insererBalise('contenu','<blockquote>','</blockquote>')" title="Citation"><i class="bi bi-quote"></i></button>
                                        <button type="button" class="toolbar-btn" onclick="insererBalise('contenu','<br>','')" title="Saut de ligne"><i class="bi bi-arrow-return-left"></i></button>
                                    </div>

                                    <textarea id="contenu" name="contenu"
                                              class="field-input <?= isset($erreurs['contenu']) ? 'error' : '' ?>"
                                              placeholder="Rédigez le contenu complet de l'article ici. Vous pouvez utiliser du HTML basique."
                                              rows="16"
                                              style="border-radius:0 0 9px 9px;border-top:none;"
                                    ><?= htmlspecialchars($actu['contenu'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                    <?php if (isset($erreurs['contenu'])) : ?>
                                        <div class="field-error"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($erreurs['contenu'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <p style="font-size:.72rem;color:var(--texte-muted);margin-top:5px;">
                                        <i class="bi bi-info-circle me-1"></i>
                                        HTML basique accepté : &lt;p&gt;, &lt;strong&gt;, &lt;em&gt;, &lt;h2&gt;, &lt;ul&gt;, &lt;blockquote&gt;
                                    </p>
                                </div>

                            </div>

                            <!-- Colonne latérale -->
                            <div class="col-lg-4">

                                <!-- Catégorie -->
                                <div class="field-group">
                                    <label class="field-label" for="categorie">
                                        <i class="bi bi-tag-fill"></i> Catégorie <span class="req">*</span>
                                    </label>
                                    <select id="categorie" name="categorie" class="field-input">
                                        <?php foreach ($categories as $cat) :
                                            $sel = (($actu['categorie'] ?? 'autre') === $cat) ? 'selected' : '';
                                        ?>
                                            <option value="<?= $cat ?>" <?= $sel ?>><?= ucfirst($cat) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <!-- Statut -->
                                <div class="field-group">
                                    <label class="field-label" for="statut">
                                        <i class="bi bi-toggle-on"></i> Statut
                                    </label>
                                    <select id="statut" name="statut" class="field-input">
                                        <option value="brouillon" <?= (($actu['statut'] ?? 'brouillon') === 'brouillon') ? 'selected' : '' ?>>
                                            📝 Brouillon
                                        </option>
                                        <option value="publie" <?= (($actu['statut'] ?? '') === 'publie') ? 'selected' : '' ?>>
                                            ✅ Publié
                                        </option>
                                    </select>
                                </div>

                                <!-- Image -->
                                <div class="field-group">
                                    <label class="field-label" for="image">
                                        <i class="bi bi-image-fill"></i> Image principale
                                    </label>
                                    <input type="file" id="image" name="image"
                                           class="field-input <?= isset($erreurs['image']) ? 'error' : '' ?>"
                                           accept="image/jpeg,image/png,image/webp"
                                           style="padding:8px;" onchange="previewImage(this,'previewImg')">
                                    <p style="font-size:.72rem;color:var(--texte-muted);margin-top:5px;">
                                        <i class="bi bi-info-circle me-1"></i>JPG, PNG, WebP — 3 Mo max
                                    </p>
                                    <?php if (isset($erreurs['image'])) : ?>
                                        <div class="field-error"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($erreurs['image'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>

                                    <!-- Aperçu image existante / nouvelle -->
                                    <div class="img-preview" id="imgPreviewWrap">
                                        <?php if (!empty($actu['image'])) : ?>
                                            <img id="previewImg"
                                                 src="../assets/images/<?= htmlspecialchars($actu['image'], ENT_QUOTES, 'UTF-8') ?>"
                                                 alt="Image article">
                                        <?php else : ?>
                                            <img id="previewImg" src="" alt="" style="display:none;">
                                            <i class="bi bi-image" id="previewPlaceholder"></i>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Case à cocher supprimer image si édition -->
                                    <?php if (!empty($actu['image'])) : ?>
                                        <div style="margin-top:10px;display:flex;align-items:center;gap:8px;">
                                            <input type="checkbox" id="supprimer_image" name="supprimer_image"
                                                   value="1" style="width:16px;height:16px;cursor:pointer;">
                                            <label for="supprimer_image" style="font-size:.8rem;color:var(--rouge);cursor:pointer;">
                                                <i class="bi bi-trash3-fill me-1"></i>Supprimer l'image actuelle
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Boutons -->
                                <div style="display:flex;flex-direction:column;gap:10px;margin-top:10px;">
                                    <button type="submit" class="btn-ajouter" style="width:100%;justify-content:center;border-radius:9px;padding:13px;">
                                        <i class="bi bi-<?= $action === 'ajouter' ? 'plus-circle-fill' : 'check-circle-fill' ?>"></i>
                                        <?= $action === 'ajouter' ? 'Publier l\'article' : 'Enregistrer' ?>
                                    </button>
                                    <a href="actualites.php" style="display:flex;align-items:center;justify-content:center;gap:7px;
                                       padding:12px;border-radius:9px;background:var(--gris-clair);color:var(--texte-sec);
                                       text-decoration:none;font-size:.88rem;font-weight:600;border:1px solid var(--bordure);transition:background .2s;"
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
// Sidebar mobile
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('active');
}

// Compteur de caractères
function majCompte(idChamp, idCompte, max) {
    const champ  = document.getElementById(idChamp);
    const compte = document.getElementById(idCompte);
    if (champ && compte) {
        compte.textContent = champ.value.length;
        compte.style.color = champ.value.length > max * 0.9 ? 'var(--rouge)' : 'var(--texte-muted)';
    }
}

// Init compteurs
document.addEventListener('DOMContentLoaded', () => {
    majCompte('resume', 'compteResume', 500);
});

// Aperçu image avant upload
function previewImage(input, imgId) {
    const img         = document.getElementById(imgId);
    const placeholder = document.getElementById('previewPlaceholder');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            if (img)         { img.src = e.target.result; img.style.display = 'block'; }
            if (placeholder) { placeholder.style.display = 'none'; }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Insérer balise HTML dans textarea
function insererBalise(idTextarea, ouverture, fermeture) {
    const ta    = document.getElementById(idTextarea);
    if (!ta) return;
    const start = ta.selectionStart;
    const end   = ta.selectionEnd;
    const sel   = ta.value.substring(start, end);
    const avant = ta.value.substring(0, start);
    const apres = ta.value.substring(end);
    ta.value = avant + ouverture + sel + fermeture + apres;
    ta.focus();
    // Place le curseur après la balise fermante
    const newPos = start + ouverture.length + sel.length + fermeture.length;
    ta.setSelectionRange(newPos, newPos);
}
</script>

</body>
</html>