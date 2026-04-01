<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="profil.css">
    <title>Profil - UniCovoiturage</title>
</head>
<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$profilePicturePath = '';
$uploadError = '';

require_once "connect.php";

$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM infos WHERE user_info_id = ?";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo_profil']) && $_FILES['photo_profil']['error'] == UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/profile_pictures/';
    
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $file = $_FILES['photo_profil'];
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = 'photo_' . $user['num_carte'] . '.' . $fileExtension;
    $targetPath = $uploadDir . $fileName;
    
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    if (in_array($fileExtension, $allowedExtensions)) {

        if ($file['size'] > 5 * 1024 * 1024) {
            $uploadError = "Image trop volumineuse. Max 5MB.";
        } else {
            list($width, $height) = getimagesize($file['tmp_name']);
            $maxWidth = 800;
            $maxHeight = 800;
            
            if ($width > $maxWidth || $height > $maxHeight) {
                $ratio = min($maxWidth / $width, $maxHeight / $height);
                $newWidth = round($width * $ratio);
                $newHeight = round($height * $ratio);
                
                $srcImage = null;
                $dstImage = imagecreatetruecolor($newWidth, $newHeight);
                
                switch ($fileExtension) {
                    case 'jpg':
                    case 'jpeg':
                        $srcImage = imagecreatefromjpeg($file['tmp_name']);
                        break;
                    case 'png':
                        $srcImage = imagecreatefrompng($file['tmp_name']);
                        // Preserve transparency
                        imagealphablending($dstImage, false);
                        imagesavealpha($dstImage, true);
                        break;
                    case 'gif':
                        $srcImage = imagecreatefromgif($file['tmp_name']);
                        break;
                }
                
                imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                
                if (!empty($user['photo_profil']) && file_exists($user['photo_profil'])) {
                    unlink($user['photo_profil']);
                }
                
                switch ($fileExtension) {
                    case 'jpg':
                    case 'jpeg':
                        imagejpeg($dstImage, $targetPath, 85);
                        break;
                    case 'png':
                        imagepng($dstImage, $targetPath, 8);
                        break;
                    case 'gif':
                        imagegif($dstImage, $targetPath);
                        break;
                }
                
                imagedestroy($srcImage);
                imagedestroy($dstImage);
            } else {
                if (!empty($user['photo_profil']) && file_exists($user['photo_profil'])) {
                    unlink($user['photo_profil']);
                }
                
                move_uploaded_file($file['tmp_name'], $targetPath);
            }
            
            $updateSql = "UPDATE infos SET photo_profil = ? WHERE user_info_id = ?";
            $updateStmt = mysqli_prepare($conn, $updateSql);
            mysqli_stmt_bind_param($updateStmt, "si", $targetPath, $user_id);
            mysqli_stmt_execute($updateStmt);
            mysqli_stmt_close($updateStmt);
            
            $_SESSION['photo_profil'] = $targetPath;
            header("Location: profil.php");
            exit();
        }
    } else {
        $uploadError = "Type de fichier invalide. Seuls JPG, JPEG, PNG, GIF sont autorisés.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_photo']) && $_POST['delete_photo'] === 'true') {
    if (!empty($user['photo_profil']) && file_exists($user['photo_profil'])) {
        unlink($user['photo_profil']);
    }
    
    $updateSql = "UPDATE infos SET photo_profil = NULL WHERE user_info_id = ?";
    $updateStmt = mysqli_prepare($conn, $updateSql);
    mysqli_stmt_bind_param($updateStmt, "i", $user_id);
    mysqli_stmt_execute($updateStmt);
    mysqli_stmt_close($updateStmt);
    
    $_SESSION['photo_profil'] = null;
    header("Location: profil.php");
    exit();
}

$profilePicturePath = $user['photo_profil'] ?? '';
?>
<body>
<div class="sidebar">
        <div class="logo">
            <span class="icon-car">🚗</span>
            <h1>UniCovoiturage</h1>
        </div>
    <ul>
            <li><a href="principal.php"><i class="fas fa-home"></i>Home</a></li>
            <li><a href="profil.php" class="active"><i class="fas fa-user-circle"></i>Profil</a></li>
            <li><a href="messagerie.php"><i class="fa-brands fa-facebook-messenger"></i>Messagerie</a></li>
            <li><a href="Demandes-reçues.php"><i class="fa-solid fa-bell"></i>Demandes-reçues</a></li>
            <li><a href="historique.php"><i class="fas fa-calendar"></i>Historique</a></li>
            <li><a href="propos.php"><i class="far fa-question-circle"></i>À propos</a></li>
            <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i>Déconnexion</a></li>

    </ul>
