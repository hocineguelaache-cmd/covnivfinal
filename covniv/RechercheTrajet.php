<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="stylesheet" href="publication&RechercheTrajet.css">
    <title>Recherche de Trajet | Covoit'Campus</title>
   
</head>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['valider'])) {
    require_once "connect.php";
    
    $lieu_depart = isset($_POST['lieu_depart']) ? trim($_POST["lieu_depart"]) : '';
    $lieu_arrivee = isset($_POST['lieu_arrivee']) ? trim($_POST["lieu_arrivee"]) : '';
    $date_depart = isset($_POST['date_depart']) ? trim($_POST["date_depart"]) : '';
    $heure_depart = isset($_POST['heure_depart']) ? trim($_POST["heure_depart"]) : '';
    $prix = isset($_POST['prix']) ? trim($_POST["prix"]) : '';
    $places = isset($_POST['places']) ? trim($_POST['places']) : '';
    $heure_depart = isset($_POST['heure_depart']) ? trim($_POST["heure_depart"]) : '';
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
    
    <main class="particles">
    <?php if (!empty($_SESSION['trajet_errors'])): ?>
                <div id="error-messages" class="error-messages">
                    <?php foreach ($_SESSION['trajet_errors'] as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                </div>
                <?php 
                unset($_SESSION['trajet_errors']);
                ?>
    <?php endif; ?>
        <div class="form-wrapper">
            <h2 class="form-heading">Rechercher un trajet</h2>
            <form id="formulaireRecherche" class="formulaire-recherche" action="trajetDisponible.php" method="GET">
                <div class="form-field ">
                    <label for="lieu_depart">Départ :</label>
                    <select id="lieu_depart" name="lieu_depart" required>
                        <option value="">Sélectionnez un lieu de départ</option>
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
               
                <div class="form-field ">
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

                <div class="travel-form">
                    <div class="form-field ">
                        <label for="date_depart">Date de départ :</label>
                        <input type="date" id="date_depart" name="date_depart" required min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-field ">
                        <label for="heure_depart">Heure de départ :</label>
                        <input type="time" id="heure_depart" name="heure_depart" required>
                    </div>
                </div>
                
                <div class="travel-form">
                    <div class="form-field ">
                        <label for="prix">Prix maximum :</label>
                        <input type="number" id="prix" name="prix" min="0" placeholder="DA" >
                    </div>
                    <div class="form-field ">
                        <label for="places">Nombre de places :</label>
                        <input type="number" id="places" name="places" min="1" placeholder="Places" required>
                    </div>
                </div>
               
                <button type="submit" class="submit-button" name="valider">
                    <i class="fas fa-search"></i> Rechercher
                </button>
            </form>
            <div id="messages-erreur" class="message-erreur" style="display: none;"></div>
        </div>
    </main>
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