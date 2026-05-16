<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');
 
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'Vous devez être connecté']);
    exit;
}
 
$data = json_decode(file_get_contents('php://input'), true);
$annonce_id  = intval($data['annonce_id'] ?? 0);
$note        = intval($data['note'] ?? 0);
$commentaire = trim($data['commentaire'] ?? '');
 
// Au moins annonce_id + (note ou commentaire)
if (!$annonce_id || ($note === 0 && empty($commentaire))) {
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit;
}
 
$user_id = (int)$_SESSION['user']['id'];
 
// ── 1. Bloquer l'auto-évaluation ─────────────────────────────────────────
$stmt = $pdo->prepare("SELECT utilisateur_id FROM annonces WHERE id = ?");
$stmt->execute([$annonce_id]);
$annonce = $stmt->fetch();
 
if (!$annonce) {
    echo json_encode(['success' => false, 'message' => 'Annonce introuvable']);
    exit;
}
 
if ((int)$annonce['utilisateur_id'] === $user_id) {
    echo json_encode(['success' => false, 'message' => 'Vous ne pouvez pas évaluer votre propre annonce']);
    exit;
}
 
// ── 2. Bloquer la double évaluation ──────────────────────────────────────
$check = $pdo->prepare("SELECT id FROM evaluations WHERE annonce_id = ? AND utilisateur_id = ?");
$check->execute([$annonce_id, $user_id]);
if ($check->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Vous avez déjà évalué cette annonce']);
    exit;
}
 
// ── 3. Insérer (commentaire peut être NULL si vide) ───────────────────────
$commentaire_val = empty($commentaire) ? null : $commentaire;
 
$stmt = $pdo->prepare("
    INSERT INTO evaluations (annonce_id, utilisateur_id, note, commentaire, date_creation)
    VALUES (?, ?, ?, ?, NOW())
");
$stmt->execute([$annonce_id, $user_id, $note, $commentaire_val]);
 
echo json_encode(['success' => true]);
?>