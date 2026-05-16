<?php
require_once 'config.php';
header('Content-Type: application/json');
 
$nom              = trim($_POST['nom'] ?? '');
$prenom           = trim($_POST['prenom'] ?? '');
$telephone        = preg_replace('/\s+/', '', trim($_POST['telephone'] ?? ''));
$email            = strtolower(trim($_POST['email'] ?? ''));
$password         = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$type             = 'particulier';
 
if (empty($nom)) {
    echo json_encode(['success' => false, 'message' => 'Le nom est requis']); exit;
}
if (empty($prenom)) {
    echo json_encode(['success' => false, 'message' => 'Le prénom est requis']); exit;
}
if (!preg_match('/^(05|06|07)\d{8}$/', $telephone)) {
    echo json_encode(['success' => false, 'message' => 'Numéro invalide. Doit commencer par 05, 06 ou 07 et contenir exactement 10 chiffres']); exit;
}
if (!preg_match('/^[a-zA-Z0-9._%+\-]+@(gmail\.com|yahoo\.fr)$/', $email)) {
    echo json_encode(['success' => false, 'message' => 'Email invalide. Seuls @gmail.com et @yahoo.fr sont acceptés']); exit;
}
if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Mot de passe trop court (minimum 8 caractères)']); exit;
}
if (!preg_match('/[A-Z]/', $password)) {
    echo json_encode(['success' => false, 'message' => 'Le mot de passe doit contenir au moins une majuscule']); exit;
}
if (!preg_match('/[0-9]/', $password)) {
    echo json_encode(['success' => false, 'message' => 'Le mot de passe doit contenir au moins un chiffre']); exit;
}
if (!preg_match('/[\W_]/', $password)) {
    echo json_encode(['success' => false, 'message' => 'Le mot de passe doit contenir au moins un symbole spécial (!@#$%^&*...)']); exit;
}
if ($password !== $confirm_password) {
    echo json_encode(['success' => false, 'message' => 'Les mots de passe ne correspondent pas']); exit;
}
if (emailExiste($pdo, $email)) {
    echo json_encode(['success' => false, 'message' => 'Cet email est déjà utilisé']); exit;
}
 
$hashed = password_hash($password, PASSWORD_DEFAULT);
try {
    $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, telephone, type, date_inscription, est_actif) VALUES (?, ?, ?, ?, ?, ?, NOW(), 1)");
    $stmt->execute([$nom, $prenom, $email, $hashed, $telephone, $type]);
    $userId = $pdo->lastInsertId();
    $_SESSION['user'] = [
        'id'        => $userId,
        'nom'       => $nom,
        'prenom'    => $prenom,
        'email'     => $email,
        'telephone' => $telephone,
        'type'      => $type
    ];
    echo json_encode(['success' => true, 'message' => 'Inscription réussie !']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur technique: ' . $e->getMessage()]);
}
?>