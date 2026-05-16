<?php
require_once 'config.php';

if(!isset($_SESSION['user'])) {
    echo json_encode(['success' => false]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$stmt = $pdo->prepare("DELETE FROM annonces WHERE id = ? AND utilisateur_id = ?");
$stmt->execute([$data['id'], $_SESSION['user']['id']]);

// Supprimer aussi les disponibilités liées
$stmt = $pdo->prepare("DELETE FROM disponibilites WHERE annonce_id = ?");
$stmt->execute([$data['id']]);

echo json_encode(['success' => true]);
?>