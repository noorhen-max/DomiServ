<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FAQ - DomiServ</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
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
 
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}
 
body {
    font-family: 'DM Sans', sans-serif;
    background: var(--cream);
    color: var(--dark);
    overflow-x: hidden;
}
 
/* ===== NAVBAR (identique à l'accueil) ===== */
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
 
.logo span {
    color: var(--orange);
}
 
.nav-links {
    display: flex;
    gap: 40px;
    list-style: none;
}
 
.nav-links a {
    color: var(--mid);
    text-decoration: none;
    font-size: 0.92rem;
    font-weight: 500;
    letter-spacing: 0.3px;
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
 
/* ===== HERO PAGE (version mini) ===== */
.page-hero {
    padding: 140px 60px 80px;
    text-align: center;
    background: linear-gradient(135deg, var(--cream) 0%, #fff5ed 100%);
    border-bottom: 1px solid var(--border);
}
 
.page-hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2.5rem, 4vw, 3.8rem);
    font-weight: 900;
    color: var(--dark);
    margin-bottom: 20px;
}
 
.page-hero h1 span {
    color: var(--orange);
}
 
.page-hero p {
    font-size: 1.1rem;
    color: var(--muted);
    max-width: 620px;
    margin: 0 auto;
    line-height: 1.6;
}
 
/* ===== SECTION FAQ ===== */
.faq-section {
    max-width: 1000px;
    margin: 60px auto;
    padding: 0 30px;
}
 
.faq-category {
    margin-bottom: 56px;
}
 
.faq-category h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--dark);
    margin-bottom: 28px;
    padding-bottom: 12px;
    border-bottom: 2px solid var(--border);
    letter-spacing: -0.3px;
}
 
.faq-item {
    background: var(--white);
    border-radius: 24px;
    margin-bottom: 16px;
    border: 1px solid var(--border);
    transition: all 0.3s ease;
    overflow: hidden;
}
 
.faq-item:hover {
    border-color: var(--orange);
    box-shadow: 0 10px 30px rgba(255,107,53,0.08);
}
 
.faq-question {
    padding: 20px 28px;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 600;
    font-size: 1.05rem;
    color: var(--dark);
    transition: all 0.2s;
}
 
.faq-question:hover {
    background: var(--card-bg);
    color: var(--orange);
}
 
.faq-question .question-text {
    flex: 1;
    padding-right: 15px;
}
 
.faq-question .icon {
    color: var(--orange);
    font-size: 1.2rem;
    transition: transform 0.3s;
    font-weight: 500;
}
 
.faq-item.active .faq-question .icon {
    transform: rotate(180deg);
}
 
.faq-answer {
    padding: 0 28px;
    max-height: 0;
    overflow: hidden;
    transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
    background: var(--cream);
    border-top: 1px solid transparent;
}
 
.faq-item.active .faq-answer {
    padding: 22px 28px;
    max-height: 400px;
    border-top-color: var(--border);
}
 
.faq-answer p {
    line-height: 1.65;
    color: var(--mid);
    font-size: 0.95rem;
}
 
/* ===== CONTACT CARD ===== */
.contact-card {
    background: var(--white);
    border-radius: 32px;
    border: 1px solid var(--border);
    padding: 48px 40px;
    text-align: center;
    margin: 40px auto 60px;
    max-width: 800px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
 
.contact-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 25px 50px rgba(255,107,53,0.1);
    border-color: var(--orange-light);
}
 
.contact-card h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--dark);
    margin-bottom: 16px;
}
 
.contact-card p {
    color: var(--muted);
    font-size: 1rem;
    margin-bottom: 32px;
    line-height: 1.6;
}
 
.btn-outline {
    padding: 12px 32px;
    border-radius: 60px;
    background: transparent;
    border: 2px solid var(--orange);
    color: var(--orange);
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.25s;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
}
 
