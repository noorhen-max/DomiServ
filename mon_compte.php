<?php
require_once 'config.php';
 
if(!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}
 
// Récupérer le nombre de messages non lus pour l'utilisateur connecté
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE destinataire_id = ? AND est_lu = 0");
$stmt->execute([$_SESSION['user']['id']]);
$nb_non_lus = $stmt->fetchColumn();
 
// Récupérer les offres (avec nb_commentaires)
$stmt = $pdo->prepare("
    SELECT a.*, s.nom as service_nom, sp.nom as specialite_nom,
           (SELECT AVG(note) FROM evaluations WHERE annonce_id = a.id) as note_moyenne,
           (SELECT COUNT(*) FROM evaluations WHERE annonce_id = a.id) as nb_avis,
           (SELECT COUNT(*) FROM evaluations WHERE annonce_id = a.id AND commentaire IS NOT NULL AND commentaire != '') as nb_commentaires,
           GROUP_CONCAT(DISTINCT d.date_disponible) as jours
    FROM annonces a
    JOIN services s ON a.service_id = s.id
    JOIN specialites sp ON a.specialite_id = sp.id
    LEFT JOIN disponibilites d ON a.id = d.annonce_id
    WHERE a.utilisateur_id = ? AND a.type = 'offre'
    GROUP BY a.id
    ORDER BY a.date_creation DESC
");
$stmt->execute([$_SESSION['user']['id']]);
$offres = $stmt->fetchAll();
 
// Récupérer les demandes
$stmt = $pdo->prepare("
    SELECT a.*, s.nom as service_nom, sp.nom as specialite_nom,
           GROUP_CONCAT(DISTINCT d.date_disponible) as jours
    FROM annonces a
    JOIN services s ON a.service_id = s.id
    JOIN specialites sp ON a.specialite_id = sp.id
    LEFT JOIN disponibilites d ON a.id = d.annonce_id
    WHERE a.utilisateur_id = ? AND a.type = 'demande'
    GROUP BY a.id
    ORDER BY a.date_creation DESC
");
$stmt->execute([$_SESSION['user']['id']]);
$demandes = $stmt->fetchAll();
 
// Statistiques
$stmt = $pdo->prepare("
    SELECT 
        COUNT(CASE WHEN type = 'offre' THEN 1 END) as total_offres,
        COUNT(CASE WHEN type = 'demande' THEN 1 END) as total_demandes,
        COUNT(DISTINCT e.id) as total_avis_recus,
        AVG(e.note) as note_moyenne,
        COUNT(CASE WHEN e.commentaire IS NOT NULL AND e.commentaire != '' THEN 1 END) as total_commentaires
    FROM annonces a
    LEFT JOIN evaluations e ON a.id = e.annonce_id
    WHERE a.utilisateur_id = ?
");
$stmt->execute([$_SESSION['user']['id']]);
$stats = $stmt->fetch();
 
// Commentaires reçus
$stmt = $pdo->prepare("
    SELECT 
        e.id as evaluation_id,
        e.commentaire,
        e.note,
        e.date_creation,
        u.nom as auteur_nom,
        u.id as auteur_id,
        a.id as annonce_id,
        a.type as annonce_type,
        s.nom as service_nom,
        sp.nom as specialite_nom,
        (SELECT COUNT(*) FROM commentaires_likes WHERE commentaire_id = e.id) as likes_count,
        (SELECT COUNT(*) FROM commentaires_reponses WHERE commentaire_parent_id = e.id) as reponses_count
    FROM evaluations e
    JOIN annonces a ON e.annonce_id = a.id
    JOIN utilisateurs u ON e.utilisateur_id = u.id
    JOIN services s ON a.service_id = s.id
    JOIN specialites sp ON a.specialite_id = sp.id
    WHERE a.utilisateur_id = ? AND e.commentaire IS NOT NULL AND e.commentaire != ''
    ORDER BY e.date_creation DESC
");
$stmt->execute([$_SESSION['user']['id']]);
$commentaires_recus = $stmt->fetchAll();
 
foreach($commentaires_recus as &$comment) {
    $stmt_reponses = $pdo->prepare("
        SELECT 
            cr.id, cr.contenu, cr.date_creation,
            u.nom as auteur_nom, u.id as auteur_id,
            (SELECT COUNT(*) FROM reponses_likes WHERE reponse_id = cr.id) as likes_count
        FROM commentaires_reponses cr
        JOIN utilisateurs u ON cr.utilisateur_id = u.id
        WHERE cr.commentaire_parent_id = ?
        ORDER BY cr.date_creation ASC
    ");
    $stmt_reponses->execute([$comment['evaluation_id']]);
    $comment['reponses'] = $stmt_reponses->fetchAll();
}
unset($comment);
 
// Mes commentaires écrits
$stmt = $pdo->prepare("
    SELECT 
        e.id as evaluation_id,
        e.commentaire,
        e.note,
        e.date_creation,
        u.nom as proprietaire_nom,
        a.id as annonce_id,
        a.type as annonce_type,
        s.nom as service_nom,
        sp.nom as specialite_nom,
        (SELECT COUNT(*) FROM commentaires_likes WHERE commentaire_id = e.id) as likes_count,
        (SELECT COUNT(*) FROM commentaires_reponses WHERE commentaire_parent_id = e.id) as reponses_count
    FROM evaluations e
    JOIN annonces a ON e.annonce_id = a.id
    JOIN utilisateurs u ON a.utilisateur_id = u.id
    JOIN services s ON a.service_id = s.id
    JOIN specialites sp ON a.specialite_id = sp.id
    WHERE e.utilisateur_id = ? AND e.commentaire IS NOT NULL AND e.commentaire != ''
    ORDER BY e.date_creation DESC
");
$stmt->execute([$_SESSION['user']['id']]);
$mes_commentaires = $stmt->fetchAll();
 
foreach($mes_commentaires as &$mc) {
    $stmt_rep = $pdo->prepare("
        SELECT 
            cr.id, cr.contenu, cr.date_creation,
            u.nom as auteur_nom, u.id as auteur_id,
            (SELECT COUNT(*) FROM reponses_likes WHERE reponse_id = cr.id) as likes_count
        FROM commentaires_reponses cr
        JOIN utilisateurs u ON cr.utilisateur_id = u.id
        WHERE cr.commentaire_parent_id = ?
        ORDER BY cr.date_creation ASC
    ");
    $stmt_rep->execute([$mc['evaluation_id']]);
    $mc['reponses'] = $stmt_rep->fetchAll();
}
unset($mc);
 
// Toutes spécialités
$stmt_all_specialites = $pdo->query("SELECT id, nom, service_id FROM specialites WHERE est_actif = 1 ORDER BY nom");
$all_specialites = $stmt_all_specialites->fetchAll();
 
// Tous services (pour l'édition)
$stmt_all_services = $pdo->query("SELECT id, nom FROM services ORDER BY nom");
$all_services = $stmt_all_services->fetchAll();
 
// Wilayas
$stmt_wilayas = $pdo->query("SELECT nom FROM wilayas ORDER BY nom");
$wilayas_list = $stmt_wilayas->fetchAll();
 
// Communes
$communes_list = [];
foreach($wilayas_list as $w) {
    $stmt = $pdo->prepare("SELECT nom FROM communes WHERE wilaya_id = (SELECT id FROM wilayas WHERE nom = ?)");
    $stmt->execute([$w['nom']]);
    $communes_list[$w['nom']] = $stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mon Compte - DomiServ</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
/* ===== TOUS LES STYLES SONT CONSERVÉS À L'IDENTIQUE (ils étaient déjà complets) ===== */
:root {
    --orange: #FF6B35;
    --orange-deep: #E8521A;
    --orange-light: #FF8C5A;
    --cream: #FDF8F3;
    --dark: #1A1208;
    --mid: #4A3728;
    --muted: #9A8070;
    --white: #FFFFFF;
    --card-bg: #FFFAF6;
    --border: rgba(255,107,53,0.12);
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'DM Sans', sans-serif;
    background: var(--cream);
    color: var(--dark);
    overflow-x: hidden;
}
.cursor-glow {
    position: fixed;
    width: 300px;
    height: 300px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255,107,53,0.08) 0%, transparent 70%);
    pointer-events: none;
    z-index: 0;
    transform: translate(-50%, -50%);
    transition: left 0.15s ease, top 0.15s ease;
}
.navbar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    padding: 0 60px;
    height: 72px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: rgba(253,248,243,0.85);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--border);
    transition: all 0.3s ease;
}
.navbar.scrolled {
    background: rgba(253,248,243,0.97);
    box-shadow: 0 4px 30px rgba(26,18,8,0.08);
}
.logo {
    font-family: 'Playfair Display', serif;
    font-size: 1.7rem;
    font-weight: 900;
    color: var(--dark);
    letter-spacing: -0.5px;
    cursor: pointer;
    text-decoration: none;
}
.logo span { color: var(--orange); }
.nav-links {
    display: flex;
    gap: 40px;
    list-style: none;
    align-items: center;
}
.nav-links a {
    color: var(--mid);
    text-decoration: none;
    font-size: 0.92rem;
    font-weight: 500;
    transition: color 0.2s;
    position: relative;
}
.nav-links a::after {
    content: '';
    position: absolute;
    bottom: -3px;
    left: 0;
    width: 0;
    height: 1.5px;
    background: var(--orange);
    transition: width 0.3s ease;
}
.nav-links a:hover { color: var(--orange); }
.nav-links a:hover::after { width: 100%; }
.badge-msg {
    background: var(--orange);
    color: white;
    border-radius: 50%;
    padding: 2px 6px;
    font-size: 0.7rem;
    font-weight: bold;
    margin-left: 6px;
    display: inline-block;
    min-width: 18px;
    text-align: center;
}
.btn-logout {
    background: var(--orange);
    color: white;
    border: none;
    padding: 10px 24px;
    border-radius: 50px;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s;
    box-shadow: 0 4px 15px rgba(255,107,53,0.3);
}
.btn-logout:hover {
    background: var(--orange-deep);
    transform: translateY(-1px);
    box-shadow: 0 8px 25px rgba(255,107,53,0.4);
}
.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 100px 30px 60px;
}
.add-buttons {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-bottom: 40px;
}
.btn-add-offre, .btn-add-demande {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    border: none;
    padding: 12px 28px;
    border-radius: 60px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.25s;
    box-shadow: 0 4px 15px rgba(16,185,129,0.3);
}
.btn-add-demande {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    box-shadow: 0 4px 15px rgba(59,130,246,0.3);
}
.btn-add-offre:hover, .btn-add-demande:hover {
    transform: translateY(-2px);
    filter: brightness(1.05);
}
.profile-card {
    background: var(--white);
    border-radius: 32px;
    padding: 35px;
    margin-bottom: 40px;
    border: 1px solid var(--border);
    box-shadow: 0 10px 30px rgba(0,0,0,0.03);
}
.profile-header {
    display: flex;
    align-items: center;
    gap: 30px;
    flex-wrap: wrap;
}
.profile-avatar {
    width: 110px;
    height: 110px;
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 3rem;
    font-weight: 700;
    box-shadow: 0 15px 30px rgba(255,107,53,0.2);
}
.profile-info h1 {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    font-weight: 900;
    color: var(--dark);
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.profile-badge {
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    padding: 6px 14px;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
}
.profile-details {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}
.profile-detail-item {
    display: flex;
    align-items: center;
    gap: 8px;
    background: var(--cream);
    padding: 6px 16px;
    border-radius: 40px;
    font-size: 0.85rem;
    color: var(--mid);
    border: 1px solid var(--border);
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 40px;
}
.stat-card {
    background: var(--white);
    border-radius: 24px;
    padding: 20px 15px;
    text-align: center;
    border: 1px solid var(--border);
    transition: all 0.3s;
}
.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 15px 30px rgba(255,107,53,0.08);
    border-color: var(--orange-light);
}
.stat-icon { font-size: 2rem; margin-bottom: 10px; }
.stat-number {
    font-family: 'Playfair Display', serif;
    font-size: 2.2rem;
    font-weight: 900;
    color: var(--orange);
    margin-bottom: 5px;
}
.stat-label { font-size: 0.8rem; color: var(--muted); font-weight: 500; }
.comment-stat {
    margin-top: 8px;
    font-size: 0.75rem;
    color: var(--orange);
    background: rgba(255,107,53,0.1);
    display: inline-block;
    padding: 3px 10px;
    border-radius: 30px;
}
.tabs-container {
    background: var(--white);
    border-radius: 32px;
    padding: 30px;
    border: 1px solid var(--border);
}
.tabs-header {
    display: flex;
    gap: 12px;
    margin-bottom: 30px;
    border-bottom: 1px solid var(--border);
    padding-bottom: 15px;
    flex-wrap: wrap;
}
.tab-btn {
    background: transparent;
    border: none;
    padding: 10px 24px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    font-size: 0.9rem;
    color: var(--mid);
    cursor: pointer;
    transition: all 0.2s;
    border-radius: 60px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.tab-btn:hover {
    background: var(--cream);
    color: var(--orange);
}
.tab-btn.active {
    background: var(--orange);
    color: white;
    box-shadow: 0 4px 12px rgba(255,107,53,0.3);
}
.tab-pane { display: none; animation: fadeIn 0.3s ease; }
.tab-pane.active { display: block; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
.annonce-card {
    background: var(--card-bg);
    border-radius: 24px;
    padding: 24px;
    margin-bottom: 20px;
    border: 1px solid var(--border);
    transition: all 0.3s cubic-bezier(0.34,1.56,0.64,1);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
    cursor: pointer;
}
.annonce-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 15px 30px rgba(255,107,53,0.1);
    border-color: var(--orange);
}
.annonce-info { flex: 1; }
.annonce-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.2rem;
    font-weight: 800;
    color: var(--orange);
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.annonce-badge {
    background: rgba(255,107,53,0.12);
    color: var(--orange);
    padding: 4px 12px;
    border-radius: 40px;
    font-size: 0.7rem;
    font-weight: 600;
}
.annonce-details {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.detail-chip {
    background: var(--white);
    padding: 4px 12px;
    border-radius: 40px;
    font-size: 0.75rem;
    color: var(--mid);
    border: 1px solid var(--border);
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.annonce-rating {
    margin-top: 10px;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.star { color: #fbbf24; font-size: 0.9rem; }
.comment-count {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #f1f5f9;
    padding: 2px 8px;
    border-radius: 40px;
    font-size: 0.7rem;
    color: #334155;
}
.toggle-comments-mc-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255, 107, 53, 0.08);
    border: 1.5px solid rgba(255, 107, 53, 0.25);
    color: var(--orange);
    padding: 4px 14px;
    border-radius: 30px;
    font-size: 0.75rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    font-family: 'DM Sans', sans-serif;
}
.toggle-comments-mc-btn:hover,
.toggle-comments-mc-btn.open {
    background: var(--orange);
    color: white;
    border-color: var(--orange);
    box-shadow: 0 3px 10px rgba(255,107,53,0.25);
}
.toggle-comments-mc-btn .mc-ccount {
    background: var(--orange);
    color: white;
    border-radius: 30px;
    padding: 0 7px;
    font-size: 0.68rem;
    font-weight: 700;
}
.toggle-comments-mc-btn.open .mc-ccount {
    background: rgba(255,255,255,0.35);
}
.mc-comment-zone {
    background: var(--cream);
    border-radius: 0 0 20px 20px;
    border: 1px solid var(--border);
    border-top: none;
    padding: 18px 20px;
    animation: fadeIn 0.2s ease;
    margin-top: -6px;
}
.mc-comment-input {
    display: flex;
    gap: 10px;
    margin-bottom: 14px;
    flex-wrap: wrap;
}
.mc-comment-input textarea {
    flex: 1;
    min-width: 200px;
    padding: 10px 14px;
    border: 1.5px solid var(--border);
    border-radius: 16px;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.85rem;
    min-height: 60px;
    resize: vertical;
    transition: border-color 0.2s;
}
.mc-comment-input textarea:focus {
    outline: none;
    border-color: var(--orange);
}
.mc-comment-input button {
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 30px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.2s;
    align-self: flex-end;
}
.mc-comment-input button:hover {
    transform: translateY(-1px);
    box-shadow: 0 5px 15px rgba(255,107,53,0.3);
}
.mc-comments-list .mc-comment-item {
    background: white;
    border-radius: 14px;
    padding: 12px 16px;
    margin-bottom: 10px;
    border: 1px solid var(--border);
    font-size: 0.85rem;
}
.mc-comment-item .mc-ci-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 6px;
    flex-wrap: wrap;
    gap: 6px;
}
.mc-ci-author { font-weight: 700; color: var(--orange); }
.mc-ci-date { font-size: 0.72rem; color: var(--muted); }
.mc-ci-text { color: var(--mid); line-height: 1.5; }
.mc-ci-actions {
    display: flex;
    gap: 8px;
    margin-top: 8px;
}
.mc-ci-actions button {
    background: none;
    border: none;
    font-size: 0.78rem;
    cursor: pointer;
    padding: 3px 10px;
    border-radius: 20px;
    transition: background 0.2s;
    font-family: 'DM Sans', sans-serif;
}
.mc-ci-actions .mc-like { color: #ef4444; }
.mc-ci-actions .mc-like:hover { background: #fee2e2; }
.mc-ci-actions .mc-reply-btn { color: var(--orange); }
.mc-ci-actions .mc-reply-btn:hover { background: rgba(255,107,53,0.1); }
.mc-reply-zone {
    display: none;
    margin-top: 8px;
    margin-left: 16px;
    gap: 8px;
    flex-wrap: wrap;
}
.mc-reply-zone.show { display: flex; }
.mc-reply-zone textarea {
    flex: 1;
    padding: 8px 12px;
    border: 1px solid var(--border);
    border-radius: 14px;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.8rem;
    min-height: 44px;
}
.mc-reply-zone button {
    background: var(--orange);
    color: white;
    border: none;
    padding: 6px 16px;
    border-radius: 20px;
    cursor: pointer;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.8rem;
    align-self: flex-end;
}
.mc-edit-btn {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 0.82rem;
    padding: 3px 8px;
    border-radius: 14px;
    color: #10b981;
    transition: background 0.2s;
}
.mc-edit-btn:hover { background: #d1fae5; }
.mc-del-btn {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 0.82rem;
    padding: 3px 8px;
    border-radius: 14px;
    color: #ef4444;
    transition: background 0.2s;
}
.mc-del-btn:hover { background: #fee2e2; }
.mc-inline-edit {
    margin-top: 8px;
    animation: fadeIn 0.2s ease;
}
.mc-inline-edit textarea {
    width: 100%;
    padding: 10px 14px;
    border: 2px solid var(--orange);
    border-radius: 16px;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.85rem;
    min-height: 60px;
    resize: vertical;
    outline: none;
    box-shadow: 0 0 0 3px rgba(255,107,53,0.1);
}
.mc-edit-actions {
    display: flex;
    gap: 8px;
    margin-top: 8px;
}
.mc-save-btn {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    border: none;
    padding: 6px 18px;
    border-radius: 20px;
    cursor: pointer;
    font-size: 0.8rem;
    font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    transition: all 0.2s;
}
.mc-save-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 10px rgba(16,185,129,0.3); }
.mc-cancel-btn {
    background: #f1f5f9;
    color: #64748b;
    border: none;
    padding: 6px 18px;
    border-radius: 20px;
    cursor: pointer;
    font-size: 0.8rem;
    font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    transition: all 0.2s;
}
.mc-cancel-btn:hover { background: #e2e8f0; }
.mc-comment-item.reply {
    margin-left: 24px;
    background: #fefaf5;
    border-left: 2px solid var(--orange-light);
}
.annonce-actions {
    display: flex;
    gap: 12px;
}
.action-btn {
    background: var(--white);
    border: 1px solid var(--border);
    padding: 8px 18px;
    border-radius: 40px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    font-size: 0.8rem;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    gap: 6px;
}
.action-btn.edit { color: #10b981; border-color: #10b98120; }
.action-btn.edit:hover { background: #10b981; color: white; }
.action-btn.delete { color: #ef4444; border-color: #ef444420; }
.action-btn.delete:hover { background: #ef4444; color: white; }
.empty-state {
    text-align: center;
    padding: 60px 20px;
    background: var(--cream);
    border-radius: 28px;
    border: 2px dashed var(--border);
}
.empty-icon { font-size: 3rem; margin-bottom: 15px; opacity: 0.5; }
.empty-state p { color: var(--muted); margin-bottom: 20px; }
.back-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 40px;
    padding: 12px 28px;
    background: var(--white);
    color: var(--orange);
    text-decoration: none;
    border-radius: 60px;
    font-weight: 600;
    border: 1px solid var(--border);
    transition: all 0.2s;
}
.back-btn:hover { border-color: var(--orange); transform: translateX(-4px); }
.edit-modal {
    position: fixed;
    inset: 0;
    background: rgba(26,18,8,0.55);
    backdrop-filter: blur(8px);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 2000;
}
.edit-modal.show { display: flex; }
.edit-box {
    background: white;
    padding: 40px;
    border-radius: 32px;
    width: 550px;
    max-width: 95%;
    max-height: 85vh;
    overflow-y: auto;
    position: relative;
    animation: modalIn 0.35s cubic-bezier(0.34,1.56,0.64,1);
}
@keyframes modalIn {
    from { opacity: 0; transform: scale(0.95) translateY(20px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}
.close-edit {
    position: absolute;
    top: 18px;
    right: 22px;
    font-size: 1.4rem;
    cursor: pointer;
    color: var(--muted);
    transition: color 0.2s;
}
.close-edit:hover { color: var(--dark); }
.edit-box h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.6rem;
    font-weight: 900;
    color: var(--orange);
    text-align: center;
    margin-bottom: 24px;
}
.edit-box select, .edit-box input, .edit-box textarea {
    width: 100%;
    padding: 12px 16px;
    margin-bottom: 16px;
    border: 2px solid #EDE8E2;
    border-radius: 20px;
    font-family: 'DM Sans', sans-serif;
    outline: none;
}
.edit-box select:focus, .edit-box input:focus, .edit-box textarea:focus {
    border-color: var(--orange);
}
.edit-box label {
    font-weight: 600;
    margin-bottom: 8px;
    display: block;
    color: var(--dark);
}
.calendar-selector {
    background: var(--cream);
    border-radius: 24px;
    padding: 16px;
    margin-bottom: 16px;
}
.calendar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}
.calendar-header button {
    background: white;
    border: 1px solid var(--border);
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
}
.calendar-days {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 6px;
    margin-bottom: 12px;
}
.calendar-day {
    aspect-ratio: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    background: white;
    border-radius: 12px;
    cursor: pointer;
    font-size: 0.8rem;
}
.calendar-day.selected { background: var(--orange); color: white; }
.selected-days {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    justify-content: center;
}
.selected-day-badge {
    background: var(--orange);
    color: white;
    padding: 4px 12px;
    border-radius: 40px;
    font-size: 0.7rem;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.button-group {
    display: flex;
    gap: 15px;
    margin-top: 20px;
}
.button-group button {
    flex: 1;
    padding: 12px;
    border-radius: 60px;
    font-weight: 600;
    border: none;
    cursor: pointer;
}
.button-group button[type="submit"] {
    background: var(--orange);
    color: white;
}
.button-group button.cancel {
    background: #e2e8f0;
    color: #4a5568;
}
.comment-card {
    background: var(--card-bg);
    border-radius: 24px;
    padding: 20px;
    margin-bottom: 20px;
    border: 1px solid var(--border);
}
.comment-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    font-weight: 600;
}
.comment-author {
    color: var(--orange);
}
.comment-note {
    background: #fbbf24;
    color: #1e293b;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 0.7rem;
    margin-left: 8px;
}
.comment-annonce-info {
    margin-bottom: 12px;
}
.comment-text {
    background: var(--cream);
    padding: 12px;
    border-radius: 16px;
    margin: 10px 0;
    line-height: 1.4;
}
.comment-actions-bar {
    display: flex;
    gap: 15px;
    margin: 10px 0;
}
.like-btn, .reply-btn {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 0.85rem;
    padding: 4px 12px;
    border-radius: 30px;
    transition: all 0.2s;
}
.like-btn:hover, .reply-btn:hover {
    background: rgba(255,107,53,0.1);
}
.reponses-list {
    margin-left: 30px;
    margin-top: 10px;
    border-left: 2px solid var(--orange-light);
    padding-left: 15px;
}
.reponse-item {
    background: #fefaf5;
    border-radius: 16px;
    padding: 10px 15px;
    margin-bottom: 10px;
}
.reponse-header {
    display: flex;
    gap: 15px;
    align-items: center;
    font-size: 0.8rem;
    margin-bottom: 6px;
}
.reponse-contenu {
    font-size: 0.85rem;
}
.reply-input-area {
    margin-top: 10px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
.reply-input-area textarea {
    flex: 1;
    padding: 8px;
    border-radius: 20px;
    border: 1px solid var(--border);
}
.submit-reply {
    background: var(--orange);
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 30px;
    cursor: pointer;
}
.comment-separator {
    margin: 20px 0;
    border-color: var(--border);
}
 
.badge-notif {
    background: var(--orange);
    color: white;
    border-radius: 50%;
    padding: 2px 7px;
    font-size: 0.7rem;
    font-weight: bold;
    margin-left: 5px;
    display: inline-block;
    animation: pulse-badge 1.5s infinite;
}
@keyframes pulse-badge {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.2); }
}
.mc-card {
    border-left: 3px solid var(--orange-light);
}
.likes-display {
    font-size: 0.85rem;
    color: var(--muted);
    padding: 4px 12px;
    background: rgba(255,107,53,0.06);
    border-radius: 30px;
}
.toggle-mc-replies i {
    transition: transform 0.2s;
}
.toggle-mc-replies.open i {
    transform: rotate(180deg);
}
/* Modales d'authentification (identiques à service.php / faq.php) */
.auth-modal {
    position: fixed;
    inset: 0;
    background: rgba(26,18,8,0.55);
    backdrop-filter: blur(8px);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 2000;
}
.auth-modal.show { display: flex; }
.auth-box {
    background: white;
    padding: 44px 40px;
    border-radius: 32px;
    width: 480px;
    max-width: 95%;
    position: relative;
    text-align: center;
    animation: modalIn 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.close-auth {
    position: absolute;
    top: 18px;
    right: 22px;
    font-size: 1.4rem;
    cursor: pointer;
    color: var(--muted);
    transition: color 0.2s;
    line-height: 1;
}
.close-auth:hover { color: var(--dark); }
.auth-box h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.6rem;
    font-weight: 900;
    color: var(--dark);
    margin-bottom: 24px;
}
.auth-box h2 span { color: var(--orange); }
.auth-box input {
    width: 100%;
    padding: 14px 18px;
    margin-bottom: 12px;
    border: 2px solid #EDE8E2;
    border-radius: 16px;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.95rem;
    color: var(--dark);
    outline: none;
    transition: border-color 0.2s;
    background: white;
}
.auth-box input:focus { border-color: var(--orange); }
.auth-btn {
    width: 100%;
    padding: 15px;
    border-radius: 50px;
    border: none;
    background: var(--orange);
    color: white;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    margin-top: 8px;
    transition: all 0.25s;
    box-shadow: 0 6px 20px rgba(255,107,53,0.3);
}
.auth-btn:hover {
    background: var(--orange-deep);
    transform: translateY(-1px);
}
.auth-footer {
    margin-top: 18px;
    font-size: 0.85rem;
    color: var(--muted);
}
.auth-footer a {
    color: var(--orange);
    font-weight: 600;
    text-decoration: none;
}
/* Modal confirmation déconnexion */
.modal-confirm {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(26, 18, 8, 0.7);
    backdrop-filter: blur(8px);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 3000;
}
.modal-confirm.show {
    display: flex;
    animation: fadeInModal 0.2s ease;
}
.modal-confirm-content {
    background: white;
    border-radius: 32px;
    padding: 40px 36px;
    max-width: 400px;
    width: 90%;
    text-align: center;
    animation: slideUpModal 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 25px 50px rgba(0,0,0,0.2);
    border: 1px solid var(--border);
}
@keyframes fadeInModal {
    from { opacity: 0; }
    to { opacity: 1; }
}
@keyframes slideUpModal {
    from { transform: translateY(30px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
.modal-confirm-icon {
    font-size: 3.5rem;
    color: var(--orange);
    margin-bottom: 16px;
}
.modal-confirm-content h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.7rem;
    font-weight: 900;
    color: var(--dark);
    margin-bottom: 12px;
}
.modal-confirm-content p {
    color: var(--muted);
    font-size: 1rem;
    margin-bottom: 28px;
}
.modal-confirm-buttons {
    display: flex;
    gap: 16px;
    justify-content: center;
}
.btn-confirm-no, .btn-confirm-yes {
    padding: 12px 28px;
    border-radius: 60px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    font-size: 0.9rem;
    border: none;
    cursor: pointer;
    transition: all 0.2s;
}
.btn-confirm-no {
    background: #f1f5f9;
    color: #4a5568;
}
.btn-confirm-no:hover {
    background: #e2e8f0;
    transform: translateY(-2px);
}
.btn-confirm-yes {
    background: var(--orange);
    color: white;
    box-shadow: 0 4px 12px rgba(255,107,53,0.3);
}
.btn-confirm-yes:hover {
    background: var(--orange-deep);
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(255,107,53,0.4);
}
@media (max-width: 480px) {
    .modal-confirm-content { padding: 30px 20px; }
    .modal-confirm-buttons { flex-direction: column; gap: 10px; }
}
</style>
</head>
<body>
 
<div class="cursor-glow" id="cursorGlow"></div>
 
<header class="navbar" id="navbar">
    <a class="logo" href="index.php">Domi<span>Serv</span></a>
    <ul class="nav-links">
        <li><a href="index.php">Accueil</a></li>
        <li><a href="faq.php">FAQ</a></li>
        <li><a href="contact.php">Contact</a></li>
        <li>
            <a href="messagerie.php">
                Mes messages
                <?php if($nb_non_lus > 0): ?>
                    <span class="badge-msg"><?php echo $nb_non_lus; ?></span>
                <?php endif; ?>
            </a>
        </li>
    </ul>
    <button class="btn-logout" id="logoutBtn">Déconnexion</button>
</header>
 
<div class="container">
    <div class="add-buttons">
        <button class="btn-add-offre" onclick="window.location.href='choisir_service.php?type=offre'">+ Ajouter une offre</button>
        <button class="btn-add-demande" onclick="window.location.href='choisir_service.php?type=demande'">📝 Ajouter une demande</button>
    </div>
 
    <div class="profile-card">
        <div class="profile-header">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($_SESSION['user']['nom'], 0, 1)); ?>
            </div>
            <div class="profile-info">
                <h1>
                    <?php echo htmlspecialchars($_SESSION['user']['nom']); ?>
                    <span class="profile-badge">
                        <?php echo $stats['note_moyenne'] ? '<i class="fas fa-star"></i> ' . round($stats['note_moyenne'], 1) : '<i class="fas fa-star"></i> Nouveau'; ?>
                    </span>
                </h1>
                <div class="profile-details">
                    <div class="profile-detail-item"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($_SESSION['user']['email']); ?></div>
                    <div class="profile-detail-item"><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($_SESSION['user']['telephone']); ?></div>
                    <div class="profile-detail-item"><i class="fas fa-calendar-alt"></i> Membre depuis <?php echo date('d/m/Y'); ?></div>
                </div>
            </div>
        </div>
    </div>
 
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-bullhorn"></i></div>
            <div class="stat-number"><?php echo $stats['total_offres']; ?></div>
            <div class="stat-label">Offres</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-hand-holding-heart"></i></div>
            <div class="stat-number"><?php echo $stats['total_demandes']; ?></div>
            <div class="stat-label">Demandes</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-star"></i></div>
            <div class="stat-number"><?php echo $stats['total_avis_recus']; ?></div>
            <div class="stat-label">Avis reçus</div>
            <?php if($stats['total_commentaires'] > 0): ?>
                <div class="comment-stat">💬 <?php echo $stats['total_commentaires']; ?> commentaire(s)</div>
            <?php endif; ?>
        </div>
    </div>
 
    <div class="tabs-container">
        <div class="tabs-header">
            <button class="tab-btn active" onclick="showTab('offres')"><i class="fas fa-list-ul"></i> Mes offres <span>(<?php echo count($offres); ?>)</span></button>
            <button class="tab-btn" onclick="showTab('demandes')"><i class="fas fa-clipboard-list"></i> Mes demandes <span>(<?php echo count($demandes); ?>)</span></button>
            <button class="tab-btn" onclick="showTab('commentaires')"><i class="fas fa-comments"></i> Commentaires reçus <span>(<?php echo count($commentaires_recus); ?>)</span></button>
            <button class="tab-btn" onclick="showTab('mes_commentaires')"><i class="fas fa-comment-dots"></i> Mes commentaires <span>(<?php echo count($mes_commentaires); ?>)</span><?php if(count($mes_commentaires) > 0): $total_rep = array_sum(array_column($mes_commentaires, 'reponses_count')); if($total_rep > 0): ?> <span class="badge-notif"><?php echo $total_rep; ?></span><?php endif; endif; ?></span></button>
        </div>
 
        <!-- Offres -->
        <div class="tab-pane active" id="offresTab">
            <?php if(empty($offres)): ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-bullhorn"></i></div><p>Aucune offre publiée</p></div>
            <?php else: foreach($offres as $offre): $note = round($offre['note_moyenne'],1); ?>
                <div class="annonce-card" data-note="<?php echo $note; ?>" data-tarif="<?php echo $offre['tarif']; ?>" onclick="viewAnnonce(<?php echo $offre['id']; ?>, 'offre', '<?php echo $offre['service_nom']; ?>')">
                    <div class="annonce-info">
                        <div class="annonce-title"><?php echo htmlspecialchars($offre['specialite_nom']); ?> <span class="annonce-badge"><?php echo ucfirst($offre['service_nom']); ?></span></div>
                        <div class="annonce-details">
                            <span class="detail-chip"><i class="fas fa-chart-line"></i> <?php echo $offre['experience']; ?></span>
                            <span class="detail-chip"><i class="fas fa-coins"></i> <?php echo number_format($offre['tarif'],0,',',' '); ?> DA</span>
                            <span class="detail-chip"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($offre['wilaya']); ?>, <?php echo htmlspecialchars($offre['commune']); ?></span>
                            <span class="detail-chip"><i class="fas fa-calendar-day"></i> <?php echo date('d/m/Y', strtotime($offre['date_creation'])); ?></span>
                        </div>
                        <div class="annonce-rating">
                            <?php if($offre['nb_avis']>0): ?>
                                <?php for($i=1;$i<=5;$i++) echo '<span class="star">'.($i<=round($note)?'★':'☆').'</span>'; ?>
                                <span style="margin-left:4px;color:var(--muted);">(<?php echo $offre['nb_avis']; ?> avis)</span>
                            <?php endif; ?>
                                <button class="toggle-comments-mc-btn" onclick="event.stopPropagation(); toggleCommentsMC(<?php echo $offre['id']; ?>, this)" title="Voir les commentaires">
                                    <i class="fas fa-comment-dots"></i> Commentaires
                                    <?php if($offre['nb_commentaires'] > 0): ?><span class="mc-ccount"><?php echo $offre['nb_commentaires']; ?></span><?php endif; ?>
                                </button>
                        </div>
                    </div>
                    <div class="annonce-actions" onclick="event.stopPropagation();">
                        <button class="action-btn edit" onclick="editAnnonce(<?php echo $offre['id']; ?>, 'offre')"><i class="fas fa-edit"></i> Modifier</button>
                        <button class="action-btn delete" onclick="deleteAnnonce(<?php echo $offre['id']; ?>, 'offre')"><i class="fas fa-trash-alt"></i> Supprimer</button>
                    </div>
                </div>
                <div class="mc-comment-zone" id="mc-czone-<?php echo $offre['id']; ?>" style="display:none;" onclick="event.stopPropagation()">
                    <div class="mc-comment-input">
                        <textarea id="mc-comment-<?php echo $offre['id']; ?>" placeholder="Laissez un commentaire sur cette offre..."></textarea>
                        <button onclick="addCommentMC(<?php echo $offre['id']; ?>, this)"><i class="fas fa-paper-plane"></i> Envoyer</button>
                    </div>
                    <div class="mc-comments-list" id="mc-comments-<?php echo $offre['id']; ?>"></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
 
        <!-- Demandes -->
        <div class="tab-pane" id="demandesTab">
            <?php if(empty($demandes)): ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-clipboard-list"></i></div><p>Aucune demande publiée</p></div>
            <?php else: foreach($demandes as $demande): ?>
                <div class="annonce-card" data-note="0" data-tarif="<?php echo $demande['tarif']; ?>" onclick="viewAnnonce(<?php echo $demande['id']; ?>, 'demande', '<?php echo $demande['service_nom']; ?>')">
                    <div class="annonce-info">
                        <div class="annonce-title"><?php echo htmlspecialchars($demande['specialite_nom']); ?> <span class="annonce-badge"><?php echo ucfirst($demande['service_nom']); ?></span></div>
                        <div class="annonce-details">
                            <span class="detail-chip"><i class="fas fa-chart-line"></i> <?php echo $demande['experience']; ?></span>
                            <span class="detail-chip"><i class="fas fa-coins"></i> <?php echo number_format($demande['tarif'],0,',',' '); ?> DA</span>
                            <span class="detail-chip"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($demande['wilaya']); ?>, <?php echo htmlspecialchars($demande['commune']); ?></span>
                            <span class="detail-chip"><i class="fas fa-calendar-day"></i> <?php echo date('d/m/Y', strtotime($demande['date_creation'])); ?></span>
                        </div>
                    </div>
                    <div class="annonce-actions" onclick="event.stopPropagation();">
                        <button class="action-btn edit" onclick="editAnnonce(<?php echo $demande['id']; ?>, 'demande')"><i class="fas fa-edit"></i> Modifier</button>
                        <button class="action-btn delete" onclick="deleteAnnonce(<?php echo $demande['id']; ?>, 'demande')"><i class="fas fa-trash-alt"></i> Supprimer</button>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
 
        <!-- Commentaires reçus -->
        <div class="tab-pane" id="commentairesTab">
            <?php if(empty($commentaires_recus)): ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-comment-dots"></i></div><p>Aucun commentaire reçu pour le moment.</p></div>
            <?php else: foreach($commentaires_recus as $comment): ?>
                <div class="comment-card" data-id="<?php echo $comment['evaluation_id']; ?>" onclick="window.location.href='service.php?type=<?php echo urlencode($comment['service_nom']); ?>&annonce_id=<?php echo $comment['annonce_id']; ?>&type_annonce=<?php echo $comment['annonce_type']; ?>'" style="cursor:pointer;" title="Voir l'annonce">
                    <div class="comment-header">
                        <div class="comment-author"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($comment['auteur_nom']); ?>
                            <?php if($comment['note'] > 0): ?><span class="comment-note"><i class="fas fa-star" style="color:#f59e0b;"></i> <?php echo $comment['note']; ?>/5</span><?php endif; ?>
                        </div>
                        <div class="comment-date"><?php echo date('d/m/Y H:i', strtotime($comment['date_creation'])); ?>
                            <span style="margin-left:8px;font-size:0.7rem;color:var(--orange);font-weight:600;"><i class="fas fa-external-link-alt"></i> Voir l'annonce</span>
                        </div>
                    </div>
                    <div class="comment-annonce-info">
                        <span class="detail-chip"><i class="fas fa-tag"></i> <?php echo ucfirst($comment['annonce_type']); ?> : <?php echo htmlspecialchars($comment['specialite_nom']); ?> (<?php echo htmlspecialchars($comment['service_nom']); ?>)</span>
                    </div>
                    <div class="comment-text"><?php echo nl2br(htmlspecialchars($comment['commentaire'])); ?></div>
                    <div class="comment-actions-bar" onclick="event.stopPropagation()">
                        <button class="like-btn comment-like" data-id="<?php echo $comment['evaluation_id']; ?>">❤️ <span class="like-count"><?php echo $comment['likes_count']; ?></span></button>
                        <button class="reply-btn" data-id="<?php echo $comment['evaluation_id']; ?>">💬 Répondre <span class="reply-count">(<?php echo $comment['reponses_count']; ?>)</span></button>
                    </div>
                    <div class="reponses-list" id="reponses-<?php echo $comment['evaluation_id']; ?>" onclick="event.stopPropagation()">
                        <?php foreach($comment['reponses'] as $reponse): ?>
                            <div class="reponse-item" data-reponse-id="<?php echo $reponse['id']; ?>">
                                <div class="reponse-header"><strong><?php echo htmlspecialchars($reponse['auteur_nom']); ?></strong> <span class="reponse-date"><?php echo date('d/m/Y H:i', strtotime($reponse['date_creation'])); ?></span>
                                    <button class="like-reponse" data-id="<?php echo $reponse['id']; ?>">❤️ <span><?php echo $reponse['likes_count']; ?></span></button>
                                </div>
                                <div class="reponse-contenu"><?php echo nl2br(htmlspecialchars($reponse['contenu'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="reply-input-area" id="reply-area-<?php echo $comment['evaluation_id']; ?>" style="display:none;" onclick="event.stopPropagation()">
                        <textarea id="reply-text-<?php echo $comment['evaluation_id']; ?>" placeholder="Votre réponse..." rows="2"></textarea>
                        <button class="submit-reply" data-id="<?php echo $comment['evaluation_id']; ?>">Envoyer la réponse</button>
                    </div>
                </div>
                <hr class="comment-separator">
            <?php endforeach; endif; ?>
        </div>
 
        <!-- Mes commentaires écrits -->
        <div class="tab-pane" id="mes_commentairesTab">
            <?php if(empty($mes_commentaires)): ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-comment-dots"></i></div><p>Vous n'avez pas encore écrit de commentaire.</p></div>
            <?php else: foreach($mes_commentaires as $mc): ?>
                <div class="comment-card mc-card" data-id="<?php echo $mc['evaluation_id']; ?>">
                    <div class="comment-header">
                        <div class="comment-author"><i class="fas fa-user-circle"></i> Sur l'annonce de <strong><?php echo htmlspecialchars($mc['proprietaire_nom']); ?></strong>
                            <?php if($mc['note'] > 0): ?><span class="comment-note"><i class="fas fa-star" style="color:#f59e0b;"></i> <?php echo $mc['note']; ?>/5</span><?php endif; ?>
                        </div>
                        <div class="comment-date"><?php echo date('d/m/Y H:i', strtotime($mc['date_creation'])); ?></div>
                    </div>
                    <div class="comment-annonce-info">
                        <span class="detail-chip"><i class="fas fa-tag"></i> <?php echo ucfirst($mc['annonce_type']); ?> : <?php echo htmlspecialchars($mc['specialite_nom']); ?> (<?php echo htmlspecialchars($mc['service_nom']); ?>)</span>
                    </div>
                    <div class="comment-text"><?php echo nl2br(htmlspecialchars($mc['commentaire'])); ?></div>
                    <div class="comment-actions-bar">
                        <span class="likes-display">❤️ <?php echo $mc['likes_count']; ?> like(s)</span>
                        <?php if($mc['reponses_count'] > 0): ?>
                            <button class="reply-btn toggle-mc-replies" data-id="<?php echo $mc['evaluation_id']; ?>">💬 <?php echo $mc['reponses_count']; ?> réponse(s) <i class="fas fa-chevron-down"></i></button>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:0.82rem;">Aucune réponse encore</span>
                        <?php endif; ?>
                    </div>
                    <?php if(!empty($mc['reponses'])): ?>
                    <div class="reponses-list mc-replies" id="mc-reponses-<?php echo $mc['evaluation_id']; ?>" style="display:none;">
                        <?php foreach($mc['reponses'] as $rep): ?>
                            <div class="reponse-item">
                                <div class="reponse-header"><strong><?php echo htmlspecialchars($rep['auteur_nom']); ?></strong> <span class="reponse-date"><?php echo date('d/m/Y H:i', strtotime($rep['date_creation'])); ?></span>
                                    <button class="like-reponse" data-id="<?php echo $rep['id']; ?>">❤️ <span><?php echo $rep['likes_count']; ?></span></button>
                                </div>
                                <div class="reponse-contenu"><?php echo nl2br(htmlspecialchars($rep['contenu'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <hr class="comment-separator">
            <?php endforeach; endif; ?>
        </div>
    </div>
 
    <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Retour à l'accueil</a>
</div>
 
<!-- ===== MODALES D'AUTHENTIFICATION (comme sur les autres pages) ===== -->
<div class="auth-modal" id="loginModal">
    <div class="auth-box">
        <span class="close-auth" id="closeLogin">&times;</span>
        <h2>Connexion</h2>
        <form id="loginForm">
            <input type="email" id="loginEmail" placeholder="Email" required>
            <input type="password" id="loginPassword" placeholder="Mot de passe" required>
            <button type="submit" class="auth-btn">Se connecter</button>
        </form>
        <div class="auth-footer">Pas encore de compte ? <a href="#" id="switchToRegister">Créer un compte</a></div>
    </div>
</div>
 
<div class="auth-modal" id="registerModal">
    <div class="auth-box">
        <span class="close-auth" id="closeRegister">&times;</span>
        <h2>Créer un compte</h2>
        <form id="registerForm">
            <input type="text" id="registerNom" placeholder="Nom" required>
            <input type="text" id="registerPrenom" placeholder="Prénom" required>
            <input type="tel" id="registerTelephone" placeholder="Téléphone (ex: 0612345678)" required>
            <input type="email" id="registerEmail" placeholder="Email (@gmail.com ou @yahoo.fr)" required>
            <input type="password" id="registerPassword" placeholder="Mot de passe (8+ car., maj., chiffre, symbole)" required>
            <input type="password" id="registerConfirmPassword" placeholder="Confirmer le mot de passe" required>
            <button type="submit" class="auth-btn">Créer mon compte</button>
        </form>
        <div class="auth-footer">Déjà un compte ? <a href="#" id="switchToLogin">Se connecter</a></div>
    </div>
</div>
 
<!-- ===== MODALE DE CONFIRMATION DÉCONNEXION ===== -->
<div class="modal-confirm" id="logoutConfirmModal">
    <div class="modal-confirm-content">
        <div class="modal-confirm-icon"><i class="fas fa-sign-out-alt"></i></div>
        <h3>Déconnexion</h3>
        <p>Voulez-vous vraiment vous déconnecter ?</p>
        <div class="modal-confirm-buttons">
            <button class="btn-confirm-no" id="cancelLogoutBtn">Annuler</button>
            <button class="btn-confirm-yes" id="confirmLogoutBtn">Oui, déconnecter</button>
        </div>
    </div>
</div>
 
<script>
// ===== ONGLETS =====
function showTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('active'));
    if(tab === 'offres') {
        document.getElementById('offresTab').classList.add('active');
        document.querySelector('.tabs-header button:first-child').classList.add('active');
    } else if(tab === 'demandes') {
        document.getElementById('demandesTab').classList.add('active');
        document.querySelector('.tabs-header button:nth-child(2)').classList.add('active');
    } else if(tab === 'commentaires') {
        document.getElementById('commentairesTab').classList.add('active');
        document.querySelector('.tabs-header button:nth-child(3)').classList.add('active');
    } else if(tab === 'mes_commentaires') {
        document.getElementById('mes_commentairesTab').classList.add('active');
        document.querySelector('.tabs-header button:nth-child(4)').classList.add('active');
    }
}
 
function viewAnnonce(id, type, serviceNom) { 
    if(!serviceNom||serviceNom==='undefined') serviceNom='travaux'; 
    window.location.href=`service.php?type=${serviceNom}&annonce_id=${id}&type_annonce=${type}`; 
}
 
// ===== ÉDITION ANNONCE (inchangée) =====
let editCurrentDate = new Date(), editSelectedDays = [];
const communesListEdit = <?php echo json_encode($communes_list); ?>;
const allSpecialites = <?php echo json_encode(array_map(fn($s) => ['id'=>$s['id'],'nom'=>$s['nom'],'service_id'=>$s['service_id']], $all_specialites)); ?>;
 
function editAnnonce(id, type) {
    fetch(`get_annonce.php?id=${id}&type=${type}`).then(r=>r.json()).then(data=>{
        if(data.success){
            document.getElementById('edit_id').value = data.annonce.id;
            document.getElementById('edit_type').value = data.annonce.type;
            const serviceId = parseInt(data.annonce.service_id);
            document.getElementById('edit_service').value = serviceId;
            const selSpec = document.getElementById('edit_specialite');
            selSpec.innerHTML = '<option value="">Choisir une spécialité</option>';
            allSpecialites.filter(s => s.service_id === serviceId).forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.nom;
                if(s.id == data.annonce.specialite_id) opt.selected = true;
                selSpec.appendChild(opt);
            });
            document.getElementById('edit_experience').value = data.annonce.experience;
            document.getElementById('edit_tarif').value = data.annonce.tarif;
            document.getElementById('edit_wilaya').value = data.annonce.wilaya;
            document.getElementById('edit_description').value = data.annonce.description||'';
            if(data.annonce.wilaya && communesListEdit[data.annonce.wilaya]){
                const sel = document.getElementById('edit_commune');
                sel.innerHTML = '<option value="">Commune</option>';
                communesListEdit[data.annonce.wilaya].forEach(c=>{ let opt=document.createElement('option'); opt.value=c; opt.textContent=c; if(c===data.annonce.commune) opt.selected=true; sel.appendChild(opt); });
            }
            editSelectedDays = data.annonce.jours ? data.annonce.jours.split(',') : [];
            updateEditCalendar();
            document.getElementById('editModal').classList.add('show');
            document.getElementById('editModalTitle').innerHTML = type==='offre'?'✏️ Modifier l\'offre':'✏️ Modifier la demande';
        } else alert("❌ Erreur: "+data.message);
    }).catch(err=>alert("Erreur de chargement"));
}
 
document.getElementById('edit_service')?.addEventListener('change', function() {
    const serviceId = this.value;
    const selSpec = document.getElementById('edit_specialite');
    selSpec.innerHTML = '<option value="">Choisir une spécialité</option>';
    if(serviceId) {
        allSpecialites.filter(s => s.service_id == serviceId).forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.nom;
            selSpec.appendChild(opt);
        });
    }
});
 
function updateEditCalendar() {
    const monthNames=["Janvier","Février","Mars","Avril","Mai","Juin","Juillet","Août","Septembre","Octobre","Novembre","Décembre"];
    document.getElementById("editCurrentMonthYear").textContent = `${monthNames[editCurrentDate.getMonth()]} ${editCurrentDate.getFullYear()}`;
    const firstDay = new Date(editCurrentDate.getFullYear(), editCurrentDate.getMonth(), 1);
    let startOffset = firstDay.getDay(); if(startOffset===0) startOffset=7; startOffset--;
    const daysInMonth = new Date(editCurrentDate.getFullYear(), editCurrentDate.getMonth()+1, 0).getDate();
    const container = document.getElementById("editCalendarDays"); container.innerHTML="";
    for(let i=0;i<startOffset;i++){ let d=document.createElement("div"); d.className="calendar-day empty"; container.appendChild(d); }
    for(let d=1;d<=daysInMonth;d++){
        let day=document.createElement("div"); day.className="calendar-day"; day.textContent=d;
        const dateStr = `${editCurrentDate.getFullYear()}-${String(editCurrentDate.getMonth()+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
        if(editSelectedDays.includes(dateStr)) day.classList.add("selected");
        day.onclick = ()=>toggleEditDay(dateStr);
        container.appendChild(day);
    }
    updateEditSelectedDaysDisplay();
}
 
function toggleEditDay(dateStr){ 
    const idx=editSelectedDays.indexOf(dateStr); 
    if(idx===-1) editSelectedDays.push(dateStr); 
    else editSelectedDays.splice(idx,1); 
    updateEditCalendar(); 
}
 
function updateEditSelectedDaysDisplay() {
    const disp=document.getElementById("editSelectedDaysDisplay");
    if(editSelectedDays.length===0){ disp.innerHTML='<div style="color:#94a3b8;text-align:center">Aucun jour sélectionné</div>'; return; }
    disp.innerHTML = editSelectedDays.map(date=>{ const [y,m,d]=date.split('-'); return `<span class="selected-day-badge">${d}/${m} <button type="button" onclick="removeEditDay('${date}')">×</button></span>`; }).join('');
}
 
function removeEditDay(dateStr){ editSelectedDays=editSelectedDays.filter(d=>d!==dateStr); updateEditCalendar(); }
 
document.getElementById("editPrevMonth")?.addEventListener("click",()=>{ editCurrentDate.setMonth(editCurrentDate.getMonth()-1); updateEditCalendar(); });
document.getElementById("editNextMonth")?.addEventListener("click",()=>{ editCurrentDate.setMonth(editCurrentDate.getMonth()+1); updateEditCalendar(); });
document.getElementById("edit_wilaya")?.addEventListener("change",function(){
    const sel=document.getElementById("edit_commune"); sel.innerHTML='<option value="">Commune</option>';
    if(communesListEdit[this.value]) communesListEdit[this.value].forEach(c=>{ let opt=document.createElement("option"); opt.value=c; opt.textContent=c; sel.appendChild(opt); });
});
 
function closeEditModal(){ document.getElementById('editModal').classList.remove('show'); }
document.getElementById("closeEdit")?.addEventListener("click",closeEditModal);
window.onclick = (e)=>{ if(e.target.classList.contains('edit-modal')) closeEditModal(); };
 
function submitEdit(){
    const id=document.getElementById('edit_id').value, type=document.getElementById('edit_type').value;
    const service_id = document.getElementById('edit_service').value;
    const specialite_id=document.getElementById('edit_specialite').value;
    const experience=document.getElementById('edit_experience').value;
    const tarif=document.getElementById('edit_tarif').value;
    const wilaya=document.getElementById('edit_wilaya').value;
    const commune=document.getElementById('edit_commune').value;
    const description=document.getElementById('edit_description').value;
    if(!service_id || !specialite_id || !experience || !tarif || !wilaya || !commune){ alert("Tous les champs obligatoires"); return; }
    if(editSelectedDays.length===0){ alert("Sélectionnez au moins un jour"); return; }
    fetch("modifier_annonce.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({id,type,service_id,specialite_id,experience,tarif,wilaya,commune,jours:editSelectedDays,description})})
    .then(r=>r.json()).then(result=>{ if(result.success){ alert("✅ Annonce modifiée !"); closeEditModal(); location.reload(); } else alert("❌ "+result.message); });
}
 
function deleteAnnonce(id,type){
    if(confirm("Supprimer cette annonce ?"))
        fetch("supprimer_annonce.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({id,type})})
        .then(r=>r.json()).then(data=>{ if(data.success){ alert("✅ Supprimée"); location.reload(); } else alert("❌ "+data.message); });
}
 
// ===== GESTION DES COMMENTAIRES REÇUS (likes, réponses) =====
document.querySelectorAll('.like-btn.comment-like').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        const commentId = this.dataset.id;
        const likeSpan = this.querySelector('.like-count');
        fetch('like_commentaire.php', {method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({commentaire_id:commentId})})
        .then(res=>res.json()).then(data=>{ if(data.success) likeSpan.textContent=data.nb_likes; else alert('Erreur: '+data.message); });
    });
});
 
document.querySelectorAll('.reply-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        const commentId = this.dataset.id;
        const area = document.getElementById(`reply-area-${commentId}`);
        if(!area) return;
        const isOpen = area.style.display === 'flex';
        area.style.display = isOpen ? 'none' : 'flex';
        if(!isOpen) {
            area.querySelector('textarea')?.focus();
            area.scrollIntoView({behavior:'smooth', block:'nearest'});
        }
    });
});
 
document.querySelectorAll('.submit-reply').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        const commentId = this.dataset.id;
        const textarea = document.getElementById(`reply-text-${commentId}`);
        const contenu = textarea.value.trim();
        if(!contenu){ alert("Veuillez écrire une réponse"); return; }
        const origText = this.textContent;
        this.disabled = true; this.textContent = 'Envoi...';
        fetch('ajouter_reponse.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({commentaire_parent_id:commentId,contenu:contenu})})
        .then(res=>res.json()).then(data=>{
            if(data.success){
                const reponsesList = document.getElementById(`reponses-${commentId}`);
                if(reponsesList){
                    const div = document.createElement('div');
                    div.className = 'reponse-item new-reply';
                    div.innerHTML = `
                        <div class="reponse-header">
                            <strong><?php echo htmlspecialchars($_SESSION['user']['nom']); ?></strong>
                            <span class="reponse-date">À l'instant</span>
                            <button class="like-reponse" data-id="${data.reponse_id || ''}">❤️ <span>0</span></button>
                        </div>
                        <div class="reponse-contenu">${contenu.replace(/</g,'&lt;').replace(/>/g,'&gt;')}</div>`;
                    reponsesList.appendChild(div);
                    div.querySelector('.like-reponse')?.addEventListener('click', function(){
                        const rid = this.dataset.id; if(!rid) return;
                        const sp = this.querySelector('span');
                        fetch('like_reponse.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({reponse_id:rid})})
                        .then(r=>r.json()).then(d=>{ if(d.success) sp.textContent=d.nb_likes; });
                    });
                }
                const replyBtn = document.querySelector(`.reply-btn[data-id="${commentId}"] .reply-count`);
                if(replyBtn){
                    const cur = parseInt(replyBtn.textContent.replace(/\D/g,'')) || 0;
                    replyBtn.textContent = `(${cur + 1})`;
                }
                textarea.value = '';
                document.getElementById(`reply-area-${commentId}`).style.display = 'none';
            } else {
                alert("Erreur: "+data.message);
            }
            this.disabled = false; this.textContent = origText;
        }).catch(()=>{ this.disabled=false; this.textContent=origText; alert("Erreur réseau"); });
    });
});
 
document.querySelectorAll('.like-reponse').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        const reponseId = this.dataset.id;
        const likeSpan = this.querySelector('span');
        fetch('like_reponse.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({reponse_id:reponseId})})
        .then(res=>res.json()).then(data=>{ if(data.success) likeSpan.textContent=data.nb_likes; else alert('Erreur: '+data.message); });
    });
});
document.querySelectorAll('.toggle-mc-replies').forEach(btn => {
    btn.addEventListener('click', function() {
        const commentId = this.dataset.id;
        const reponsesList = document.getElementById(`mc-reponses-${commentId}`);
        if(!reponsesList) return;
        const isOpen = reponsesList.style.display === 'block';
        reponsesList.style.display = isOpen ? 'none' : 'block';
        this.classList.toggle('open', !isOpen);
    });
});
 
// ===== COMMENTAIRES INLINE SUR MES OFFRES =====
function escHtmlMC(str) { if (!str) return ''; return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
 
function toggleCommentsMC(annonceId, btn) {
    event.stopPropagation();
    const zone = document.getElementById(`mc-czone-${annonceId}`);
    if(!zone) return;
    const isOpen = zone.style.display !== 'none';
    if(isOpen) {
        zone.style.display = 'none';
        btn.classList.remove('open');
    } else {
        zone.style.display = 'block';
        btn.classList.add('open');
        if(!btn.dataset.loaded) {
            loadCommentsMC(annonceId);
            btn.dataset.loaded = '1';
        }
        setTimeout(() => zone.scrollIntoView({behavior:'smooth', block:'nearest'}), 100);
    }
}
 
function loadCommentsMC(annonceId) {
    fetch(`get_all_commentaires.php?id=${annonceId}`).then(res=>res.json()).then(data=>{
        const container = document.getElementById(`mc-comments-${annonceId}`);
        if(container){
            if(data.commentaires && data.commentaires.length>0) container.innerHTML = data.commentaires.map(c=>renderCommentMC(c, annonceId)).join('');
            else container.innerHTML = '<div style="text-align:center;color:var(--muted);padding:12px;font-size:0.82rem;">Aucun commentaire pour le moment</div>';
            attachMCEvents(annonceId);
        }
    });
}
 
function renderCommentMC(comment, annonceId) {
    const currentUserId = <?php echo $_SESSION['user']['id']; ?>;
    const isAuthor = parseInt(currentUserId) === parseInt(comment.auteur_id);
    function renderReplyMC(r) {
        const isReplyAuthor = parseInt(currentUserId) === parseInt(r.auteur_id);
        const replyEdit = isReplyAuthor ? ('<div class="mc-inline-edit" id="mc-redit-'+r.id+'" style="display:none;"><textarea id="mc-redit-ta-'+r.id+'">'+escHtmlMC(r.contenu)+'</textarea><div class="mc-edit-actions"><button class="mc-save-btn" onclick="saveMCReplyEdit('+r.id+','+comment.id+','+annonceId+')">✅ Enregistrer</button><button class="mc-cancel-btn" onclick="toggleMCReplyEdit('+r.id+')">✖ Annuler</button></div></div>') : '';
        return '<div class="mc-comment-item reply" data-rid="'+r.id+'"><div class="mc-ci-header"><span class="mc-ci-author">'+escHtmlMC(r.auteur)+'</span><span class="mc-ci-date">'+r.date+'</span><div style="display:flex;gap:6px;align-items:center;"><button class="mc-like" onclick="likeMCReponse('+r.id+','+comment.id+','+annonceId+')">❤️ '+(r.likes||0)+'</button>'+(isReplyAuthor?'<button class="mc-edit-btn" onclick="toggleMCReplyEdit('+r.id+')">✏️</button><button class="mc-del-btn" onclick="deleteMCReply('+r.id+','+comment.id+','+annonceId+')">🗑️</button>':'')+'</div></div><div class="mc-ci-text" id="mc-rtext-'+r.id+'">'+escHtmlMC(r.contenu)+'</div>'+replyEdit+'</div>';
    }
    const repliesHtml = (comment.reponses && comment.reponses.length>0) ? comment.reponses.map(r=>renderReplyMC(r)).join('') : '';
    const editZone = isAuthor ? ('<div class="mc-inline-edit" id="mc-cedit-'+comment.id+'" style="display:none;"><textarea id="mc-cedit-ta-'+comment.id+'">'+escHtmlMC(comment.commentaire)+'</textarea><div class="mc-edit-actions"><button class="mc-save-btn" onclick="saveMCCommentEdit('+comment.id+','+annonceId+')">✅ Enregistrer</button><button class="mc-cancel-btn" onclick="toggleMCCommentEdit('+comment.id+')">✖ Annuler</button></div></div>') : '';
    return '<div class="mc-comment-item" data-cid="'+comment.id+'"><div class="mc-ci-header"><span class="mc-ci-author">'+escHtmlMC(comment.auteur)+'</span><span class="mc-ci-date">'+comment.date+'</span></div><div class="mc-ci-text" id="mc-ctext-'+comment.id+'">'+escHtmlMC(comment.commentaire)+'</div>'+editZone+'<div class="mc-ci-actions"><button class="mc-like" data-cid="'+comment.id+'" data-aid="'+annonceId+'">❤️ '+(comment.likes||0)+'</button><button class="mc-reply-btn" data-cid="'+comment.id+'">💬 Répondre</button>'+(isAuthor?'<button class="mc-edit-btn" onclick="toggleMCCommentEdit('+comment.id+')">✏️ Modifier</button><button class="mc-del-btn" data-delete-cid="'+comment.id+'" data-aid="'+annonceId+'">🗑️</button>':'')+'</div><div class="mc-reply-zone" id="mc-rzone-'+comment.id+'"><textarea id="mc-rtext-'+comment.id+'" placeholder="Votre réponse..."></textarea><button data-send-reply="'+comment.id+'" data-aid="'+annonceId+'">Envoyer</button></div>'+repliesHtml+'</div>';
}
 
function attachMCEvents(annonceId) {
    const container = document.getElementById(`mc-comments-${annonceId}`);
    if(!container) return;
    container.querySelectorAll('.mc-like[data-cid]').forEach(btn=>{
        btn.addEventListener('click', function(){
            fetch('like_commentaire.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({commentaire_id:this.dataset.cid})})
            .then(r=>r.json()).then(d=>{ if(d.success) this.textContent='❤️ '+d.nb_likes; });
        });
    });
    container.querySelectorAll('.mc-reply-btn').forEach(btn=>{
        btn.addEventListener('click', function(){
            const zone = document.getElementById(`mc-rzone-${this.dataset.cid}`);
            if(zone) zone.style.display = zone.style.display === 'flex' ? 'none' : 'flex';
        });
    });
    container.querySelectorAll('[data-send-reply]').forEach(btn=>{
        btn.addEventListener('click', function(){
            const commentId = this.dataset.sendReply;
            const aid = this.dataset.aid;
            const text = document.getElementById(`mc-rtext-${commentId}`).value.trim();
            if(!text){ alert('Écrivez une réponse'); return; }
            fetch('ajouter_reponse.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({commentaire_parent_id:commentId,contenu:text})})
            .then(r=>r.json()).then(d=>{ if(d.success) loadCommentsMC(aid); else alert('Erreur: '+d.message); });
        });
    });
    container.querySelectorAll('[data-delete-cid]').forEach(btn=>{
        btn.addEventListener('click', function(){
            if(!confirm('Supprimer ce commentaire ?')) return;
            fetch('supprimer_commentaire.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({commentaire_id:this.dataset.deleteCid})})
            .then(r=>r.json()).then(d=>{ if(d.success) loadCommentsMC(this.dataset.aid); else alert('Erreur: '+d.message); });
        });
    });
}
 
function toggleMCCommentEdit(cid) {
    const textEl = document.getElementById(`mc-ctext-${cid}`);
    const editEl = document.getElementById(`mc-cedit-${cid}`);
    if(!textEl||!editEl) return;
    const isEditing = editEl.style.display !== 'none';
    textEl.style.display = isEditing ? 'block' : 'none';
    editEl.style.display = isEditing ? 'none' : 'block';
    if(!isEditing) document.getElementById(`mc-cedit-ta-${cid}`)?.focus();
}
function saveMCCommentEdit(cid, annonceId) {
    const txt = document.getElementById(`mc-cedit-ta-${cid}`)?.value.trim();
    if(!txt){ alert('Le commentaire ne peut pas être vide'); return; }
    fetch('modifier_commentaire.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({commentaire_id:cid,commentaire:txt})})
    .then(r=>r.json()).then(d=>{ if(d.success) loadCommentsMC(annonceId); else alert('Erreur: '+d.message); });
}
function toggleMCReplyEdit(rid) {
    const textEl = document.getElementById(`mc-rtext-${rid}`);
    const editEl = document.getElementById(`mc-redit-${rid}`);
    if(!textEl||!editEl) return;
    const isEditing = editEl.style.display !== 'none';
    textEl.style.display = isEditing ? 'block' : 'none';
    editEl.style.display = isEditing ? 'none' : 'block';
    if(!isEditing) document.getElementById(`mc-redit-ta-${rid}`)?.focus();
}
function saveMCReplyEdit(rid, parentId, annonceId) {
    const txt = document.getElementById(`mc-redit-ta-${rid}`)?.value.trim();
    if(!txt){ alert('La réponse ne peut pas être vide'); return; }
    fetch('modifier_reponse.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({reponse_id:rid,contenu:txt})})
    .then(r=>r.json()).then(d=>{ if(d.success) loadCommentsMC(annonceId); else alert('Erreur: '+d.message); });
}
function deleteMCReply(rid, parentId, annonceId) {
    if(!confirm('Supprimer cette réponse ?')) return;
    fetch('supprimer_reponse.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({reponse_id:rid})})
    .then(r=>r.json()).then(d=>{ if(d.success) loadCommentsMC(annonceId); else alert('Erreur: '+d.message); });
}
function addCommentMC(annonceId, btn) {
    const text = document.getElementById(`mc-comment-${annonceId}`).value.trim();
    if(!text){ alert('Écrivez un commentaire'); return; }
    btn.disabled = true; btn.innerHTML = 'Envoi...';
    fetch('ajouter_commentaire_complet.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({annonce_id:annonceId,note:0,commentaire:text})})
    .then(r=>r.json()).then(d=>{
        if(d.success){
            location.reload();
        } else {
            alert('Erreur: '+d.message);
            btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Envoyer';
        }
    });
}
function likeMCReponse(reponseId, parentId, annonceId) {
    fetch('like_reponse.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({reponse_id:reponseId})})
    .then(r=>r.json()).then(d=>{ if(d.success) loadCommentsMC(annonceId); });
}
 
// ===== GESTION DES MODALES D'AUTHENTIFICATION (comme sur les autres pages) =====
document.addEventListener("DOMContentLoaded", () => {
    const loginModal    = document.getElementById("loginModal");
    const registerModal = document.getElementById("registerModal");
 
    // (Les modales ne seront pas ouvertes car l'utilisateur est déjà connecté,
    // mais on les garde pour la cohérence du code)
    document.getElementById("closeLogin")?.addEventListener("click", () => loginModal.classList.remove("show"));
    document.getElementById("closeRegister")?.addEventListener("click", () => registerModal.classList.remove("show"));
    document.getElementById("switchToRegister")?.addEventListener("click", e => { e.preventDefault(); loginModal.classList.remove("show"); registerModal.classList.add("show"); });
    document.getElementById("switchToLogin")?.addEventListener("click", e => { e.preventDefault(); registerModal.classList.remove("show"); loginModal.classList.add("show"); });
 
    // Fermer modals en cliquant sur l'arrière-plan
    [loginModal, registerModal].forEach(m => {
        m?.addEventListener("click", e => { if(e.target === m) m.classList.remove("show"); });
    });
 
    // Connexion AJAX (si jamais utilisée)
    document.getElementById("loginForm")?.addEventListener("submit", async e => {
        e.preventDefault();
        const response = await fetch("login.php", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: new URLSearchParams({
                email: document.getElementById("loginEmail").value,
                password: document.getElementById("loginPassword").value
            })
        });
        const data = await response.json();
        if(data.success) location.reload();
        else alert(data.message);
    });
 
    // Inscription AJAX avec validation renforcée
    const registerForm = document.getElementById("registerForm");
    if(registerForm) {
        registerForm.addEventListener("submit", async e => {
            e.preventDefault();
            const nom      = document.getElementById("registerNom").value.trim();
            const prenom   = document.getElementById("registerPrenom").value.trim();
            const tel      = document.getElementById("registerTelephone").value.trim().replace(/\s/g, '');
            const email    = document.getElementById("registerEmail").value.trim().toLowerCase();
            const pwd      = document.getElementById("registerPassword").value;
            const confirm  = document.getElementById("registerConfirmPassword").value;
 
            if(!nom || !prenom) { alert("Veuillez remplir nom et prénom"); return; }
            if(!/^(05|06|07)\d{8}$/.test(tel)) { alert("Numéro invalide. Doit commencer par 05,06,07 et 10 chiffres."); return; }
            if(!/(gmail\.com|yahoo\.fr)$/.test(email)) { alert("Email invalide. Seuls @gmail.com et @yahoo.fr sont acceptés."); return; }
            if(pwd.length < 8) { alert("Mot de passe trop court (minimum 8 caractères)."); return; }
            if(!/[A-Z]/.test(pwd)) { alert("Le mot de passe doit contenir au moins une majuscule."); return; }
            if(!/[0-9]/.test(pwd)) { alert("Le mot de passe doit contenir au moins un chiffre."); return; }
            if(!/[\W_]/.test(pwd)) { alert("Le mot de passe doit contenir au moins un symbole spécial (!@#$%...)."); return; }
            if(pwd !== confirm) { alert("Les mots de passe ne correspondent pas."); return; }
 
            const btn = registerForm.querySelector("button");
            const originalText = btn.textContent;
            btn.disabled = true;
            btn.textContent = "Inscription...";
 
            try {
                const response = await fetch("register.php", {
                    method: "POST",
                    headers: {"Content-Type": "application/x-www-form-urlencoded"},
                    body: new URLSearchParams({ nom, prenom, telephone: tel, email, password: pwd, confirm_password: confirm })
                });
                const data = await response.json();
                if(data.success) location.reload();
                else alert("Erreur : " + data.message);
            } catch(err) {
                alert("Erreur de connexion au serveur");
            } finally {
                btn.disabled = false;
                btn.textContent = originalText;
            }
        });
    }
});
 
// ===== GESTION MODALE DÉCONNEXION =====
function confirmDeconnexion() {
    document.getElementById('logoutConfirmModal').classList.add('show');
    return false;
}
document.getElementById('logoutBtn')?.addEventListener('click', confirmDeconnexion);
document.getElementById('cancelLogoutBtn')?.addEventListener('click', function() {
    document.getElementById('logoutConfirmModal').classList.remove('show');
});
document.getElementById('confirmLogoutBtn')?.addEventListener('click', function() {
    window.location.href = 'logout.php';
});
document.getElementById('logoutConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('show');
});
 
// ===== CURSOR GLOW & NAVBAR SCROLL =====
const glow = document.getElementById('cursorGlow');
document.addEventListener('mousemove', e => { glow.style.left = e.clientX + 'px'; glow.style.top = e.clientY + 'px'; });
window.addEventListener('scroll', () => { document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 40); });
 
// ===== MODAL ÉDITION (doit être présent dans le DOM) =====
// (L'éditeur de modal est déjà présent dans le HTML, on s'assure juste que les éléments existent)
if(!document.getElementById('editModal')) {
    // Cas improbable, mais on ajoute une sécurité
    const modalDiv = document.createElement('div');
    modalDiv.className = 'edit-modal';
    modalDiv.id = 'editModal';
    modalDiv.innerHTML = '<div class="edit-box"><span class="close-edit">&times;</span><h2>Modifier</h2><form id="editForm"><input type="hidden" id="edit_id"><input type="hidden" id="edit_type"><select id="edit_service"></select><select id="edit_specialite"></select><select id="edit_experience"></select><textarea id="edit_description"></textarea><div class="calendar-selector">...</div><input type="number" id="edit_tarif"><select id="edit_wilaya"></select><select id="edit_commune"></select><div class="button-group"><button type="submit">Enregistrer</button><button type="button" class="cancel">Annuler</button></div></form></div>';
    document.body.appendChild(modalDiv);
}
</script>
</body>
</html>