<?php

session_start();


  if (!isset($_SESSION['user_id'])) {
      header("Location: acceuil.php"); // Redirect to home page if not logged in
      exit();
  }  

require_once "connect.php";


$conducteur_id = $_SESSION['user_id'];

if (isset($_POST['action']) && isset($_POST['reservation_id'])) {
    $reservation_id = $_POST['reservation_id'];
    $action = $_POST['action'];

    if (in_array($action, ['confirmee', 'annulee'])) {

        if ($action === 'annulee') {
            // Récupérer trajet_id et places_reservees de la réservation

            $sql = "SELECT trajet_id, places_reservees FROM reservations WHERE reservation_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $reservation_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $trajet_id = $row['trajet_id'];
                $places_reservees = $row['places_reservees'];

                // Mise à jour des places disponibles dans le trajet
                $update_sql = "UPDATE trajets SET places_disponibles = places_disponibles + ? WHERE trajet_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("ii", $places_reservees, $trajet_id);
                $update_stmt->execute();
            }
        }
        
        $sql = "UPDATE reservations SET statut_reservation = ? WHERE reservation_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $action, $reservation_id);
        $stmt->execute();
        echo json_encode(['success' => true]);
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Action invalide']);
        exit;
    }    
}

$trajets_sql = "SELECT trajet_id FROM trajets WHERE conducteur_id = ?";
$stmt = $conn->prepare($trajets_sql);
$stmt->bind_param("i", $conducteur_id);
$stmt->execute();
$result = $stmt->get_result();

$trajet_ids = [];
while ($row = $result->fetch_assoc()) {
    $trajet_ids[] = $row['trajet_id'];
}

$Demandereçu = [];
if (!empty($trajet_ids)) {
    $ids_placeholders = implode(',', array_fill(0, count($trajet_ids), '?'));
    $types = str_repeat('i', count($trajet_ids));

    $sql = "
        SELECT r.* 
        FROM reservations r
        JOIN infos i ON r.passager_id = i.user_info_id
        JOIN trajets t ON r.trajet_id = t.trajet_id
        WHERE r.trajet_id IN ($ids_placeholders) AND r.statut_reservation = 'en_attente'
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$trajet_ids);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $Demandereçu[] = $row;
    }
}

$boite_reception = $conn->query("
    SELECT m1.*, i.nom, i.prenom, i.photo_profil,
           (SELECT COUNT(*) FROM messages WHERE expediteur_id = m1.expediteur_id AND destinataire_id = $conducteur_id AND est_lu = 0) AS unread_count
    FROM messages m1
    JOIN users u ON m1.expediteur_id = u.user_id
    JOIN infos i ON u.num_carte = i.num_carte
    INNER JOIN (
        SELECT expediteur_id, MAX(date_envoi) AS last_date
        FROM messages
        WHERE destinataire_id = $conducteur_id
        GROUP BY expediteur_id
    ) m2 ON m1.expediteur_id = m2.expediteur_id AND m1.date_envoi = m2.last_date
    ORDER BY m1.date_envoi DESC
");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="UniCovoiturage - Plateforme de covoiturage pour étudiants universitaires" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="principal.css" />
    <title>UniCovoiturage - Covoit'Campus</title>
</head>

<body>
<header class="sidebar">
            <div class="logo">
                <span class="icon-car">🚗</span>
                <h1>UniCovoiturage</h1>
            </div>
        <ul>
            <li><a href="principal.php" class="active"><i class="fas fa-home"></i>Home</a></li>
            <li><a href="profil.php"><i class="fa-solid fa-user"></i> Profil</a></li>
            <li>
            <a href="messagerie.php">
            <i class="fa-brands fa-facebook-messenger"></i> 
                Messagerie
                <?php 
                $msg = $boite_reception->fetch_assoc();
                if (!empty($msg['unread_count']) && $msg['unread_count'] > 0): ?>
                    <span class="unreadee-count"><?= $msg['unread_count'] ?></span>
                <?php endif; ?>
            </a>
            </li>
            <li>
            <a href="Demandes-reçues.php">
                <i class="fa-solid fa-bell"></i>
                Demandes reçues
                <?php if (count($Demandereçu) > 0): ?>
                <span class="unread-count"><?= count($Demandereçu) ?></span>
                <?php endif; ?>
            </a>
            </li>            
            <li><a href="historique.php?"><i class="fas fa-calendar"></i>Historique</a></li>
            <li><a href="propos.php"><i class="far fa-question-circle"></i>À propos</a></li>
            <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i>Déconnexion</a></li>
        </ul>
</header>
    <div class="container">
        <div>
             <?php if (isset($_SESSION['prenom'])): ?>
                <div id="greeting" class="greeting">
                    Bonjour, <?php echo htmlspecialchars($_SESSION['prenom']); ?>!
                </div>
                <script>
                    document.addEventListener("DOMContentLoaded", function () {
                        let greeting = document.getElementById("greeting");
                        greeting.classList.add("show"); // Trigger animation
                        //document.getElementById("recherche").style.display = "block";
                    });
                </script>    
            <?php endif; ?>

            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="success-message">
                    <?php
                    echo $_SESSION['success_message'];
                    unset($_SESSION['success_message']);
                    ?>
                </div>
            <?php endif; ?>
           
        </div>
        
        
        
            
        
        <section class="card">
        
            <h2>Gestion des trajets</h2>
            <div class="cards-container">
                <div class="conducteur">
                    <i class="fas fa-search card-icon"></i>
                    <h3>Recherche de trajets</h3>
                    <p>
                        Trouvez facilement des trajets qui correspondent à vos besoins et à
                        votre emploi du temps universitaire.
                    </p>
                    <a href="RechercheTrajet.php" class="btn-link">
                        <button>Rechercher un trajet</button>
                    </a>
                </div>
                <div class="passager">
                    <i class="fas fa-car card-icon"></i>
                    <h3>Proposer un trajet</h3>
                    <p>
                        Partagez votre trajet avec la communauté et aidez d'autres étudiants
                        à se déplacer facilement.
                    </p>
                    <a href="publicationTrajet.php" class="btn-link">
                        <button>Proposer un trajet</button>
                    </a>
                </div>
            </div>
        </section>
    </div>
       <footer>
      <div class="footer-content">
        <div class="footer-section">
          <h3>UniCovoiturage</h3>
          <p>La solution simple pour les étudiants.</p>
        </div>
        <div class="footer-section">
          <h3>Navigation</h3>
          <ul class="footer-links">
            <li><a href="#fonctionnalites">Fonctionnalités</a></li>
            <li><a href="propos.php">À propos</a></li>
            <li><a href="login.php">Connexion</a></li>
            <li><a href="signUp.php">Inscription</a></li>
          </ul>
        </div>
        <div class="footer-section">
          <h3>Contact</h3>
          <a href="#">test@gmail.com</a>
        </div>
      </div>
      <div class="footer-bottom">
        <p>&copy; 2025 UniCovoiturage - Tous droits réservés</p>
      </div>
    </footer>
        <!-- Menu mobile en bas pour les petits écrans -->
        <nav class="mobile-nav">
        <ul>
            <li><a href="principal.php" class="active" ><i class="fas fa-home"></i></a></li>
            <li><a href="profil.php"><i class="fa-solid fa-user"></i></a></li>
            <li><a href="messagerie.php"><i class="fa-brands fa-facebook-messenger"></i></a></li>
            <li><a href="Demandes-reçues.php"><i class="fa-solid fa-bell"></i></a></li>
            <li><a href="historique.php"><i class="fas fa-calendar"></i></a></li>
            <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i></a></li>
        </ul>
    </nav>
</body>
</html>