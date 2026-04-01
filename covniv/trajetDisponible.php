<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="trajetDisponible.css">
    <title>Trajets Disponibles | UniCovoiturage</title>
</head>
<body>
<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

require_once "connect.php";
$i = 0;

$lieu_depart = $_GET['lieu_depart'] ?? '';
$lieu_arrivee = $_GET['lieu_arrivee'] ?? '';
$date_depart = $_GET['date_depart'] ?? date('Y-m-d');
$heure_depart = $_GET['heure_depart'] ?? '';
$prix_max = $_GET['prix'] ?? 1000;
$places_min = $_GET['places'] ?? 1;

$sql = "SELECT t.*, u.user_id, i.prenom, i.nom, i.email, i.telephone, i.photo_profil,i.sexe
        FROM trajets t
        JOIN users u ON t.conducteur_id = u.user_id
        JOIN infos i ON u.num_carte = i.num_carte
        WHERE 1=1";
$params = [];
$types = '';

if (!empty($lieu_depart)) {
    $sql .= " AND lieu_depart = ?";
    $params[] = $lieu_depart;
    $types .= 's';
}
if (!empty($lieu_arrivee)) {
    $sql .= " AND lieu_arrivee = ?";
    $params[] = $lieu_arrivee;
    $types .= 's';
}
if (!empty($date_depart)) {
    $sql .= " AND date_depart >= ?";
    $params[] = $date_depart;
    $types .= 's';
}
if (!empty($heure_depart)) {
    $sql .= " AND heure_depart >= ?";
    $params[] = $heure_depart;
    $types .= 's';
}
if (!empty($prix_max)) {
    $sql .= " AND prix <= ?";
    $params[] = $prix_max;
    $types .= 'i';
}
if (!empty($places_min)) {
    $sql .= " AND places_disponibles >= ?";
    $params[] = $places_min;
    $types .= 'i';
}
$sql .= " ORDER BY date_depart ASC";

$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
}

$all_trips = [];
while ($trajet = mysqli_fetch_assoc($result)) {
    $all_trips[] = $trajet;
}

$available_trips = [];
$user_id = (int)$_SESSION['user_id'];
$available_count = 0;

foreach ($all_trips as $trajet) {
    $sql_check = "SELECT 1 FROM reservations WHERE trajet_id = ? AND passager_id = ? LIMIT 1";
    $stmt_check = mysqli_prepare($conn, $sql_check);
    mysqli_stmt_bind_param($stmt_check, "ii", $trajet['trajet_id'], $user_id);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);

    if (mysqli_stmt_num_rows($stmt_check) == 0) {
        $available_count++;
        $available_trips[] = $trajet;
    }
    mysqli_stmt_close($stmt_check);
}

/*function getStatusClass($status) {
    switch(strtolower(trim($status))) {
        case 'femme':
        case 'lady':
        case 'woman':
            return 'lady';
        case 'homme':
        case 'gentleman':
        case 'man':
            return 'gentleman';
        default:
            return 'unknown'; // Consider a neutral default
    }
}
*/?>
<header class="sidebar">
    <div class="logo">
        <span class="icon-car">🚗</span>
        <h1>UniCovoiturage</h1>
    </div>
    <ul>
        <li><a href="principal.php"><i class="fas fa-home"></i>Home</a></li>
        <li><a href="profil.php"><i class="fa-solid fa-user"></i> Profil</a></li>
        <li><a href="messagerie.php"><i class="fa-brands fa-facebook-messenger"></i>Messagerie</a></li>
        <li><a href="Demandes-reçues.php"><i class="fa-solid fa-bell"></i>Demandes-reçues</a></li>
        <li><a href="historique.php?id=<?php echo $_SESSION['user_id']; ?>"><i class="fas fa-calendar"></i>Historique</a></li>
        <li><a href="propos.php"><i class="far fa-question-circle"></i>À propos</a></li>
        <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i>Déconnexion</a></li>
    </ul>
</header>

<section class="search-results">
<?php if (isset($_SESSION['info_message'])): ?>
    <div class="success-message">
        <?php echo $_SESSION['info_message']; unset($_SESSION['info_message']); ?>
    </div>
<?php endif; ?>

<?php
// Vérification et initialisation des variables
$available_count = isset($available_count) ? (int)$available_count : 0;
$places_min = isset($places_min) ? (int)$places_min : 1;

