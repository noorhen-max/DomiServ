<?php
require_once 'config.php';

header('Content-Type: application/json');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

$results = [];

try {
    $stmt = $pdo->prepare("
        SELECT 
            a.id, 
            a.type,
            a.tarif, 
            a.wilaya, 
            COALESCE(s.nom, 'travaux') as service_nom,
            COALESCE(sp.nom, 'Non spécifié') as specialite
        FROM annonces a
        LEFT JOIN services s ON a.service_id = s.id
        LEFT JOIN specialites sp ON a.specialite_id = sp.id
        WHERE a.est_active = 1 
        AND (
            sp.nom LIKE :search 
            OR s.nom LIKE :search 
            OR a.wilaya LIKE :search
        )
        ORDER BY a.date_creation DESC
        LIMIT 30
    ");
    
    $searchTerm = '%' . $q . '%';
    $stmt->execute([':search' => $searchTerm]);
    $annonces = $stmt->fetchAll();
    
    foreach($annonces as $annonce) {
        $typeAnnonce = ($annonce['type'] == 'demande') ? 'demande' : 'offre';
        
        $results[] = [
            'id' => $annonce['id'],
            'type' => $typeAnnonce,
            'specialite' => $annonce['specialite'],
            'service_nom' => $annonce['service_nom'],
            'wilaya' => $annonce['wilaya'],
            'tarif' => $annonce['tarif'],
            'message' => $annonce['specialite'] . ' / ' . $annonce['wilaya'] . ' / ' . $typeAnnonce
        ];
    }
    
    echo json_encode($results);
    
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>