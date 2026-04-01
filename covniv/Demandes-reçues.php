<?php

session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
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
        SELECT r.*, i.prenom, i.nom, i.telephone, i.email, i.photo_profil, i.sexe,i.user_info_id,
               t.lieu_depart, t.lieu_arrivee, t.date_depart, t.heure_depart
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

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Demandes-reçues.css">
    <title>Demandes-reçues Conducteur</title>
</head>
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
            <li>
            <a href="Demandes-reçues.php" class="active">
                <i class="fa-solid fa-bell"></i>
                Demandes reçues
                <?php if (count($Demandereçu) > 0): ?>
                <span class="unread-count"><?= count($Demandereçu) ?></span>
                <?php endif; ?>
            </a>
            </li>
            <li><a href="historique.php?id=<?php echo $_SESSION['user_id']; ?>"><i class="fas fa-calendar"></i>Historique</a></li>
            <li><a href="propos.php"><i class="far fa-question-circle"></i>À propos</a></li>
            <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i>Déconnexion</a></li>
        </ul>
</header>


    <div id="Demandes-reçues">
        <?php if (empty($Demandereçu)) : ?>
            <p>Aucune nouvelle demande.</p>
        <?php else: ?>
            <?php foreach ($Demandereçu as $item): ?>
                <div class="notif">
                    <!-- Partie gauche : infos réservation / trajet -->
                    <div class="left">
                        <p><strong>Départ:</strong> <?= htmlspecialchars($item['lieu_depart']) ?></p>
                        <p><strong>Arrivée:</strong> <?= htmlspecialchars($item['lieu_arrivee']) ?></p>
                        <p><strong>Date:</strong> <?= htmlspecialchars($item['date_depart']) ?> à <?= htmlspecialchars($item['heure_depart']) ?></p>
                        <p><strong>Places demandées:</strong> <?= htmlspecialchars($item['places_reservees']) ?></p>
                        <button class="accept <?php echo htmlspecialchars($item['sexe']);?>"  onclick="updateReservation(<?= $item['reservation_id'] ?>, 'confirmee')">Accepter</button>
                        <button class="refuse" onclick="updateReservation(<?= $item['reservation_id'] ?>, 'annulee')">Refuser</button>
                        <a class="green" href="messagerie.php?destinataire_id=<?php echo htmlspecialchars($item['user_info_id'], ENT_QUOTES, 'UTF-8'); ?>&trajet_id=<?php echo htmlspecialchars($item['trajet_id'], ENT_QUOTES, 'UTF-8'); ?>">
                            Contacter
                        </a>
                    </div>

                    <!-- Partie droite : infos passager -->
                    <div class="right">
                        <img src="<?= htmlspecialchars($item['photo_profil'] ?: 'default.jpg') ?>" alt="Photo de profil">
                        <h4><?= htmlspecialchars($item['prenom']) ?> <?= htmlspecialchars($item['nom']) ?></h4>
                        <p><?= htmlspecialchars($item['email']) ?></p>
                        <p><?= htmlspecialchars($item['telephone']) ?></p>
                        <p><?= htmlspecialchars($item['sexe']) ?></p>

                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
            <!-- Menu mobile en bas pour les petits écrans -->
            <nav class="mobile-nav">
        <ul>
            <li><a href="principal.php"  ><i class="fas fa-home"></i></a></li>
            <li><a href="profil.php"><i class="fa-solid fa-user"></i></a></li>
            <li><a href="messagerie.php"><i class="fa-brands fa-facebook-messenger"></i></a></li>
            <li><a href="Demandes-reçues.php"class="active"><i class="fa-solid fa-bell"></i></a></li>
            <li><a href="historique.php?id=<?php echo $_SESSION['user_id']; ?>"><i class="fas fa-calendar"></i></a></li>
            <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i></a></li>
        </ul>
    </nav>

    <script>
        async function updateReservation(id, action) {
            const res = await fetch('Demandes-reçues.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `reservation_id=${id}&action=${action}`
            });
            const result = await res.json();
            if (result.success) {
                alert('Action réussie');
                location.reload();
            } else {
                alert('Erreur: ' + result.message);
            }
        }
    </script>
</body>
</html>