if (isset($available_trips) && $available_count > 0): ?>
    <div class="results-count">
        <?= htmlspecialchars($available_count) ?> trajet<?= $available_count > 1 ? 's' : '' ?> disponible<?= $available_count > 1 ? 's' : '' ?>
    </div>
    
    <?php foreach ($available_trips as $trajet): 
        // Validation des données du trajet
        $trajet_id = (int)$trajet['trajet_id'];
        $conducteur_id = (int)$trajet['conducteur_id'];
        $is_own_trip = ($conducteur_id === $_SESSION['user_id']);
    ?>
        <div class="trip-card">
            <div class="trip-left">
                <h3><?= htmlspecialchars($trajet['lieu_depart']) ?> → <?= htmlspecialchars($trajet['lieu_arrivee']) ?></h3>
                <div><strong>Date:</strong> <?= htmlspecialchars($trajet['date_depart']) ?></div>
                <div><strong>Heure:</strong> <?= htmlspecialchars($trajet['heure_depart']) ?></div>
                <div><strong>Places disponibles:</strong> <?= htmlspecialchars($trajet['places_disponibles']) ?></div>
                <div class="price-tag"><?= htmlspecialchars($trajet['prix']) ?> DA</div>
                
                <?php if (!$is_own_trip): ?>
                    <a href="reservation.php?id=<?= urlencode($trajet_id) ?>&places_min=<?= urlencode($places_min) ?>" 
                        class="reserve-btn <?= htmlspecialchars($trajet['sexe']) ?>"
                        title="Réserver ce trajet"
                        aria-label="Réserver le trajet de <?= htmlspecialchars($trajet['lieu_depart']) ?> à <?= htmlspecialchars($trajet['lieu_arrivee']) ?>"
                        data-trip-id="<?= htmlspecialchars($trajet_id) ?>">
                            <i class="fas fa-calendar-check"></i> Réserver
                        </a>
                    <?php elseif ($is_own_trip): ?>
                        <span class="own-trip-notice">Votre propre trajet</span>
                    <?php else: ?>
                        <span class="no-seats-notice">Plus de places disponibles</span>
                <?php endif; ?>
            </div>

            <div class="driver-info">
                <?php
                // Gestion sécurisée de la photo de profil
                $photo_profil = '';
                if (!empty($trajet['photo_profil'])) {
                    $photo_profil = htmlspecialchars($trajet['photo_profil']);
                }
                ?>
                
                <div class="avatar-container">
                    <?php if ($photo_profil): ?>
                        <img src="<?= $photo_profil ?>" 
                             alt="Photo de <?= htmlspecialchars($trajet['prenom']) ?>" 
                             class="driver-avatar">
                    <?php else: ?>
                
                        <div class="driver-avatar default-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="driver-details">
                    <div class="driver-name">
                        <strong><?= htmlspecialchars($trajet['prenom']) ?> <?= htmlspecialchars($trajet['nom']) ?></strong>
                    </div>
                    <div class="driver-contact">
                        <i class="fas fa-envelope"></i> 
                        <?= !empty($trajet['email']) ? htmlspecialchars($trajet['email']) : 'Non disponible' ?>
                    </div>
                    <div class="driver-contact">
                        <i class="fas fa-phone"></i> 
                        <?= !empty($trajet['telephone']) ? htmlspecialchars($trajet['telephone']) : 'Non disponible' ?>
                    </div>
                    <div class="driver-name">
                        <?= htmlspecialchars($trajet['sexe']) ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

<?php elseif (isset($available_trips)): ?>
    <div class="no-results">
        <i class="fas fa-search"></i>
        <h3>Aucun trajet trouvé</h3>
        <p>Aucun trajet disponible pour vos critères de recherche.</p>
        <a href="RechercheTrajet.php" class="btn">Nouvelle recherche</a>
    </div>
<?php else: ?>
    <div class="no-results">
        <i class="fas fa-search"></i>
        <h3>Recherchez des trajets</h3>
        <p>Utilisez le formulaire de recherche pour trouver des trajets disponibles.</p>
        <a href="RechercheTrajet.php" class="btn">Rechercher</a>
    </div>
<?php endif;

// Fermeture sécurisée des ressources
if (isset($stmt)) {
    mysqli_stmt_close($stmt);
}
if (isset($conn)) {
    mysqli_close($conn);
}
?>
</section>

<nav class="mobile-nav">
    <ul>
        <li><a href="principal.php"><i class="fas fa-home"></i></a></li>
        <li><a href="profil.php"><i class="fa-solid fa-user"></i></a></li>
        <li><a href="messagerie.php"><i class="fa-brands fa-facebook-messenger"></i></a></li>
        <li><a href="Demandes-reçues.php"><i class="fa-solid fa-bell"></i></a></li>
        <li><a href="historique.php?id=<?php echo $_SESSION['user_id']; ?>"><i class="fas fa-calendar"></i></a></li>
        <li><a href="propos.php"><i class="far fa-question-circle"></i></a></li>
        <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i></a></li>
    </ul>
</nav>
</body>
</html>
