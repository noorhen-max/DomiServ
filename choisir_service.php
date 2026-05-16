<?php 
require_once 'config.php'; 
if(!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}
$type = isset($_GET['type']) && in_array($_GET['type'], ['offre', 'demande']) ? $_GET['type'] : 'offre';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Choisir un service - DomiServ</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: 'Segoe UI', 'Poppins', Arial, sans-serif;
    background: linear-gradient(135deg, #fdfbf9 0%, #f9f5f0 100%);
    color: #2d3436;
}

.top-bar {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    padding: 15px 40px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    position: sticky;
    top: 0;
    z-index: 100;
}

.nav {
    display: flex;
    gap: 35px;
    align-items: center;
    justify-content: center;
    flex: 1;
}
.nav a {
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s;
    padding: 8px 0;
    position: relative;
    color: #2d3436;
}
.nav a:hover { color: #FF7A42; }
.nav a::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 0;
    height: 2px;
    background: linear-gradient(45deg, #FF7A42, #FF4500);
    transition: width 0.3s;
}
.nav a:hover::after { width: 100%; }

.btn-logout {
    background: linear-gradient(45deg, #FF7A42, #FF4500);
    color: white;
    border: none;
    padding: 10px 28px;
    border-radius: 50px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.2s;
}
.btn-logout:hover {
    transform: scale(1.02);
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 40px 20px;
}

.page-header {
    text-align: center;
    margin-bottom: 50px;
}
.page-header h1 {
    font-size: 2.5em;
    color: #FF7A42;
    margin-bottom: 10px;
}
.page-header p {
    color: #666;
}

.services-grid {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 30px;
    max-width: 1000px;
    margin: 0 auto;
}

.service-card {
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
    width: 180px;
    padding: 20px;
    background: white;
    border-radius: 25px;
    border: 1px solid #f0f0f0;
}
.service-card:hover {
    transform: translateY(-8px);
    background: linear-gradient(135deg, #FFF8F0, #FFE5D6);
    border-color: #FF7A42;
    box-shadow: 0 15px 30px rgba(255, 122, 66, 0.15);
}

.service-icon {
    width: 100px;
    height: 100px;
    margin: 0 auto 15px;
    overflow: hidden;
    border-radius: 20px;
}
.service-icon img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.service-name {
    font-weight: 600;
    color: #2d3436;
    font-size: 16px;
}

.back-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 40px;
    padding: 12px 25px;
    background: white;
    color: #FF7A42;
    text-decoration: none;
    border-radius: 50px;
    font-weight: 600;
    border: 2px solid #FF7A42;
    transition: all 0.3s;
}
.back-btn:hover {
    background: #FF7A42;
    color: white;
    transform: translateX(-5px);
}

@media (max-width: 768px) {
    .service-card { width: 140px; padding: 15px; }
    .service-icon { width: 80px; height: 80px; }
    .service-name { font-size: 14px; }
    .top-bar { flex-direction: column; gap: 15px; padding: 15px 20px; }
    .nav { justify-content: center; width: 100%; }
}
</style>
</head>
<body>

<header class="top-bar">
    <nav class="nav">
        <a href="index.php">Accueil</a>
        <a href="contact.php">Contact</a>
        <a href="messagerie.php">Mes messages</a>
        <a href="faq.php">FAQ</a>
    </nav>
    <button class="btn-logout" onclick="window.location.href='logout.php'">Se déconnecter</button>
</header>

<div class="container">
    <div class="page-header">
        <h1>📋 Ajouter une <?php echo $type === 'offre' ? 'offre' : 'demande'; ?></h1>
        <p>Choisissez d'abord le service concerné</p>
    </div>

    <div class="services-grid" id="servicesGrid">
        <?php
        $stmt = $pdo->query("SELECT * FROM services ORDER BY nom");
        $serviceImages = [
            'travaux' => 'images/9.jpeg',
            'nourrice' => 'images/8.jpeg',
            'informatique' => 'images/5.jpeg',
            'cuisinier' => 'images/4.jpeg',
            'livraison' => 'images/6.jpeg',
            'maintenance' => 'images/net.jpeg',
            'cours' => 'images/3.jpeg',
            'beaute' => 'images/11.jpeg'
        ];
        while($service = $stmt->fetch()):
            $imagePath = $serviceImages[$service['nom']] ?? 'images/services/default.png';
            $serviceName = ucfirst($service['nom']);
        ?>
            <div class="service-card" onclick="window.location.href='choisir_specialite.php?service=<?php echo urlencode($service['nom']); ?>&type=<?php echo $type; ?>'">
                <div class="service-icon">
                    <img src="<?php echo $imagePath; ?>" alt="<?php echo $serviceName; ?>">
                </div>
                <div class="service-name"><?php echo $serviceName; ?></div>
            </div>
        <?php endwhile; ?>
    </div>

    <a href="mon_compte.php" class="back-btn">← Retour à mon compte</a>
</div>

</body>
</html>