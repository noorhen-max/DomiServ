<?php
require_once 'config.php';
 
// ===== STATS REELLES =====
$stat_annonces    = $pdo->query("SELECT COUNT(*) FROM annonces WHERE est_active = 1")->fetchColumn();
$stat_utilisateurs = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE est_actif = 1")->fetchColumn();
// MODIF : remplacer le comptage des wilayas dans les annonces par le nombre total de wilayas (58)
$stat_wilayas = $pdo->query("SELECT COUNT(*) FROM wilayas")->fetchColumn(); // 58 en Algérie
$stat_specialites = $pdo->query("SELECT COUNT(*) FROM specialites WHERE est_actif = 1")->fetchColumn();
$stat_services    = $pdo->query("SELECT COUNT(*) FROM services WHERE est_actif = 1")->fetchColumn();
 
// ===== TEMOIGNAGES APPROUVES =====
$stmt_temo = $pdo->query("
    SELECT t.*, u.nom as auteur_nom, u.wilaya as auteur_wilaya
    FROM temoignages_site t
    JOIN utilisateurs u ON t.utilisateur_id = u.id
    WHERE t.est_approuve = 1
    ORDER BY t.date_creation DESC
    LIMIT 12
");
$temoignages = $stmt_temo->fetchAll();
 
// Message de soumission
$msg_temo = '';
if(isset($_POST['action']) && $_POST['action'] === 'soumettre_temoignage' && isset($_SESSION['user'])) {
    $contenu  = trim($_POST['contenu'] ?? '');
    $note_temo = intval($_POST['note_temo'] ?? 5);
    $presta   = trim($_POST['prestataire'] ?? '');
    if(strlen($contenu) >= 20 && $note_temo >= 1 && $note_temo <= 5) {
        $stmt_ins = $pdo->prepare("
            INSERT INTO temoignages_site (utilisateur_id, note, contenu, prestataire_nom, est_approuve, date_creation)
            VALUES (?, ?, ?, ?, 1, NOW())
        ");
        $stmt_ins->execute([$_SESSION['user']['id'], $note_temo, $contenu, $presta]);
        $msg_temo = 'success';
    } else {
        $msg_temo = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DomiServ - Services à domicile en Algérie</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
/* ===== TOUS LES STYLES SONT CONSERVÉS (identiques à la version précédente) ===== */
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
 
.nav-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}
 
.btn-ghost {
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
 
.btn-ghost:hover {
    border-color: var(--orange);
    color: var(--orange);
}
 
.btn-primary {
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
 
.btn-primary:hover {
    background: var(--orange-deep);
    transform: translateY(-1px);
    box-shadow: 0 8px 25px rgba(255,107,53,0.4);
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
 
.hero {
    position: relative;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 120px 60px 80px;
    overflow: hidden;
}
 
.hero-slider {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 0;
}
 
.slide {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    opacity: 0;
    transition: opacity 1.5s ease-in-out;
}
 
.slide.active { opacity: 1; }
 
.hero::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.4);
    z-index: 1;
}
 
.hero-deco, .dot { z-index: 2; }
 
.hero-deco {
    position: absolute;
    inset: 0;
    overflow: hidden;
    pointer-events: none;
}
 
.hero-deco svg {
    position: absolute;
    top: 0;
    right: 0;
    width: 55%;
    height: 100%;
    opacity: 0.045;
}
 
.dot {
    position: absolute;
    border-radius: 50%;
    background: var(--orange);
    animation: float 6s ease-in-out infinite;
    z-index: 2;
}
.dot-1 { width: 8px; height: 8px; top: 20%; right: 25%; opacity: 0.4; animation-delay: 0s; }
.dot-2 { width: 5px; height: 5px; top: 60%; right: 15%; opacity: 0.3; animation-delay: 2s; }
.dot-3 { width: 10px; height: 10px; top: 35%; right: 40%; opacity: 0.2; animation-delay: 4s; }
.dot-4 { width: 6px; height: 6px; bottom: 25%; left: 20%; opacity: 0.35; animation-delay: 1s; }
 
@keyframes float {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-16px); }
}
 
.hero-content {
    position: relative;
    z-index: 3;
    max-width: 680px;
    color: white;
    animation: heroFadeIn 0.9s ease both;
}
 
@keyframes heroFadeIn {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
 
.hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(5px);
    border: 1px solid rgba(255,107,53,0.3);
    border-radius: 50px;
    padding: 6px 16px;
    font-size: 0.82rem;
    font-weight: 600;
    color: white;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 28px;
}
 
.hero-badge::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--orange);
    animation: pulse 2s ease infinite;
}
 
@keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(1.4); }
}
 
.hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2.8rem, 5vw, 4.2rem);
    font-weight: 900;
    line-height: 1.1;
    color: white;
    margin-bottom: 22px;
    text-shadow: 0 2px 10px rgba(0,0,0,0.2);
}
 
.hero h1 em {
    font-style: normal;
    color: var(--orange);
    position: relative;
}
 
.hero h1 em::after {
    content: '';
    position: absolute;
    bottom: 4px;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--orange), transparent);
    border-radius: 3px;
    opacity: 0.7;
}
 
.hero-sub {
    font-size: 1.1rem;
    color: rgba(255,255,255,0.9);
    line-height: 1.7;
    margin-bottom: 40px;
    max-width: 520px;
}
 
.search-wrap {
    position: relative;
    max-width: 580px;
}
 
.search-wrap input {
    width: 100%;
    padding: 18px 60px 18px 24px;
    border-radius: 60px;
    border: none;
    background: white;
    font-family: 'DM Sans', sans-serif;
    font-size: 1rem;
    color: var(--dark);
    outline: none;
    box-shadow: 0 8px 30px rgba(0,0,0,0.2);
}
 
.search-wrap input::placeholder { color: var(--muted); }
 
.search-icon {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--orange);
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
}
 
.search-icon svg { width: 18px; height: 18px; fill: white; }
 
.search-results-global {
    position: absolute;
    top: calc(100% + 10px);
    left: 0;
    right: 0;
    background: white;
    border-radius: 24px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.2);
    z-index: 9999;
    max-height: 420px;
    overflow-y: auto;
    border: 1px solid var(--border);
    display: none;
}
 
