<?php
require_once 'config.php';
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}
 
$user_id = $_SESSION['user']['id'];
 
// Récupérer tous les interlocuteurs avec lesquels l'utilisateur a échangé (via messages)
$stmt = $pdo->prepare("
    SELECT DISTINCT 
        CASE 
            WHEN m.expediteur_id = ? THEN m.destinataire_id
            ELSE m.expediteur_id
        END as interlocuteur_id,
        u.nom as interlocuteur_nom,
        u.telephone,
        (SELECT contenu FROM messages WHERE (expediteur_id = ? AND destinataire_id = interlocuteur_id) OR (expediteur_id = interlocuteur_id AND destinataire_id = ?) ORDER BY date_envoi DESC LIMIT 1) as dernier_message,
        (SELECT date_envoi FROM messages WHERE (expediteur_id = ? AND destinataire_id = interlocuteur_id) OR (expediteur_id = interlocuteur_id AND destinataire_id = ?) ORDER BY date_envoi DESC LIMIT 1) as dernier_date,
        (SELECT COUNT(*) FROM messages WHERE destinataire_id = ? AND expediteur_id = interlocuteur_id AND est_lu = 0) as non_lus
    FROM messages m
    JOIN utilisateurs u ON u.id = CASE WHEN m.expediteur_id = ? THEN m.destinataire_id ELSE m.expediteur_id END
    WHERE m.expediteur_id = ? OR m.destinataire_id = ?
    ORDER BY dernier_date DESC
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
$conversations = $stmt->fetchAll();
 
// Si un interlocuteur est passé en paramètre (depuis une annonce)
$interlocuteur_id = isset($_GET['avec']) ? intval($_GET['avec']) : null;
$annonce_id_param = isset($_GET['annonce_id']) ? intval($_GET['annonce_id']) : null;
$selected_interlocuteur = null;
if ($interlocuteur_id) {
    foreach ($conversations as $c) {
        if ($c['interlocuteur_id'] == $interlocuteur_id) {
            $selected_interlocuteur = $c;
            break;
        }
    }
    // Si la conversation n'existe pas encore, on crée un faux objet pour l'affichage
    if (!$selected_interlocuteur && $interlocuteur_id) {
        $stmt = $pdo->prepare("SELECT id, nom, telephone FROM utilisateurs WHERE id = ?");
        $stmt->execute([$interlocuteur_id]);
        $user = $stmt->fetch();
        if ($user) {
            $selected_interlocuteur = [
                'interlocuteur_id' => $user['id'],
                'interlocuteur_nom' => $user['nom'],
                'telephone' => $user['telephone'],
                'dernier_message' => '',
                'dernier_date' => null,
                'non_lus' => 0
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messagerie - DomiServ</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
        /* Navbar */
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
        }
        /* Layout principal */
        .messagerie-container {
            max-width: 1400px;
            margin: 100px auto 40px;
            padding: 0 30px;
            display: flex;
            gap: 30px;
            min-height: 70vh;
        }
        /* Liste des conversations */
        .conversations-list {
            flex: 1.2;
            background: var(--white);
            border-radius: 32px;
            border: 1px solid var(--border);
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
            height: fit-content;
            max-height: 70vh;
            overflow-y: auto;
        }
        .conversations-header {
            padding: 20px 24px;
            background: var(--card-bg);
            border-bottom: 1px solid var(--border);
            font-weight: 700;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--orange);
        }
        .conv-item {
            padding: 16px 24px;
            border-bottom: 1px solid var(--border);
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .conv-item:hover {
            background: var(--cream);
        }
        .conv-item.active {
            background: linear-gradient(135deg, #FFF5EE, #FFEDE3);
            border-left: 4px solid var(--orange);
        }
        .conv-info {
            flex: 1;
        }
        .conv-nom {
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .conv-nom i {
            color: var(--orange);
            font-size: 0.9rem;
        }
        .conv-dernier {
            font-size: 0.75rem;
            color: var(--muted);
            margin-top: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 200px;
        }
        .conv-badge {
            background: var(--orange);
            color: white;
            border-radius: 40px;
            padding: 2px 10px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .conv-date {
            font-size: 0.7rem;
            color: var(--muted);
            white-space: nowrap;
        }
        /* Zone de chat */
        .chat-window {
            flex: 2.5;
            background: var(--white);
            border-radius: 32px;
            border: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.03);
        }
        .chat-header {
            padding: 20px 28px;
            background: var(--card-bg);
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        .chat-header h3 {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            color: var(--orange);
        }
        .chat-header small {
            color: var(--muted);
            font-size: 0.8rem;
        }
        .chat-messages {
            flex: 1;
            padding: 24px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: #FCFAF8;
            max-height: 55vh;
        }
        .message-bubble {
            max-width: 75%;
            padding: 12px 18px;
            border-radius: 24px;
            font-size: 0.9rem;
            line-height: 1.45;
            word-wrap: break-word;
            position: relative;
        }
        .message-bubble.moi {
            background: linear-gradient(135deg, var(--orange), var(--orange-deep));
            color: white;
            align-self: flex-end;
            border-bottom-right-radius: 6px;
        }
        .message-bubble.autre {
            background: var(--cream);
            color: var(--dark);
            border: 1px solid var(--border);
            align-self: flex-start;
            border-bottom-left-radius: 6px;
        }
        .message-nom {
            font-weight: 700;
            font-size: 0.75rem;
            margin-bottom: 4px;
            color: var(--orange);
        }
        .message-date {
            font-size: 0.6rem;
            opacity: 0.7;
            text-align: right;
            margin-top: 6px;
        }
        .chat-input-area {
            padding: 20px 24px;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 12px;
            background: white;
        }
        .chat-input-area input {
            flex: 1;
            padding: 14px 20px;
            border-radius: 60px;
            border: 2px solid #EDE8E2;
            font-family: 'DM Sans', sans-serif;
            outline: none;
            transition: border 0.2s;
        }
        .chat-input-area input:focus {
            border-color: var(--orange);
        }
        .chat-send {
            background: var(--orange);
            border: none;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            color: white;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 1.2rem;
        }
        .chat-send:hover {
            background: var(--orange-deep);
            transform: scale(1.02);
        }
        .empty-chat {
            text-align: center;
            padding: 60px 20px;
            color: var(--muted);
        }
        .back-link {
            display: inline-block;
            margin: 20px 30px 0;
            color: var(--orange);
            text-decoration: none;
            font-weight: 600;
        }
        @media (max-width: 900px) {
            .navbar { padding: 0 24px; }
            .nav-links { display: none; }
            .messagerie-container { flex-direction: column; padding: 0 20px; margin-top: 90px; }
            .conversations-list, .chat-window { flex: auto; }
            .message-bubble { max-width: 90%; }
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
<header class="navbar" id="navbar">
    <a class="logo" href="index.php">Domi<span>Serv</span></a>
    <ul class="nav-links">
        <li><a href="index.php">Accueil</a></li>
        <li><a href="faq.php">FAQ</a></li>
        <li><a href="contact.php">Contact</a></li>
        <li><a href="mon_compte.php">Mon compte</a></li>
    </ul>
    <button class="btn-logout" id="logoutBtn">Déconnexion</button>
</header>
 
<div class="messagerie-container">
    <!-- Liste des conversations -->
    <div class="conversations-list">
        <div class="conversations-header">
            <i class="fas fa-comments"></i> Mes discussions
        </div>
        <?php if (empty($conversations)): ?>
            <div style="padding: 40px; text-align: center; color: var(--muted);">
                <i class="fas fa-inbox" style="font-size: 2rem; opacity: 0.5;"></i>
                <p style="margin-top: 12px;">Aucune conversation pour le moment</p>
            </div>
        <?php else: ?>
            <?php foreach ($conversations as $conv): ?>
                <div class="conv-item <?php echo ($selected_interlocuteur && $selected_interlocuteur['interlocuteur_id'] == $conv['interlocuteur_id']) ? 'active' : ''; ?>" 
                     data-id="<?php echo $conv['interlocuteur_id']; ?>"
                     onclick="chargerConversation(<?php echo $conv['interlocuteur_id']; ?>)">
                    <div class="conv-info">
                        <div class="conv-nom">
                            <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($conv['interlocuteur_nom']); ?>
                            <?php if ($conv['non_lus'] > 0): ?>
                                <span class="conv-badge"><?php echo $conv['non_lus']; ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="conv-dernier"><?php echo htmlspecialchars(substr($conv['dernier_message'], 0, 50)); ?></div>
                    </div>
                    <div class="conv-date">
                        <?php echo $conv['dernier_date'] ? date('d/m H:i', strtotime($conv['dernier_date'])) : ''; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
 
    <!-- Zone de chat active -->
    <div class="chat-window" id="chatWindow">
        <?php if ($selected_interlocuteur): ?>
            <div class="chat-header">
                <h3><i class="fas fa-comment-dots"></i> <?php echo htmlspecialchars($selected_interlocuteur['interlocuteur_nom']); ?></h3>
                <small><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($selected_interlocuteur['telephone']); ?></small>
            </div>
            <div class="chat-messages" id="chatMessages">
                <div class="empty-chat">Chargement des messages...</div>
            </div>
            <div class="chat-input-area">
                <input type="text" id="messageInput" placeholder="Écrivez votre message..." autocomplete="off">
                <button class="chat-send" onclick="envoyerMessage()"><i class="fas fa-paper-plane"></i></button>
            </div>
            <script>
                let currentInterlocuteur = <?php echo $selected_interlocuteur['interlocuteur_id']; ?>;
                let chatInterval = null;
                function chargerMessages() {
                    if (!currentInterlocuteur) return;
                    fetch(`ajax_get_messages.php?interlocuteur_id=${currentInterlocuteur}`)
                        .then(r => r.json())
                        .then(data => {
                            const zone = document.getElementById('chatMessages');
                            if (!data.success || !data.messages || data.messages.length === 0) {
                                zone.innerHTML = '<div class="empty-chat">Aucun message. Commencez la conversation !</div>';
                                return;
                            }
                            const atBottom = zone.scrollHeight - zone.clientHeight <= zone.scrollTop + 5;
                            zone.innerHTML = data.messages.map(msg => `
                                <div class="message-bubble ${msg.is_mine ? 'moi' : 'autre'}">
                                    ${!msg.is_mine ? `<div class="message-nom">${escapeHtml(msg.expediteur_nom)}</div>` : ''}
                                    ${escapeHtml(msg.contenu)}
                                    <div class="message-date">${new Date(msg.date_envoi).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}</div>
                                </div>
                            `).join('');
                            if (atBottom) zone.scrollTop = zone.scrollHeight;
                        })
                        .catch(err => console.error(err));
                }
                function envoyerMessage() {
                    const input = document.getElementById('messageInput');
                    const msg = input.value.trim();
                    if (!msg) return;
                    input.disabled = true;
                    fetch('ajax_get_messages.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({ destinataire_id: currentInterlocuteur, message: msg })
                    })
                    .then(r => r.json())
                    .then(data => {
                        input.disabled = false;
                        if (data.success) {
                            input.value = '';
                            chargerMessages();
                            input.focus();
                        } else {
                            alert('Erreur: ' + data.message);
                        }
                    })
                    .catch(() => { input.disabled = false; });
                }
                function escapeHtml(str) {
                    return str.replace(/[&<>]/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;'}[m]));
                }
                document.getElementById('messageInput').addEventListener('keypress', e => { if(e.key === 'Enter') envoyerMessage(); });
                chargerMessages();
                if (chatInterval) clearInterval(chatInterval);
                chatInterval = setInterval(chargerMessages, 4000);
                window.addEventListener('beforeunload', () => { if(chatInterval) clearInterval(chatInterval); });
            </script>
        <?php else: ?>
            <div class="empty-chat" style="padding: 80px 20px; text-align: center;">
                <i class="fas fa-comment-slash" style="font-size: 3rem; color: var(--border);"></i>
                <p style="margin-top: 20px;">Sélectionnez une conversation ou <br>répondez à une annonce pour démarrer</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Retour à l'accueil</a>
 
<script>
    // Fonction pour charger une conversation depuis la liste
    function chargerConversation(interlocuteurId) {
        window.location.href = `messagerie.php?avec=${interlocuteurId}`;
    }
    // Cursor glow
    const glow = document.getElementById('cursorGlow');
    document.addEventListener('mousemove', e => { glow.style.left = e.clientX + 'px'; glow.style.top = e.clientY + 'px'; });
    window.addEventListener('scroll', () => document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 40));
    
    // Gestion de la déconnexion (ouverture de la modale)
    document.getElementById('logoutBtn')?.addEventListener('click', confirmDeconnexion);
    function confirmDeconnexion() {
        document.getElementById('logoutConfirmModal').classList.add('show');
        return false;
    }
</script>
 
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
    // Les écouteurs pour la modale sont placés APRÈS l'existence des éléments dans le DOM
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('logoutConfirmModal');
        const cancelBtn = document.getElementById('cancelLogoutBtn');
        const confirmBtn = document.getElementById('confirmLogoutBtn');
        
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function() {
                modal.classList.remove('show');
            });
        }
        
        if (confirmBtn) {
            confirmBtn.addEventListener('click', function() {
                window.location.href = 'logout.php';
            });
        }
        
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.classList.remove('show');
                }
            });
        }
    });
</script>
 
</body>
</html>