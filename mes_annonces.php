<?php
require_once 'config.php';

header('Content-Type: application/json');

if(!isset($_SESSION['user'])) {
    echo json_encode(['offres' => [], 'demandes' => []]);
    exit;
}

try {
    // Récupérer les offres avec le nom de la spécialité
    $stmt = $pdo->prepare("
        SELECT a.*, sp.nom as specialite 
        FROM annonces a
        JOIN specialites sp ON a.specialite_id = sp.id
        WHERE a.utilisateur_id = ? AND a.type = 'offre'
        ORDER BY a.date_creation DESC
    ");
    $stmt->execute([$_SESSION['user']['id']]);
    $offres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les demandes
    $stmt = $pdo->prepare("
        SELECT a.*, sp.nom as specialite 
        FROM annonces a
        JOIN specialites sp ON a.specialite_id = sp.id
        WHERE a.utilisateur_id = ? AND a.type = 'demande'
        ORDER BY a.date_creation DESC
    ");
    $stmt->execute([$_SESSION['user']['id']]);
    $demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['offres' => $offres, 'demandes' => $demandes]);
    
} catch(Exception $e) {
    echo json_encode(['offres' => [], 'demandes' => [], 'error' => $e->getMessage()]);
}
?>