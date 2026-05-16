<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact - DomiServ</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
/* ===== TOUS LES STYLES SONT CONSERVÉS À L'IDENTIQUE ===== */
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

/* ===== NAVBAR ===== */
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

/* ===== PAGE HEADER ===== */
.page-header {
    text-align: center;
    padding: 140px 60px 60px;
    background: linear-gradient(135deg, var(--cream) 0%, #fff5ed 100%);
    border-bottom: 1px solid var(--border);
}

.page-header h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2.5rem, 4vw, 3.8rem);
    font-weight: 900;
    color: var(--dark);
    margin-bottom: 20px;
}

.page-header h1 span { color: var(--orange); }

.page-header p {
    font-size: 1.1rem;
    color: var(--muted);
    max-width: 660px;
    margin: 0 auto;
    line-height: 1.6;
}

/* ===== CONTACT CARD (seule) ===== */
.contact-container {
    max-width: 800px;
    margin: 70px auto;
    padding: 0 30px;
}

.contact-card {
    background: var(--white);
    border-radius: 32px;
    border: 1px solid var(--border);
    padding: 40px 36px;
    transition: all 0.3s ease;
}

.contact-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 25px 50px rgba(255,107,53,0.08);
    border-color: var(--orange-light);
}

.contact-card h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.7rem;
    font-weight: 800;
    color: var(--dark);
    margin-bottom: 28px;
    position: relative;
    display: inline-block;
}

.contact-card h2::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 50px;
    height: 3px;
    background: var(--orange);
    border-radius: 3px;
}

.info-line {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    font-size: 1rem;
    color: var(--mid);
    padding: 10px 0;
    border-bottom: 1px solid var(--border);
}

.info-icon {
    width: 44px;
    height: 44px;
    background: rgba(255,107,53,0.08);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    color: var(--orange);
}

.info-content {
    flex: 1;
}

.info-content strong {
    display: block;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 4px;
}

.info-content span, .info-content a {
    color: var(--muted);
    text-decoration: none;
    transition: color 0.2s;
}

.info-content a:hover {
    color: var(--orange);
}

.team-list {
    margin-top: 30px;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.team-member {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 12px 16px;
    background: var(--cream);
    border-radius: 20px;
    transition: all 0.2s;
}

.team-member:hover {
    background: rgba(255,107,53,0.05);
    transform: translateX(5px);
}

.member-avatar {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, var(--orange), var(--orange-deep));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1.1rem;
}

.member-info h4 {
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 4px;
}

.member-info p {
    font-size: 0.85rem;
    color: var(--muted);
    margin-bottom: 4px;
}

.member-info a {
    font-size: 0.8rem;
    color: var(--orange);
    text-decoration: none;
    font-weight: 500;
}

.member-info a:hover { text-decoration: underline; }

/* ===== MODAL CONFIRMATION ===== */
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

/* ===== MODALS AUTH (version complète service.php) ===== */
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

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
    .navbar { padding: 0 24px; }
    .nav-links { display: none; }
    .page-header { padding: 110px 24px 40px; }
    .contact-container { padding: 0 20px; }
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
        <?php if(isset($_SESSION['user'])): ?>
            <li><a href="messagerie.php">Mes messages</a></li>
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
            <button class="btn-primary" id="logoutBtn">Déconnexion</button>
        <?php endif; ?>
    </div>
</header>

<!-- ===== PAGE TITLE ===== -->
<div class="page-header">
    <h1>Contactez <span>DomiServ</span></h1>
    <p>Retrouvez ci-dessous tous nos moyens de contact.</p>
</div>

<!-- ===== CONTACT CARD UNIQUE ===== -->
<div class="contact-container">
    <div class="contact-card">
        <h2>Nous écrire</h2>
        
        <div class="info-line">
            <div class="info-icon">📧</div>
            <div class="info-content">
                <strong>Email officiel</strong>
                <a href="mailto:domiserv@gmail.com">domiserv@gmail.com</a>
            </div>
        </div>
        
        <div style="margin: 30px 0 20px;">
            <h2 style="font-size:1.3rem;">Créateurs du site</h2>
        </div>
        
        <div class="team-list">
            <div class="team-member">
                <div class="member-avatar">KN</div>
                <div class="member-info">
                    <h4>Krim Noorhen</h4>
                    <p>📞 0799 99 34 133</p>
                    <a href="mailto:krimnoorhen6@gmail.com">krimnoorhen6@gmail.com</a>
                </div>
            </div>
            <div class="team-member">
                <div class="member-avatar">SN</div>
                <div class="member-info">
                    <h4>Soualmia Naada</h4>
                    <p>📞 0657 20 33 62</p>
                    <a href="mailto:soualmianada48@gmail.com">soualmianada48@gmail.com</a>
                </div>
            </div>
        </div>
        
        <div style="margin-top: 32px; padding-top: 16px; border-top: 1px solid var(--border); font-size: 0.85rem; color: var(--muted);">
            <p>Étudiants créateurs de DomiServ — service à domicile en Algérie.</p>
        </div>
    </div>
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

<!-- ===== MODALS AUTH (version identique à faq.php) ===== -->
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

<!-- ===== MODAL CONFIRMATION DÉCONNEXION ===== -->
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
// Navbar scroll
window.addEventListener('scroll', () => {
    document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 40);
});

// Gestion des modals et authentification (identique faq.php)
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

// Déconnexion modale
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