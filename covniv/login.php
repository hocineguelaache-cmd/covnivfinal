<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="login.css">
    <title>UniCovoiturage - Connexion</title>
</head>

<?php
session_start();
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
        

// Initialize session variables if not set
if(!isset($_SESSION['form_errors'])) {
    $_SESSION['form_errors'] = [];
}
if(!isset($_SESSION['form_data'])) {
    $_SESSION['form_data'] = [];
}

$errors = [];
$fieldErrors = [
    "num_carte" => "",
    "password" => ""
];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["submit"])) {
    require_once "connect.php";

    // Sanitize inputs
    $num_carte = filter_input(INPUT_POST, 'num_carte', FILTER_SANITIZE_NUMBER_INT);
    $password = $_POST["password"] ?? '';
    $rememberMe = isset($_POST["rememberMe"]);

    // Validation
    if (empty($num_carte)) {
        $fieldErrors["num_carte"] = "Le numéro de carte est requis.";
    }
    if (empty($password)) {
        $fieldErrors["password"] = "Le mot de passe est requis.";
    }

    // Only proceed if no validation errors
    if (empty($fieldErrors["num_carte"]) && empty($fieldErrors["password"])) {
        $sql = "SELECT * FROM users WHERE num_carte = ?";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $num_carte);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            
            if ($user) {
                if (password_verify($password, $user["password"])) {
                    $_SESSION['user_id'] = $user["user_id"];
                    
                    // Get user info
                    $stmt_info = mysqli_prepare($conn, "SELECT prenom FROM infos WHERE user_info_id = ?");
                    mysqli_stmt_bind_param($stmt_info, "i", $user["user_id"]);
                    mysqli_stmt_execute($stmt_info);
                    $result_info = mysqli_stmt_get_result($stmt_info);
                    $user_info = mysqli_fetch_assoc($result_info);
                    
                    if ($user_info) {
                        $_SESSION['prenom'] = $user_info["prenom"];
                        
                        // Set cookies if "Remember Me" is checked
                        if ($rememberMe) {
                            $cookie_expiry = time() + (30 * 24 * 60 * 60); // 30 days
                            setcookie("user_id", $user["user_id"], $cookie_expiry, "/", "", true, true);
                            setcookie("prenom", $user_info["prenom"], $cookie_expiry, "/", "", true, true);
                        }
                        
                        header("Location: principal.php");
                        exit();
                    } else {
                        $errors[] = "Profil utilisateur incomplet.";
                    }
                } else {
                    $errors[] = "Mot de passe incorrect.";
                }
            } else {
                $errors[] = "Aucun compte trouvé avec ce numéro de carte.";
            }
        } else {
            $errors[] = "Erreur de base de données. Veuillez réessayer.";
        }
    }

    // Store errors in session
    $_SESSION['form_errors'] = array_merge($errors, array_filter($fieldErrors));
    $_SESSION['form_data'] = [
        'num_carte' => $num_carte,
        'rememberMe' => $rememberMe
    ];
    
    header("Location: login.php");
    exit();
}

// Get errors and form data from session
$errors = $_SESSION['form_errors'] ?? [];
$formData = $_SESSION['form_data'] ?? [];

// Clear session errors
unset($_SESSION['form_errors']);
unset($_SESSION['form_data']);
?>

<body>
    <div class="particles">
        <div class="container">
            <form method="POST" action="login.php">
                <div class="ins">
                    <h1 class="title1">Connexion</h1>
                    
                   
                    
                    <div class="inp1">
                        <!-- Student Card Number -->
                        <div class="lock">
                            <label for="num_carte"><i class="fa fa-id-card"></i></label>
                            <input type="text" id="num_carte" name="num_carte" 
                                   placeholder="Numéro de carte étudiant" 
                                   value="<?= htmlspecialchars($formData['num_carte'] ?? '') ?>" 
                                   required>
                        </div>
                        
                        <!-- Password -->
                        <div class="lock">
                            <label for="password"><i class="fa-solid fa-lock"></i></label>
                            <input type="password" id="password" name="password" 
                                   placeholder="Mot de passe" required>
                            <i class="fa-solid fa-eye-slash" id="togglePassword" 
                               onclick="togglePasswordVisibility('password', this)"></i>
                        </div>
                    </div>
                    <br>
                    <!-- Remember Me & Forgot Password -->
                    <!--<div class="rem">
                        <div class="remember">
                            <input type="checkbox" id="rememberMe" name="rememberMe"
                                <?= isset($formData['rememberMe']) && $formData['rememberMe'] ? 'checked' : '' ?>>
                            <label for="rememberMe">Rester connecté</label>
                        </div>
                        <a href="#" class="pas">Mot de passe oublié ?</a>
                    </div>
                    -->
                    <!-- Submit Button -->
                    <button type="submit" name="submit" class="butt1">Se connecter</button>
                    
                    <!-- Registration Link -->
                    <div class="reg1">
                        <p>Pas encore de compte ?</p>
                        <a href="signUp.php">S'inscrire</a>
                    </div>
                </div>
            </form>
            <!-- Error Messages Container -->
            <?php if (!empty($errors)): ?>
                        <div id="error-messages" class="error-messages">
                            <?php foreach ($errors as $error): ?>
                                <div><?= htmlspecialchars($error) ?></div>
                            <?php endforeach; ?>
                        </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Password Visibility Toggle Script -->
    <script>
        function togglePasswordVisibility(fieldId, icon) {
            const field = document.getElementById(fieldId);
            if (field.type === "password") {
                field.type = "text";
                icon.classList.replace("fa-eye-slash", "fa-eye");
            } else {
                field.type = "password";
                icon.classList.replace("fa-eye", "fa-eye-slash");
            }
        }
    </script>
</body>
</html>