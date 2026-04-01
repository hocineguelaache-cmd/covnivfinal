<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de Réservation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="reservation.css" />
</head>

<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
$errors = [];
// Initialize session variables if not set

if(!isset($_SESSION['user_id'])){
    header('Location : index.php');
    exit();
}
    
require_once "connect.php";



// Check if the id parameter exists in the URL
if(isset($_GET['id'])) {
    $trajet_id = $_GET['id'];
    $places_min = (int)$_GET['places_min'];
    $user_id = (int)$_SESSION['user_id'];

    // Vérifier d'abord si l'utilisateur a déjà réservé ce trajet
    $sql_check = "SELECT * FROM reservations 
                 WHERE trajet_id = ? AND passager_id = ?";
    $stmt_check = mysqli_prepare($conn, $sql_check);
    mysqli_stmt_bind_param($stmt_check, "ii", $trajet_id, $user_id);
    mysqli_stmt_execute($stmt_check);
    $existing_reservation = mysqli_stmt_fetch($stmt_check);

    if($existing_reservation) {
        // Rediriger avec message que la réservation existe déjà
        $_SESSION['info_message'] = "Vous avez déjà réservé ce trajet.";
        header("Location: trajetDisponible.php");
        exit();
    }
 



    // Prepare the SQL statement
    $sql = "SELECT * FROM trajets WHERE trajet_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $trajet_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $trajet = mysqli_fetch_assoc($result);
        if ($trajet) {
            $sql_update = "UPDATE trajets SET places_disponibles = places_disponibles - ? WHERE trajet_id = ? AND places_disponibles >= ?";
            $stmt_update = mysqli_prepare($conn, $sql_update);
            mysqli_stmt_bind_param($stmt_update, "iii", $places_min, $trajet_id, $places_min);
            mysqli_stmt_execute($stmt_update);

            if (mysqli_stmt_affected_rows($stmt_update) === 0) {
                $errors[] = "Réservation échouée : pas assez de places disponibles.";
            }

            $statut = "en_attente";
            $sql_reservation = "INSERT INTO reservations 
                                (trajet_id, passager_id , places_reservees , statut_reservation  , date_creation) 
                                VALUES (?, ?, ?, ?, NOW())";
                
            $stmt_reservation = mysqli_prepare($conn, $sql_reservation);
            mysqli_stmt_bind_param($stmt_reservation, "iiis", $trajet_id, $_SESSION['user_id'],  $places_min, $statut);
            mysqli_stmt_execute($stmt_reservation);
            if (mysqli_stmt_affected_rows($stmt_reservation) === 0) {
                    $errors[] = "Erreur lors de la réservation.";
            }


            // Fetch the driver information
            $conducteur_id = $trajet['conducteur_id'];
            $voiture_id = $trajet['voiture_id'];
            $date_depart = $trajet['date_depart'];
            $heure_depart = $trajet['heure_depart'];
            $lieu_depart = $trajet['lieu_depart'];
            $lieu_arrivee = $trajet['lieu_arrivee'];
            $prix = $trajet['prix'];
            $places_disponibles = $trajet['places_disponibles'];

            // les info de conducteur
            $sql_conducteur = "SELECT * FROM infos WHERE user_info_id = ?";
            $stmt_conducteur = mysqli_prepare($conn, $sql_conducteur);
            mysqli_stmt_bind_param($stmt_conducteur, "i", $conducteur_id);
            mysqli_stmt_execute($stmt_conducteur);
            $result_conducteur = mysqli_stmt_get_result($stmt_conducteur);
            $conducteur = mysqli_fetch_assoc($result_conducteur);

            // les info de voiture
            $sql_voiture = "SELECT * FROM voitures WHERE voiture_id = ?";
            $stmt_voiture = mysqli_prepare($conn, $sql_voiture);
            mysqli_stmt_bind_param($stmt_voiture, "i", $voiture_id);
            mysqli_stmt_execute($stmt_voiture);
            $result_voiture = mysqli_stmt_get_result($stmt_voiture);
            $voiture = mysqli_fetch_assoc($result_voiture);

        
            if (empty($conducteur)) {
                $errors[] = "ce conducteur n'exist pas";
            } 
            if(empty($voiture)){
                $errors[] = "cette voiture n'exist pas";
            }

        } else {
            // Handle case where trajet is not found
            $errors[] = "ce trajet n'exist pas";
            header('Location: RechercheTrajet.php');
            exit();
        }
     

    }else {
        // Redirect to a different page or show an error message
        $errors[] = "erreur dans la requete SQL";
        header('Location: RechercheTrajet.php');
        exit();
    }
}else{
    $errors[] = "le trajet id n'etait pas recupairer";
    header('Location: RechercheTrajet.php');
    exit();
}
// Close the database connection
mysqli_close($conn);
if (!empty($errors)) {
    $_SESSION['trajet_errors'] = $errors;
    header("Location: RechercheTrajet.php");
    exit();
}

