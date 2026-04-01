<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="publication&RechercheTrajet.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <title>Publier Un Trajet</title>
</head>
<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
     
require_once "connect.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Get user's vehicles
$user_voitures = [];
$sql = "SELECT * FROM voitures WHERE proprietaire_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user_voitures = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Handle form submission
$errors = [];
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit"])) {
    $required_fields = [
        "voiture" ,"date_depart", "heure_depart", 
        "lieu_depart", "adresse_depart", "lieu_arrivee", 
        "adresse_arrivee", "places_disponibles", "prix"
    ];
    
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $errors[] = "Le champ " . str_replace('_', ' ', $field) . " est requis.";
        }
    }

    if (empty($errors)) {
        $voiture_id = $_POST["voiture"];
        $date_depart = $_POST["date_depart"];
        $heure_depart = $_POST["heure_depart"];
        $lieu_depart = $_POST["lieu_depart"];
        $adresse_depart = $_POST["adresse_depart"];
        $lieu_arrivee = $_POST["lieu_arrivee"];
        $adresse_arrivee = $_POST["adresse_arrivee"];
        $places_disponibles = $_POST["places_disponibles"];
        $prix = $_POST["prix"];
        $notes = $_POST["notes"] ?? '';

        $sql = "INSERT INTO trajets (conducteur_id, voiture_id, date_depart, heure_depart, lieu_depart, adresse_depart, lieu_arrivee, adresse_arrivee, places_disponibles, prix, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "iissssssids", 
            $_SESSION['user_id'], $voiture_id, $date_depart, $heure_depart, 
            $lieu_depart, $adresse_depart, $lieu_arrivee, $adresse_arrivee, 
            $places_disponibles, $prix, $notes
        );

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION["success_message"] = "Trajet publié avec succès!";
            header("Location: principal.php");
            exit();
        } else {
            $errors[] = "Erreur lors de la publication du trajet: " . mysqli_error($conn);
        }
    }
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
            <li><a href="Demandes-reçues.php"><i class="fa-solid fa-bell"></i>Demandes-reçues</a></li>
            <li><a href="historique.php?id=<?php echo $_SESSION['user_id']; ?>"><i class="fas fa-calendar"></i>Historique</a></li>
            <li><a href="propos.php"><i class="far fa-question-circle"></i>À propos</a></li>
            <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i>Déconnexion</a></li>
        </ul>