.search-result-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 20px;
    border-bottom: 1px solid #f0eae4;
    cursor: pointer;
    transition: background 0.2s;
}
 
.search-result-item:hover { background: #FFF8F2; }
 
.result-title {
    font-weight: 600;
    color: var(--dark);
    margin-bottom: 4px;
}
 
.result-subtitle {
    font-size: 0.75rem;
    color: var(--muted);
    display: flex;
    gap: 12px;
    align-items: center;
}
 
.result-type {
    background: #f0eae4;
    padding: 2px 8px;
    border-radius: 50px;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
}
 
.result-type.offre { background: #e0f2e9; color: #1e7b4b; }
.result-type.demande { background: #ffe6e5; color: #c2412c; }
 
.result-price {
    font-weight: 700;
    color: var(--orange);
    font-size: 1rem;
    white-space: nowrap;
}
 
.search-result-empty {
    padding: 24px;
    text-align: center;
    color: var(--muted);
    font-size: 0.9rem;
}
 
.search-loading {
    padding: 20px;
    text-align: center;
    color: var(--orange);
    font-weight: 500;
}
 
.hero-stats {
    display: flex;
    gap: 36px;
    margin-top: 40px;
    color: white;
}
 
.stat-num {
    font-family: 'Playfair Display', serif;
    font-size: 1.6rem;
    font-weight: 900;
    line-height: 1;
}
 
.stat-label {
    font-size: 0.78rem;
    opacity: 0.8;
    margin-top: 4px;
}
 
.stat-sep {
    width: 1px;
    background: rgba(255,255,255,0.3);
    align-self: stretch;
}
 
.services-section {
    padding: 100px 60px;
    background: var(--white);
    position: relative;
}
 
.section-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 56px;
}
 
.section-label {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--orange);
    margin-bottom: 10px;
}
 
.section-title {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2rem, 3.5vw, 2.8rem);
    font-weight: 900;
    color: var(--dark);
    line-height: 1.15;
}
 
.section-sub {
    color: var(--muted);
    font-size: 0.95rem;
    max-width: 300px;
    text-align: right;
    line-height: 1.6;
}
 
.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 20px;
}
 
.service-card {
    background: var(--card-bg);
    border-radius: 24px;
    overflow: hidden;
    border: 1px solid var(--border);
    cursor: pointer;
    transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
}
 
.service-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 25px 60px rgba(255,107,53,0.15);
    border-color: var(--orange);
}
 
.service-img-wrap {
    height: 180px;
    overflow: hidden;
}
 
.service-img-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}
 
.service-card:hover .service-img-wrap img { transform: scale(1.08); }
 
.service-info {
    padding: 16px 18px 20px;
}
 
.service-name {
    font-weight: 700;
    font-size: 1rem;
    color: var(--dark);
    margin-bottom: 4px;
    text-transform: capitalize;
}
 
.service-arrow {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 0.78rem;
    color: var(--orange);
    font-weight: 600;
    margin-top: 8px;
    transition: gap 0.2s;
}
 
.service-card:hover .service-arrow { gap: 10px; }
 
.how-section {
    padding: 100px 60px;
    background: var(--cream);
    position: relative;
    overflow: hidden;
}
 
.how-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, var(--orange), transparent);
    opacity: 0.3;
}
 
.steps-row {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 24px;
    margin-top: 60px;
    position: relative;
}
 
.step-card {
    background: var(--white);
    border-radius: 28px;
    overflow: hidden;
    border: 1px solid var(--border);
    transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
    position: relative;
    z-index: 1;
}
 
.step-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 25px 60px rgba(255,107,53,0.12);
    border-color: var(--orange);
}
 
.step-img {
    height: 160px;
    overflow: hidden;
}
 
.step-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}
 
.step-card:hover .step-img img { transform: scale(1.08); }
 
.step-body {
    padding: 20px 18px 22px;
}
 
.step-num {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    font-weight: 800;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 12px;
    box-shadow: 0 4px 12px rgba(255,107,53,0.3);
}
 
.step-card h3 {
    font-weight: 700;
    font-size: 1rem;
    color: var(--dark);
    margin-bottom: 6px;
}
 
.step-card p {
    font-size: 0.8rem;
    color: var(--muted);
    line-height: 1.55;
}
 
.cta-section {
    padding: 100px 60px;
    background: var(--dark);
    position: relative;
    overflow: hidden;
}
 
.cta-section::before {
    content: '';
    position: absolute;
    top: -200px;
    right: -200px;
    width: 600px;
    height: 600px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255,107,53,0.15) 0%, transparent 70%);
}
 
.cta-inner {
    max-width: 700px;
    position: relative;
    z-index: 1;
}
 
.cta-inner .section-label { color: var(--orange-light); }
.cta-inner .section-title { color: white; }
 
.cta-inner p {
    color: rgba(255,255,255,0.6);
    font-size: 1rem;
    line-height: 1.7;
    margin-top: 16px;
    margin-bottom: 36px;
    max-width: 520px;
}
 