</div>
    <div class="container">
        <section>
        <form id="profile-form" action="profil.php" method="post" enctype="multipart/form-data">
            
            <div class="profile-container">
                <div class="profile-picture-container">
                    <div class="profile-picture">
                        <?php if (!empty($profilePicturePath) && file_exists($profilePicturePath)): ?>
                            <img src="<?php echo htmlspecialchars($profilePicturePath); ?>" alt="Photo de profil" class="profile-image">
                        <?php else: ?>
                            <i class="fa-solid fa-user default-profile-icon" style="font-size: 40px; color: #64748b;"></i>
                        <?php endif; ?>
                        <input type="file" id="profile-picture-input" name="photo_profil" accept="image/jpeg,image/png,image/gif,image/jpg">
                    </div>
                    <?php if (!empty($uploadError)): ?>
                        <div class="error-message"><?php echo htmlspecialchars($uploadError); ?></div>
                    <?php endif; ?>

                    <button type="button" id="delete-photo-btn" class="delete-photo-btn">Supprimer la photo</button>
                </div>

                <h2>Informations Générales</h2>
                <div class="detail-row">
                    <span class="label">Nom : </span>
                    <span id="user-last-name" class="value"><?php echo htmlspecialchars($user['nom'])?></span>
                </div>
                <div class="detail-row">
                    <span class="label">Prénom : </span>
                    <span id="user-first-name" class="value"><?php echo htmlspecialchars($user['prenom'])?> </span>
                </div>
                <div class="detail-row">
                    <span class="label">Numéro de Carte Étudiant : </span>
                    <span id="student-card-number" class="value"><?php echo htmlspecialchars($user['num_carte'])?></span>
                </div>
                <div class="detail-row">
                    <span class="label">Numéro de Téléphone : </span>
                    <span id="phone-number" class="value"><?php echo htmlspecialchars($user['telephone'])?></span>
                </div>
                <div class="detail-row">
                    <span class="label">Sexe : </span>
                    <span id="user-gender" class="value"><?php echo htmlspecialchars($user['sexe'])?></span>
                </div>
            </div>
            
            <input type="hidden" id="delete-photo-input" name="delete_photo" value="false">
        </form>
        </section>
    </div>
    <!-- Menu mobile en bas pour les petits écrans -->
    <nav class="mobile-nav">
        <ul>
            <li><a href="principal.php"><i class="fas fa-home"></i></a></li>
            <li><a href="profil.php" class="active"><i class="fas fa-user-circle"></i></a></li>
            <li><a href="messagerie.php"><i class="fa-brands fa-facebook-messenger"></i></a></li>
            <li><a href="Demandes-reçues.php"><i class="fa-solid fa-bell"></i></a></li>
            <li><a href="historique.php"><i class="fas fa-calendar"></i></a></li>
            <li><a href="propos.php"><i class="far fa-question-circle"></i></a></li>
            <li><a href="logout.php" class="decn"><i class="fa-solid fa-right-from-bracket"></i></a></li>

        </ul>
    </nav>

    <script>
  document.addEventListener('DOMContentLoaded', function () {
    const profilePicture = document.querySelector('.profile-picture');
    const profilePictureInput = document.getElementById('profile-picture-input');
    const profileForm = document.getElementById('profile-form');
    const deletePhotoBtn = document.getElementById('delete-photo-btn');
    const deletePhotoInput = document.getElementById('delete-photo-input');

    if (!profilePicture || !profilePictureInput || !deletePhotoBtn || !profileForm) return;

    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.textContent = message;
        document.body.appendChild(notification);

        setTimeout(() => {
            notification.style.transform = 'translateY(0)';
            notification.style.opacity = '1';
        }, 10);

        setTimeout(() => {
            notification.style.transform = 'translateY(-20px)';
            notification.style.opacity = '0';
            setTimeout(() => {
                document.body.removeChild(notification);
            }, 300);
        }, 3000);
    }

    function validateFile(file) {
        const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
        if (!validTypes.includes(file.type)) {
            showNotification('Format d\'image non supporté. JPG, PNG ou GIF.', 'error');
            return false;
        }
        
        if (file.size > 5 * 1024 * 1024) {
            showNotification('Image trop volumineuse. Max 5MB.', 'error');
            return false;
        }
        
        return true;
    }

    profilePicture.addEventListener('click', function (e) {
        e.stopPropagation();
        
        if (e.target === profilePictureInput) return;
        
        if (e.target === profilePicture || 
            e.target.classList.contains('profile-image') || 
            e.target.classList.contains('default-profile-icon') ||
            profilePicture.contains(e.target)) {
            
            profilePictureInput.click();
        }
    });

    profilePictureInput.addEventListener('change', function () {
        const file = this.files?.[0];
        if (!file) return;

        if (!validateFile(file)) {
            profilePictureInput.value = '';
            return;
        }

        const loadingIndicator = document.createElement('div');
        loadingIndicator.className = 'loading-indicator';
        loadingIndicator.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
        profilePicture.appendChild(loadingIndicator);
        
        profileForm.submit();
    });

    deletePhotoBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        
        if (confirm('Supprimer la photo de profil ?')) {
            deletePhotoInput.value = 'true';
            profileForm.submit();
        }
    });

    const initialImg = profilePicture.querySelector('img');
    if (initialImg && initialImg.src && !initialImg.src.endsWith('/null')) {
        deletePhotoBtn.style.display = 'block';
    } else {
        deletePhotoBtn.style.display = 'none';
    }

    // Add dynamic styles
    const style = document.createElement('style');
    style.textContent = `
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 20px;
            background-color: #2ecc71;
            color: white;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 9999;
            transform: translateY(-20px);
            opacity: 0;
            transition: transform 0.3s ease, opacity 0.3s ease;
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
        }

        .notification.error {
            background-color: #e74c3c;
        }
        
        .loading-indicator {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(255, 255, 255, 0.7);
            border-radius: 50%;
            z-index: 2;
        }
        
        .loading-indicator i {
            font-size: 24px;
            color: #3b82f6;
        }
        
        .error-message {
            color: #e74c3c;
            font-size: 14px;
            margin-top: 10px;
            text-align: center;
        }
        
        .profile-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            cursor: pointer; /* Indique que l'image est cliquable */
        }
        
        .profile-picture {
            cursor: pointer; /* Indique que tout le conteneur est cliquable */
            position: relative;
        }
        
        .default-profile-icon {
            cursor: pointer; /* Indique que l'icône est cliquable */
        }
        
        .profile-picture label {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: #3b82f6;
            color: white;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            z-index: 3;
        }
        
        .profile-picture label:hover {
            background: #2563eb;
            transform: scale(1.1);
        }
    `;
    document.head.appendChild(style);
});
    </script>
</body>
</html>