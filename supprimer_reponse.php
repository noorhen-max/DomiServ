<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');
 
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}
 
$data = json_decode(file_get_contents('php://input'), true);
$reponse_id = intval($data['reponse_id'] ?? 0);
 
if (!$reponse_id) {
    echo json_encode(['success' => false, 'message' => 'ID manquant']);
    exit;
}
 
$user_id = (int)$_SESSION['user']['id'];
 
// Vérifier que la réponse appartient à l'utilisateur connecté
$stmt = $pdo->prepare("SELECT id FROM commentaires_reponses WHERE id = ? AND utilisateur_id = ?");
$stmt->execute([$reponse_id, $user_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Action non autorisée']);
    exit;
}
 
// Supprimer les likes de la réponse puis la réponse elle-même
$pdo->prepare("DELETE FROM reponses_likes WHERE reponse_id = ?")->execute([$reponse_id]);
$pdo->prepare("DELETE FROM commentaires_reponses WHERE id = ?")->execute([$reponse_id]);
 
echo json_encode(['success' => true]);
?>