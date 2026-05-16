<?php
require_once 'config.php';
header('Content-Type: application/json');

// Récupérer les données
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// ========== DÉBOGAGE ==========
error_log("=== TENTATIVE CONNEXION ===");
error_log("Email: " . $email);
error_log("Password: " . $password);

if (empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Email et mot de passe requis']);
    exit;
}

if (!preg_match('/^[a-zA-Z0-9._%+-]+@gmail\.com$/', $email)) {
    echo json_encode(['success' => false, 'message' => 'L\'email doit être un Gmail valide (@gmail.com)']);
    exit;
}

// Chercher l'utilisateur
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ? AND est_actif = 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

error_log("Utilisateur trouvé: " . ($user ? "OUI" : "NON"));

if ($user) {
    error_log("Mot de passe hashé en BDD: " . $user['mot_de_passe']);
    error_log("Vérification password_verify: " . (password_verify($password, $user['mot_de_passe']) ? "OK" : "ECHEC"));
}

if ($user && password_verify($password, $user['mot_de_passe'])) {
    $_SESSION['user'] = [
        'id' => $user['id'],
        'nom' => $user['nom'],
        'email' => $user['email'],
        'telephone' => $user['telephone'],
        'type' => $user['type']
    ];
    
    $updateStmt = $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?");
    $updateStmt->execute([$user['id']]);
    
    echo json_encode(['success' => true, 'message' => 'Connexion réussie !']);
} else {
    echo json_encode(['success' => false, 'message' => 'Email ou mot de passe incorrect']);
}
?>