?>
<body>
<header class="sidebar">
            <div class="logo">
                <span class="icon-car">🚗</span>
                <h1>UniCovoiturage</h1>
            </div>
        <ul>
            <li><a href="principal.php"><i class="fas fa-home"></i>Home</a></li>
            <li><a href="profil.php"><i class="fa-solid fa-user"></i> Profil</a></li>
            <li><a href="messagerie.php"><i class="fa-brands fa-facebook-messenger"></i>Messagerie</a></li>
            <li><a href="Demandes-reçues.php"><i class="fa-solid fa-bell"></i>Demandes Reçues</a></li>
            <li><a href="historique.php?id=<?php echo $_SESSION['user_id']; ?>"><i class="fas fa-calendar"></i>Historique</a></li>
            <li><a href="propos.php"><i class="far fa-question-circle"></i>À propos</a></li>
            <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i>Déconnexion</a></li>
        </ul>
</header>
    <div class="reservation-container">
        <div class="reservation-header">
            <h1>Confirmation de Réservation</h1>
            <p>Votre trajet a été réservé avec succès</p>
            <p>Veuillez attendre la confermation de conducteur</p>
        </div>
        
        <div class="reservation-body">
            <!-- Trip Summary -->
            <?php if (isset($_SESSION['info_message'])): ?>
                <div class="success-message">
                    <?php
                    echo $_SESSION['info_message'];
                    unset($_SESSION['info_message']);
                    ?>
                </div>
            <?php endif; ?>
            <div class="trip-details">
                <div class="detail-card">
                    <div class="detail-title">Départ</div>
                    <div class="detail-value"><?php echo htmlspecialchars($lieu_depart)?></div>
                    <div class="detail-title">Date/Heure</div>
                    <div class="detail-value"><?php echo htmlspecialchars($date_depart). "-" . htmlspecialchars($heure_depart) ?></div>
                </div>
                
                <div class="detail-card">
                    <div class="detail-title">Destination</div>
                    <div class="detail-value"><?php echo htmlspecialchars($lieu_arrivee)?></div>
                    <div class="detail-title">Durée estimée</div>
                    <div class="detail-value">1h 15min</div>
                    <div class="price-tag"><?php echo htmlspecialchars($prix) . "  DA"?></div>
                </div>
            </div>
            
            <!-- Map Preview -->
            <div class="map-container">
                <img src="https://maps.googleapis.com/maps/api/staticmap?center=<?php 
                    echo urlencode($lieu_depart) . ',' . urlencode($lieu_arrivee); 
                    ?>&zoom=10&size=800x200&maptype=roadmap&markers=color:red%7C<?php 
                    echo urlencode($lieu_depart); ?>&markers=color:blue%7C<?php 
                    echo urlencode($lieu_arrivee); ?>&key=YOUR_API_KEY" 
                     alt="Itinéraire <?php echo htmlspecialchars($lieu_depart) . '-' . htmlspecialchars($lieu_arrivee); ?>">
            </div>
            
            <!-- Driver Information -->
            <h3>Votre conducteur</h3>
            <div class="driver-info">
                <div class="profile-picture-container">
                    <div class="profile-picture">
                        <?php if (!empty($conducteur['photo_profil'])): ?>
                            <img src="<?php echo htmlspecialchars($conducteur['photo_profil']); ?>" alt="Photo conducteur" >
                        <?php else: ?>
                            <div class="default-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                            <label for="profile-picture-input">
                                <i class="fa-solid fa-camera"></i>
                            </label>
                    </div>
                </div>               
                <div>
                    <h3><?php echo htmlspecialchars($conducteur['nom']) . "." . htmlspecialchars($conducteur['prenom'])?></h3>
                    <p>⭐ 4.8 (32 avis)</p>
                    <p><?php echo htmlspecialchars($voiture['marque']) . "  " . htmlspecialchars($voiture['modele']) . "  " . htmlspecialchars($voiture['couleur']). " - (" . htmlspecialchars($voiture['plaque_immatriculation']) . ")"?></p>
                    <p><?php echo htmlspecialchars($places_disponibles) . " places disponibles"?> </p>
                </div>
            </div>
            
            <!-- Payment Method -->
            <div class="payment-method">
                <h3>Méthode de paiement</h3>
                <div class="detail-card">
                    <div class="detail-title">Paiement à bord</div>
                    <div class="detail-value">Vous paierez directement au conducteur</div>
                </div>
            </div>
            
            <!-- Confirmation Actions -->
            <div class="confirmation-actions">
                <a href="RechercheTrajet.php" class="btn btn-secondary">Réserver un autre trajet</a>
                <a href="historique.php" class="btn btn-primary">Voir mes réservations</a>
            </div>
        </div>
    </div>
            <!-- Menu mobile en bas pour les petits écrans -->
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