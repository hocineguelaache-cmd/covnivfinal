<?php
session_start();
include 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$mon_id = $_SESSION['user_id'];

$utilisateurs = $conn->query("
    SELECT DISTINCT u.user_id, i.nom, i.prenom, i.photo_profil
    FROM users u
    JOIN infos i ON u.num_carte = i.num_carte
    WHERE u.user_id IN (
        SELECT t.conducteur_id
        FROM reservations r
        JOIN trajets t ON r.trajet_id = t.trajet_id
        WHERE r.passager_id = $mon_id
        AND t.conducteur_id != $mon_id
        AND r.statut_reservation IN ('confirmee', 'en_attente')

        UNION

        SELECT r.passager_id
        FROM reservations r
        JOIN trajets t ON r.trajet_id = t.trajet_id
        WHERE t.conducteur_id = $mon_id
        AND r.passager_id != $mon_id
        AND r.statut_reservation IN ('confirmee', 'en_attente')
    )
    ORDER BY i.nom, i.prenom
");

$dest_id = isset($_GET['destinataire_id']) ? intval($_GET['destinataire_id']) : null;
$trajet_id = isset($_GET['trajet_id']) ? intval($_GET['trajet_id']) : null;

$messages = [];
$current_conversation_name = "";

if ($dest_id) {
    $user_info = $conn->query("
        SELECT i.nom, i.prenom, i.photo_profil 
        FROM users u
        JOIN infos i ON u.num_carte = i.num_carte
        WHERE u.user_id = $dest_id
    ")->fetch_assoc();
    $current_conversation_name = $user_info['prenom'] . ' ' . $user_info['nom'];
    $current_avatar = $user_info['photo_profil'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['contenu_message']) && !empty($_POST['destinataire_id'])) {
    $contenu = $_POST['contenu_message'];
    $dest_id = intval($_POST['destinataire_id']);
    $trajet_id = !empty($_POST['trajet_id']) ? intval($_POST['trajet_id']) : null;
    
    $stmt = $conn->prepare("
        INSERT INTO messages (expediteur_id, destinataire_id, trajet_id, contenu_message)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("iiis", $mon_id, $dest_id, $trajet_id, $contenu);
    $stmt->execute();
    header("Location: messagerie.php?destinataire_id=$dest_id&trajet_id=$trajet_id");
    exit();
}

if ($dest_id) {
    $sql_update = "UPDATE messages SET est_lu = 1 WHERE destinataire_id = $mon_id AND expediteur_id = $dest_id";
    if ($trajet_id) {
        $sql_update .= " AND trajet_id = $trajet_id";
    }
    $conn->query($sql_update);

    $sql = "
        SELECT * FROM messages
        WHERE (
            (expediteur_id = ? AND destinataire_id = ?)
            OR (expediteur_id = ? AND destinataire_id = ?)
        )
    ";
    if ($trajet_id) {
        $sql .= " AND trajet_id = ?";
    }
    $sql .= " ORDER BY date_envoi ASC";

    $stmt = $conn->prepare($sql);
    if ($trajet_id) {
        $stmt->bind_param("iiiii", $mon_id, $dest_id, $dest_id, $mon_id, $trajet_id);
    } else {
        $stmt->bind_param("iiii", $mon_id, $dest_id, $dest_id, $mon_id);
    }
    $stmt->execute();
    $messages = $stmt->get_result();
}

$boite_reception = $conn->query("
    SELECT m1.*, i.nom, i.prenom, i.photo_profil,
           (SELECT COUNT(*) FROM messages WHERE expediteur_id = m1.expediteur_id AND destinataire_id = $mon_id AND est_lu = 0) AS unread_count
    FROM messages m1
    JOIN users u ON m1.expediteur_id = u.user_id
    JOIN infos i ON u.num_carte = i.num_carte
    INNER JOIN (
        SELECT expediteur_id, MAX(date_envoi) AS last_date
        FROM messages
        WHERE destinataire_id = $mon_id
        GROUP BY expediteur_id
    ) m2 ON m1.expediteur_id = m2.expediteur_id AND m1.date_envoi = m2.last_date
    ORDER BY m1.date_envoi DESC
");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Messagerie - UniCovoiturage</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
  <link rel="stylesheet" href="messagerie.css">
</head>
<body>

<div class="sidebar">
  <div class="logo">
    <span class="icon-car">🚗</span>
    <h1>UniCovoiturage</h1>
  </div>
  <ul>
    <li><a href="principal.php"><i class="fas fa-home"></i> Home</a></li>
    <li><a href="profil.php"><i class="fa-solid fa-user"></i> Profil</a></li>
    <li>
            <a href="messagerie.php" class="active">
            <i class="fa-brands fa-facebook-messenger"></i> 
            Messagerie
            <?php $mon_id = $_SESSION['user_id'];
            $hamid= $conn->query("
                SELECT m1.*, i.nom, i.prenom, i.photo_profil,
                    (SELECT COUNT(*) FROM messages WHERE expediteur_id = m1.expediteur_id AND destinataire_id = $mon_id AND est_lu = 0) AS unread_count
                FROM messages m1
                JOIN users u ON m1.expediteur_id = u.user_id
                JOIN infos i ON u.num_carte = i.num_carte
                INNER JOIN (
                    SELECT expediteur_id, MAX(date_envoi) AS last_date
                    FROM messages
                    WHERE destinataire_id = $mon_id
                    GROUP BY expediteur_id
                ) m2 ON m1.expediteur_id = m2.expediteur_id AND m1.date_envoi = m2.last_date
                ORDER BY m1.date_envoi DESC
            ");  
            $qiw = $hamid->fetch_assoc();
            if (!empty($qiw['unread_count']) && $qiw['unread_count'] > 0): ?>
            <span class="unread-count"><?= $qiw['unread_count'] ?></span>
            <?php endif; ?>
            </a>
            </li>
    <li><a href="Demandes-reçues.php"><i class="fa-solid fa-bell"></i> Demandes reçues</a></li>
    <li><a href="historique.php?id=<?php echo $_SESSION['user_id']; ?>"><i class="fas fa-calendar"></i> Historique</a></li>
    <li><a href="propos.php"><i class="far fa-question-circle"></i>À propos</a></li>
    <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a></li>
  </ul>
</div>

<div class="container">
  <div class="messaging-container">
    <!-- Liste des conversations -->
    <div class="conversations-sidebar">
      <button class="close-sidebar" id="close-sidebar"><i class="fas fa-times"></i></button>
      <div class="search-bar">
        <label for="contact-select">Contacts</label>
        <form method="GET">
            <select id="contact-select" name="destinataire_id" onchange="this.form.submit()">
                <option value="">-- Choisir un contact --</option>
                <?php while ($u = $utilisateurs->fetch_assoc()): ?>
                    <option value="<?= $u['user_id'] ?>" <?= ($dest_id == $u['user_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <?php if ($dest_id): ?>
                <input type="hidden" name="trajet_id" value="<?= htmlspecialchars($trajet_id) ?>">
            <?php endif; ?>
        </form>
      </div>
      <ul class="conversation-list" id="conversation-list">
        <?php if ($boite_reception && $boite_reception->num_rows > 0): ?>
            <?php while ($msg = $boite_reception->fetch_assoc()): ?>
                <li class="conversation-item <?= ($dest_id == $msg['expediteur_id']) ? 'active' : '' ?>" 
                    data-contact="<?= $msg['expediteur_id'] ?>"
                    onclick="location.href='messagerie.php?destinataire_id=<?= $msg['expediteur_id'] ?>&trajet_id=<?= $msg['trajet_id'] ?>'">
                    <div class="profile-picture-container">
                        <div class="profile-picture">
                            <?php if (!empty($msg['photo_profil'])): ?>
                                <img src="<?= htmlspecialchars($msg['photo_profil']); ?>" alt="Photo de profil" class="user-avatar">
                            <?php else: ?>
                                <i class="fas fa-user"></i>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="conversation-info">
                        <div class="user-name"><?= htmlspecialchars($msg['prenom'] . ' ' . $msg['nom']) ?></div>
                        <div class="last-message"><?= htmlspecialchars(substr($msg['contenu_message'], 0, 30)) ?>...</div>
                    </div>
                    <div class="message-time"><?= date('H:i', strtotime($msg['date_envoi'])) ?></div>
                    <?php if ($msg['unread_count'] > 0): ?>
                        <div class="unread-count-blue"><?= $msg['unread_count'] ?></div>
                    <?php endif; ?>
                </li>
            <?php endwhile; ?>
        <?php else: ?>
            <li class="conversation-item">Pas de messages</li>
        <?php endif; ?>
      </ul>
    </div>

    <!-- Chat -->
    <div class="chat-container" id="chat-container">
      <div class="chat-header" id="chat-header">
        <button id="mobile-menu-toggle"><i class="fas fa-bars"></i></button>
        <div class="back-to-conversations" id="back-to-conversations">
          <i class="fas fa-arrow-left"></i>
        </div>
        <?php if ($dest_id): ?>
        <div class="user-info">
            <div class="profile-picture">
                <?php if (!empty($current_avatar)): ?>
                    <img src="<?= htmlspecialchars($current_avatar); ?>" alt="Photo de profil" class="user-avatar">
                <?php else: ?>
                    <i class="fas fa-user"></i>
                <?php endif; ?>
            </div>
            <div class="user-name" id="chat-name"><?= htmlspecialchars($current_conversation_name) ?></div>
            <?php if ($trajet_id): ?>
                <div class="trip-reference">Trajet #<?= $trajet_id ?></div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="user-name" id="chat-name">Sélectionnez une conversation</div>
        <?php endif; ?>
      </div>
      <div class="messages-container" id="messages-container">
        <?php if ($dest_id && $messages && $messages->num_rows > 0): ?>
            <?php while ($m = $messages->fetch_assoc()): ?>
                <div class="message <?= $m['expediteur_id'] == $mon_id ? 'sent' : 'received' ?>">
                    <?= htmlspecialchars($m['contenu_message']) ?>
                    <span class="time"><?= date('H:i', strtotime($m['date_envoi'])) ?></span>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-conversation">
                <img src="assets/img/placeholder.png" alt="Message" width="120" height="120">
                <h3>Sélectionnez une conversation</h3>
                <p>Choisissez un contact dans la liste pour commencer à discuter</p>
            </div>
        <?php endif; ?>
      </div>
      <form class="message-input-container" id="message-form" method="POST">
        <?php if ($dest_id): ?>
            <input type="hidden" name="destinataire_id" value="<?= $dest_id ?>">
            <input type="hidden" name="trajet_id" value="<?= htmlspecialchars($trajet_id) ?>">
            <textarea name="contenu_message" class="message-input" placeholder="Écrivez votre message..." required></textarea>
            <button type="submit" class="send-button"><i class="fas fa-paper-plane"></i></button>
        <?php else: ?>
            <textarea class="message-input" placeholder="Sélectionnez d'abord une conversation..." disabled></textarea>
            <button type="submit" class="send-button" disabled><i class="fas fa-paper-plane"></i></button>
        <?php endif; ?>
      </form>
    </div>
  </div>
</div>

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
document.addEventListener('DOMContentLoaded', function() {
    // Gestion du défilement des messages
    const messagesContainer = document.getElementById('messages-container');
    if (messagesContainer) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }
    
    // Soumission du message en appuyant sur Entrée
    const messageInput = document.querySelector('.message-input');
    if (messageInput) {
        messageInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                document.getElementById('message-form').dispatchEvent(new Event('submit'));
            }
        });
    }
    
    // Navigation mobile
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    const conversationsSidebar = document.querySelector('.conversations-sidebar');
    const backToConversations = document.getElementById('back-to-conversations');
    const closeSidebar = document.getElementById('close-sidebar');
    
    // Vérifier si on est sur mobile
    function isMobile() {
        return window.innerWidth <= 767;
    }
    
    // Ajuster l'interface mobile/desktop
    function adjustLayout() {
        if (isMobile()) {
            // Montrer le bouton retour seulement si une conversation est active
            if (backToConversations) {
                const chatName = document.getElementById('chat-name').textContent;
                backToConversations.style.display = chatName !== 'Sélectionnez une conversation' ? 'flex' : 'none';
            }
        } else {
            // Sur desktop, toujours montrer la sidebar
            if (conversationsSidebar) {
                conversationsSidebar.classList.remove('active');
            }
            
            // Cacher le bouton retour sur desktop
            if (backToConversations) {
                backToConversations.style.display = 'none';
            }
        }
    }
    
    // Basculer le menu mobile
    if (mobileMenuToggle && conversationsSidebar) {
        mobileMenuToggle.addEventListener('click', function() {
            conversationsSidebar.classList.add('active');
        });
    }
    
    // Fermer la sidebar avec le bouton X
    if (closeSidebar && conversationsSidebar) {
        closeSidebar.addEventListener('click', function() {
            conversationsSidebar.classList.remove('active');
        });
    }
    
    // Revenir à la liste des conversations sur mobile
    if (backToConversations && conversationsSidebar) {
        backToConversations.addEventListener('click', function() {
            if (isMobile()) {
                conversationsSidebar.classList.add('active');
            }
        });
    }
    
    // Ajuster l'interface lors du chargement et du redimensionnement
    adjustLayout();
    window.addEventListener('resize', adjustLayout);
    
    // Gérer le select des contacts
    const contactSelect = document.getElementById('contact-select');
    if (contactSelect) {
        contactSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                // Trouver et cliquer sur l'élément correspondant de la liste
                const conversationItem = document.querySelector(`.conversation-item[data-contact="${selectedOption.value}"]`);
                if (conversationItem) {
                    conversationItem.click();
                }
            }
        });
    }
});
</script>

</body>
</html>