.btn-outline:hover {
    background: var(--orange);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(255,107,53,0.3);
}
 
.back-link {
    text-align: center;
    margin: 30px 0 70px;
}
 
.back-link a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--mid);
    text-decoration: none;
    font-weight: 500;
    padding: 12px 24px;
    background: var(--white);
    border-radius: 60px;
    border: 1px solid var(--border);
    transition: all 0.2s;
}
 
.back-link a:hover {
    border-color: var(--orange);
    color: var(--orange);
    transform: translateX(-4px);
}
 
/* ===== FOOTER ===== */
footer {
    background: #120D08;
    padding: 50px 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-top: 1px solid rgba(255,255,255,0.05);
    margin-top: 40px;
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
 
/* ===== MODALS (comme service.php) ===== */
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
 
.auth-box input:focus, .auth-box select:focus {
    border-color: var(--orange);
}
 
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
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(26, 18, 8, 0.7);
    backdrop-filter: blur(8px);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 3000;
}
.modal-confirm.show { display: flex; }
.modal-confirm-content {
    background: white;
    border-radius: 32px;
    padding: 40px 36px;
    max-width: 400px;
    width: 90%;
    text-align: center;
    box-shadow: 0 25px 50px rgba(0,0,0,0.2);
    border: 1px solid rgba(255,107,53,0.12);
}
.modal-confirm-icon { font-size: 3.5rem; color: #FF6B35; margin-bottom: 16px; }
.modal-confirm-content h3 { font-size: 1.7rem; font-weight: 900; color: #1A1208; margin-bottom: 12px; }
.modal-confirm-content p { color: #9A8070; font-size: 1rem; margin-bottom: 28px; }
.modal-confirm-buttons { display: flex; gap: 16px; justify-content: center; }
.btn-confirm-no, .btn-confirm-yes { padding: 12px 28px; border-radius: 60px; font-weight: 600; font-size: 0.9rem; border: none; cursor: pointer; transition: all 0.2s; }
.btn-confirm-no { background: #f1f5f9; color: #4a5568; }
.btn-confirm-no:hover { background: #e2e8f0; }
.btn-confirm-yes { background: #FF6B35; color: white; box-shadow: 0 4px 12px rgba(255,107,53,0.3); }
.btn-confirm-yes:hover { background: #E8521A; }
 
/* Responsive */
@media (max-width: 768px) {
    .navbar { padding: 0 24px; }
    .nav-links { display: none; }
    .page-hero { padding: 110px 24px 50px; }
    .faq-section { padding: 0 20px; }
    .faq-category h2 { font-size: 1.5rem; }
    .faq-question { padding: 16px 20px; font-size: 0.95rem; }
    .faq-item.active .faq-answer { padding: 16px 20px; }
    .contact-card { margin: 30px 20px 40px; padding: 32px 24px; }
    footer { flex-direction: column; gap: 24px; text-align: center; padding: 40px 24px; }
    .footer-links { flex-wrap: wrap; justify-content: center; gap: 20px; }
}
</style>
</head>
<body>
 
<!-- ===== NAVBAR ===== -->
<header class="navbar" id="navbar">
    <a class="logo" href="index.php">Domi<span>Serv</span></a>
    <ul class="nav-links">
        <li><a href="index.php">Accueil</a></li>
        <li><a href="faq.php">FAQ</a></li>
        <li><a href="contact.php">Contact</a></li>
        <?php if(isset($_SESSION['user'])): ?><li><a href="messagerie.php">Mes messages</a></li><?php endif; ?>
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
            <button class="btn-primary" id="logoutBtn">Déconnexion</button>
        <?php endif; ?>
    </div>
</header>
 
<!-- ===== PAGE HEADER ===== -->
<div class="page-hero">
    <h1>Foire aux <span>questions</span></h1>
    <p>Toutes les réponses pour bien utiliser DomiServ en Algérie</p>
</div>
 
<!-- ===== FAQ CONTENT ===== -->
<div class="faq-section">
    <!-- Catégorie 1 : Généralités -->
    <div class="faq-category">
        <h2>Généralités</h2>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Qu'est-ce que DomiServ ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>DomiServ est une plateforme algérienne qui met en relation des prestataires de services à domicile avec des clients. Vous pouvez trouver des professionnels pour vos travaux, garde d'enfants, cours particuliers, beauté, et bien plus encore.</p>
            </div>
        </div>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Les services sont-ils gratuits ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>L'inscription et la consultation des annonces sont entièrement gratuites. Les prestataires fixent leurs propres tarifs pour leurs services. Aucun frais caché.</p>
            </div>
        </div>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Dans quelles villes DomiServ est-il disponible ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>DomiServ est disponible dans toute l'Algérie, couvrant plus de 48 wilayas. Les annonces sont géolocalisées pour trouver des prestataires près de chez vous.</p>
            </div>
        </div>
    </div>
    <!-- Catégorie 2 : Compte et inscription -->
    <div class="faq-category">
        <h2>Compte et inscription</h2>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Comment créer un compte ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Cliquez sur "Connexion" en haut à droite, puis sur "Créer un compte". Remplissez le formulaire avec vos informations (nom, prénom, email, téléphone, mot de passe) et validez. C'est gratuit et rapide.</p>
            </div>
        </div>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Comment me connecter ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Cliquez sur "Connexion", entrez votre email et votre mot de passe, puis validez. Vous serez redirigé vers votre espace personnel.</p>
            </div>
        </div>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">J'ai oublié mon mot de passe, que faire ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Contactez notre support via la page contact. Nous vous répondrons rapidement pour réinitialiser votre mot de passe.</p>
            </div>
        </div>
    </div>
    <!-- Catégorie 3 : Annonces et services -->
    <div class="faq-category">
        <h2>Annonces et services</h2>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Comment publier une offre ou une demande ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Connectez-vous, rendez-vous sur la page du service qui vous intéresse, puis cliquez sur "Ajouter une offre" ou "Ajouter une demande". Remplissez le formulaire et validez.</p>
            </div>
        </div>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Comment fonctionne le calendrier des disponibilités ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Lorsque vous publiez une annonce, vous pouvez sélectionner plusieurs jours où vous êtes disponible. Les clients verront ces jours sur votre annonce.</p>
            </div>
        </div>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Comment supprimer mon annonce ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Rendez-vous dans "Mon Compte", trouvez votre annonce dans la liste et cliquez sur le bouton "Supprimer".</p>
            </div>
        </div>
    </div>
    <!-- Catégorie 4 : Évaluations et commentaires -->
    <div class="faq-category">
        <h2>Évaluations et commentaires</h2>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Comment noter un prestataire ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Sur l'annonce du prestataire, cliquez sur les étoiles (1 à 5) pour donner votre note. Vous pouvez également laisser un commentaire.</p>
            </div>
        </div>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Comment laisser un commentaire ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Après avoir noté, écrivez votre commentaire dans la zone de texte et cliquez sur "Envoyer". Votre commentaire apparaîtra sous l'annonce.</p>
            </div>
        </div>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Comment fonctionnent les "Likes" ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Vous pouvez liker les commentaires des autres utilisateurs en cliquant sur le cœur. Cela permet de montrer votre appréciation.</p>
            </div>
        </div>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Puis-je modifier ou supprimer mon commentaire ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Oui, vous pouvez modifier ou supprimer vos propres commentaires en cliquant sur les boutons prévus à cet effet.</p>
            </div>
        </div>
    </div>
    <!-- Catégorie 5 : Recherche et filtres -->
    <div class="faq-category">
        <h2>Recherche et filtres</h2>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Comment rechercher un service ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Utilisez la barre de recherche sur la page d'accueil. Tapez une spécialité (ex: plombier, coiffeuse) et les résultats apparaîtront en temps réel.</p>
            </div>
        </div>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Puis-je filtrer par budjet ?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Oui, sur la page des services, trier les budjets  grâce au filtre dédié.</p>
            </div>
        </div>
        <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
                <div class="question-text">Puis-je filtrer par note?</div>
                <span class="icon">▼</span>
            </div>
            <div class="faq-answer">
                <p>Oui, vous pouvez filtrer par note:trier les resultats du mieux noter au moins note grâce au filtre dédié.</p>
            </div>
        </div>
    </div>
</div>
 
<!-- ===== CONTACT CARD ===== -->
<div class="contact-card">
    <h3>Une question sans réponse ?</h3>
    <p>Notre équipe est à votre disposition pour vous accompagner sur DomiServ.</p>
    <a href="contact.php" class="btn-outline">Nous contacter →</a>
</div>
 
<div class="back-link">
    <a href="index.php">← Retour à l'accueil</a>
</div>
 
<!-- ===== FOOTER ===== -->
<footer>
    <div class="footer-logo">Domi<span>Serv</span></div>
    <ul class="footer-links">
        <li><a href="faq.php">FAQ</a></li>
        <li><a href="contact.php">Contact</a></li>
        <li><a href="#">Conditions</a></li>
        <li><a href="#">Aide</a></li>
    </ul>
    <p class="footer-copy">© 2025 DomiServ — Algérie</p>
</footer>
 
<!-- ===== MODALS AUTH (version service.php) ===== -->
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
// Toggle accordéon FAQ
function toggleFAQ(element) {
    const faqItem = element.parentElement;
    faqItem.classList.toggle('active');
    const icon = element.querySelector('.icon');
    icon.textContent = faqItem.classList.contains('active') ? '▲' : '▼';
}
 
// Navbar scroll effect
window.addEventListener('scroll', () => {
    document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 40);
});
 
// Gestion des modals et authentification (identique service.php)
document.addEventListener("DOMContentLoaded", () => {
    const loginModal    = document.getElementById("loginModal");
    const registerModal = document.getElementById("registerModal");
 
    document.getElementById("openAuth")?.addEventListener("click", () => loginModal.classList.add("show"));
    document.getElementById("closeLogin")?.addEventListener("click", () => loginModal.classList.remove("show"));
    document.getElementById("closeRegister")?.addEventListener("click", () => registerModal.classList.remove("show"));
    document.getElementById("switchToRegister")?.addEventListener("click", e => { e.preventDefault(); loginModal.classList.remove("show"); registerModal.classList.add("show"); });
    document.getElementById("switchToLogin")?.addEventListener("click", e => { e.preventDefault(); registerModal.classList.remove("show"); loginModal.classList.add("show"); });
 
    document.getElementById("logoutBtn")?.addEventListener("click", confirmDeconnexion);
    document.getElementById("accountBtn")?.addEventListener("click", () => {
        <?php if(isset($_SESSION['user'])): ?>
            window.location.href = "mon_compte.php";
        <?php else: ?>
            loginModal.classList.add("show");
        <?php endif; ?>
    });
 
    // Fermer modals en cliquant sur l'arrière-plan
    [loginModal, registerModal].forEach(m => {
        m?.addEventListener("click", e => { if(e.target === m) m.classList.remove("show"); });
    });
 
    // Connexion AJAX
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
 
    // Inscription AJAX avec validation identique à register.php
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
 
function confirmDeconnexion() {
    document.getElementById('logoutConfirmModal').classList.add('show');
    return false;
}
document.getElementById('cancelLogoutBtn')?.addEventListener('click', function() {
    document.getElementById('logoutConfirmModal').classList.remove('show');
});
document.getElementById('confirmLogoutBtn')?.addEventListener('click', function() {
    window.location.href = 'logout.php';
});
document.getElementById('logoutConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('show');
});
</script>
</body>
</html>