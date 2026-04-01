<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
$errors = [];


require_once "connect.php";

if(isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    // Récupérer toutes les réservations de l'utilisateur
    $sql = "SELECT * FROM reservations WHERE passager_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $all_reservations = mysqli_fetch_all($result, MYSQLI_ASSOC);
        
        // Séparer les réservations à venir et passées
        $current_date = date('Y-m-d');
        $upcoming_reservations = [];
        $past_reservations = [];
        
        foreach($all_reservations as $reservation) {
            $trajet_id = $reservation['trajet_id'];
            
            // Récupérer les infos du trajet
            $sql_trajet = "SELECT * FROM trajets WHERE trajet_id = ?";
            $stmt_trajet = mysqli_prepare($conn, $sql_trajet);
            mysqli_stmt_bind_param($stmt_trajet, "i", $trajet_id);
            mysqli_stmt_execute($stmt_trajet);
            $result_trajet = mysqli_stmt_get_result($stmt_trajet);
            $trajet = mysqli_fetch_assoc($result_trajet);
            
            if ($trajet) {
                $reservation['trajet'] = $trajet;
                
                // Récupérer les infos du conducteur
                $conducteur_id = $trajet['conducteur_id'];
                $sql_conducteur = "SELECT * FROM infos WHERE user_info_id = ?";
                $stmt_conducteur = mysqli_prepare($conn, $sql_conducteur);
                mysqli_stmt_bind_param($stmt_conducteur, "i", $conducteur_id);
                mysqli_stmt_execute($stmt_conducteur);
                $result_conducteur = mysqli_stmt_get_result($stmt_conducteur);
                $conducteur = mysqli_fetch_assoc($result_conducteur);
                $reservation['conducteur'] = $conducteur;
                
                // Récupérer les infos de la voiture
                $voiture_id = $trajet['voiture_id'];
                $sql_voiture = "SELECT * FROM voitures WHERE voiture_id = ?";
                $stmt_voiture = mysqli_prepare($conn, $sql_voiture);
                mysqli_stmt_bind_param($stmt_voiture, "i", $voiture_id);
                mysqli_stmt_execute($stmt_voiture);
                $result_voiture = mysqli_stmt_get_result($stmt_voiture);
                $voiture = mysqli_fetch_assoc($result_voiture);
                $reservation['voiture'] = $voiture;
                
                // Classer la réservation
                if ($reservation['statut_reservation'] === 'annulee') {
                    $past_reservations[] = $reservation;

                    continue;
                } elseif ($reservation['statut_reservation'] === 'terminee') {
                    
                } elseif ($trajet['date_depart'] >= $current_date) {
                    // Trajets futurs non terminés
                    $upcoming_reservations[] = $reservation;
                } else {
                    // Trajets passés non explicitement terminés
                    $past_reservations[] = $reservation;
                }

            }
        }
        
        // Récupérer les infos de l'utilisateur
        $sql_user = "SELECT * FROM infos WHERE user_info_id = ?";
        $stmt_user = mysqli_prepare($conn, $sql_user);
        mysqli_stmt_bind_param($stmt_user, "i", $user_id);
        mysqli_stmt_execute($stmt_user);
        $result_user = mysqli_stmt_get_result($stmt_user);
        $user = mysqli_fetch_assoc($result_user);
        
        // Récupérer les trajets publiés par l'utilisateur (s'il est conducteur)
        $sql_published = "SELECT * FROM trajets WHERE conducteur_id = ?";
        $stmt_published = mysqli_prepare($conn, $sql_published);
        mysqli_stmt_bind_param($stmt_published, "i", $user_id);
        mysqli_stmt_execute($stmt_published);
        $result_published = mysqli_stmt_get_result($stmt_published);
        $published_trips = mysqli_fetch_all($result_published, MYSQLI_ASSOC);
        
        // Pour chaque trajet publié, récupérer les réservations associées
        foreach($published_trips as &$trip) {
            $sql_reservations = "SELECT r.*, i.prenom, i.nom FROM reservations r 
                                JOIN infos i ON r.passager_id = i.user_info_id 
                                WHERE r.trajet_id = ?";
            $stmt_res = mysqli_prepare($conn, $sql_reservations);
            mysqli_stmt_bind_param($stmt_res, "i", $trip['trajet_id']);
            mysqli_stmt_execute($stmt_res);
            $result_res = mysqli_stmt_get_result($stmt_res);
            $trip['reservations'] = mysqli_fetch_all($result_res, MYSQLI_ASSOC);
        }

    } else {
        
        $errors[] = "Erreur dans la requête SQL";
        header('Location: principal.php');
        exit();
    }
} else {

    $errors[] = "L'ID utilisateur n'a pas été récupéré";
    header('Location: principal.php');
    exit();
}
// Correction de la partie annulation
if(isset($_POST['annuler']) ){

    $reservation_id = (int)$_POST['reservation_id'];
    
    // Vérifier que la réservation appartient bien à l'utilisateur
    $sql_check = "SELECT * FROM reservations WHERE reservation_id = ? AND passager_id = ?";
    $stmt_check = mysqli_prepare($conn, $sql_check);
    mysqli_stmt_bind_param($stmt_check, "ii", $reservation_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);
    
    if(mysqli_num_rows($result_check) == 0) {
        $_SESSION['error_message'] = "Réservation non trouvée ou non autorisée";
        header("Location: historique.php?id=".$_SESSION['user_id']);
        exit();
    }

    // Utilisation d'une transaction pour garantir l'intégrité
    mysqli_begin_transaction($conn);
    
    try {
        // 1. Mettre à jour le statut de la réservation
        $sql_update = "UPDATE reservations SET statut_reservation = 'annulee' WHERE reservation_id = ?";
        $stmt_update = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "i", $reservation_id);
        mysqli_stmt_execute($stmt_update);
        
        // 2. Récupérer le nombre de places à remettre
        $reservation = mysqli_fetch_assoc($result_check);
        $places = $reservation['places_reservees'];
        $trajet_id = $reservation['trajet_id'];
        
        // 3. Remettre les places disponibles
        $sql_places = "UPDATE trajets SET places_disponibles = places_disponibles + ? WHERE trajet_id = ?";
        $stmt_places = mysqli_prepare($conn, $sql_places);
        mysqli_stmt_bind_param($stmt_places, "ii", $places, $trajet_id);
        mysqli_stmt_execute($stmt_places);
        
        // Valider la transaction
        mysqli_commit($conn);
        
        $_SESSION['success_message'] = "Réservation annulée avec succès";
    } catch (Exception $e) {
        // Annuler en cas d'erreur
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Erreur lors de l'annulation";
    }
    
    header("Location: historique.php?id=".$_SESSION['user_id']);
    exit();
}
if(isset($_POST['terminer'])){
    $reservation_id = (int)$_POST['reservation_id'];
    
    // Vérifier que la réservation appartient bien à l'utilisateur
    $sql_check = "SELECT * FROM reservations WHERE reservation_id = ? AND passager_id = ?";
    $stmt_check = mysqli_prepare($conn, $sql_check);
    mysqli_stmt_bind_param($stmt_check, "ii", $reservation_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);
    
    if(mysqli_num_rows($result_check) == 0) {
        $_SESSION['error_message'] = "Réservation non trouvée ou non autorisée";
        header("Location: historique.php?id=".$_SESSION['user_id']);
        exit();
    }

    // Utilisation d'une transaction pour garantir l'intégrité
    mysqli_begin_transaction($conn);
    
    try {
        // 1. Mettre à jour le statut de la réservation
        $sql_update = "UPDATE reservations SET statut_reservation = 'terminee' WHERE reservation_id = ?";
        $stmt_update = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "i", $reservation_id);
        mysqli_stmt_execute($stmt_update);
        
        // Valider la transaction
        mysqli_commit($conn);
        
        $_SESSION['success_message'] = "Réservation terminée avec succès";
    } catch (Exception $e) {
        // Annuler en cas d'erreur
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Erreur lors de la mise à jour du statut";
    }
    
    header("Location: historique.php?id=".$_SESSION['user_id']);
    exit();
}