.btn-cta {
    padding: 16px 36px;
    border-radius: 60px;
    border: none;
    background: var(--orange);
    color: white;
    font-family: 'DM Sans', sans-serif;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s;
    box-shadow: 0 8px 30px rgba(255,107,53,0.4);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
 
.btn-cta:hover {
    background: var(--orange-light);
    transform: translateY(-2px);
    box-shadow: 0 14px 40px rgba(255,107,53,0.5);
}
 
.btn-cta-outline {
    background: transparent;
    border: 2px solid white;
    color: white;
    box-shadow: none;
}
 
.btn-cta-outline:hover {
    background: white;
    color: var(--orange);
}
 
.btn-cta-ghost {
    background: rgba(255,255,255,0.12);
    backdrop-filter: blur(10px);
    border: 1.5px solid rgba(255,255,255,0.3);
    color: white;
    box-shadow: none;
}
 
.btn-cta-ghost:hover {
    background: rgba(255,255,255,0.25);
}
 
footer {
    background: #120D08;
    padding: 50px 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-top: 1px solid rgba(255,255,255,0.05);
}
 
.footer-logo {
    font-family: 'Playfair Display', serif;
    font-size: 1.4rem;
    font-weight: 900;
    color: white;
}
 
.footer-logo span { color: var(--orange); }
 
.footer-links {
    display: flex;
    gap: 32px;
    list-style: none;
}
 
.footer-links a {
    color: rgba(255,255,255,0.45);
    text-decoration: none;
    font-size: 0.85rem;
    transition: color 0.2s;
}
 
.footer-links a:hover { color: var(--orange); }
 
.footer-copy {
    color: rgba(255,255,255,0.25);
    font-size: 0.78rem;
}
 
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
.modal-confirm.show { display: flex; animation: fadeInModal 0.2s ease; }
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
@keyframes fadeInModal { from { opacity: 0; } to { opacity: 1; } }
@keyframes slideUpModal { from { transform: translateY(30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
.modal-confirm-icon { font-size: 3.5rem; color: var(--orange); margin-bottom: 16px; }
.modal-confirm-content h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.7rem;
    font-weight: 900;
    color: var(--dark);
    margin-bottom: 12px;
}
.modal-confirm-content p { color: var(--muted); font-size: 1rem; margin-bottom: 28px; }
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
.btn-confirm-no { background: #f1f5f9; color: #4a5568; }
.btn-confirm-no:hover { background: #e2e8f0; transform: translateY(-2px); }
.btn-confirm-yes { background: var(--orange); color: white; box-shadow: 0 4px 12px rgba(255,107,53,0.3); }
.btn-confirm-yes:hover { background: var(--orange-deep); transform: translateY(-2px); box-shadow: 0 8px 20px rgba(255,107,53,0.4); }
@media (max-width: 480px) {
    .modal-confirm-content { padding: 30px 20px; }
    .modal-confirm-buttons { flex-direction: column; gap: 10px; }
}
 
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
@keyframes modalIn {
    from { opacity: 0; transform: scale(0.9) translateY(20px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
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
.auth-box input, .auth-box select {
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
.auth-box input:focus, .auth-box select:focus { border-color: var(--orange); }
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
 
.temoignages-section {
    padding: 100px 0;
    background: var(--cream);
    overflow: hidden;
    position: relative;
}
.temoignages-bg-text {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-family: 'Playfair Display', serif;
    font-size: clamp(80px, 15vw, 160px);
    font-weight: 900;
    color: rgba(255,107,53,0.04);
    white-space: nowrap;
    pointer-events: none;
    letter-spacing: -4px;
    user-select: none;
}
.temoignages-track-wrap {
    overflow: hidden;
    mask-image: linear-gradient(to right, transparent, black 10%, black 90%, transparent);
    -webkit-mask-image: linear-gradient(to right, transparent, black 10%, black 90%, transparent);
}
.temoignages-track {
    display: flex;
    gap: 24px;
    width: max-content;
    animation: scrollTrack 28s linear infinite;
    padding: 20px 0;
}
.temoignages-track:hover { animation-play-state: paused; }
@keyframes scrollTrack {
    from { transform: translateX(0); }
    to { transform: translateX(-50%); }
}
.temo-card {
    background: white;
    border-radius: 28px;
    padding: 32px 28px;
    width: 320px;
    flex-shrink: 0;
    border: 1px solid var(--border);
    box-shadow: 0 8px 30px rgba(26,18,8,0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.temo-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 20px 50px rgba(255,107,53,0.12);
}
.temo-stars {
    color: #f59e0b;
    font-size: 1rem;
    margin-bottom: 14px;
    letter-spacing: 3px;
}
.temo-card p {
    font-size: 0.92rem;
    line-height: 1.7;
    color: var(--mid);
    margin-bottom: 20px;
    font-style: italic;
}
.temo-author {
    display: flex;
    align-items: center;
    gap: 12px;
}
.temo-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1rem;
    flex-shrink: 0;
}
.temo-author strong {
    display: block;
    font-size: 0.9rem;
    color: var(--dark);
}
.temo-author span {
    font-size: 0.75rem;
    color: var(--muted);
}
 
.stats-section {
    background: linear-gradient(135deg, var(--dark) 0%, #2d1a0e 100%);
    padding: 80px 60px;
    position: relative;
    overflow: hidden;
}
.stats-particles {
    position: absolute;
    inset: 0;
    pointer-events: none;
}
.stats-particle {
    position: absolute;
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: var(--orange);
    opacity: 0;
    animation: floatParticle var(--dur) ease-in-out var(--delay) infinite;
}
@keyframes floatParticle {
    0%   { opacity: 0; transform: translateY(100px) scale(0); }
    20%  { opacity: 0.6; }
    80%  { opacity: 0.4; }
    100% { opacity: 0; transform: translateY(-100px) scale(1.5); }
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr); /* MODIF : 3 colonnes au lieu de 4 */
    gap: 40px;
    position: relative;
    z-index: 1;
}
.stats-item {
    text-align: center;
    padding: 20px;
    border-right: 1px solid rgba(255,107,53,0.15);
}
.stats-item:last-child { border-right: none; }
.stats-number {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2.5rem, 4vw, 3.8rem);
    font-weight: 900;
    color: white;
    line-height: 1;
    margin-bottom: 10px;
    display: flex;
    align-items: baseline;
    justify-content: center;
    gap: 2px;
}
.stats-plus { color: var(--orange); font-size: 0.6em; }
.stats-label {
    font-size: 0.85rem;
    color: rgba(255,255,255,0.5);
    text-transform: uppercase;
    letter-spacing: 1.5px;
    font-weight: 500;
}
 
@media (max-width: 768px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .stats-item { border-right: none; border-bottom: 1px solid rgba(255,107,53,0.15); }
    .stats-item:nth-child(3) { border-bottom: none; }
}
 
.leave-review-wrap {
    display: flex;
    justify-content: center;
    padding: 60px 24px 0;
}
.leave-review-box {
    background: white;
    border-radius: 32px;
    padding: 44px 48px;
    max-width: 580px;
    width: 100%;
    box-shadow: 0 20px 60px rgba(26,18,8,0.08);
    border: 1px solid var(--border);
    text-align: center;
}
.leave-review-box h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    font-weight: 900;
    color: var(--dark);
    margin-bottom: 8px;
}
.leave-review-box h3 i { color: var(--orange); margin-right: 8px; }
.lr-sub { color: var(--muted); font-size: 0.88rem; margin-bottom: 24px; }
.lr-form { display: flex; flex-direction: column; gap: 14px; text-align: left; }
.lr-form input, .lr-form textarea {
    padding: 13px 18px;
    border: 2px solid #EDE8E2;
    border-radius: 16px;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.9rem;
    color: var(--dark);
    outline: none;
    transition: border-color 0.2s;
    resize: vertical;
    background: #fdfaf6;
}
.lr-form input:focus, .lr-form textarea:focus { border-color: var(--orange); }
.lr-stars-pick {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-bottom: 4px;
}
.lr-star {
    font-size: 2rem;
    color: #ddd;
    cursor: pointer;
    transition: color 0.15s, transform 0.15s;
    user-select: none;
}
.lr-star:hover, .lr-star.active { color: #f59e0b; transform: scale(1.2); }
.lr-submit {
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    color: white;
    border: none;
    padding: 14px 32px;
    border-radius: 50px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 700;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.25s;
    box-shadow: 0 6px 20px rgba(255,107,53,0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.lr-submit:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(255,107,53,0.4); }
.lr-success {
    background: #d1fae5; color: #065f46;
    padding: 12px 18px; border-radius: 12px;
    margin-bottom: 16px; font-weight: 600;
    border-left: 4px solid #10b981;
}
.lr-error {
    background: #fee2e2; color: #991b1b;
    padding: 12px 18px; border-radius: 12px;
    margin-bottom: 16px; font-weight: 600;
    border-left: 4px solid #ef4444;
}
.lr-login-prompt {
    display: flex; flex-direction: column;
    align-items: center; gap: 12px;
    padding: 20px; color: var(--muted);
}
.lr-login-prompt i { font-size: 2rem; color: var(--orange); }
.cta-logged-btns {
    display: flex;
    gap: 16px;
    justify-content: center;
    flex-wrap: wrap;
    margin-top: 4px;
}
 
@media (max-width: 768px) {
    .cta-logged-btns { flex-direction: column; align-items: center; }
}
@media (max-width: 768px) {
    .hero-content { max-width: 100%; }
    .steps-row { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 768px) {
    .navbar { padding: 0 24px; }
    .nav-links { display: none; }
    .hero { padding: 100px 24px 60px; }
    .services-section, .how-section, .cta-section { padding: 70px 24px; }
    .section-header { flex-direction: column; align-items: flex-start; gap: 8px; }
    .section-sub { text-align: left; max-width: 100%; }
    .services-grid { grid-template-columns: repeat(2, 1fr); gap: 14px; }
    .steps-row { grid-template-columns: repeat(2, 1fr); }
    footer { flex-direction: column; gap: 24px; text-align: center; padding: 40px 24px; }
    .footer-links { flex-wrap: wrap; justify-content: center; gap: 20px; }
    .hero-stats { gap: 20px; }
}
</style>
</head>
<body>
 
<div class="cursor-glow" id="cursorGlow"></div>
 
<!-- ===== NAVBAR ===== -->
<header class="navbar" id="navbar">
    <a class="logo" href="index.php">Domi<span>Serv</span></a>
    <ul class="nav-links">
        <li><a href="index.php">Accueil</a></li>
        <li><a href="faq.php">FAQ</a></li>
        <li><a href="contact.php">Contact</a></li>
        <?php if(isset($_SESSION['user'])): ?>
        <li><a href="mon_compte.php">Mon compte</a></li>
            <li>
                <a href="messagerie.php">
                    Mes messages
                    <?php if(isset($nb_non_lus) && $nb_non_lus > 0): ?>
                        <span class="badge-msg"><?php echo $nb_non_lus; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endif; ?>
    </ul>
    <div class="nav-actions">
        <button class="btn-ghost" id="accountBtn">
            <div class="user-avatar-small">
                <?php echo isset($_SESSION['user']) ? strtoupper(substr($_SESSION['user']['nom'], 0, 1)) : '👤'; ?>
            </div>
            <?php echo isset($_SESSION['user']) ? htmlspecialchars($_SESSION['user']['nom']) : 'Mon compte'; ?>
        </button>
        <?php if(!isset($_SESSION['user'])): ?>
            <button class="btn-primary" id="openAuth">Connexion</button>
        <?php else: ?>
            <button class="btn-primary" id="logoutBtn" onclick="return confirmDeconnexion();">Déconnexion</button>
        <?php endif; ?>
    </div>
</header>
 
<!-- ===== HERO AVEC SLIDER EN FOND ===== -->
<section class="hero">
    <div class="hero-slider">
        <img src="https://images.unsplash.com/photo-1581578731548-c64695cc6952?w=1600&q=80" class="slide active" alt="Service à domicile">
        <img src="images/nou.jpeg" class="slide" alt="Prestataire">
        <img src="images/ele.jpeg" class="slide" alt="Prestataire">
        <img src="images/gle.jpeg" class="slide" alt="Prestataire">
        <img src="https://images.unsplash.com/photo-1527515637462-cff94eecc1ac?w=1600&q=80" class="slide" alt="Entretien">
    </div>
 
    <div class="hero-deco">
        <svg viewBox="0 0 800 800" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="400" cy="400" r="350" stroke="#FF6B35" stroke-width="1"/>
            <circle cx="400" cy="400" r="250" stroke="#FF6B35" stroke-width="1"/>
            <circle cx="400" cy="400" r="150" stroke="#FF6B35" stroke-width="1"/>
            <line x1="0" y1="400" x2="800" y2="400" stroke="#FF6B35" stroke-width="0.5"/>
            <line x1="400" y1="0" x2="400" y2="800" stroke="#FF6B35" stroke-width="0.5"/>
        </svg>
    </div>
    <div class="dot dot-1"></div>
    <div class="dot dot-2"></div>
    <div class="dot dot-3"></div>
    <div class="dot dot-4"></div>
 
    <div class="hero-content">
        <div class="hero-badge">🇩🇿 &nbsp;Plateforme Algérienne</div>
        <h1>Trouvez le service<br>dont vous avez <em>besoin</em>,<br>près de chez vous</h1>
        <p class="hero-sub">DomiServ connecte clients et prestataires de confiance — plomberie, beauté, cours, cuisine et bien plus partout en Algérie.</p>
 
        <div class="search-wrap">
            <input type="text" id="searchGlobal" placeholder="Ex: plombier, coiffeur, cours d'anglais…" autocomplete="off">
            <div class="search-icon">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z" stroke="white" stroke-width="2.5" stroke-linecap="round" fill="none"/></svg>
            </div>
            <div id="searchResultsGlobal" class="search-results-global"></div>
        </div>
 
        <div class="hero-stats">
            <div class="stat">
                <span class="stat-num"><?php echo $stat_specialites; ?>+</span>
                <span class="stat-label">Spécialités</span>
            </div>
            <div class="stat-sep"></div>
            <div class="stat">
                <span class="stat-num"><?php echo $stat_wilayas; ?></span>
                <span class="stat-label">Wilayas couvertes</span>
            </div>
            <div class="stat-sep"></div>
            <div class="stat">
                <span class="stat-num"><?php echo $stat_services; ?></span>
                <span class="stat-label">Catégories de services</span>
            </div>
        </div>
    </div>
</section>
 
<!-- ===== SERVICES ===== -->
<section class="services-section">
    <div class="section-header">
        <div>
            <p class="section-label">Ce que nous proposons</p>
            <h2 class="section-title">Explorez nos<br>catégories</h2>
        </div>
        <p class="section-sub">Des dizaines de spécialités disponibles dans chaque catégorie</p>
    </div>
 
    <div class="services-grid" id="categories">
        <?php
        $stmt = $pdo->query("SELECT * FROM services ORDER BY nom");
        $serviceImages = [
            'travaux'      => 'images/9.jpeg',
            'nourrice'     => 'images/8.jpeg',
            'informatique' => 'images/5.jpeg',
            'cuisinier'    => 'images/4.jpeg',
            'livraison'    => 'images/6.jpeg',
            'maintenance'  => 'images/net.jpeg',
            'cours'        => 'images/3.jpeg',
            'beaute'       => 'images/11.jpeg',
        ];
        $serviceEmoji = [
            'travaux'      => '',
            'nourrice'     => '',
            'informatique' => '',
            'cuisinier'    => '',
            'livraison'    => '',
            'maintenance'  => '',
            'cours'        => '',
            'beaute'       => '',
        ];
        while($svc = $stmt->fetch()):
            $img  = $serviceImages[$svc['nom']] ?? 'images/services/default.png';
            $displayName = ucfirst($svc['nom']);
            if($svc['nom'] == 'maintenance') $displayName = 'Maintenance';
            $emoji = $serviceEmoji[$svc['nom']] ?? '⭐';
        ?>
        <div class="service-card" onclick="openService('<?php echo $svc['nom']; ?>')">
            <div class="service-img-wrap">
                <img src="<?php echo $img; ?>" alt="<?php echo $displayName; ?>" loading="lazy">
            </div>
            <div class="service-info">
                <div class="service-name"><?php echo $emoji; ?> <?php echo $displayName; ?></div>
                <div class="service-arrow">Voir les annonces →</div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</section>
 
<!-- ===== COMMENT CA MARCHE ===== -->
<section class="how-section">
    <div class="section-header">
        <div>
            <p class="section-label">Simple & Rapide</p>
            <h2 class="section-title">Comment ça<br>marche ?</h2>
        </div>
        <p class="section-sub">Cinq étapes simples pour trouver ou proposer un service</p>
    </div>
 
    <div class="steps-row">
        <div class="step-card">
            <div class="step-img"><img src="images/re.jpeg" alt="Rechercher" loading="lazy"></div>
            <div class="step-body">
                <div class="step-num">1</div>
                <h3>Recherchez</h3>
                <p>Trouvez l'offre ou la demande qui correspond à vos besoins</p>
            </div>
        </div>
        <div class="step-card">
            <div class="step-img"><img src="images/he.jpeg" alt="Choisir" loading="lazy"></div>
            <div class="step-body">
                <div class="step-num">2</div>
                <h3>Choisissez</h3>
                <p>Comparez les profils, tarifs et avis des utilisateurs</p>
            </div>
        </div>
        <div class="step-card">
            <div class="step-img"><img src="images/mess.jpeg" alt="Contacter" loading="lazy"></div>
            <div class="step-body">
                <div class="step-num">3</div>
                <h3>Contactez</h3>
                <p>Contactez directement le prestataire</p>
            </div>
        </div>
        <div class="step-card">
            <div class="step-img"><img src="images/ge.jpeg" alt="Confirmer" loading="lazy"></div>
            <div class="step-body">
                <div class="step-num">4</div>
                <h3>Confirmez</h3>
                <p>Validez la prestation et fixez la date d'intervention</p>
            </div>
        </div>
        <div class="step-card">
            <div class="step-img"><img src="images/de.jpeg" alt="Profiter" loading="lazy"></div>
            <div class="step-body">
                <div class="step-num">5</div>
                <h3>Profitez & Notez</h3>
                <p>Recevez le service à domicile et laissez votre avis</p>
            </div>
        </div>
    </div>
</section>
 
<!-- ===== SECTION TEMOIGNAGES ANIMEE ===== -->
<section class="temoignages-section">
    <div class="temoignages-bg-text">DomiServ</div>
    <div class="section-header" style="padding: 0 60px; margin-bottom: 56px;">
        <div>
            <p class="section-label">Ce qu'ils disent</p>
            <h2 class="section-title">Ils nous font<br>confiance</h2>
        </div>
        <p class="section-sub">Les vrais avis de nos utilisateurs en Algérie</p>
    </div>
 
    <?php if(!empty($temoignages)): ?>
    <div class="temoignages-track-wrap">
        <div class="temoignages-track" id="temoignagesTrack">
            <?php foreach($temoignages as $t):
                $initiale = strtoupper(substr($t['auteur_nom'], 0, 1));
                $colors = ['linear-gradient(135deg,#FF6B35,#E8521A)', 'linear-gradient(135deg,#667eea,#764ba2)', 'linear-gradient(135deg,#10b981,#059669)', 'linear-gradient(135deg,#f59e0b,#d97706)', 'linear-gradient(135deg,#ec4899,#be185d)', 'linear-gradient(135deg,#3b82f6,#1d4ed8)'];
                $color = $colors[$t['id'] % count($colors)];
            ?>
            <div class="temo-card">
                <div class="temo-stars"><?php echo str_repeat('&#9733;', $t['note']) . str_repeat('&#9734;', 5 - $t['note']); ?></div>
                <p>"<?php echo htmlspecialchars($t['contenu']); ?>"</p>
                <div class="temo-author">
                    <div class="temo-avatar" style="background:<?php echo $color; ?>"><?php echo $initiale; ?></div>
                    <div>
                        <strong><?php echo htmlspecialchars($t['auteur_nom']); ?></strong>
                        <?php if($t['prestataire_nom']): ?>
                            <span>Prestataire : <?php echo htmlspecialchars($t['prestataire_nom']); ?></span>
                        <?php elseif($t['auteur_wilaya']): ?>
                            <span><?php echo htmlspecialchars($t['auteur_wilaya']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if(count($temoignages) > 3): /* Dupliquer pour boucle infinie */
                foreach($temoignages as $t):
                    $initiale = strtoupper(substr($t['auteur_nom'], 0, 1));
                    $colors = ['linear-gradient(135deg,#FF6B35,#E8521A)', 'linear-gradient(135deg,#667eea,#764ba2)', 'linear-gradient(135deg,#10b981,#059669)', 'linear-gradient(135deg,#f59e0b,#d97706)', 'linear-gradient(135deg,#ec4899,#be185d)', 'linear-gradient(135deg,#3b82f6,#1d4ed8)'];
                    $color = $colors[$t['id'] % count($colors)]; ?>
                <div class="temo-card">
                    <div class="temo-stars"><?php echo str_repeat('&#9733;', $t['note']) . str_repeat('&#9734;', 5 - $t['note']); ?></div>
                    <p>"<?php echo htmlspecialchars($t['contenu']); ?>"</p>
                    <div class="temo-author">
                        <div class="temo-avatar" style="background:<?php echo $color; ?>"><?php echo $initiale; ?></div>
                        <div><strong><?php echo htmlspecialchars($t['auteur_nom']); ?></strong>
                        <?php if($t['prestataire_nom']): ?><span>Prestataire : <?php echo htmlspecialchars($t['prestataire_nom']); ?></span><?php endif; ?></div>
                    </div>
                </div>
                <?php endforeach; endif; ?>
        </div>
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:40px;color:var(--muted);">Soyez le premier à laisser un avis !</div>
    <?php endif; ?>
 
    <!-- Formulaire laisser un avis -->
    <div class="leave-review-wrap">
        <div class="leave-review-box">
            <h3><i class="fas fa-pen-alt"></i> Partagez votre expérience</h3>
            <p class="lr-sub">Vous avez utilisé DomiServ ? Votre avis aide la communauté !</p>
            <?php if($msg_temo === 'success'): ?>
                <div class="lr-success"><i class="fas fa-check-circle"></i> Merci ! Votre avis a été publié.</div>
            <?php elseif($msg_temo === 'error'): ?>
                <div class="lr-error"><i class="fas fa-exclamation-circle"></i> Votre avis doit faire au moins 20 caractères.</div>
            <?php endif; ?>
            <?php if(isset($_SESSION['user'])): ?>
            <form method="POST" class="lr-form">
                <input type="hidden" name="action" value="soumettre_temoignage">
                <div class="lr-stars-pick" id="lrStarsPick">
                    <span class="lr-star" data-val="1">&#9733;</span>
                    <span class="lr-star" data-val="2">&#9733;</span>
                    <span class="lr-star" data-val="3">&#9733;</span>
                    <span class="lr-star" data-val="4">&#9733;</span>
                    <span class="lr-star" data-val="5">&#9733;</span>
                    <input type="hidden" name="note_temo" id="lrNoteInput" value="5">
                </div>
                <input type="text" name="prestataire" placeholder="Nom du prestataire (optionnel)" maxlength="100">
                <textarea name="contenu" placeholder="Décrivez votre expérience en quelques mots... (min. 20 caractères)" required minlength="20" rows="4"></textarea>
                <button type="submit" class="lr-submit">Publier mon avis <i class="fas fa-paper-plane"></i></button>
            </form>
            <?php else: ?>
            <div class="lr-login-prompt">
                <i class="fas fa-lock"></i>
                <p>Connectez-vous pour laisser un avis</p>
                <button onclick="document.getElementById('loginModal').classList.add('show')" class="lr-submit" style="max-width:200px;margin:0 auto;">Se connecter</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
 
<!-- ===== SECTION CHIFFRES CLES (sans taux de satisfaction) ===== -->
<section class="stats-section">
    <div class="stats-particles" id="statsParticles"></div>
    <div class="stats-grid">
        <div class="stats-item" data-target="<?php echo (int)$stat_annonces; ?>">
            <div class="stats-number"><span class="counter">0</span><?php if($stat_annonces > 0): ?><span class="stats-plus">+</span><?php endif; ?></div>
            <div class="stats-label">Annonces publiées</div>
        </div>
        <div class="stats-item" data-target="<?php echo (int)$stat_utilisateurs; ?>">
            <div class="stats-number"><span class="counter">0</span><?php if($stat_utilisateurs > 0): ?><span class="stats-plus">+</span><?php endif; ?></div>
            <div class="stats-label">Utilisateurs inscrits</div>
        </div>
        <div class="stats-item" data-target="<?php echo (int)$stat_wilayas; ?>">
            <div class="stats-number"><span class="counter">0</span></div>
            <div class="stats-label">Wilayas couvertes</div>
        </div>
    </div>
</section>
 
<!-- ===== CTA ===== -->
<section class="cta-section">
    <div class="cta-inner">
        <?php if(!isset($_SESSION['user'])): ?>
            <!-- Utilisateur déconnecté : afficher uniquement le bouton d'inscription -->
            <p class="section-label">Rejoignez-nous</p>
            <h2 class="section-title">Prêt à trouver ou<br>proposer un service ?</h2>
            <p>Créez votre compte gratuitement et accédez à des centaines d'annonces partout en Algérie. Que vous soyez client ou prestataire, DomiServ est fait pour vous.</p>
            <button class="btn-cta" id="ctaRegisterBtn" style="margin-top: 16px;">Créer un compte gratuit →</button>
        <?php else: ?>
            <!-- Utilisateur connecté : afficher les deux boutons de publication + Mon compte -->
            <p class="section-label">Bienvenue, <?php echo htmlspecialchars($_SESSION['user']['nom']); ?> 👋</p>
            <h2 class="section-title">Que voulez-vous<br>faire aujourd'hui ?</h2>
            <p>Publiez une nouvelle annonce, consultez vos messages ou explorez les services disponibles près de chez vous.</p>
            <div class="cta-logged-btns">
                <button class="btn-cta" id="publierOffreBtn">+ Publier une offre</button>
                <button class="btn-cta btn-cta-outline" id="publierDemandeBtn">📝 Publier une demande</button>
                <a href="mon_compte.php" class="btn-cta btn-cta-ghost"><i class="fas fa-user-circle"></i> Mon compte</a>
            </div>
        <?php endif; ?>
    </div>
</section>
 
<!-- ===== FOOTER (avec lien Accueil unique) ===== -->
<footer>
    <div class="footer-logo">Domi<span>Serv</span></div>
    <ul class="footer-links">
        <li><a href="index.php">Accueil</a></li>   <!-- MODIF : remplace Conditions et Aide -->
    </ul>
    <p class="footer-copy">© 2025 DomiServ — Algérie</p>
</footer>
 
<!-- ===== MODALES (identiques) ===== -->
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
 
<!-- Modal de confirmation stylisée pour la déconnexion -->
<div class="modal-confirm" id="logoutConfirmModal">
    <div class="modal-confirm-content">
        <div class="modal-confirm-icon">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <h3>Déconnexion</h3>
        <p>Voulez-vous vraiment vous déconnecter ?</p>
        <div class="modal-confirm-buttons">
            <button class="btn-confirm-no" id="cancelLogoutBtn">Annuler</button>
            <button class="btn-confirm-yes" id="confirmLogoutBtn">Oui, déconnecter</button>
        </div>
    </div>
</div>
 
<script>
// ========== SLIDER D'IMAGES DE FOND ==========
let slides = document.querySelectorAll('.hero-slider .slide');
let currentSlide = 0;
if(slides.length > 0) {
    setInterval(() => {
        slides[currentSlide].classList.remove('active');
        currentSlide = (currentSlide + 1) % slides.length;
        slides[currentSlide].classList.add('active');
    }, 3000);
}
 
// ===== COMPTEURS ANIMES =====
function animateCounter(el, target, duration) {
    let start = 0;
    const step = target / (duration / 16);
    const timer = setInterval(() => {
        start += step;
        if (start >= target) { start = target; clearInterval(timer); }
        el.textContent = Math.floor(start).toLocaleString('fr-DZ');
    }, 16);
}
 
const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting && !entry.target.dataset.animated) {
            entry.target.dataset.animated = '1';
            const target = parseInt(entry.target.dataset.target);
            const counter = entry.target.querySelector('.counter');
            animateCounter(counter, target, 1800);
        }
    });
}, { threshold: 0.3 });
 
document.querySelectorAll('.stats-item').forEach(el => counterObserver.observe(el));
 
// ===== PARTICULES FLOTTANTES =====
const particlesContainer = document.getElementById('statsParticles');
if (particlesContainer) {
    for (let i = 0; i < 30; i++) {
        const p = document.createElement('div');
        p.className = 'stats-particle';
        p.style.left = Math.random() * 100 + '%';
        p.style.setProperty('--dur', (3 + Math.random() * 5) + 's');
        p.style.setProperty('--delay', (Math.random() * 6) + 's');
        p.style.width = p.style.height = (2 + Math.random() * 5) + 'px';
        particlesContainer.appendChild(p);
    }
}
 
// ========== CURSOR GLOW ==========
const glow = document.getElementById('cursorGlow');
document.addEventListener('mousemove', e => {
    glow.style.left = e.clientX + 'px';
    glow.style.top = e.clientY + 'px';
});
 
// ========== NAVBAR SCROLL ==========
window.addEventListener('scroll', () => {
    document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 40);
});
 
function openService(service) {
    window.location.href = "service.php?type=" + service;
}
 
// ========== RECHERCHE EN TEMPS RÉEL ==========
let searchTimeout;
const searchInput = document.getElementById("searchGlobal");
const resultsDiv = document.getElementById("searchResultsGlobal");
 
function searchGlobal() {
    const term = searchInput.value.trim();
    if(term.length < 1) { 
        resultsDiv.style.display = "none"; 
        return; 
    }
    resultsDiv.innerHTML = '<div class="search-loading">Recherche en cours…</div>';
    resultsDiv.style.display = "block";
    fetch(`search_global.php?q=${encodeURIComponent(term)}`)
        .then(r => r.json())
        .then(data => {
            if(!data || data.length === 0) {
                resultsDiv.innerHTML = `<div class="search-result-empty">Aucun résultat pour "${escapeHtml(term)}"</div>`;
                return;
            }
            if(data[0] && (data[0].type === 'specialite' || data[0].type === 'service')) {
                resultsDiv.innerHTML = data.map(item => `
                    <div class="search-result-item" onclick="goToSpecialite('${escapeHtml(item.service_nom||item.nom)}','${escapeHtml(item.nom)}','${item.type}')">
                        <div>
                            <div class="result-title">${escapeHtml(item.message)}</div>
                            <div class="result-subtitle">
                                <span class="result-type">${item.type === 'specialite' ? 'Spécialité' : 'Catégorie'}</span>
                                <span>Voir les annonces</span>
                            </div>
                        </div>
                    </div>`).join('');
            } else {
                resultsDiv.innerHTML = data.map(item => `
                    <div class="search-result-item" onclick="goToAnnonce(${item.id},'${item.type}','${escapeHtml(item.service_nom)}')">
                        <div style="flex:1">
                            <div class="result-title">${escapeHtml(item.specialite)}</div>
                            <div class="result-subtitle">
                                <span>${escapeHtml(item.wilaya||'Algérie')}</span>
                                <span class="result-type ${item.type}">${item.type}</span>
                            </div>
                        </div>
                        <div class="result-price">${Number(item.tarif).toLocaleString()} DA</div>
                    </div>`).join('');
            }
            resultsDiv.style.display = "block";
        })
        .catch(() => { resultsDiv.innerHTML = '<div class="search-result-empty">Erreur lors de la recherche</div>'; });
}
 
function goToSpecialite(serviceNom, specialiteNom, type) {
    window.location.href = `service.php?type=${encodeURIComponent(serviceNom)}&specialite=${encodeURIComponent(specialiteNom)}`;
}
 
function goToAnnonce(id, type, serviceNom) {
    window.location.href = `service.php?type=${encodeURIComponent(serviceNom||'travaux')}&annonce_id=${id}&type_annonce=${type}`;
}
 
function escapeHtml(str) {
    if(!str) return '';
    return str.replace(/[&<>]/g, function(m) {
        if(m === '&') return '&amp;';
        if(m === '<') return '&lt;';
        if(m === '>') return '&gt;';
        return m;
    });
}
 
if(searchInput) {
    searchInput.addEventListener("input", () => { 
        clearTimeout(searchTimeout); 
        searchTimeout = setTimeout(searchGlobal, 300); 
    });
}
document.addEventListener("click", e => {
    if(!e.target.closest(".search-wrap")) resultsDiv.style.display = "none";
});
 
// ===== GESTION MODALE CONFIRMATION DÉCONNEXION =====
function confirmDeconnexion() {
    document.getElementById('logoutConfirmModal').classList.add('show');
    return false;
}
document.getElementById('cancelLogoutBtn')?.addEventListener('click', function() {
    document.getElementById('logoutConfirmModal').classList.remove('show');
});
document.getElementById('confirmLogoutBtn')?.addEventListener('click', function() {
    window.location.href = "logout.php";
});
document.getElementById('logoutConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('show');
});
 
// ========== GESTION DES MODALES ET AUTHENTIFICATION ==========
document.addEventListener("DOMContentLoaded", () => {
    const loginModal    = document.getElementById("loginModal");
    const registerModal = document.getElementById("registerModal");
 
    document.getElementById("openAuth")?.addEventListener("click", () => loginModal.classList.add("show"));
    document.getElementById("ctaRegisterBtn")?.addEventListener("click", () => registerModal.classList.add("show"));
    document.getElementById("closeLogin")?.addEventListener("click", () => loginModal.classList.remove("show"));
    document.getElementById("closeRegister")?.addEventListener("click", () => registerModal.classList.remove("show"));
    document.getElementById("switchToRegister")?.addEventListener("click", e => { e.preventDefault(); loginModal.classList.remove("show"); registerModal.classList.add("show"); });
    document.getElementById("switchToLogin")?.addEventListener("click", e => { e.preventDefault(); registerModal.classList.remove("show"); loginModal.classList.add("show"); });
    document.getElementById("accountBtn")?.addEventListener("click", () => {
        <?php if(isset($_SESSION['user'])): ?>
            window.location.href = "mon_compte.php";
        <?php else: ?>
            loginModal.classList.add("show");
        <?php endif; ?>
    });
 
    // Fermer modals en cliquant à l'extérieur
    [loginModal, registerModal].forEach(m => {
        m?.addEventListener("click", e => { if(e.target === m) m.classList.remove("show"); });
    });
 
    // Connexion AJAX avec redirection après intention d'ajout
    document.getElementById("loginForm")?.addEventListener("submit", async e => {
        e.preventDefault();
        const email = document.getElementById("loginEmail").value;
        const password = document.getElementById("loginPassword").value;
        const response = await fetch("login.php", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: new URLSearchParams({ email, password })
        });
        const data = await response.json();
        if(data.success) {
            // Vérifier s'il y avait une intention d'ajout d'annonce (ex: clic sur publier depuis non connecté)
            const typeAnnonce = sessionStorage.getItem('type_annonce');
            const serviceAnnonce = sessionStorage.getItem('service_annonce');
            if(typeAnnonce && serviceAnnonce !== null) {
                sessionStorage.removeItem('type_annonce');
                sessionStorage.removeItem('service_annonce');
                const service = serviceAnnonce || 'travaux';
                window.location.href = `service.php?type=${encodeURIComponent(service)}&ajouter=${typeAnnonce}`;
            } else {
                location.reload();
            }
        } else {
            alert(data.message);
        }
    });
 
    // Boutons publier offre/demande pour utilisateur connecté (redirection directe vers choix du service)
    const publierOffre = document.getElementById('publierOffreBtn');
    const publierDemande = document.getElementById('publierDemandeBtn');
    if(publierOffre) publierOffre.addEventListener('click', () => {
        window.location.href = 'choisir_service.php?type=offre';
    });
    if(publierDemande) publierDemande.addEventListener('click', () => {
        window.location.href = 'choisir_service.php?type=demande';
    });
 
    // Boutons publier offre/demande pour non connectés (avant, on stockait l'intention dans sessionStorage)
    // Maintenant ces boutons n'existent plus pour les non connectés, donc pas nécessaire.
 
    // Inscription AJAX avec validation renforcée (sans le champ type)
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
 
    // Scroll reveal
    const observer = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if(e.isIntersecting) {
                e.target.style.opacity = '1';
                e.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });
 
    document.querySelectorAll('.service-card, .step-card').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        observer.observe(el);
    });
});
 
// ===== STAR PICKER AVIS =====
const lrStars = document.querySelectorAll('.lr-star');
const lrNoteInput = document.getElementById('lrNoteInput');
if(lrStars.length) {
    let selectedVal = 5;
    lrStars.forEach(s => s.classList.add('active'));
    lrStars.forEach(star => {
        star.addEventListener('mouseover', () => {
            const val = parseInt(star.dataset.val);
            lrStars.forEach(s => s.classList.toggle('active', parseInt(s.dataset.val) <= val));
        });
        star.addEventListener('mouseout', () => {
            lrStars.forEach(s => s.classList.toggle('active', parseInt(s.dataset.val) <= selectedVal));
        });
        star.addEventListener('click', () => {
            selectedVal = parseInt(star.dataset.val);
            if(lrNoteInput) lrNoteInput.value = selectedVal;
            lrStars.forEach(s => s.classList.toggle('active', parseInt(s.dataset.val) <= selectedVal));
        });
    });
}
</script>
</body>
</html>