<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="publication&RechercheTrajet.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <title>Ajouter un Véhicule</title>
</head>
<?php
session_start();
require_once "connect.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Initialize errors array
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["submit"])) {
    // Sanitize and validate inputs
    $modele = filter_input(INPUT_POST, 'modele', FILTER_SANITIZE_STRING);
    $marque = filter_input(INPUT_POST, 'marque', FILTER_SANITIZE_STRING);
    $annee = filter_input(INPUT_POST, 'annee', FILTER_SANITIZE_NUMBER_INT);
    $couleur = filter_input(INPUT_POST, 'couleur', FILTER_SANITIZE_STRING);
    $plaque_immatriculation = filter_input(INPUT_POST, 'plaque_immatriculation', FILTER_SANITIZE_STRING);
    $nombre_places = filter_input(INPUT_POST, 'nombre_places', FILTER_SANITIZE_NUMBER_INT);
    $proprietaire_id = $_SESSION['user_id'];

    // Validation
    if (empty($modele)) $errors[] = "Le modèle est requis.";
    if (empty($marque)) $errors[] = "La marque est requise.";
    if (empty($annee)) $errors[] = "L'année est requise.";
    if (empty($plaque_immatriculation)) $errors[] = "La plaque d'immatriculation est requise.";
    if (empty($nombre_places)) $errors[] = "Le nombre de places est requis.";

    // Check if vehicle already exists
    if (empty($errors)) {
        $sql = "SELECT plaque_immatriculation FROM voitures WHERE plaque_immatriculation = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $plaque_immatriculation);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = "Cette plaque d'immatriculation est déjà enregistrée.";
        }
        mysqli_stmt_close($stmt);
    }

    // Insert if no errors
    if (empty($errors)) {
        $sql = "INSERT INTO voitures (proprietaire_id, modele, marque, annee, couleur, plaque_immatriculation, nombre_places) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isssssi", 
                $proprietaire_id, $modele, $marque, $annee, 
                $couleur, $plaque_immatriculation, $nombre_places
            );
            
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success_message_voiture'] = "Véhicule ajouté avec succès!";
                header("Location: publicationTrajet.php");
                exit();
            } else {
                $errors[] = "Erreur lors de l'ajout du véhicule.";
            }
        } else {
            $errors[] = "Erreur de base de données.";
        }
    }

    // Store errors in session if any
    if (!empty($errors)) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_data'] = $_POST;
        header("Location: ajouter_vehicule.php");
        exit();
    }
}

// Get errors and form data from session
$errors = $_SESSION['form_errors'] ?? [];
$formData = $_SESSION['form_data'] ?? [];

// Clear session data
unset($_SESSION['form_errors']);
unset($_SESSION['form_data']);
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
            <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i>Demandes-reçues</a></li>
        </ul>
</header>

    <div class="particles">
        <div class="form-wrapper">
            <h2 class="form-heading">Ajouter un Véhicule</h2>
            
            <?php if (!empty($errors)): ?>
                <div class="error-messages">
                    <?php foreach ($errors as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form class="travel-form" action="ajouter_vehicule.php" method="POST">
                <div class="form-field">
                    <label for="marque">Marque :</label>
                    <input type="text" id="marque" name="marque" 
                           value="<?= htmlspecialchars($formData['marque'] ?? '') ?>" required>
                </div>
                
                <div class="form-field">
                    <label for="modele">Modèle :</label>
                    <input type="text" id="modele" name="modele" 
                           value="<?= htmlspecialchars($formData['modele'] ?? '') ?>" required>
                </div>
                
                <div class="form-field">
                    <label for="annee">Année :</label>
                    <input type="number" id="annee" name="annee" min="1900" max="<?= date('Y') + 1 ?>"
                           value="<?= htmlspecialchars($formData['annee'] ?? '') ?>" required>
                </div>
                
                <div class="form-field">
                    <label for="couleur">Couleur :</label>
                    <input type="text" id="couleur" name="couleur" 
                           value="<?= htmlspecialchars($formData['couleur'] ?? '') ?>" required>
                </div>
                
                <div class="form-field">
                    <label for="plaque_immatriculation">Plaque d'immatriculation :</label>
                    <input type="text" id="plaque_immatriculation" name="plaque_immatriculation" 
                           value="<?= htmlspecialchars($formData['plaque_immatriculation'] ?? '') ?>" required>
                </div>
                
                <div class="form-field">
                    <label for="nombre_places">Nombre de places :</label>
                    <input type="number" id="nombre_places" name="nombre_places" min="1" max="10"
                           value="<?= htmlspecialchars($formData['nombre_places'] ?? '') ?>" required>
                </div>
                
                <button type="submit" name="submit" class="submit-button">AJOUTER</button>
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