mysqli_close($conn);

if (!empty($errors)) {
    $_SESSION['trajet_errors'] = $errors;
    header("Location: principal.php");
    exit();
}

// Fonction pour déterminer la classe CSS du statut
function getStatusClass($status) {
    switch(strtolower($status)) {
        case 'confirmee':
        case 'confirmed':
            return 'confirmed';
        case 'en attente':
        case 'pending':
            return 'pending';
        case 'terminee':
        case 'completed':
            return 'completed';
        case 'annulee':
        case 'cancelled':
            return 'cancelled';
        default:
            return 'pending';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Réservations</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="historique.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            <li><a href="Demandes-reçues.php"><i class="fa-solid fa-bell"></i>Demandes Reçues</a></li>
            <li><a href="historique.php?" class ="active"><i class="fas fa-calendar"></i>Historique</a></li>
            <li><a href="propos.php"><i class="far fa-question-circle"></i>À propos</a></li>
            <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i>Déconnexion</a></li>
        </ul>
</header>
    <div class="container">
        <!-- Ajouter en haut de la page HTML -->


        <div class="profile-container">
            <div class="profile-header">
                <div class="profile-picture-container">
                    <div class="profile-picture">
                        <?php if (!empty($user['photo_profil'])): ?>
                            <img src="<?php echo htmlspecialchars($user['photo_profil']); ?>" alt="Photo de profil" class="user-avatar">
                        <?php else: ?>
                            <div class="user-avatar" style="background-color: #e2e8f0; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-user" style="font-size: 2rem; color: #64748b;"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div>
                    <h1>Bonjour <?php echo htmlspecialchars($user['prenom']); ?></h1>
                    <p>Membre depuis <?php echo date('F Y', strtotime($user['date_inscription'] ?? '2024-01-01')); ?></p>
                </div>
            </div>

            <div class="reservation-tabs">
                <div class="tab active" data-tab="upcoming">Réservations à venir</div>
                <div class="tab" data-tab="history">Historique</div>
                <div class="tab" data-tab="published">Trajets publiés</div>
            </div>

            <!-- Onglet Réservations à venir -->
            <div id="upcoming" class="tab-content active">
                <?php if (!empty($upcoming_reservations)): ?>
                    <?php foreach($upcoming_reservations as $reservation): ?>
                        <div class="reservation-card">
                            <div class="card-header">
                                <div class="status <?php echo getStatusClass($reservation['statut_reservation']); ?>">
                                    <?php echo htmlspecialchars($reservation['statut_reservation']); ?>
                                </div>
                                <div>Référence: #TRJ-<?php echo htmlspecialchars($reservation['trajet_id']); ?></div>
                            </div>
                            <div class="card-body">
                                <div class="trip-info">
                                    <div class="trip-route">
                                        <?php echo htmlspecialchars($reservation['trajet']['lieu_depart']) . " → " . htmlspecialchars($reservation['trajet']['lieu_arrivee']); ?>
                                    </div>
                                    <div><strong>Date:</strong> <?php echo date('d F Y', strtotime($reservation['trajet']['date_depart'])); ?></div>
                                    <div><strong>Heure:</strong> <?php echo htmlspecialchars($reservation['trajet']['heure_depart']); ?></div>
                                    <div class="trip-meta">
                                        <span>Places réservées: <?php echo htmlspecialchars($reservation['places_reservees']); ?></span>
                                        <span>Prix: <?php echo htmlspecialchars($reservation['trajet']['prix']); ?> DA</span>
                                    </div>
                                </div>
                                <?php if (!empty($reservation['conducteur'])): ?>
                                <div class="driver-info">
                                    <?php if (!empty($reservation['conducteur']['photo_profil'])): ?>
                                        <img src="<?php echo htmlspecialchars($reservation['conducteur']['photo_profil']); ?>" alt="Conducteur" class="driver-avatar">
                                    <?php else: ?>
                                        <div class="driver-avatar" style="background-color: #e2e8f0; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-user" style="font-size: 1.5rem; color: #64748b;"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <div><strong><?php echo htmlspecialchars($reservation['conducteur']['prenom'] . ' ' . htmlspecialchars($reservation['conducteur']['nom'])); ?></strong></div>
                                        <?php if (!empty($reservation['voiture'])): ?>
                                        <div><?php echo htmlspecialchars($reservation['voiture']['marque'] . ' ' . htmlspecialchars($reservation['voiture']['modele'])); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-actions">
    <!-- Link to contact the driver -->
    <a class="green" href="messagerie.php?destinataire_id=<?php echo htmlspecialchars($reservation['conducteur']['user_info_id'], ENT_QUOTES, 'UTF-8'); ?>&trajet_id=<?php echo htmlspecialchars($reservation['trajet_id'], ENT_QUOTES, 'UTF-8'); ?>">
        Contacter
    </a>

    <!-- Form to cancel the reservation -->
    <form action="historique.php" method="POST" onsubmit="return confirmAnnulation()" class="d-inline">
        <input type="hidden" name="reservation_id" value="<?php echo htmlspecialchars($reservation['reservation_id'], ENT_QUOTES, 'UTF-8'); ?>">

        <button type="submit" class="refuse" name="annuler" data-bs-toggle="tooltip" data-bs-placement="top" title="Annuler cette réservation">
             Annuler
        </button>
    </form>

    <script>
    function confirmAnnulation() {
        return confirm("Êtes-vous sûr de vouloir annuler cette réservation ?");
    }
    </script>

    <!-- Button for itinerary -->
    <form action="historique.php" method="post" onsubmit="return confirmTermination()" class="d-inline">
        <input type="hidden" name="reservation_id" value="<?php echo htmlspecialchars($reservation['reservation_id'], ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit" class="btn btn-outline" name="terminer" data-bs-toggle="tooltip" data-bs-placement="top" title="Terminer le trajet">
            Terminer
        </button>
    </form>

    <script>
    function confirmTermination() {
        return confirm("etes vous arrivez a votre destination ?");
    }
    </script>
</div>
</div>
<?php endforeach; ?>
<?php else: ?>
<div style="text-align: center; padding: 40px; color: #64748b;">
    <i class="fas fa-calendar-check" style="font-size: 3rem; margin-bottom: 20px;"></i>
    <p>Aucune réservation trouvée.</p>
</div>
<?php endif; ?>
            </div>

            <!-- Onglet Historique -->
            <div id="history" class="tab-content">
                <?php if (!empty($past_reservations)): ?>
                    <?php foreach($past_reservations as $reservation): ?>
                        <div class="reservation-card">
                            <div class="card-header">
                                <div class="status <?php echo getStatusClass($reservation['statut_reservation']); ?>">
                                    <?php echo htmlspecialchars($reservation['statut_reservation']); ?>
                                </div>
                                <div>Référence: #TRJ-<?php echo htmlspecialchars($reservation['trajet_id']); ?></div>
                            </div>
                            <div class="card-body">
                                <div class="trip-info">
                                    <div class="trip-route">
                                        <?php echo htmlspecialchars($reservation['trajet']['lieu_depart']) . " → " . htmlspecialchars($reservation['trajet']['lieu_arrivee']); ?>
                                    </div>
                                    <div><strong>Date:</strong> <?php echo date('d F Y', strtotime($reservation['trajet']['date_depart'])); ?></div>
                                    <div><strong>Heure:</strong> <?php echo htmlspecialchars($reservation['trajet']['heure_depart']); ?></div>
                                    <div class="trip-meta">
                                        <span>Places réservées: <?php echo htmlspecialchars($reservation['places_reservees']); ?></span>
                                        <span>Prix: <?php echo htmlspecialchars($reservation['trajet']['prix']); ?> DA</span>
                                    </div>
                                </div>
                                <?php if (!empty($reservation['conducteur'])): ?>
                                <div class="driver-info">
                                    <?php if (!empty($reservation['conducteur']['photo_profil'])): ?>
                                        <img src="<?php echo htmlspecialchars($reservation['conducteur']['photo_profil']); ?>" alt="Conducteur" class="driver-avatar">
                                    <?php else: ?>
                                        <div class="driver-avatar" style="background-color: #e2e8f0; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-user" style="font-size: 1.5rem; color: #64748b;"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <div><strong><?php echo htmlspecialchars($reservation['conducteur']['prenom'] . ' ' . htmlspecialchars($reservation['conducteur']['nom'])); ?></strong></div>
                                        <?php if (!empty($reservation['voiture'])): ?>
                                        <div><?php echo htmlspecialchars($reservation['voiture']['marque'] . ' ' . htmlspecialchars($reservation['voiture']['modele'])); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <!--<div class="card-actions">
                                <button class="btn btn-outline">Voir détails</button>
                                <?php if (strtolower($reservation['statut_reservation']) !== 'annulé' && strtolower($reservation['statut_reservation']) !== 'cancelled'): ?>
                                <button class="btn btn-primary">Noter</button>
                                <?php endif; ?>
                            </div>-->
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #64748b;">
                        <i class="fas fa-history" style="font-size: 3rem; margin-bottom: 20px;"></i>
                        <h3>Aucun historique de réservation</h3>
                        <p>Vous n'avez pas encore effectué de réservations.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Onglet Trajets publiés -->
            <div id="published" class="tab-content">
                <?php if (!empty($published_trips)): ?>
                    <?php foreach($published_trips as $trip): ?>
                        <div class="reservation-card">
                            <div class="card-header">
                                <div class="status <?php echo $trip['date_depart'] >= $current_date ? 'confirmed' : 'completed'; ?>">
                                    <?php echo $trip['date_depart'] >= $current_date ? 'Disponible' : 'Terminé'; ?>
                                </div>
                                <div>Référence: #PUB-<?php echo htmlspecialchars($trip['trajet_id']); ?></div>
                            </div>
                            <div class="card-body">
                                <div class="trip-info">
                                    <div class="trip-route">
                                        <?php echo htmlspecialchars($trip['lieu_depart']) . " → " . htmlspecialchars($trip['lieu_arrivee']); ?>
                                    </div>
                                    <div><strong>Date:</strong> <?php echo date('d F Y', strtotime($trip['date_depart'])); ?></div>
                                    <div><strong>Heure:</strong> <?php echo htmlspecialchars($trip['heure_depart']); ?></div>
                                    <div class="trip-meta">
                                        <span><?php echo htmlspecialchars($trip['places_disponibles']); ?> places disponibles</span>
                                        <span><?php echo htmlspecialchars($trip['prix']); ?> DA/pers</span>
                                    </div>
                                </div>
                                <?php if (!empty($trip['reservations'])): ?>
                                <div class="passenger-info">
                                    <div>
                                        <div><strong>Passagers inscrits:</strong></div>
                                        <?php foreach($trip['reservations'] as $reservation): ?>
                                            <?php if (strtolower($reservation['statut_reservation']) !== 'annulé' && strtolower($reservation['statut_reservation']) !== 'cancelled'): ?>
                                            <div>• <?php echo htmlspecialchars($reservation['prenom'] . ' ' . htmlspecialchars($reservation['nom'])); ?></div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
        
                    
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #64748b;">
                        <i class="fas fa-car" style="font-size: 3rem; margin-bottom: 20px;"></i>
                        <h3>Aucun trajet publié</h3>
                        <p>Vous n'avez pas encore publié de trajet en tant que conducteur.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        </div>

        <!-- Pied de page -->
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

    <script>
        // Gestion des onglets
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', () => {
                // Désactiver tous les onglets
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                // Activer l'onglet cliqué
                tab.classList.add('active');
                const tabId = tab.getAttribute('data-tab');
                document.getElementById(tabId).classList.add('active');
            });
        });
        // Fonction pour annuler une réservation
        // Correction de la fonction d'annulation
function cancelReservation(reservationId, trajetId) {
    if (confirm("Êtes-vous sûr de vouloir annuler cette réservation ?")) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'historique.php';
        
        const input1 = document.createElement('input');
        input1.type = 'hidden';
        input1.name = 'reservation_id';
        input1.value = reservationId;
        
        const input2 = document.createElement('input');
        input2.type = 'hidden';
        input2.name = 'annuler';
        input2.value = '1';
        
        form.appendChild(input1);
        form.appendChild(input2);
        document.body.appendChild(form);
        form.submit();
    }
}
    </script>
</body>
</html>