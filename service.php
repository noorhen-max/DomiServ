<?php
require_once 'config.php';
 
function getSpecialiteIcon($nom) {
    $n = mb_strtolower(trim($nom));
    if(str_contains($n,'plomb')||str_contains($n,'tuyau')||str_contains($n,'robinet')) return 'fa-faucet';
    if(str_contains($n,'electr')||str_contains($n,'électr')||str_contains($n,'tableau')||str_contains($n,'prise')) return 'fa-bolt';
    if(str_contains($n,'peint')||str_contains($n,'enduit')||str_contains($n,'badigeon')) return 'fa-paint-roller';
    if(str_contains($n,'maçon')||str_contains($n,'carrelage')||str_contains($n,'faïence')||str_contains($n,'béton')) return 'fa-hard-hat';
    if(str_contains($n,'menuis')||str_contains($n,'bois')||str_contains($n,'parquet')) return 'fa-tree';
    if(str_contains($n,'clim')||str_contains($n,'chauff')||str_contains($n,'ventil')||str_contains($n,'split')) return 'fa-wind';
    if(str_contains($n,'nourrice')||str_contains($n,'bébé')||str_contains($n,'garde')||str_contains($n,'baby')||str_contains($n,'enf')) return 'fa-baby';
    if(str_contains($n,'ménage')||str_contains($n,'nettoy')||str_contains($n,'vitre')||str_contains($n,'tapis')) return 'fa-broom';
    if(str_contains($n,'anglais')||str_contains($n,'franç')||str_contains($n,'arabe')||str_contains($n,'espagnol')||str_contains($n,'allemand')||str_contains($n,'langue')) return 'fa-language';
    if(str_contains($n,'inform')||str_contains($n,'programm')||str_contains($n,'code')||str_contains($n,'logiciel')) return 'fa-laptop-code';
    if(str_contains($n,'islamique')||str_contains($n,'coran')) return 'fa-moon';
    if(str_contains($n,'math')||str_contains($n,'physique')||str_contains($n,'chimie')||str_contains($n,'biolog')||str_contains($n,'histoir')||str_contains($n,'philosophie')||str_contains($n,'droit')||str_contains($n,'comptab')) return 'fa-book-open';
    if(str_contains($n,'cuisin')||str_contains($n,'traiteur')||str_contains($n,'pâtiss')||str_contains($n,'repas')) return 'fa-utensils';
    if(str_contains($n,'coiff')||str_contains($n,'beaut')||str_contains($n,'ongle')||str_contains($n,'maquill')||str_contains($n,'esth')) return 'fa-spa';
    if(str_contains($n,'jardin')||str_contains($n,'pelouse')||str_contains($n,'plante')) return 'fa-leaf';
    if(str_contains($n,'transport')||str_contains($n,'livraison')||str_contains($n,'déménag')) return 'fa-truck';
    if(str_contains($n,'mécani')||str_contains($n,'auto')||str_contains($n,'voiture')) return 'fa-car';
    if(str_contains($n,'sécurit')||str_contains($n,'caméra')||str_contains($n,'alarme')) return 'fa-shield-alt';
    if(str_contains($n,'lyc')||str_contains($n,'cem')||str_contains($n,'primaire')||str_contains($n,'scolaire')) return 'fa-graduation-cap';
    return 'fa-wrench';
}
 
 
$service = isset($_GET['type']) ? $_GET['type'] : 'travaux';
 
// Récupérer le filtre spécialité
$specialite_filtre = isset($_GET['specialite']) ? $_GET['specialite'] : null;
 
// Vérifier si on vient de "Ajouter une offre/demande" depuis choisir_service.php
$ajouter = isset($_GET['ajouter']) ? $_GET['ajouter'] : null;
 
// ========== OUVERTURE AUTOMATIQUE APRÈS CONNEXION ==========
$ouvrir_modal_apres_connexion = false;
if ($ajouter && isset($_SESSION['user'])) {
    $ouvrir_modal_apres_connexion = true;
}
 
// Récupérer l'ID de l'annonce à mettre en évidence
$annonce_id_a_survoler = isset($_GET['annonce_id']) ? intval($_GET['annonce_id']) : null;
$type_annonce_a_survoler = isset($_GET['type_annonce']) ? $_GET['type_annonce'] : null;
 
// Récupérer les messages d'erreur/succès depuis config.php
$erreur_connexion = $_SESSION['erreur_connexion'] ?? '';
$erreur_inscription = $_SESSION['erreur_inscription'] ?? '';
$succes_connexion = $_SESSION['succes_connexion'] ?? '';
$succes_inscription = $_SESSION['succes_inscription'] ?? '';
 
// Effacer les messages après récupération
unset($_SESSION['erreur_connexion'], $_SESSION['erreur_inscription'], $_SESSION['succes_connexion'], $_SESSION['succes_inscription']);
 
// Récupérer les infos du service
$stmt = $pdo->prepare("SELECT * FROM services WHERE nom = ?");
$stmt->execute([$service]);
$serviceInfo = $stmt->fetch();
$serviceName = $serviceInfo ? $serviceInfo['nom'] : $service;
 
// Détecter si c'est le service "cours" (id=7)
$is_cours_service = ($serviceInfo && $serviceInfo['id'] == 7);
 
// Récupérer les offres avec filtre spécialité
if ($specialite_filtre) {
    $stmt = $pdo->prepare("
        SELECT a.*, u.nom, u.prenom, u.telephone, sp.nom as specialite_nom,
               AVG(e.note) as note_moyenne, COUNT(DISTINCT e.id) as nb_avis,
               GROUP_CONCAT(DISTINCT DATE_FORMAT(d.date_disponible, '%Y-%m-%d')) as jours
        FROM annonces a
        JOIN utilisateurs u ON a.utilisateur_id = u.id
        JOIN specialites sp ON a.specialite_id = sp.id
        LEFT JOIN evaluations e ON a.id = e.annonce_id
        LEFT JOIN disponibilites d ON a.id = d.annonce_id
        WHERE a.service_id = ? AND a.type = 'offre' AND a.est_active = 1
        AND sp.nom = ?
        GROUP BY a.id
        ORDER BY note_moyenne DESC, a.date_creation DESC
    ");
    $stmt->execute([$serviceInfo['id'], $specialite_filtre]);
} else {
    $stmt = $pdo->prepare("
        SELECT a.*, u.nom, u.prenom, u.telephone, sp.nom as specialite_nom,
               AVG(e.note) as note_moyenne, COUNT(DISTINCT e.id) as nb_avis,
               GROUP_CONCAT(DISTINCT DATE_FORMAT(d.date_disponible, '%Y-%m-%d')) as jours
        FROM annonces a
        JOIN utilisateurs u ON a.utilisateur_id = u.id
        JOIN specialites sp ON a.specialite_id = sp.id
        LEFT JOIN evaluations e ON a.id = e.annonce_id
        LEFT JOIN disponibilites d ON a.id = d.annonce_id
        WHERE a.service_id = ? AND a.type = 'offre' AND a.est_active = 1
        GROUP BY a.id
        ORDER BY note_moyenne DESC, a.date_creation DESC
    ");
    $stmt->execute([$serviceInfo['id']]);
}
$offres = $stmt->fetchAll();
 
// Récupérer les demandes avec filtre spécialité
if ($specialite_filtre) {
    $stmt = $pdo->prepare("
        SELECT a.*, u.nom, u.prenom, u.telephone, sp.nom as specialite_nom, a.experience,
               AVG(e.note) as note_moyenne, COUNT(DISTINCT e.id) as nb_avis,
               GROUP_CONCAT(DISTINCT DATE_FORMAT(d.date_disponible, '%Y-%m-%d')) as jours
        FROM annonces a
        JOIN utilisateurs u ON a.utilisateur_id = u.id
        JOIN specialites sp ON a.specialite_id = sp.id
        LEFT JOIN evaluations e ON a.id = e.annonce_id
        LEFT JOIN disponibilites d ON a.id = d.annonce_id
        WHERE a.service_id = ? AND a.type = 'demande' AND a.est_active = 1
        AND sp.nom = ?
        GROUP BY a.id
        ORDER BY a.date_creation DESC
    ");
    $stmt->execute([$serviceInfo['id'], $specialite_filtre]);
} else {
    $stmt = $pdo->prepare("
        SELECT a.*, u.nom, u.prenom, u.telephone, sp.nom as specialite_nom, a.experience,
               AVG(e.note) as note_moyenne, COUNT(DISTINCT e.id) as nb_avis,
               GROUP_CONCAT(DISTINCT DATE_FORMAT(d.date_disponible, '%Y-%m-%d')) as jours
        FROM annonces a
        JOIN utilisateurs u ON a.utilisateur_id = u.id
        JOIN specialites sp ON a.specialite_id = sp.id
        LEFT JOIN evaluations e ON a.id = e.annonce_id
        LEFT JOIN disponibilites d ON a.id = d.annonce_id
        WHERE a.service_id = ? AND a.type = 'demande' AND a.est_active = 1
        GROUP BY a.id
        ORDER BY a.date_creation DESC
    ");
    $stmt->execute([$serviceInfo['id']]);
}
$demandes = $stmt->fetchAll();
 
// Récupérer les spécialités (pour les autres services)
$stmt = $pdo->prepare("SELECT * FROM specialites WHERE service_id = ? AND est_actif = 1");
$stmt->execute([$serviceInfo['id']]);
$specialitesList = $stmt->fetchAll();
 
// Wilayas
$stmt = $pdo->query("SELECT nom FROM wilayas ORDER BY nom");
$wilayas = $stmt->fetchAll();
 
// Communes
$communesList = [];
foreach($wilayas as $w) {
    $stmt = $pdo->prepare("SELECT nom FROM communes WHERE wilaya_id = (SELECT id FROM wilayas WHERE nom = ?)");
    $stmt->execute([$w['nom']]);
    $communesList[$w['nom']] = $stmt->fetchAll(PDO::FETCH_COLUMN);
}
 
// Déterminer quel onglet afficher
$active_tab = 'offres';
if($type_annonce_a_survoler === 'demande') {
    $active_tab = 'demandes';
}
 
// Variables pour la messagerie
$user_connecte = isset($_SESSION['user']);
$user_id_courant = $user_connecte ? $_SESSION['user']['id'] : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DomiServ - <?php echo ucfirst($serviceName); ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
/* ===== TOUS LES STYLES SONT IDENTIQUES À VOTRE FICHIER ORIGINAL ===== */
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
 
*, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
 
html { scroll-behavior: smooth; }
 
body {
    font-family: 'DM Sans', sans-serif;
    background: var(--cream);
    color: var(--dark);
    min-height: 100vh;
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
 
.top-bar {
    position: sticky;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    padding: 0 60px;
    height: 72px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: rgba(253,248,243,0.92);
    backdrop-filter: blur(20px);
    border-bottom: 1px solid var(--border);
    transition: all 0.3s ease;
}
 
.top-bar.scrolled {
    background: rgba(253,248,243,0.97);
    box-shadow: 0 4px 30px rgba(26,18,8,0.08);
}
 
.nav {
    display: flex;
    gap: 40px;
    list-style: none;
    align-items: center;
}
 
.nav span {
    color: var(--mid);
    font-size: 0.92rem;
    font-weight: 500;
    cursor: pointer;
    transition: color 0.2s;
    position: relative;
    padding: 8px 0;
}
 
.nav span::after {
    content: '';
    position: absolute;
    bottom: -3px;
    left: 0;
    width: 0;
    height: 1.5px;
    background: var(--orange);
    transition: width 0.3s ease;
}
 
.nav span:hover { color: var(--orange); }
.nav span:hover::after { width: 100%; }
 
.btn-login {
    padding: 10px 24px;
    border-radius: 50px;
    border: none;
    background: var(--orange);
    color: white;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s;
    box-shadow: 0 4px 15px rgba(255,107,53,0.3);
}
 
.btn-login:hover {
    background: var(--orange-deep);
    transform: translateY(-1px);
    box-shadow: 0 8px 25px rgba(255,107,53,0.4);
}
 
.btn-account {
    padding: 9px 20px;
    border-radius: 50px;
    border: 1.5px solid var(--border);
    background: transparent;
    color: var(--dark);
    font-family: 'DM Sans', sans-serif;
    font-size: 0.88rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    gap: 8px;
}
 
.btn-account:hover {
    border-color: var(--orange);
    color: var(--orange);
}
 
.user-avatar-small {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    font-weight: 700;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    justify-content: center;
}
 
.user-menu {
    display: flex;
    align-items: center;
    gap: 12px;
}
 
.logo-nav {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    font-weight: 900;
    color: var(--dark);
    letter-spacing: -0.5px;
    cursor: pointer;
    text-decoration: none;
}
.logo-nav span { color: var(--orange); }
 
.container {
    max-width: 1300px;
    margin: 0 auto;
    padding: 40px 60px;
}
 
.back-to-home {
    margin-bottom: 40px;
}
 
.back-to-home a {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: white;
    color: var(--orange);
    text-decoration: none;
    padding: 10px 24px;
    border-radius: 50px;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.25s;
    border: 1.5px solid var(--border);
    box-shadow: 0 2px 10px rgba(26,18,8,0.04);
}
 
.back-to-home a:hover {
    background: var(--orange);
    color: white;
    border-color: var(--orange);
    transform: translateX(-4px);
    box-shadow: 0 6px 20px rgba(255,107,53,0.25);
}
 
.service-header {
    text-align: center;
    margin-bottom: 40px;
}
 
.service-header h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2.4rem, 5vw, 3.8rem);
    font-weight: 900;
    color: var(--dark);
    margin-bottom: 14px;
    letter-spacing: -0.5px;
    line-height: 1.1;
}
 
.service-header h1 em {
    font-style: normal;
    color: var(--orange);
}
 
.service-header p {
    color: var(--muted);
    font-size: 1.05rem;
    max-width: 600px;
    margin: 0 auto;
    line-height: 1.6;
}
 
.filtre-badge {
    background: linear-gradient(135deg, #FFF0E6, #FFE5D6);
    padding: 12px 25px;
    border-radius: 60px;
    display: inline-block;
    margin-top: 20px;
    
}
 
.filtre-badge strong {
    color: var(--orange);
}
 
.filtre-badge a {
    margin-left: 15px;
    color: var(--orange);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s;
}
 
.filtre-badge a:hover {
    color: var(--orange-deep);
    text-decoration: underline;
}
 
.search-container {
    max-width: 600px;
    margin: 0 auto 30px auto;
    position: relative;
}
.search-container input {
    width: 100%;
    padding: 15px 25px;
    border-radius: 60px;
    border: 2px solid var(--border);
    font-size: 1em;
    outline: none;
    transition: all 0.3s;
    background: white;
}
.search-container input:focus {
    border-color: var(--orange);
    box-shadow: 0 0 0 3px rgba(255,107,53, 0.1);
}
.search-result-count {
    text-align: center;
    margin-top: 10px;
    color: #666;
    font-size: 13px;
}
 
.filter-btns {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin: 40px 0;
    
}
 
.filter-btns button {
    background: white;
    padding: 13px 36px;
    border-radius: 60px;
    font-size: 0.92rem;
    font-weight: 600;
    cursor: pointer;
    border: 1.5px solid var(--border);
    transition: all 0.25s;
    color: var(--mid);
    font-family: 'DM Sans', sans-serif;
}
 
.filter-btns button.active {
    background: var(--orange);
    color: white;
    border-color: var(--orange);
    box-shadow: 0 8px 25px rgba(255,107,53,0.3);
}
 
.filter-btns button:hover {
    transform: translateY(-2px);
    border-color: var(--orange);
    color: var(--orange);
}
 
.service-box {
    background: var(--white);
    border-radius: 32px;
    padding: 35px;
    margin-bottom: 40px;
    box-shadow: 0 8px 40px rgba(26,18,8,0.04);
    border: 1px solid var(--border);
    transition: all 0.3s;
}
 
.service-box.hidden {
    display: none;
}
 
.box-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 20px;
}
 
.box-header h3 {
    font-size: 1.8em;
    color: var(--orange);
    padding-left: 20px;
    position: relative;
}
 
.box-header h3::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 6px;
    height: 35px;
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    border-radius: 5px;
}
 
.actions {
    display: flex;
    gap: 12px;
    align-items: center;
    position: relative;
}
 
.actions button {
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    border: none;
    padding: 12px 28px;
    border-radius: 50px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s;
    box-shadow: 0 4px 15px rgba(255,107,53, 0.2);
}
 
.actions button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(255,107,53, 0.3);
}
 
.actions span {
    font-size: 26px;
    cursor: pointer;
    background: white;
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.3s;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
}
 
.actions span:hover {
    background: var(--orange);
    color: white;
    transform: rotate(15deg) scale(1.1);
}
 
.wilaya-filter-container {
    display: none;
    position: absolute;
    top: 65px;
    right: 0;
    background: white;
    border-radius: 25px;
    padding: 20px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    z-index: 100;
    flex-direction: column;
    gap: 12px;
    min-width: 240px;
    animation: fadeIn 0.2s ease;
}
 
.wilaya-filter-container select {
    padding: 12px 16px;
    border-radius: 15px;
    border: 1px solid #e2e8f0;
    font-size: 14px;
    background: #fafafa;
    cursor: pointer;
    transition: all 0.3s;
}
 
.wilaya-filter-container select:focus {
    border-color: var(--orange);
    outline: none;
    box-shadow: 0 0 0 3px rgba(255,107,53, 0.1);
}
 
.card {
    background: #ffffff;
    border-radius: 24px;
    padding: 0;
    margin-bottom: 24px;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid var(--border);
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.04);
}
 
