<?php
require_once 'config.php';

$type = isset($_GET['type']) ? $_GET['type'] : 'offre';
$service = isset($_GET['service']) ? $_GET['service'] : 'travaux';

if (isset($_SESSION['user'])) {
    // Déjà connecté, rediriger directement
    header("Location: service.php?type=$service&ajouter=$type");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - DomiServ</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background: linear-gradient(135deg, #FF7A42, #FF4500);
            margin: 0;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 30px;
            width: 400px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            animation: fadeInUp 0.5s ease;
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
        .login-container h2 {
            color: #FF7A42;
            margin-bottom: 10px;
            font-size: 1.8em;
        }
        .login-container .info {
            background: #FFF0E6;
            padding: 12px;
            border-radius: 15px;
            margin-bottom: 25px;
            color: #FF7A42;
            font-weight: 500;
        }
        .login-container input {
            width: 100%;
            padding: 14px;
            margin: 10px 0;
            border: 2px solid #f0f0f0;
            border-radius: 30px;
            font-size: 14px;
            box-sizing: border-box;
            transition: all 0.3s;
        }
        .login-container input:focus {
            border-color: #FF7A42;
            outline: none;
            box-shadow: 0 0 0 3px rgba(255,122,66,0.1);
        }
        .login-container button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #FF7A42, #FF4500);
            color: white;
            border: none;
            border-radius: 30px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
            transition: all 0.3s;
        }
        .login-container button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255,122,66,0.4);
        }
        .login-container a {
            color: #FF7A42;
            text-decoration: none;
            margin-top: 20px;
            display: inline-block;
            transition: all 0.3s;
        }
        .login-container a:hover {
            text-decoration: underline;
        }
        .error {
            color: #dc2626;
            font-size: 12px;
            margin-top: 5px;
        }
        .separator {
            margin: 20px 0;
            color: #999;
            font-size: 12px;
        }
        .btn-retour {
            background: transparent;
            color: #666;
            box-shadow: none;
            border: 1px solid #ddd;
            margin-top: 10px;
        }
        .btn-retour:hover {
            background: #f5f5f5;
            transform: translateY(-2px);
            box-shadow: none;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Connexion requise</h2>
        <div class="info">
            🔐 Connectez-vous pour ajouter une annonce
        </div>
        <form id="loginForm">
            <input type="email" id="email" name="email" placeholder="Email Gmail" required>
            <input type="password" id="password" name="password" placeholder="Mot de passe" required>
            <button type="submit">Se connecter</button>
        </form>
        <div id="error" class="error"></div>
        <div class="separator">--- ou ---</div>
        <button onclick="window.location.href='index.php'" class="btn-retour">← Retour à l'accueil</button>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const errorDiv = document.getElementById('error');
            
            const formData = new URLSearchParams();
            formData.append('action', 'connexion');
            formData.append('email', email);
            formData.append('password', password);
            formData.append('redirect', 'service.php?type=<?php echo $service; ?>&ajouter=<?php echo $type; ?>');
            
            try {
                const response = await fetch('config.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    window.location.href = 'service.php?type=<?php echo $service; ?>&ajouter=<?php echo $type; ?>';
                } else {
                    errorDiv.textContent = data.message;
                }
            } catch(err) {
                errorDiv.textContent = 'Erreur de connexion au serveur';
            }
        });
    </script>
</body>
</html>