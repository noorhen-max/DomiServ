<?php
require_once 'config.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$commentaire_parent_id = intval($data['commentaire_parent_id'] ?? 0);
$contenu = trim($data['contenu'] ?? '');

if (!$commentaire_parent_id || empty($contenu)) {
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit;
}

$user_id = $_SESSION['user']['id'];

$stmt = $pdo->prepare("
    INSERT INTO commentaires_reponses (commentaire_parent_id, utilisateur_id, contenu, date_creation)
    VALUES (?, ?, ?, NOW())
");
$stmt->execute([$commentaire_parent_id, $user_id, $contenu]);

echo json_encode(['success' => true, 'reponse_id' => $pdo->lastInsertId()]);
?>