.card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    width: 5px;
    height: 100%;
    background: linear-gradient(180deg, var(--orange), var(--orange-deep));
    opacity: 0;
    transition: opacity 0.3s;
}
 
.card:hover {
    transform: translateY(-6px);
    box-shadow: 0 20px 50px rgba(255,107,53, 0.13);
    border-color: rgba(255,107,53, 0.35);
}
 
.card:hover::before { opacity: 1; }
 
.card-header {
    background: linear-gradient(135deg, #fff8f4, #fff0e6);
    padding: 18px 24px;
    border-bottom: 1px solid rgba(255,107,53,0.08);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
 
.card-header .name {
    font-size: 1.1em;
    font-weight: 800;
    color: var(--orange);
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
 
.card-body {
    padding: 20px 24px;
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}
 
.info-pills {
    flex: 1;
    min-width: 200px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
 
.info-pill {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #fafaf8;
    border: 1px solid #f0ece8;
    border-radius: 12px;
    padding: 9px 14px;
    font-size: 13px;
    color: #4a5568;
    transition: background 0.2s;
}
 
.info-pill:hover { background: #fff5ee; border-color: rgba(255,107,53,0.2); }
 
.pill-icon { font-size: 15px; flex-shrink: 0; }
.pill-label { font-weight: 700; color: #2d3748; min-width: 68px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.3px; }
.pill-val { color: #4a5568; font-weight: 500; }
 
.dispo-block {
    background: linear-gradient(135deg, #fff8f4, #fff0e6);
    border: 1px solid rgba(255,107,53,0.15);
    border-radius: 16px;
    padding: 16px 18px;
    min-width: 180px;
    max-width: 260px;
    align-self: flex-start;
}
 
.dispo-block h4 {
    color: var(--orange);
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 12px;
}
 
.dispo-badges { display: flex; flex-wrap: wrap; gap: 7px; }
 
.dispo-badge {
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    padding: 5px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
    box-shadow: 0 2px 6px rgba(255,107,53,0.25);
}
 
.dispo-empty { color: #94a3b8; font-size: 12px; font-style: italic; }
 
.card-footer {
    padding: 14px 24px 18px;
    border-top: 1px solid #f5f0eb;
    background: #fdfcfb;
}
 
.rating-row-inline {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}
 
.avg-badge {
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    padding: 4px 14px;
    border-radius: 50px;
    font-weight: 700;
    font-size: 13px;
}
 
.exp-badge {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}
.exp-débutant, .exp-debutant { background: #d1fae5; color: #065f46; }
.exp-intermédiaire, .exp-intermediaire { background: #fef3c7; color: #92400e; }
.exp-expert { background: #fee2e2; color: #991b1b; }
 
.filter-icon-btn.active {
    background: var(--orange);
    color: white;
    border-color: var(--orange);
}
.avis-count { color: #94a3b8; font-size: 13px; }
 
.toggle-comments-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255,107,53,0.08);
    border: 1.5px solid rgba(255,107,53,0.25);
    color: var(--orange);
    padding: 6px 16px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s ease;
    margin-left: 10px;
    font-family: inherit;
}
.toggle-comments-btn:hover {
    background: var(--orange);
    color: white;
    border-color: var(--orange);
    box-shadow: 0 4px 12px rgba(255,107,53,0.3);
}
.toggle-comments-btn.open {
    background: var(--orange);
    color: white;
    border-color: var(--orange);
}
.toggle-comments-btn .ccount {
    background: white;
    color: var(--orange);
    border-radius: 50px;
    padding: 1px 7px;
    font-size: 11px;
    font-weight: 700;
    min-width: 18px;
    text-align: center;
}
.toggle-comments-btn.open .ccount {
    background: rgba(255,255,255,0.3);
    color: white;
}
.comment-zone {
    margin-top: 14px;
    border-top: 1px dashed rgba(255,107,53,0.2);
    padding-top: 14px;
    animation: fadeIn 0.25s ease;
}
.inline-edit-zone { margin-top: 8px; animation: fadeIn 0.2s ease; }
.inline-edit-zone textarea {
    width: 100%; padding: 10px 14px;
    border: 2px solid var(--orange); border-radius: 16px;
    font-family: inherit; font-size: 13px;
    min-height: 60px; resize: vertical; outline: none;
    box-shadow: 0 0 0 3px rgba(255,107,53,0.1);
}
.inline-edit-actions { display: flex; gap: 8px; margin-top: 8px; }
.inline-save-btn {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white; border: none; padding: 6px 18px;
    border-radius: 20px; cursor: pointer; font-size: 12px;
    font-weight: 600; transition: all 0.2s;
}
.inline-save-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 10px rgba(16,185,129,0.3); }
.inline-cancel-btn {
    background: #f1f5f9; color: #64748b; border: none;
    padding: 6px 18px; border-radius: 20px; cursor: pointer;
    font-size: 12px; font-weight: 600; transition: all 0.2s;
}
.inline-cancel-btn:hover { background: #e2e8f0; }
 
.highlight-animation {
    animation: highlightFlash 2s ease-in-out;
    border: 2px solid var(--orange) !important;
    box-shadow: 0 0 30px rgba(255,107,53, 0.5) !important;
    background: linear-gradient(135deg, #fff5e8, #ffe8d8) !important;
}
 
@keyframes highlightFlash {
    0% {
        background: linear-gradient(135deg, #fffaf5, #fff5ed);
        transform: scale(1);
    }
    30% {
        background: #FFF0E6;
        transform: scale(1.02);
        box-shadow: 0 0 30px rgba(255,107,53, 0.5);
    }
    100% {
        background: linear-gradient(135deg, #fffaf5, #fff5ed);
        transform: scale(1);
        border-color: rgba(255,107,53, 0.3);
    }
}
 
.card-content {
    display: flex;
    flex-wrap: wrap;
    gap: 30px;
}
 
.card-info {
    flex: 1;
    min-width: 300px;
}
 
.card-info .name {
    font-size: 1.4em;
    font-weight: 800;
    color: var(--orange);
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
 
.card-info p {
    margin: 10px 0;
    font-size: 14px;
    color: #4a5568;
    display: flex;
    align-items: center;
    gap: 10px;
}
 
.card-info strong {
    color: #2d3748;
    min-width: 85px;
    font-weight: 600;
}
 
.calendar-container {
    background: white;
    border-radius: 24px;
    padding: 20px;
    min-width: 240px;
    text-align: center;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    transition: all 0.3s;
}
 
.calendar-container h4 {
    color: var(--orange);
    margin-bottom: 15px;
    font-size: 14px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
}
 
.selected-days {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    justify-content: center;
}
 
.selected-day-badge {
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    padding: 6px 14px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 500;
    transition: all 0.2s;
}
 
.rating-section {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 2px solid rgba(255,107,53, 0.15);
    width: 100%;
    animation: fadeIn 0.5s ease;
}
 
.rating-summary {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}
 
.average-rating {
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    padding: 6px 18px;
    border-radius: 50px;
    font-weight: 700;
    font-size: 14px;
    box-shadow: 0 3px 10px rgba(255,107,53, 0.2);
}
 
.rating-stars {
    display: flex;
    gap: 8px;
    margin: 12px 0;
}
 
.rating-stars .star {
    font-size: 32px;
    color: #e2e8f0;
    cursor: pointer;
    transition: all 0.2s ease;
}
 
.rating-stars .star:hover {
    transform: scale(1.2);
    color: #fbbf24;
}
 
.rating-stars .star.selected {
    color: #f59e0b;
    animation: bounce 0.3s ease;
}
 
@keyframes bounce {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.3); }
}
 
.comment-input {
    display: flex;
    gap: 15px;
    margin: 15px 0;
    flex-wrap: wrap;
}
 
.comment-input textarea {
    flex: 1;
    padding: 14px 18px;
    border: 2px solid var(--border);
    border-radius: 25px;
    resize: vertical;
    font-family: inherit;
    min-height: 75px;
    transition: all 0.3s;
    font-size: 14px;
}
 
.comment-input textarea:focus {
    border-color: var(--orange);
    outline: none;
    box-shadow: 0 0 0 3px rgba(255,107,53, 0.1);
}
 
.comment-input button {
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    border: none;
    padding: 0 30px;
    border-radius: 50px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s;
}
 
.comment-input button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(255,107,53, 0.3);
}
 
.comments-list {
    max-height: 350px;
    overflow-y: auto;
    margin-top: 15px;
}
 
.comment-item {
    background: white;
    border-radius: 20px;
    padding: 15px 20px;
    margin-bottom: 12px;
    transition: all 0.2s;
    border: 1px solid #f0f0f0;
    animation: slideIn 0.3s ease;
}
 
.comment-item:hover {
    transform: translateX(5px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
}
 
.comment-item.reply {
    margin-left: 40px;
    background: #fefaf5;
    border-left: 3px solid var(--orange);
}
 
@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
 
.comment-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    flex-wrap: wrap;
    gap: 8px;
}
 
.comment-author {
    font-weight: 700;
    color: var(--orange);
}
 
.comment-date {
    font-size: 11px;
    color: #94a3b8;
}
 
.comment-actions {
    display: flex;
    gap: 10px;
}
 
.comment-actions button {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 13px;
    padding: 4px 10px;
    border-radius: 20px;
    transition: all 0.2s;
}
 
.comment-actions .like-btn {
    color: #ef4444;
}
 
.comment-actions .like-btn:hover {
    background: #fee2e2;
}
 
.comment-actions .reply-btn {
    color: var(--orange);
}
 
.comment-actions .reply-btn:hover {
    background: #fff0e6;
}
 
.comment-actions .edit-comment {
    color: #10b981;
}
 
.comment-actions .delete-comment {
    color: #ef4444;
}
 
.comment-text {
    font-size: 13px;
    color: #4a5568;
    margin-top: 8px;
    line-height: 1.5;
}
 
.reply-input {
    display: none;
    margin-top: 12px;
    margin-left: 20px;
    gap: 10px;
    flex-wrap: wrap;
}
 
.reply-input.show {
    display: flex;
}
 
.reply-input textarea {
    flex: 1;
    padding: 10px;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    font-size: 12px;
    min-height: 50px;
}
 
.reply-input button {
    background: var(--orange);
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 25px;
    cursor: pointer;
}
 
.replies-list {
    margin-top: 12px;
    margin-left: 20px;
}
 
.empty-message {
    text-align: center;
    padding: 80px 20px;
    color: #94a3b8;
    background: #fafafa;
    border-radius: 35px;
    border: 2px dashed #e2e8f0;
}
 
.message-icon {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    padding: 8px 20px;
    border-radius: 30px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s;
    border: none;
}
 
.message-icon:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255,107,53, 0.4);
    background: linear-gradient(135deg, var(--orange-deep), var(--orange));
}
 
.postuler-icon {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 8px 20px;
    border-radius: 30px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s;
    border: none;
}
 
.postuler-icon:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
}
 
.confirmer-icon {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
    color: white;
    padding: 8px 20px;
    border-radius: 30px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s;
    border: none;
}
 
.confirmer-icon:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(139, 92, 246, 0.4);
}
 
.beneficier-icon {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
    padding: 8px 20px;
    border-radius: 30px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s;
    border: none;
}
 
.beneficier-icon:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(59, 130, 246, 0.4);
}
 
.statut-confirme {
    background: #10b981;
    color: white;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
 
.boutons-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 15px;
    justify-content: flex-end;
}
 
.add-modal, .auth-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(8px);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 2000;
}
 
.add-modal.show, .auth-modal.show {
    display: flex;
    animation: fadeIn 0.3s ease;
}
 
.add-box, .auth-box {
    background: white;
    padding: 40px;
    border-radius: 45px;
    width: 550px;
    max-width: 95%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    animation: modalSlideIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}
 
@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: scale(0.95) translateY(20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}
 
.add-box h2, .auth-box h2 {
    color: var(--orange);
    text-align: center;
    margin-bottom: 30px;
    font-size: 1.8em;
}
 
.add-box input, .add-box select, .auth-box input {
    width: 100%;
    padding: 14px 18px;
    margin-bottom: 18px;
    border: 2px solid var(--border);
    border-radius: 30px;
    font-size: 14px;
    transition: all 0.3s;
}
 
.add-box input:focus, .add-box select:focus, .auth-box input:focus {
    border-color: var(--orange);
    outline: none;
    box-shadow: 0 0 0 3px rgba(255,107,53, 0.1);
}
 
.add-box button, .auth-box button {
    width: 100%;
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    border: none;
    padding: 15px;
    border-radius: 50px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s;
    font-size: 1em;
}
 
.add-box button:hover, .auth-box button:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(255,107,53, 0.3);
}
 
.close-add, .close-auth {
    position: absolute;
    top: 20px;
    right: 25px;
    font-size: 28px;
    cursor: pointer;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #f8f9fa;
    transition: all 0.3s;
}
 
.close-add:hover, .close-auth:hover {
    background: var(--orange);
    color: white;
    transform: rotate(90deg);
}
 
.alert-error {
    background: #fee2e2;
    color: #dc2626;
    padding: 12px 18px;
    border-radius: 12px;
    margin-bottom: 15px;
    border-left: 4px solid #dc2626;
    animation: fadeIn 0.3s ease;
}
 
.alert-success {
    background: #d1fae5;
    color: #059669;
    padding: 12px 18px;
    border-radius: 12px;
    margin-bottom: 15px;
    border-left: 4px solid #059669;
    animation: fadeIn 0.3s ease;
}
 
.email-error {
    color: #dc2626;
    font-size: 12px;
    margin-top: -10px;
    margin-bottom: 10px;
}
 
.email-success {
    color: #10b981;
    font-size: 12px;
    margin-top: -10px;
    margin-bottom: 10px;
}
 
.calendar-selector {
    background: #faf9f7;
    border-radius: 25px;
    padding: 18px;
    margin-bottom: 20px;
}
 
.calendar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}
 
.calendar-header button {
    width: 38px;
    height: 38px;
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 50%;
    cursor: pointer;
    font-size: 18px;
    transition: all 0.2s;
}
 
.calendar-header button:hover {
    background: var(--orange);
    color: white;
    border-color: var(--orange);
}
 
.calendar-days {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 6px;
    margin-bottom: 18px;
}
 
.calendar-day {
    aspect-ratio: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    background: white;
    border-radius: 12px;
    cursor: pointer;
    font-size: 13px;
    transition: all 0.2s;
    font-weight: 500;
}
 
.calendar-day:hover {
    background: #FFE5D6;
    transform: scale(1.08);
}
 
.calendar-day.selected {
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    transform: scale(1.05);
    box-shadow: 0 5px 12px rgba(255,107,53, 0.3);
}
 
.calendar-day.empty {
    background: transparent;
    cursor: default;
}
 
.redirect-message {
    position: fixed;
    top: 20px;
    right: 20px;
    background: #10b981;
    color: white;
    padding: 15px 25px;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    z-index: 2000;
    animation: slideInRight 0.5s ease;
    font-weight: 500;
}
 
@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(100px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}
 
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
 
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
 
@keyframes fadeInDown {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
 
@media (max-width: 768px) {
    .top-bar {
        padding: 15px 20px;
        flex-direction: column;
        gap: 15px;
    }
    
    .container {
        padding: 20px;
    }
    
    .service-header h1 {
        font-size: 2.2em;
    }
    
    .filter-btns button {
        padding: 10px 25px;
        font-size: 14px;
    }
    
    .card-content {
        flex-direction: column;
    }
    
    .comment-item.reply {
        margin-left: 20px;
    }
    
    .boutons-actions {
        justify-content: center;
    }
}
 
.modal-confirm {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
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
    border: 1px solid rgba(255,107,53,0.12);
}
@keyframes fadeInModal { from { opacity: 0; } to { opacity: 1; } }
@keyframes slideUpModal { from { transform: translateY(30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
.modal-confirm-icon { font-size: 3.5rem; color: #FF6B35; margin-bottom: 16px; }
.modal-confirm-content h3 { font-family: 'Playfair Display', serif; font-size: 1.7rem; font-weight: 900; color: #1A1208; margin-bottom: 12px; }
.modal-confirm-content p { color: #9A8070; font-size: 1rem; margin-bottom: 28px; }
.modal-confirm-buttons { display: flex; gap: 16px; justify-content: center; }
.btn-confirm-no, .btn-confirm-yes { padding: 12px 28px; border-radius: 60px; font-family: 'DM Sans', sans-serif; font-weight: 600; font-size: 0.9rem; border: none; cursor: pointer; transition: all 0.2s; }
.btn-confirm-no { background: #f1f5f9; color: #4a5568; }
.btn-confirm-no:hover { background: #e2e8f0; transform: translateY(-2px); }
.btn-confirm-yes { background: #FF6B35; color: white; box-shadow: 0 4px 12px rgba(255,107,53,0.3); }
.btn-confirm-yes:hover { background: #E8521A; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(255,107,53,0.4); }
@media (max-width: 480px) { .modal-confirm-content { padding: 30px 20px; } .modal-confirm-buttons { flex-direction: column; gap: 10px; } }
</style>
</head>
<body>
 
<div class="cursor-glow" id="cursorGlow"></div>
 
<header class="top-bar" id="navbar">
    <a href="index.php" class="logo-nav">Domi<span>Serv</span></a>
    <nav class="nav">
        <span onclick="window.location.href='index.php'">Accueil</span>
        <span onclick="window.location.href='faq.php'">FAQ</span>
        <span onclick="window.location.href='contact.php'">Contact</span>
        <?php if(isset($_SESSION['user'])): ?>
        <span onclick="window.location.href='messagerie.php'">Mes messages</span>
        <span onclick="window.location.href='mon_compte.php'">Mon compte</span>
        <?php endif; ?>
    </nav>
    <div class="user-menu">
        <?php if(!isset($_SESSION['user'])): ?>
            <button class="btn-login" id="openAuth">Connexion</button>
        <?php else: ?>
            <button class="btn-login" id="logoutBtn">Déconnexion</button>
        <?php endif; ?>
    </div>
</header>
 
<div class="container">
    <div class="back-to-home">
        <a href="index.php"><span>←</span> Retour à l'accueil</a>
    </div>
 
    <!-- Affichage des messages d'erreur/succès -->
    <?php if($erreur_connexion): ?>
        <div class="alert-error"><?php echo htmlspecialchars($erreur_connexion); ?></div>
    <?php endif; ?>
 
    <?php if($erreur_inscription): ?>
        <div class="alert-error"><?php echo htmlspecialchars($erreur_inscription); ?></div>
    <?php endif; ?>
 
    <?php if($succes_connexion): ?>
        <div class="alert-success"><?php echo htmlspecialchars($succes_connexion); ?></div>
    <?php endif; ?>
 
    <?php if($succes_inscription): ?>
        <div class="alert-success"><?php echo htmlspecialchars($succes_inscription); ?></div>
    <?php endif; ?>
 
    <div class="service-header">
        <div style="font-size:0.75rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--orange);margin-bottom:10px;">Services à domicile</div>
        <h1><?php echo ucfirst($serviceName); ?></h1>
        <p><?php echo $serviceInfo['description'] ?? 'Découvrez les offres et demandes'; ?></p>
        
        <?php if($specialite_filtre): ?>
            <div class="filtre-badge">
                Filtre actif : <strong><?php echo htmlspecialchars($specialite_filtre); ?></strong>
                <a href="service.php?type=<?php echo $serviceName; ?>">✖ Effacer</a>
            </div>
        <?php endif; ?>
    </div>
 
    <!-- BARRE DE RECHERCHE -->
    <div class="search-container">
        <input type="text" id="searchInput" placeholder="Rechercher une annonce (specialite, wilaya, tarif...)" autocomplete="off">
        <div id="searchResultCount" class="search-result-count"></div>
    </div>
 
    <div class="filter-btns">
        <button id="showOffres" class="<?php echo $active_tab == 'offres' ? 'active' : ''; ?>">Offres disponibles (<?php echo count($offres); ?>)</button>
        <button id="showDemandes" class="<?php echo $active_tab == 'demandes' ? 'active' : ''; ?>">Demandes en cours (<?php echo count($demandes); ?>)</button>
    </div>
 
    <!-- OFFRES -->
    <div class="service-box" id="offresBox" style="<?php echo $active_tab != 'offres' ? 'display:none;' : ''; ?>">
        <div class="box-header">
            <h3>Offres</h3>
            <div class="actions">
                <button class="add-btn" data-type="offre">+ Ajouter une offre</button>
                <button class="filter-icon-btn"><i class="fas fa-sliders-h"></i></button>
                <div class="wilaya-filter-container" id="offresFilter">
                    <select id="sortNoteOffres">
                        <option value="">&#9733; Note</option>
                        <option value="desc">Mieux noté en premier</option>
                        <option value="asc">Moins noté en premier</option>
                    </select>
                    <select id="sortTarifOffres">
                        <option value="">&#128176; Tarif</option>
                        <option value="asc">Le moins cher d'abord</option>
                        <option value="desc">Le plus cher d'abord</option>
                    </select>
                </div>
            </div>
        </div>
        <div id="offresContent">
            <?php if(empty($offres)): ?>
                <div class="empty-message">Aucune offre pour le moment. Soyez le premier à en ajouter une !</div>
            <?php else: ?>
                <?php foreach($offres as $offre): 
                    $jours = [];
                    if (!empty($offre['jours'])) {
                        if (is_string($offre['jours'])) {
                            $jours = explode(',', $offre['jours']);
                        } elseif (is_array($offre['jours'])) {
                            $jours = $offre['jours'];
                        }
                        $jours = array_map('trim', $jours);
                        $jours = array_unique($jours);
                    }
                    
                    $note = round($offre['note_moyenne'], 1);
                    $is_highlight = ($annonce_id_a_survoler == $offre['id'] && $type_annonce_a_survoler == 'offre');
                    $highlight_class = $is_highlight ? 'highlight-animation' : '';
                    $est_proprietaire = (isset($_SESSION['user']) && $_SESSION['user']['id'] == $offre['utilisateur_id']);
                    $est_confirme = $offre['est_confirme'] ?? 0;
                ?>
                    <div class="card <?php echo $highlight_class; ?>" data-id="<?php echo $offre['id']; ?>" data-wilaya="<?php echo $offre['wilaya']; ?>" data-note="<?php echo $note; ?>" data-titre="<?php echo htmlspecialchars($offre['specialite_nom']); ?>" data-tarif="<?php echo $offre['tarif']; ?>">
                        <!-- HEADER -->
                        <div class="card-header">
                            <div class="name">
                                <span><i class="fas fa-user-circle" style="color:var(--orange-light);"></i> <?php echo htmlspecialchars($offre['nom'] . ' ' . ($offre['prenom'] ?? '')); ?></span>
                                <?php if($est_confirme): ?>
                                    <span class="statut-confirme"><i class="fas fa-check-circle"></i> Confirmé</span>
                                <?php endif; ?>
                            </div>
                            <div class="avg-badge"><i class="fas fa-star"></i> <?php echo $note ?: '0.0'; ?> <span style="font-weight:400;font-size:11px;">(<?php echo $offre['nb_avis']; ?> avis)</span></div>
                        </div>
 
                        <!-- BODY -->
                        <div class="card-body">
                            <div class="info-pills">
                                <div class="info-pill">
                                    <span class="pill-icon"><i class="fas fa-phone-alt"></i></span>
                                    <span class="pill-label">Tél</span>
                                    <span class="pill-val"><?php echo htmlspecialchars($offre['telephone']); ?></span>
                                </div>
                                <div class="info-pill">
                                    <span class="pill-icon"><i class="fas <?php echo getSpecialiteIcon($offre['specialite_nom']); ?>"></i></span>
                                    <span class="pill-label">Spécialité</span>
                                    <span class="pill-val"><?php echo htmlspecialchars($offre['specialite_nom']); ?></span>
                                </div>
                                <div class="info-pill">
                                    <span class="pill-icon"><i class="fas fa-coins"></i></span>
                                    <span class="pill-label">Tarif</span>
                                    <span class="pill-val" style="color:var(--orange);font-weight:700;"><?php echo number_format($offre['tarif'], 0, ',', ' '); ?> DA</span>
                                </div>
                                <div class="info-pill">
                                    <span class="pill-icon"><i class="fas fa-map-marker-alt"></i></span>
                                    <span class="pill-label">Lieu</span>
                                    <span class="pill-val"><?php echo htmlspecialchars($offre['wilaya']); ?>, <?php echo htmlspecialchars($offre['commune']); ?></span>
                                </div>
                            </div>
 
                            <!-- JOURS DISPONIBLES toujours visibles -->
                            <div class="dispo-block">
                                <h4><i class="fas fa-calendar-alt"></i> Jours disponibles</h4>
                                <div class="dispo-badges">
                                    <?php
                                    if(!empty($jours)):
                                        $jours_affiches = [];
                                        foreach($jours as $jour):
                                            $jour = trim($jour);
                                            if(empty($jour)) continue;
                                            $date = explode('-', $jour);
                                            if(count($date) == 3):
                                                $key = $date[2].'/'.$date[1];
                                                if(!in_array($key, $jours_affiches)):
                                                    $jours_affiches[] = $key;
                                                    $ts = strtotime($jour);
                                                    $joursFr = ['Monday'=>'Lun','Tuesday'=>'Mar','Wednesday'=>'Mer','Thursday'=>'Jeu','Friday'=>'Ven','Saturday'=>'Sam','Sunday'=>'Dim'];
                                                    $jourFr = $joursFr[date('l',$ts)] ?? date('l',$ts);
                                    ?>
                                                    <span class="dispo-badge"><?php echo $jourFr.' '.$key; ?></span>
                                    <?php           endif; endif; endforeach;
                                    else: ?>
                                        <span class="dispo-empty">Non précisé</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
 
                        <!-- FOOTER : notes + boutons -->
                        <div class="card-footer">
                            <div class="rating-row-inline">
                                <div class="rating-stars" data-id="<?php echo $offre['id']; ?>">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <?php if($est_proprietaire): ?>
                                        <span class="star" style="cursor:not-allowed;color:#ccc;" title="Votre annonce">☆</span>
                                        <?php else: ?>
                                        <span class="star" data-value="<?php echo $i; ?>" onclick="rateAnnonce(<?php echo $offre['id']; ?>, <?php echo $i; ?>)">☆</span>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                                <span class="avis-count"><?php echo $est_proprietaire ? 'Votre annonce' : 'Notez cette offre'; ?></span>
                                <button class="toggle-comments-btn" id="tcbtn-<?php echo $offre['id']; ?>" onclick="toggleComments(<?php echo $offre['id']; ?>, this)">
                                    <i class="fas fa-comment-dots"></i> Commentaires
                                    <span class="ccount" id="ccount-<?php echo $offre['id']; ?>"></span>
                                </button>
                            </div>
                            <!-- Zone commentaires (cachee, s'ouvre au clic) -->
                            <div class="comment-zone" id="comment-zone-<?php echo $offre['id']; ?>" style="display:none;">
                                <div class="comment-input">
                                    <textarea id="comment-<?php echo $offre['id']; ?>" placeholder="Laissez un commentaire..."></textarea>
                                    <button onclick="addComment(<?php echo $offre['id']; ?>, this)">Envoyer</button>
                                </div>
                                <div class="comments-list" id="comments-<?php echo $offre['id']; ?>"></div>
                            </div>
                            <div class="boutons-actions">
                                <button class="message-icon" onclick="window.location.href='messagerie.php?avec=<?php echo $offre['utilisateur_id']; ?>&annonce_id=<?php echo $offre['id']; ?>'">
                                    <i class="fas fa-envelope"></i> Message
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
 
    <!-- DEMANDES -->
    <div class="service-box" id="demandesBox" style="<?php echo $active_tab != 'demandes' ? 'display:none;' : ''; ?>">
        <div class="box-header">
            <h3>Demandes</h3>
            <div class="actions">
                <button class="add-btn" data-type="demande">+ Ajouter une demande</button>
                <button class="filter-icon-btn"><i class="fas fa-sliders-h"></i></button>
                <div class="wilaya-filter-container" id="demandesFilter">
                    <select id="sortNoteDemandes">
                        <option value="">&#9733; Note</option>
                        <option value="desc">Mieux noté en premier</option>
                        <option value="asc">Moins noté en premier</option>
                    </select>
                    <select id="sortTarifDemandes">
                        <option value="">&#128176; Budget</option>
                        <option value="asc">Budget le moins élevé</option>
                        <option value="desc">Budget le plus élevé</option>
                    </select>
                </div>
            </div>
        </div>
        <div id="demandesContent">
            <?php if(empty($demandes)): ?>
                <div class="empty-message">Aucune demande pour le moment. Soyez le premier à en ajouter une !</div>
            <?php else: ?>
                <?php foreach($demandes as $demande): 
                    $jours = [];
                    if (!empty($demande['jours'])) {
                        if (is_string($demande['jours'])) {
                            $jours = explode(',', $demande['jours']);
                        } elseif (is_array($demande['jours'])) {
                            $jours = $demande['jours'];
                        }
                        $jours = array_map('trim', $jours);
                        $jours = array_unique($jours);
                    }
                    $note = round($demande['note_moyenne'] ?? 0, 1);
                    $is_highlight = ($annonce_id_a_survoler == $demande['id'] && $type_annonce_a_survoler == 'demande');
                    $highlight_class = $is_highlight ? 'highlight-animation' : '';
                    $est_proprietaire = (isset($_SESSION['user']) && $_SESSION['user']['id'] == $demande['utilisateur_id']);
                    $est_confirme = $demande['est_confirme'] ?? 0;
                ?>
                    <div class="card <?php echo $highlight_class; ?>" data-id="<?php echo $demande['id']; ?>" data-wilaya="<?php echo $demande['wilaya']; ?>" data-note="<?php echo $note; ?>" data-titre="<?php echo htmlspecialchars($demande['specialite_nom']); ?>" data-tarif="<?php echo $demande['tarif']; ?>">
                        <!-- HEADER -->
                        <div class="card-header">
                            <div class="name">
                                <span><i class="fas fa-user-circle" style="color:var(--orange-light);"></i> <?php echo htmlspecialchars($demande['nom'] . ' ' . ($demande['prenom'] ?? '')); ?></span>
                                <?php if($est_confirme): ?>
                                    <span class="statut-confirme"><i class="fas fa-check-circle"></i> Confirmé</span>
                                <?php endif; ?>
                            </div>
                            <div class="avg-badge"><i class="fas fa-star"></i> <?php echo $note ?: '0.0'; ?> <span style="font-weight:400;font-size:11px;">(<?php echo $demande['nb_avis']; ?> avis)</span></div>
                        </div>
 
                        <!-- BODY -->
                        <div class="card-body">
                            <div class="info-pills">
                                <div class="info-pill">
                                    <span class="pill-icon"><i class="fas fa-phone-alt"></i></span>
                                    <span class="pill-label">Tél</span>
                                    <span class="pill-val"><?php echo htmlspecialchars($demande['telephone']); ?></span>
                                </div>
                                <div class="info-pill">
                                    <span class="pill-icon"><i class="fas <?php echo getSpecialiteIcon($demande['specialite_nom']); ?>"></i></span>
                                    <span class="pill-label">Spécialité</span>
                                    <span class="pill-val"><?php echo htmlspecialchars($demande['specialite_nom']); ?></span>
                                </div>
                                <div class="info-pill">
                                    <span class="pill-icon"><i class="fas fa-coins"></i></span>
                                    <span class="pill-label">Budget</span>
                                    <span class="pill-val" style="color:var(--orange);font-weight:700;"><?php echo number_format($demande['tarif'], 0, ',', ' '); ?> DA</span>
                                </div>
                                <div class="info-pill">
                                    <span class="pill-icon"><i class="fas fa-map-marker-alt"></i></span>
                                    <span class="pill-label">Lieu</span>
                                    <span class="pill-val"><?php echo htmlspecialchars($demande['wilaya']); ?>, <?php echo htmlspecialchars($demande['commune']); ?></span>
                                </div>
                                <?php if(!empty($demande['experience']) && $demande['experience'] !== 'Non précisé'): ?>
                                <div class="info-pill">
                                    <span class="pill-icon"><i class="fas fa-user-graduate"></i></span>
                                    <span class="pill-label">Niveau requis</span>
                                    <span class="pill-val exp-badge exp-<?php $expClass = strtolower(str_replace(['é','à','è'],['e','a','e'],$demande['experience'])); echo $expClass; ?>"><?php echo htmlspecialchars($demande['experience']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
 
                            <!-- JOURS DISPONIBLES -->
                            <div class="dispo-block">
                                <h4><i class="fas fa-calendar-alt"></i> Jours disponibles</h4>
                                <div class="dispo-badges">
                                    <?php
                                    if(!empty($jours)):
                                        $jours_affiches = [];
                                        foreach($jours as $jour):
                                            $jour = trim($jour);
                                            if(empty($jour)) continue;
                                            $date = explode('-', $jour);
                                            if(count($date) == 3):
                                                $key = $date[2].'/'.$date[1];
                                                if(!in_array($key, $jours_affiches)):
                                                    $jours_affiches[] = $key;
                                                    $ts = strtotime($jour);
                                                    $joursFr = ['Monday'=>'Lun','Tuesday'=>'Mar','Wednesday'=>'Mer','Thursday'=>'Jeu','Friday'=>'Ven','Saturday'=>'Sam','Sunday'=>'Dim'];
                                                    $jourFr = $joursFr[date('l',$ts)] ?? date('l',$ts);
                                    ?>
                                                    <span class="dispo-badge"><?php echo $jourFr.' '.$key; ?></span>
                                    <?php           endif; endif; endforeach;
                                    else: ?>
                                        <span class="dispo-empty">Non précisé</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
 
                        <!-- FOOTER : notation et commentaires -->
                        <div class="card-footer">
                            <div class="rating-row-inline">
                                <div class="rating-stars" data-id="<?php echo $demande['id']; ?>">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <?php if($est_proprietaire): ?>
                                        <span class="star" style="cursor:not-allowed;color:#ccc;" title="Votre annonce">☆</span>
                                        <?php else: ?>
                                        <span class="star" data-value="<?php echo $i; ?>" onclick="rateAnnonce(<?php echo $demande['id']; ?>, <?php echo $i; ?>)">☆</span>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                                <span class="avis-count"><?php echo $est_proprietaire ? 'Votre annonce' : 'Notez cette demande'; ?></span>
                                <button class="toggle-comments-btn" id="tcbtn-<?php echo $demande['id']; ?>" onclick="toggleComments(<?php echo $demande['id']; ?>, this)">
                                    <i class="fas fa-comment-dots"></i> Commentaires
                                    <span class="ccount" id="ccount-<?php echo $demande['id']; ?>"></span>
                                </button>
                            </div>
                            <div class="comment-zone" id="comment-zone-<?php echo $demande['id']; ?>" style="display:none;">
                                <div class="comment-input">
                                    <textarea id="comment-<?php echo $demande['id']; ?>" placeholder="Laissez un commentaire..."></textarea>
                                    <button onclick="addComment(<?php echo $demande['id']; ?>, this)">Envoyer</button>
                                </div>
                                <div class="comments-list" id="comments-<?php echo $demande['id']; ?>"></div>
                            </div>
                            <div class="boutons-actions">
                                <button class="message-icon" onclick="window.location.href='messagerie.php?avec=<?php echo $demande['utilisateur_id']; ?>&annonce_id=<?php echo $demande['id']; ?>'">
                                    <i class="fas fa-envelope"></i> Message
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
 
<!-- ===== FOOTER ===== -->
<footer style="background:#120D08;padding:40px 60px;display:flex;align-items:center;justify-content:space-between;border-top:1px solid rgba(255,255,255,0.05);">
    <div style="font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:900;color:white;">Domi<span style="color:var(--orange);">Serv</span></div>
    <div style="color:rgba(255,255,255,0.25);font-size:0.78rem;">© 2025 DomiServ — Services à domicile en Algérie</div>
</footer>
 
<!-- Modal Ajouter -->
<div class="add-modal" id="addModal">
    <div class="add-box">
        <span class="close-add" id="closeAdd">&times;</span>
        <h2 id="modalTitle">Ajouter une offre</h2>
        <form id="addForm">
            <input type="hidden" id="serviceId" value="<?php echo $serviceInfo['id']; ?>">
 
            <?php if($is_cours_service): ?>
                <select id="niveau" required>
                    <option value="">Choisir le niveau</option>
                    <option value="primaire">Primaire</option>
                    <option value="cem">CEM (Collège)</option>
                    <option value="lycee">Lycée</option>
                </select>
                <select id="specialite" required>
                    <option value="">Choisir d'abord un niveau</option>
                </select>
            <?php else: ?>
                <select id="specialite" required>
                    <option value="">Choisir une specialite</option>
                    <?php foreach($specialitesList as $spec): ?>
                        <option value="<?php echo $spec['id']; ?>"><?php echo htmlspecialchars($spec['nom']); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
 
            <label>Selectionnez vos jours disponibles :</label>
            <div class="calendar-selector">
                <div class="calendar-header">
                    <button type="button" id="prevMonth">←</button>
                    <span id="currentMonthYear"></span>
                    <button type="button" id="nextMonth">→</button>
                </div>
                <div class="calendar-days" id="calendarDays"></div>
                <div class="selected-days" id="selectedDaysDisplay"></div>
            </div>
            <div id="experienceRow" style="display:none;">
                <label style="font-size:13px;color:#666;margin-bottom:6px;display:block;"> Niveau d'expérience requis :</label>
                <select id="experienceReq" style="width:100%;padding:14px 18px;margin-bottom:18px;border:2px solid #f0f0f0;border-radius:30px;font-size:14px;outline:none;">
                    <option value="">-- Choisir un niveau (optionnel) --</option>
                    <option value="Débutant">Débutant</option>
                    <option value="Intermédiaire">Intermédiaire</option>
                    <option value="Expert">Expert</option>
                </select>
            </div>
            <input type="number" id="tarif" placeholder="Tarif (en DA)" required>
            <select id="wilaya" required>
                <option value="">Wilaya</option>
                <?php foreach($wilayas as $w): ?>
                    <option value="<?php echo $w['nom']; ?>"><?php echo $w['nom']; ?></option>
                <?php endforeach; ?>
            </select>
            <select id="commune" required>
                <option value="">Commune</option>
            </select>
            <button type="submit">Confirmer l'ajout</button>
        </form>
    </div>
</div>
 
<!-- Modal Connexion -->
<div class="auth-modal" id="loginModal">
    <div class="auth-box">
        <span class="close-auth" id="closeLogin">&times;</span>
        <h2>Connexion</h2>
   <form id="loginForm">
    <input type="email" id="loginEmail" placeholder="Email Gmail" required>
    <input type="password" id="loginPassword" placeholder="Mot de passe" required>
    <button type="submit" class="auth-btn">Se connecter</button>
</form>
        <div class="auth-footer">Pas encore de compte ? <a href="#" id="switchToRegister">Créer un compte</a></div>
    </div>
</div>
 
<!-- Modal Inscription - Version propre -->
<div class="auth-modal" id="registerModal">
    <div class="auth-box">
        <span class="close-auth" id="closeRegister">&times;</span>
        <h2>Creer un compte</h2>
        <form id="registerForm">
            <input type="text" name="nom" id="registerNom" placeholder="Nom" required>
            <input type="text" name="prenom" id="registerPrenom" placeholder="Prénom" required>
            <input type="tel" name="telephone" id="registerTelephone" placeholder="Téléphone (ex: 0612345678)" required>
            <input type="email" name="email" id="registerEmail" placeholder="Email (@gmail.com ou @yahoo.fr)" required>
            <input type="password" name="password" id="registerPassword" placeholder="Mot de passe (8+ car., maj., chiffre, symbole)" required>
            <input type="password" name="confirm_password" id="registerConfirmPassword" placeholder="Confirmer le mot de passe" required>
            <button type="submit" class="auth-btn">Créer mon compte</button>
        </form>
        <div class="auth-footer">Deja un compte ? <a href="#" id="switchToLogin">Se connecter</a></div>
    </div>
</div>
 
<!-- Modal confirmation déconnexion -->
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
// ========== SCRIPT UNIQUE POUR service.php ==========
 
// ========== OUVERTURE AUTOMATIQUE ==========
<?php if($ouvrir_modal_apres_connexion || $ajouter == 'offre' || $ajouter == 'demande'): ?>
document.addEventListener("DOMContentLoaded", function() {
    setTimeout(function() {
        currentType = '<?php echo $ajouter; ?>';
        document.getElementById('modalTitle').innerHTML = currentType === 'offre' ? 'Ajouter une offre' : 'Ajouter une demande';
        document.getElementById('addModal').classList.add('show');
        document.getElementById('addForm').reset();
        selectedDays = [];
        updateCalendar();
    }, 500);
});
<?php endif; ?>
 
// ========== VARIABLES GLOBALES ==========
let currentDate = new Date();
let selectedDays = [];
let currentType = null;
let serviceId = <?php echo $serviceInfo['id']; ?>;
let currentUserId = <?php echo isset($_SESSION['user']) ? $_SESSION['user']['id'] : 'null'; ?>;
const communesList = <?php echo json_encode($communesList); ?>;
const isCoursService = <?php echo $is_cours_service ? 'true' : 'false'; ?>;
 
// ========== UTILITAIRES ==========
function escHtml(str) {
    if (!str) return '';
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}
 
// ========== GESTION DES SPÉCIALITÉS POUR COURS ==========
if (isCoursService) {
    const specialitesParNiveau = {
        primaire: [
            "Maths (primaire)", "Anglais (primaire)", "Français (primaire)",
            "Arabe (primaire)", "Islamique (primaire)", "Histoire (primaire)",
            "Géographie (primaire)", "Technologie (primaire)"
        ],
        cem: [
            "Maths (CEM)", "Anglais (CEM)", "Français (CEM)", "Arabe (CEM)",
            "Islamique (CEM)", "Histoire (CEM)", "Géographie (CEM)",
            "Physique (CEM)", "Sciences (CEM)"
        ],
        lycee: [
            "Maths (lycée)", "Anglais (lycée)", "Français (lycée)", "Arabe (lycée)",
            "Islamique (lycée)", "Histoire (lycée)", "Géographie (lycée)",
            "Physique (lycée)", "Sciences (lycée)", "Génie civil", "Mécanique",
            "Électricité", "Chimie", "Philosophie", "Allemand", "Espagnol",
            "Droit", "Comptabilité", "Gestion"
        ]
    };
    
    let specialitesMap = {};
    fetch('get_specialites.php?service_id=7')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                data.specialites.forEach(spec => {
                    specialitesMap[spec.nom] = spec.id;
                });
            }
        })
        .catch(err => console.error("Erreur chargement spécialités:", err));
    
    const niveauSelect = document.getElementById('niveau');
    const specialiteSelect = document.getElementById('specialite');
    
    function mettreAJourSpecialites() {
        const niveau = niveauSelect.value;
        if (!niveau) {
            specialiteSelect.innerHTML = '<option value="">Choisir d\'abord un niveau</option>';
            return;
        }
        const liste = specialitesParNiveau[niveau];
        if (!liste) return;
        
        let options = '<option value="">Choisir une matière</option>';
        liste.forEach(nomMatiere => {
            const id = specialitesMap[nomMatiere];
            if (id) {
                options += `<option value="${id}">${nomMatiere}</option>`;
            } else {
                options += `<option value="${nomMatiere}" data-nom="${nomMatiere}">${nomMatiere} (à créer)</option>`;
            }
        });
        specialiteSelect.innerHTML = options;
    }
    
    if (niveauSelect) {
        niveauSelect.addEventListener('change', mettreAJourSpecialites);
    }
}
// ========== FIN GESTION COURS ==========
 
// ========== BARRE DE RECHERCHE ==========
function rechercherAnnonces() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase().trim();
    let totalVisibles = 0;
    
    document.querySelectorAll('#offresContent .card, #demandesContent .card').forEach(card => {
        const visible = searchTerm === '' || card.innerText.toLowerCase().includes(searchTerm);
        card.style.display = visible ? 'block' : 'none';
        if(visible && card.closest('.service-box').style.display !== 'none') totalVisibles++;
    });
    
    const countDiv = document.getElementById('searchResultCount');
    countDiv.innerHTML = searchTerm === '' ? '' : `${totalVisibles} résultat(s) trouvé(s) pour "${searchTerm}"`;
}
 
document.getElementById('searchInput').addEventListener('input', rechercherAnnonces);
 
document.getElementById('showOffres').addEventListener('click', () => {
    document.getElementById('offresBox').style.display = 'block';
    document.getElementById('demandesBox').style.display = 'none';
    document.getElementById('showOffres').classList.add('active');
    document.getElementById('showDemandes').classList.remove('active');
    setTimeout(rechercherAnnonces, 100);
});
 
document.getElementById('showDemandes').addEventListener('click', () => {
    document.getElementById('demandesBox').style.display = 'block';
    document.getElementById('offresBox').style.display = 'none';
    document.getElementById('showDemandes').classList.add('active');
    document.getElementById('showOffres').classList.remove('active');
    setTimeout(rechercherAnnonces, 100);
});
 
// ========== FONCTIONS ANNONCES ==========
function postulerAnnonce(annonceId, type) {
    <?php if(!isset($_SESSION['user'])): ?>
        alert("Veuillez vous connecter pour postuler");
        document.getElementById("loginModal").classList.add("show");
        return;
    <?php else: ?>
        fetch("postuler_annonce.php", {
            method: "POST",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({annonce_id: annonceId, type: type})
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) alert("Votre candidature a ete envoyee !");
            else alert("Erreur: " + data.message);
        })
        .catch(error => alert("Erreur lors de l'envoi"));
    <?php endif; ?>
}
 
function beneficierAnnonce(annonceId, type) {
    <?php if(!isset($_SESSION['user'])): ?>
        alert("Veuillez vous connecter pour beneficier de cette offre");
        document.getElementById("loginModal").classList.add("show");
        return;
    <?php else: ?>
        fetch("beneficier_annonce.php", {
            method: "POST",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({annonce_id: annonceId, type: type})
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) alert("Vous avez beneficie de cette offre !");
            else alert("Erreur: " + data.message);
        })
        .catch(error => alert("Erreur lors de l'envoi"));
    <?php endif; ?>
}
 
function confirmerAnnonce(annonceId, type) {
    <?php if(!isset($_SESSION['user'])): ?>
        alert("Veuillez vous connecter");
        document.getElementById("loginModal").classList.add("show");
        return;
    <?php else: ?>
        if(confirm("Voulez-vous confirmer que cette annonce est traitee ?")) {
            fetch("confirmer_annonce.php", {
                method: "POST",
                headers: {"Content-Type": "application/json"},
                body: JSON.stringify({annonce_id: annonceId, type: type})
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) { alert("Annonce confirmee !"); location.reload(); }
                else alert("Erreur: " + data.message);
            })
            .catch(error => alert("Erreur lors de la confirmation"));
        }
    <?php endif; ?>
}
 
// ========== CALENDRIER ==========
function updateCalendar() {
    const monthNames = ["Janvier", "Fevrier", "Mars", "Avril", "Mai", "Juin", "Juillet", "Aout", "Septembre", "Octobre", "Novembre", "Decembre"];
    document.getElementById("currentMonthYear").textContent = `${monthNames[currentDate.getMonth()]} ${currentDate.getFullYear()}`;
    
    const firstDay = new Date(currentDate.getFullYear(), currentDate.getMonth(), 1);
    let startOffset = firstDay.getDay();
    if(startOffset === 0) startOffset = 7;
    startOffset = startOffset - 1;
    const daysInMonth = new Date(currentDate.getFullYear(), currentDate.getMonth() + 1, 0).getDate();
    const calendarDays = document.getElementById("calendarDays");
    calendarDays.innerHTML = "";
    
    for(let i = 0; i < startOffset; i++) {
        let empty = document.createElement("div");
        empty.className = "calendar-day empty";
        calendarDays.appendChild(empty);
    }
    for(let d = 1; d <= daysInMonth; d++) {
        let day = document.createElement("div");
        day.className = "calendar-day";
        day.textContent = d;
        const dateStr = `${currentDate.getFullYear()}-${String(currentDate.getMonth() + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        if(selectedDays.includes(dateStr)) day.classList.add("selected");
        day.onclick = () => toggleDay(dateStr);
        calendarDays.appendChild(day);
    }
    updateSelectedDaysDisplay();
}
 
function toggleDay(dateStr) {
    const index = selectedDays.indexOf(dateStr);
    if(index === -1) selectedDays.push(dateStr);
    else selectedDays.splice(index, 1);
    updateCalendar();
}
 
function updateSelectedDaysDisplay() {
    const display = document.getElementById("selectedDaysDisplay");
    if(selectedDays.length === 0) {
        display.innerHTML = '<div style="color:#94a3b8; text-align:center">Aucun jour selectionne</div>';
        return;
    }
    display.innerHTML = selectedDays.map(date => {
        const [year, month, day] = date.split('-');
        return `<span class="selected-day-badge">📅 ${day}/${month} <button type="button" onclick="removeDay('${date}')" style="background:white; border:none; border-radius:50%; width:20px; cursor:pointer; margin-left:5px;">×</button></span>`;
    }).join('');
}
 
function removeDay(dateStr) {
    selectedDays = selectedDays.filter(d => d !== dateStr);
    updateCalendar();
}
 
document.getElementById("prevMonth")?.addEventListener("click", () => { currentDate.setMonth(currentDate.getMonth() - 1); updateCalendar(); });
document.getElementById("nextMonth")?.addEventListener("click", () => { currentDate.setMonth(currentDate.getMonth() + 1); updateCalendar(); });
updateCalendar();
 
document.getElementById("wilaya").addEventListener("change", function() {
    const communeSelect = document.getElementById("commune");
    communeSelect.innerHTML = '<option value="">Commune</option>';
    if(communesList[this.value]) {
        communesList[this.value].forEach(c => {
            let opt = document.createElement("option");
            opt.value = c;
            opt.textContent = c;
            communeSelect.appendChild(opt);
        });
    }
});
 
// ========== FILTRES ==========
function applyFilters(boxId) {
    const isOffres = boxId === "offresBox";
    const sortNote  = document.getElementById(isOffres ? "sortNoteOffres" : "sortNoteDemandes")?.value || "";
    const sortTarif = document.getElementById(isOffres ? "sortTarifOffres" : "sortTarifDemandes")?.value || "";
 
    const container = document.getElementById(boxId === "offresBox" ? "offresContent" : "demandesContent");
    if (!container) return;
 
    const allCards = Array.from(container.querySelectorAll(".card"));
    if (allCards.length === 0) return;
 
    // Trier
    allCards.sort((a, b) => {
        if (sortNote) {
            const nA = parseFloat(a.dataset.note) || 0;
            const nB = parseFloat(b.dataset.note) || 0;
            if (nA !== nB) return sortNote === "desc" ? nB - nA : nA - nB;
        }
        if (sortTarif) {
            const tA = parseFloat(a.dataset.tarif) || 0;
            const tB = parseFloat(b.dataset.tarif) || 0;
            if (tA !== tB) return sortTarif === "asc" ? tA - tB : tB - tA;
        }
        return 0;
    });
 
    // Réinsérer dans le bon ordre sans toucher au display
    const fragment = document.createDocumentFragment();
    allCards.forEach(card => fragment.appendChild(card));
    container.appendChild(fragment);
 
    // Indicateur actif sur le bouton filtre
    const filterBtn = document.querySelector(`#${boxId} .filter-icon-btn`);
    if (filterBtn) filterBtn.classList.toggle("active", sortNote !== "" || sortTarif !== "");
}
 
document.getElementById("sortNoteOffres")?.addEventListener("change",  () => applyFilters("offresBox"));
document.getElementById("sortTarifOffres")?.addEventListener("change", () => applyFilters("offresBox"));
document.getElementById("sortNoteDemandes")?.addEventListener("change", () => applyFilters("demandesBox"));
document.getElementById("sortTarifDemandes")?.addEventListener("change", () => applyFilters("demandesBox"));
 
document.querySelectorAll(".filter-icon-btn").forEach(btn => {
    btn.addEventListener("click", (e) => { 
        e.stopPropagation(); 
        const container = btn.parentElement.querySelector(".wilaya-filter-container"); 
        if(container) container.style.display = container.style.display === "flex" ? "none" : "flex"; 
    });
});
 
// Fermer les filtres dropdown si on clique ailleurs
document.addEventListener("click", (e) => {
    if(!e.target.closest(".actions")) {
        document.querySelectorAll(".wilaya-filter-container").forEach(c => c.style.display = "none");
    }
});
 
// Empêcher la fermeture du dropdown quand on clique dedans
document.querySelectorAll(".wilaya-filter-container").forEach(container => {
    container.addEventListener("click", (e) => e.stopPropagation());
});
 
// ========== COMMENTAIRES ==========
function loadComments(annonceId) {
    fetch(`get_all_commentaires.php?id=${annonceId}`)
      .then(res => res.json())
      .then(data => {
        const container = document.getElementById(`comments-${annonceId}`);
        if (container) {
            if (data.commentaires && data.commentaires.length > 0) {
                container.innerHTML = data.commentaires
                    .map(comment => renderComment(comment, annonceId)).join('');
            } else {
                container.innerHTML =
                    '<div class="empty-message" style="padding:15px;font-size:13px;">Aucun commentaire pour l\'instant</div>';
            }
        }
 
        applyEvaluation(annonceId, data);
    });
}
 
function renderComment(comment, annonceId) {
    const isAuthor = currentUserId !== null && parseInt(currentUserId) === parseInt(comment.auteur_id);
    let repliesHtml = '';
    if(comment.reponses && comment.reponses.length > 0)
        repliesHtml = '<div class="replies-list">' + comment.reponses.map(r => renderReply(r, comment.id, annonceId)).join('') + '</div>';
    const editZone = isAuthor ? (
        '<div class="inline-edit-zone" id="cedit-' + comment.id + '" style="display:none;">' +
            '<textarea id="cedit-ta-' + comment.id + '">' + escHtml(comment.commentaire) + '</textarea>' +
            '<div class="inline-edit-actions">' +
                '<button class="inline-save-btn" onclick="saveEditComment(' + comment.id + ',' + annonceId + ')">\u2705 Enregistrer</button>' +
                '<button class="inline-cancel-btn" onclick="toggleEditInline(' + comment.id + ')">\u2716 Annuler</button>' +
            '</div></div>'
    ) : '';
    return (
        '<div class="comment-item" data-id="' + comment.id + '">' +
            '<div class="comment-header">' +
                '<span class="comment-author">' + escHtml(comment.auteur) + '</span>' +
                '<span class="comment-date">' + comment.date + '</span>' +
                '<div class="comment-actions">' +
                    '<button class="like-btn" onclick="likeCommentaire(' + comment.id + ',' + annonceId + ')">\u2764\ufe0f ' + (comment.likes||0) + '</button>' +
                    '<button class="reply-btn" onclick="showReplyInput(' + comment.id + ')">R\u00e9pondre</button>' +
                    (isAuthor ? '<button class="edit-comment" onclick="toggleEditInline(' + comment.id + ')" title="Modifier">\u270f\ufe0f</button><button class="delete-comment" onclick="deleteCommentaire(' + comment.id + ',' + annonceId + ')" title="Supprimer">\ud83d\uddd1\ufe0f</button>' : '') +
                '</div>' +
            '</div>' +
            '<div class="comment-text" id="ctext-' + comment.id + '">' + escHtml(comment.commentaire) + '</div>' +
            editZone +
            '<div class="reply-input" id="reply-input-' + comment.id + '" style="display:none;">' +
                '<textarea id="reply-text-' + comment.id + '" placeholder="\u00c9crire une r\u00e9ponse..."></textarea>' +
                '<button onclick="sendReply(' + comment.id + ',' + annonceId + ')">Envoyer</button>' +
            '</div>' +
            repliesHtml +
        '</div>'
    );
}
 
function renderReply(reply, parentId, annonceId) {
    const isAuthor = currentUserId !== null && parseInt(currentUserId) === parseInt(reply.auteur_id);
    const editZone = isAuthor ? (
        '<div class="inline-edit-zone" id="redit-' + reply.id + '" style="display:none;">' +
            '<textarea id="redit-ta-' + reply.id + '">' + escHtml(reply.contenu) + '</textarea>' +
            '<div class="inline-edit-actions">' +
                '<button class="inline-save-btn" onclick="saveEditReply(' + reply.id + ',' + parentId + ',' + annonceId + ')">\u2705 Enregistrer</button>' +
                '<button class="inline-cancel-btn" onclick="toggleEditReplyInline(' + reply.id + ')">\u2716 Annuler</button>' +
            '</div></div>'
    ) : '';
    return (
        '<div class="comment-item reply" data-id="' + reply.id + '">' +
            '<div class="comment-header">' +
                '<span class="comment-author">' + escHtml(reply.auteur) + '</span>' +
                '<span class="comment-date">' + reply.date + '</span>' +
                '<div class="comment-actions">' +
                    '<button class="like-btn" onclick="likeReponse(' + reply.id + ',' + parentId + ',' + annonceId + ')">\u2764\ufe0f ' + (reply.likes||0) + '</button>' +
                    (isAuthor ? '<button class="edit-comment" onclick="toggleEditReplyInline(' + reply.id + ')" title="Modifier">\u270f\ufe0f</button><button class="delete-comment" onclick="deleteReponse(' + reply.id + ',' + parentId + ',' + annonceId + ')" title="Supprimer">\ud83d\uddd1\ufe0f</button>' : '') +
                '</div>' +
            '</div>' +
            '<div class="comment-text" id="rtext-' + reply.id + '">' + escHtml(reply.contenu) + '</div>' +
            editZone +
        '</div>'
    );
}
function addComment(annonceId, btn) {
    <?php if(!isset($_SESSION['user'])): ?>
        alert("Veuillez vous connecter");
        document.getElementById("loginModal").classList.add("show");
        return;
    <?php endif; ?>
 
    const commentaire = document.getElementById(`comment-${annonceId}`).value.trim();
    const ratingContainer = document.querySelector(`.rating-stars[data-id="${annonceId}"]`);
    const note = ratingContainer ? (parseInt(ratingContainer.dataset.selectedNote) || 0) : 0;
 
    if (!commentaire && note === 0) {
        alert("Veuillez écrire un commentaire ou sélectionner une note");
        return;
    }
 
    const originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = "Envoi...";
 
    fetch("ajouter_commentaire_complet.php", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify({annonce_id: annonceId, note: note, commentaire: commentaire})
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert("Erreur : " + data.message);
            btn.disabled = false;
            btn.textContent = originalText;
        }
    })
    .catch(() => {
        alert("Erreur réseau");
        btn.disabled = false;
        btn.textContent = originalText;
    });
}
 
// ========== FONCTION rateAnnonce MODIFIÉE ==========
function rateAnnonce(annonceId, note) {
    <?php if(!isset($_SESSION['user'])): ?>
        alert("Veuillez vous connecter");
        document.getElementById("loginModal").classList.add("show");
        return;
    <?php endif; ?>
 
    // Vérifier si l'utilisateur a déjà écrit un commentaire
    const commentTextarea = document.getElementById(`comment-${annonceId}`);
    if (!commentTextarea) {
        alert("Veuillez d'abord ouvrir la zone de commentaire (cliquez sur 'Commentaires')");
        return;
    }
    const commentaire = commentTextarea.value.trim();
    if (commentaire === "") {
        alert("Veuillez d'abord écrire un commentaire avant de donner une note.");
        // Optionnel : faire défiler vers la zone de commentaire et la mettre en surbrillance
        const zone = document.getElementById(`comment-zone-${annonceId}`);
        if (zone && zone.style.display === 'none') {
            zone.style.display = 'block';
            const btn = document.getElementById(`tcbtn-${annonceId}`);
            if (btn) btn.classList.add('open');
        }
        commentTextarea.focus();
        commentTextarea.style.border = "2px solid #FF6B35";
        setTimeout(() => { commentTextarea.style.border = ""; }, 1500);
        return;
    }
 
    const stars = document.querySelectorAll(`.rating-stars[data-id="${annonceId}"] .star`);
    stars.forEach((star, index) => {
        if (index < note) {
            star.classList.add("selected");
            star.textContent = "★";
        } else {
            star.classList.remove("selected");
            star.textContent = "☆";
        }
    });
 
    const ratingContainer = document.querySelector(`.rating-stars[data-id="${annonceId}"]`);
    if (ratingContainer) ratingContainer.dataset.selectedNote = note;
 
    const avisLabel = ratingContainer ? ratingContainer.nextElementSibling : null;
    if (avisLabel) avisLabel.textContent = `Note ${note}/5 sélectionnée ✓`;
}
 
function showReplyInput(commentId) { 
    const replyInput = document.getElementById(`reply-input-${commentId}`); 
    if(replyInput) replyInput.style.display = replyInput.style.display === 'none' ? 'flex' : 'none'; 
}
 
function sendReply(commentId, annonceId) { 
    const contenu = document.getElementById(`reply-text-${commentId}`).value; 
    if(!contenu) { alert("Veuillez ecrire une reponse"); return; } 
    fetch("ajouter_reponse.php", { 
        method: "POST", 
        headers: {"Content-Type": "application/json"}, 
        body: JSON.stringify({commentaire_parent_id: commentId, contenu: contenu}) 
    }).then(() => loadComments(annonceId)); 
}
 
function likeCommentaire(commentId, annonceId) { 
    fetch("like_commentaire.php", { 
        method: "POST", 
        headers: {"Content-Type": "application/json"}, 
        body: JSON.stringify({commentaire_id: commentId}) 
    }).then(() => loadComments(annonceId)); 
}
 
function likeReponse(reponseId, parentId, annonceId) { 
    fetch("like_reponse.php", { 
        method: "POST", 
        headers: {"Content-Type": "application/json"}, 
        body: JSON.stringify({reponse_id: reponseId}) 
    }).then(() => loadComments(annonceId)); 
}
 
// ===== Toggle + Save inline commentaire =====
function toggleEditInline(cid) {
    const t = document.getElementById(`ctext-${cid}`);
    const e = document.getElementById(`cedit-${cid}`);
    if(!t || !e) return;
    const editing = e.style.display !== 'none';
    t.style.display = editing ? 'block' : 'none';
    e.style.display = editing ? 'none' : 'block';
    if(!editing) document.getElementById(`cedit-ta-${cid}`)?.focus();
}
function saveEditComment(cid, aid) {
    const txt = document.getElementById(`cedit-ta-${cid}`)?.value.trim();
    if(!txt) { alert('Le commentaire ne peut pas \u00eatre vide'); return; }
    fetch('modifier_commentaire.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({commentaire_id: cid, commentaire: txt})})
    .then(r => r.json()).then(d => { if(d.success) loadComments(aid); else alert('Erreur: '+d.message); });
}
function toggleEditReplyInline(rid) {
    const t = document.getElementById(`rtext-${rid}`);
    const e = document.getElementById(`redit-${rid}`);
    if(!t || !e) return;
    const editing = e.style.display !== 'none';
    t.style.display = editing ? 'block' : 'none';
    e.style.display = editing ? 'none' : 'block';
    if(!editing) document.getElementById(`redit-ta-${rid}`)?.focus();
}
function saveEditReply(rid, pid, aid) {
    const txt = document.getElementById(`redit-ta-${rid}`)?.value.trim();
    if(!txt) { alert('La r\u00e9ponse ne peut pas \u00eatre vide'); return; }
    fetch('modifier_reponse.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({reponse_id: rid, contenu: txt})})
    .then(r => r.json()).then(d => { if(d.success) loadComments(aid); else alert('Erreur: '+d.message); });
}
function deleteCommentaire(cid, aid) {
    if(confirm('Supprimer ce commentaire ?'))
    fetch('supprimer_commentaire.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({commentaire_id: cid})})
    .then(() => loadComments(aid));
}
function deleteReponse(rid, pid, aid) {
    if(confirm('Supprimer cette r\u00e9ponse ?'))
    fetch('supprimer_reponse.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({reponse_id: rid})})
    .then(() => loadComments(aid));
}
 
// ===== Toggle commentaires (icone sur la carte) =====
function toggleComments(annonceId, btn) {
    const zone = document.getElementById(`comment-zone-${annonceId}`);
    if(!zone) return;
    const isOpen = zone.style.display !== 'none';
    zone.style.display = isOpen ? 'none' : 'block';
    btn.classList.toggle('open', !isOpen);
    if(!isOpen && !btn.dataset.loaded) {
        loadComments(annonceId);
        btn.dataset.loaded = '1';
    }
}
 
// ===== Pré-charger les compteurs + étoiles (offres ET demandes) =====
function applyEvaluation(id, data) {
    const n = (data.commentaires && data.commentaires.length) ? data.commentaires.length : 0;
    const el = document.getElementById(`ccount-${id}`);
    if (el) el.textContent = n > 0 ? n : '';
 
    if (data.mon_evaluation) {
        const ev = data.mon_evaluation;
        const ratingContainer = document.querySelector(`.rating-stars[data-id="${id}"]`);
        const label = ratingContainer ? ratingContainer.nextElementSibling : null;
        const commentInput = document.querySelector(`#comment-zone-${id} .comment-input`);
 
        if (ev.proprietaire) {
            if (ratingContainer) {
                ratingContainer.querySelectorAll('.star').forEach(s => {
                    s.textContent = '☆';
                    s.style.cursor = 'not-allowed';
                    s.style.color = '#ccc';
                    s.onclick = () => alert('Vous ne pouvez pas évaluer votre propre annonce');
                });
            }
            if (label) label.textContent = 'Votre annonce';
        } else {
            if (ratingContainer) {
                ratingContainer.querySelectorAll('.star').forEach((s, i) => {
                    s.textContent = i < ev.note ? '★' : '☆';
                    s.style.cursor = 'default';
                    if (i < ev.note) s.classList.add('selected');
                    s.onclick = () => alert('Vous avez déjà évalué cette annonce');
                });
            }
            if (label) label.textContent = `Votre note : ${ev.note}/5 ✓`;
            if (commentInput) {
                commentInput.innerHTML = '<p style="color:#94a3b8;font-size:13px;font-style:italic;">Vous avez déjà laissé un commentaire sur cette annonce.</p>';
            }
        }
    }
}
 
<?php foreach($offres as $offre): ?>
(function(){
    const id = <?php echo $offre['id']; ?>;
    fetch(`get_all_commentaires.php?id=${id}`)
        .then(r => r.json())
        .then(data => applyEvaluation(id, data))
        .catch(()=>{});
})();
<?php endforeach; ?>
<?php foreach($demandes as $demande): ?>
(function(){
    const id = <?php echo $demande['id']; ?>;
    fetch(`get_all_commentaires.php?id=${id}`)
        .then(r => r.json())
        .then(data => applyEvaluation(id, data))
        .catch(()=>{});
})();
<?php endforeach; ?>
 
// ========== INSCRIPTION ==========
(function() {
    if (window.registerHandlerDone) return;
    window.registerHandlerDone = true;
    
    document.addEventListener('DOMContentLoaded', function() {
        const registerForm = document.getElementById('registerForm');
        if (!registerForm) return;
        
        const cleanForm = registerForm.cloneNode(true);
        registerForm.parentNode.replaceChild(cleanForm, registerForm);
        
        cleanForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const nom = document.getElementById('registerNom').value.trim();
            const prenom = document.getElementById('registerPrenom').value.trim();
            const telephone = document.getElementById('registerTelephone').value.trim().replace(/\s+/g, '');
            const email = document.getElementById('registerEmail').value.trim().toLowerCase();
            const password = document.getElementById('registerPassword').value;
            const confirm = document.getElementById('registerConfirmPassword').value;
            const type = 'particulier';
 
            // Validations front-end
            if (!nom) { alert('Le nom est requis'); return; }
            if (!prenom) { alert('Le prénom est requis'); return; }
            if (!/^(05|06|07)\d{8}$/.test(telephone)) {
                alert('Numéro invalide. Doit commencer par 05, 06 ou 07 et contenir exactement 10 chiffres'); return;
            }
            if (!/(gmail\.com|yahoo\.fr)$/.test(email)) {
                alert('Email invalide. Seuls @gmail.com et @yahoo.fr sont acceptés'); return;
            }
            if (password.length < 8) { alert('Mot de passe trop court (minimum 8 caractères)'); return; }
            if (!/[A-Z]/.test(password)) { alert('Le mot de passe doit contenir au moins une majuscule'); return; }
            if (!/[0-9]/.test(password)) { alert('Le mot de passe doit contenir au moins un chiffre'); return; }
            if (!/[\W_]/.test(password)) { alert('Le mot de passe doit contenir au moins un symbole spécial (!@#$%...)'); return; }
            if (password !== confirm) { alert('Les mots de passe ne correspondent pas !'); return; }
 
            const btn = this.querySelector('button');
            const originalText = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Inscription...';
 
            const formData = new URLSearchParams();
            formData.append('nom', nom);
            formData.append('prenom', prenom);
            formData.append('telephone', telephone);
            formData.append('email', email);
            formData.append('password', password);
            formData.append('confirm_password', confirm);
            formData.append('type', type);
            
            try {
                const response = await fetch('register.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData
                });
                const data = await response.json();
                if (data.success) {
                    alert('Inscription réussie !');
                    window.location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            } catch(err) {
                console.error('Erreur:', err);
                alert('Erreur de connexion au serveur');
            } finally {
                btn.disabled = false;
                btn.textContent = originalText;
            }
        });
    });
})();
 
// ========== BOUTONS AJOUTER ==========
document.querySelectorAll(".add-btn").forEach(btn => {
    btn.addEventListener("click", () => {
        <?php if(!isset($_SESSION['user'])): ?> 
            const type = btn.dataset.type;
            sessionStorage.setItem('type_annonce', type);
            sessionStorage.setItem('service_annonce', '<?php echo $service; ?>');
            document.getElementById("loginModal").classList.add("show");
        <?php else: ?> 
            currentType = btn.dataset.type; 
            document.getElementById("modalTitle").textContent = currentType === "offre" ? "Ajouter une offre" : "Ajouter une demande"; 
            document.getElementById("addModal").classList.add("show"); 
            // Afficher le champ experience seulement pour les demandes
            document.getElementById("experienceRow").style.display = currentType === "demande" ? "block" : "none";
            selectedDays = [];
            updateCalendar();
        <?php endif; ?>
    });
});
 
// ========== FORMULAIRE AJOUT ANNONCE ==========
document.getElementById("addForm")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    if(selectedDays.length === 0) { 
        alert("Veuillez selectionner au moins un jour disponible"); 
        return; 
    }
    
    let specialiteId = document.getElementById("specialite").value;
    if (isCoursService && specialiteId && isNaN(parseInt(specialiteId))) {
        alert("Spécialité non reconnue. Veuillez contacter l'administrateur ou réessayer.");
        return;
    }
    
    const data = { 
        type: currentType, 
        service_id: serviceId, 
        specialite_id: specialiteId, 
        experience: (currentType === 'demande' ? (document.getElementById('experienceReq')?.value || 'Non précisé') : 'Non précisé'),
        tarif: document.getElementById("tarif").value, 
        wilaya: document.getElementById("wilaya").value, 
        commune: document.getElementById("commune").value, 
        jours: selectedDays 
    };
    
    const response = await fetch("ajouter_annonce.php", { 
        method: "POST", 
        headers: {"Content-Type": "application/json"}, 
        body: JSON.stringify(data) 
    });
    
    const result = await response.json();
    if(result.success) { 
        alert("Annonce ajoutee avec " + selectedDays.length + " jours !"); 
        location.reload(); 
    } else { 
        alert("Erreur: " + result.message); 
    }
});
 
// ========== MODALS ==========
document.getElementById("openAuth")?.addEventListener("click", () => document.getElementById("loginModal").classList.add("show"));
document.getElementById("closeLogin").addEventListener("click", () => document.getElementById("loginModal").classList.remove("show"));
document.getElementById("closeRegister").addEventListener("click", () => document.getElementById("registerModal").classList.remove("show"));
document.getElementById("closeAdd").addEventListener("click", () => document.getElementById("addModal").classList.remove("show"));
document.getElementById("switchToRegister").addEventListener("click", (e) => { e.preventDefault(); document.getElementById("loginModal").classList.remove("show"); document.getElementById("registerModal").classList.add("show"); });
document.getElementById("switchToLogin").addEventListener("click", (e) => { e.preventDefault(); document.getElementById("registerModal").classList.remove("show"); document.getElementById("loginModal").classList.add("show"); });
 
document.addEventListener("DOMContentLoaded", function() {
    const typeAttendu = sessionStorage.getItem('type_annonce');
    if (typeAttendu && <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>) {
        sessionStorage.removeItem('type_annonce');
        sessionStorage.removeItem('service_annonce');
        currentType = typeAttendu;
        document.getElementById("modalTitle").textContent = currentType === "offre" ? "Ajouter une offre" : "Ajouter une demande";
        document.getElementById("addModal").classList.add("show");
        document.getElementById("addForm").reset();
        selectedDays = [];
        updateCalendar();
    }
});
 
// ========== CONNEXION AJAX ==========
document.getElementById('loginForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    
    const response = await fetch('login.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({email, password})
    });
    const data = await response.json();
    if (data.success) {
        location.reload();
    } else {
        alert(data.message);
    }
});
 
// ========== CURSOR GLOW ==========
const glow = document.getElementById('cursorGlow');
if(glow) {
    document.addEventListener('mousemove', e => {
        glow.style.left = e.clientX + 'px';
        glow.style.top = e.clientY + 'px';
    });
}
 
// ========== NAVBAR SCROLL ==========
window.addEventListener('scroll', () => {
    document.getElementById('navbar')?.classList.toggle('scrolled', window.scrollY > 40);
});
 
// ========== CONFIRMATION DÉCONNEXION (CORRIGÉE) ==========
function confirmDeconnexion(event) {
    if (event) event.preventDefault(); 
    const modal = document.getElementById('logoutConfirmModal');
    if (modal) modal.classList.add('show');
    return false;
}

document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('logoutConfirmModal');
    const cancelBtn = document.getElementById('cancelLogoutBtn');
    const confirmBtn = document.getElementById('confirmLogoutBtn');
    const logoutBtn = document.getElementById('logoutBtn');

    if (logoutBtn) {
        logoutBtn.addEventListener('click', confirmDeconnexion);
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            if (modal) modal.classList.remove('show');
        });
    }

    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            window.location.href = 'logout.php';
        });
    }

    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) modal.classList.remove('show');
        });
    }
});
</script>
 
</body>
</html>