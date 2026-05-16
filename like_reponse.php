<?php
require_once 'config.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$reponse_id = intval($data['reponse_id'] ?? 0);
$user_id = $_SESSION['user']['id'];

if (!$reponse_id) {
    echo json_encode(['success' => false, 'message' => 'ID manquant']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM reponses_likes WHERE reponse_id = ? AND utilisateur_id = ?");
$stmt->execute([$reponse_id, $user_id]);
if ($stmt->fetch()) {
    $pdo->prepare("DELETE FROM reponses_likes WHERE reponse_id = ? AND utilisateur_id = ?")->execute([$reponse_id, $user_id]);
} else {
    $pdo->prepare("INSERT INTO reponses_likes (reponse_id, utilisateur_id) VALUES (?, ?)")->execute([$reponse_id, $user_id]);
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM reponses_likes WHERE reponse_id = ?");
$stmt->execute([$reponse_id]);
$nb_likes = $stmt->fetchColumn();

echo json_encode(['success' => true, 'nb_likes' => $nb_likes]);
?>