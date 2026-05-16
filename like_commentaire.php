<?php
require_once 'config.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$commentaire_id = intval($data['commentaire_id'] ?? 0);
$user_id = $_SESSION['user']['id'];

if (!$commentaire_id) {
    echo json_encode(['success' => false, 'message' => 'ID manquant']);
    exit;
}

// Vérifier si déjà liké
$stmt = $pdo->prepare("SELECT id FROM commentaires_likes WHERE commentaire_id = ? AND utilisateur_id = ?");
$stmt->execute([$commentaire_id, $user_id]);
if ($stmt->fetch()) {
    // Unlike
    $pdo->prepare("DELETE FROM commentaires_likes WHERE commentaire_id = ? AND utilisateur_id = ?")->execute([$commentaire_id, $user_id]);
} else {
    // Like
    $pdo->prepare("INSERT INTO commentaires_likes (commentaire_id, utilisateur_id) VALUES (?, ?)")->execute([$commentaire_id, $user_id]);
}

// Retourner le nouveau nombre de likes
$stmt = $pdo->prepare("SELECT COUNT(*) FROM commentaires_likes WHERE commentaire_id = ?");
$stmt->execute([$commentaire_id]);
$nb_likes = $stmt->fetchColumn();

echo json_encode(['success' => true, 'nb_likes' => $nb_likes]);
?>