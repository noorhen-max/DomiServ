<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');
 
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Non connecté']);
    exit;
}
 
$data = json_decode(file_get_contents('php://input'), true);
$commentaire_id = intval($data['commentaire_id'] ?? 0);
 
if (!$commentaire_id) {
    echo json_encode(['success' => false, 'message' => 'ID manquant']);
    exit;
}
 
$user_id = (int)$_SESSION['user']['id'];
 
// Vérifier la propriété du commentaire
$stmt = $pdo->prepare("SELECT id FROM evaluations WHERE id = ? AND utilisateur_id = ?");
$stmt->execute([$commentaire_id, $user_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Action non autorisée']);
    exit;
}
 
// Supprimer les likes du commentaire
$pdo->prepare("DELETE FROM commentaires_likes WHERE commentaire_id = ?")->execute([$commentaire_id]);
 
// Supprimer les likes des réponses liées, puis les réponses elles-mêmes
$reponses = $pdo->prepare("SELECT id FROM commentaires_reponses WHERE commentaire_parent_id = ?");
$reponses->execute([$commentaire_id]);
foreach ($reponses->fetchAll() as $rep) {
    $pdo->prepare("DELETE FROM reponses_likes WHERE reponse_id = ?")->execute([$rep['id']]);
}
$pdo->prepare("DELETE FROM commentaires_reponses WHERE commentaire_parent_id = ?")->execute([$commentaire_id]);
 
// Supprimer le commentaire
$pdo->prepare("DELETE FROM evaluations WHERE id = ?")->execute([$commentaire_id]);
 
echo json_encode(['success' => true]);
?>