</header>
    

    <div class="particles">
        
        <div class="form-wrapper">
            <h2 class="form-heading">Publier Un Trajet</h2>
            
            <?php if (!empty($errors)): ?>
                <div id="error-messages" class="error-messages">
                    <?php foreach ($errors as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success_message_voiture'])): ?>
            <div class="success-message">
                <?php
                echo $_SESSION['success_message_voiture'];
                unset($_SESSION['success_message_voiture']);
                ?>
            </div>
        <?php endif; ?>
            
            <form id="trajetForm" class="travel-form" action="publicationTrajet.php" method="POST">
                <!-- Vehicle Selection -->
                <div class="form-field vehicle-section">
                    <label for="voiture_id">Véhicule :</label>
                    <?php if (count($user_voitures) > 0): ?>
                <select id="voiture" name="voiture" class="form-control" required>
                    <option value="">-- Sélectionnez votre voiture --</option>
                    <?php foreach ($user_voitures as $voiture): ?>
                        <option value="<?= $voiture['voiture_id'] ?>">
                           <?= htmlspecialchars($voiture['marque'])?> <?= htmlspecialchars($voiture['modele']) ?>  (<?= htmlspecialchars($voiture['plaque_immatriculation']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <a href="ajouter_vehicule.php" class="add-vehicle-btn">
                    <i class="fas fa-plus"></i> Ajouter une autre voiture
                </a>
            <?php else: ?>
                <div class="no-cars-message">
                    <p>Aucune voiture enregistrée.</p>
                    <a href="ajouter_vehicule.php" class="add-car-link">
                        <i class="fas fa-plus"></i> Ajouter une voiture
                    </a>
                </div>
            <?php endif; ?>
                </div>
                
                <!-- Date and Time -->
                <div >
                    <div class="form-field">
                        <label for="date_depart">Date de départ :</label>
                        <input type="date" id="date_depart" name="date_depart" required min="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <div class="form-field">
                        <label for="heure_depart">Heure de départ :</label>
                        <input type="time" id="heure_depart" name="heure_depart" required>
                    </div>
                </div>
                
                <!-- Departure Information -->
                <div class="form-field">
                    <label for="lieu_depart">Lieu de départ :</label>
                    <select id="lieu_depart" name="lieu_depart" required>
                        <option value="">-- Sélectionnez un lieu --</option>
                        <option value="Bejaia">Béjaïa</option>
                        <option value="Akbou">Akbou</option>
   <option value="Akfadou">Akfadou</option>
   <option value="Aït Maouche">Aït Maouche</option>
   <option value="Aït-R'zine">Aït-R'zine</option>
   <option value="Aït-Smail">Aït-Smail</option>
   <option value="Amalou">Amalou</option>
   <option value="Amizour">Amizour</option>
   <option value="Barbacha">Barbacha</option>
   <option value="Beni Djellil">Beni Djellil</option>
   <option value="Beni Ksila">Beni Ksila</option>
   <option value="Beni Mellikeche">Beni Mellikeche</option>
   <option value="Boudjellil">Boudjellil</option>
   <option value="Bouhamza">Bouhamza</option>
   <option value="Chellata">Chellata</option>
   <option value="Darguina">Darguina</option>
   <option value="Draâ El-Kaïd">Draâ El-Kaïd</option>
   <option value="El Kseur">El Kseur</option>
   <option value="Ferraoun">Ferraoun</option>
   <option value="Fenaïa Ilmaten">Fenaïa Ilmaten</option>
   <option value="Ighil Ali">Ighil Ali</option>
   <option value="Ighram">Ighram</option>
   <option value="Kendira">Kendira</option>
   <option value="Kherrata">Kherrata</option>
   <option value="Leflaye">Leflaye</option>
   <option value="M'cisna">M'cisna</option>
   <option value="Melbou">Melbou</option>
   <option value="Oued Ghir">Oued Ghir</option>
   <option value="Ouzellaguen">Ouzellaguen</option>
   <option value="Souk El Ténine">Souk El Ténine</option>
   <option value="Souk-Oufella">Souk-Oufella</option>
   <option value="Seddouk">Seddouk</option>
   <option value="Semaoun">Semaoun</option>
   <option value="Sidi-Aïch">Sidi-Aïch</option>
   <option value="Sidi-Ayad">Sidi-Ayad</option>
   <option value="Tala Hamza">Tala Hamza</option>
   <option value="Taskriout">Taskriout</option>
   <option value="Tamidjet">Tamridjet</option>
   <option value="Tamokra">Tamokra</option>
   <option value="Tazmalt">Tazmalt</option>
   <option value="Tedra">Tedra</option>
   <option value="Tichy">Tichy</option>
   <option value="Timezrit">Timezrit</option>
   <option value="Tifinagh">Tifinagh</option>
   <option value="Toudja">Toudja</option>
   <option value="Tinabdher">Tinabdher</option>
   <option value="Tizi N'Berber">Tizi N'Berber</option>
                        <optgroup label="Campus Universitaires">
                            <option value="CampusAboudaou">CampusAboudaou</option>
                            <option value="CampusElKseur">CampusElKseur</option>
                            <option value="CampusTargaOuzemour">CampusTargaOuzemour</option>
                        </optgroup>
                    </select>
                </div>
                
                <div class="form-field">
                    <label for="adresse_depart">Adresse exacte de départ :</label>
                    <input type="text" id="adresse_depart" name="adresse_depart" required placeholder="Ex: Rue des Frères Oulkhou, 06000">
                </div>
                
                <!-- Arrival Information -->
                <div class="form-field">
                    <label for="lieu_arrivee">Destination :</label>
                    <select id="lieu_arrivee" name="lieu_arrivee" required>
                        <option value="">-- Sélectionnez une destination --</option>
                        <option value="Bejaia">Béjaïa</option>
                        <option value="Akbou">Akbou</option>
                        <option value="Akfadou">Akfadou</option>
                        <option value="AitMaouche">Aït Maouche</option>
                        <option value="AitRzine">Aït-R'zine</option>
                        <option value="AitSmail">Aït-Smail</option>
                        <option value="Amalou">Amalou</option>
                        <option value="Amizour">Amizour</option>
                        <option value="Barbacha">Barbacha</option>
                        <option value="BeniDjellil">Beni Djellil</option>
                        <option value="BeniKsila">Beni Ksila</option>
                        <option value="BeniMellikeche">Beni Mellikeche</option>
                        <option value="Boudjellil">Boudjellil</option>
                        <option value="Bouhamza">Bouhamza</option>
                        <option value="Chellata">Chellata</option>
                        <option value="Chemini">Chemini</option>
                        <option value="Darguina">Darguina</option>
                        <option value="DraâElKaïd">Draâ El-Kaïd</option>
                        <option value="ElKseur">El Kseur</option>
                        <option value="Ferraoun">Ferraoun</option>
                        <option value="FenaiaIlmaten">Fenaïa Ilmaten</option>
                        <option value="IghilAli">Ighil Ali</option>
                        <option value="Ighram">Ighram</option>
                        <option value="Kendira">Kendira</option>
                        <option value="Kherrata">Kherrata</option>
                        <option value="Leflaye">Leflaye</option>
                        <option value="Mcisna">M'cisna</option>
                        <option value="Melbou">Melbou</option>
                        <option value="OuedGhir">Oued Ghir</option>
                        <option value="Ouzellaguen">Ouzellaguen</option>
                        <option value="SoukElTénine">Souk El Ténine</option>
                        <option value="SoukOufella">Souk-Oufella</option>
                        <option value="Seddouk">Seddouk</option>
                        <option value="Semaoun">Semaoun</option>
                        <option value="SidiAich">Sidi-Aïch</option>
                        <option value="SidiAyad">Sidi-Ayad</option>
                        <option value="TalaHamza">Tala Hamza</option>
                        <option value="Taskriout">Taskriout</option>
                        <option value="Tamidjet">Tamridjet</option>
                        <option value="Tamokra">Tamokra</option>
                        <option value="Tazmalt">Tazmalt</option>
                        <option value="Tedra">Tedra</option>
                        <option value="Tichy">Tichy</option>
                        <option value="Timezrit">Timezrit</option>
                        <option value="Tifinagh">Tifinagh</option>
                        <option value="Toudja">Toudja</option>
                        <option value="Tinabdher">Tinabdher</option>
                        <option value="TiziNBerber">Tizi N'Berber</option>
                        <optgroup label="Campus Universitaires">
                            <option value="CampusAboudaou">CampusAboudaou</option>
                            <option value="CampusElKseur">CampusElKseur</option>
                            <option value="CampusTargaOuzemour">CampusTargaOuzemour</option>
                        </optgroup>
                    </select>
                </div>
                
                <div class="form-field">
                    <label for="adresse_arrivee">Adresse exacte d'arrivée :</label>
                    <input type="text" id="adresse_arrivee" name="adresse_arrivee" placeholder="Ex: Université de Béjaïa, Campus Aboudaou">
                </div>
                
                <!-- Seats and Price -->
                <div class="form-grid">
                    <div class="form-field">
                        <label for="places_disponibles">Places disponibles :</label>
                        <input type="number" id="places_disponibles" name="places_disponibles" min="1" max="10" required>
                    </div>

                    <div class="form-field">
                        <label for="prix">Prix (DA) :</label>
                        <input type="number" id="prix" name="prix" min="0" step="50" required>
                    </div>
                </div>
                
                <!-- Additional Notes -->
                <div class="form-field full-width">
                    <label for="notes">Remarques :</label>
                    <textarea id="notes" name="notes" rows="4" placeholder="Indiquez ici toute information supplémentaire..."></textarea>
                </div>

                <button type="submit" name="submit" class="submit-button">PUBLIER</button>
            </form>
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