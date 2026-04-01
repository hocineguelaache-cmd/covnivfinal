<?php   
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$errors = [];

if (isset($_POST["submit"])) {
    require_once "connect.php";

    // Sanitize and validate inputs
    $nom = filter_input(INPUT_POST, 'nom', FILTER_SANITIZE_STRING);
    $prenom = filter_input(INPUT_POST, 'prenom', FILTER_SANITIZE_STRING);
    $num_carte = filter_input(INPUT_POST, 'num_carte', FILTER_SANITIZE_NUMBER_INT);
    $telephone = filter_input(INPUT_POST, 'telephone', FILTER_SANITIZE_NUMBER_INT);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $sexe = isset($_POST["sexe"]) ? $_POST["sexe"] : '';
    $password = $_POST["password"] ?? '';
    $passwordRepeat = $_POST["repeat_password"] ?? '';

    // Validation
    if (empty($nom) || empty($prenom) || empty($telephone) || empty($num_carte) || empty($email) || empty($sexe) || empty($password) || empty($passwordRepeat)) {
        $errors[] = "Tous les champs sont requis.";
    }
   
    if (!ctype_digit($num_carte)) {
        $errors[] = "Le numéro de carte doit contenir uniquement des chiffres.";
    }
    
    // Vérification que le numéro de carte étudiant contient exactement 8 chiffres
    if (strlen($num_carte) != 8) {
        $errors[] = "Le numéro de carte étudiant doit contenir exactement 8 chiffres.";
    }

    if (!ctype_digit($telephone)) {
        $errors[] = "Le numéro de téléphone doit contenir uniquement des chiffres.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide.";
    }

    if ($password !== $passwordRepeat) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }

    if (strlen($password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }

    // Check if student card number already exists
    if (empty($errors)) {
        $sql = "SELECT num_carte FROM users WHERE num_carte = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $num_carte);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = "Un compte avec ce numéro de carte existe déjà.";
        }
        mysqli_stmt_close($stmt);
    }

    // If no errors, proceed with registration
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        mysqli_begin_transaction($conn);
        
        try {
            // Insert into users table
            $sql1 = "INSERT INTO users (num_carte, password) VALUES (?, ?)";
            $stmt1 = mysqli_prepare($conn, $sql1);
            mysqli_stmt_bind_param($stmt1, "is", $num_carte, $hashedPassword);
            mysqli_stmt_execute($stmt1);
            
            $user_id = mysqli_insert_id($conn);
            
            // Insert into infos table
            $sql2 = "INSERT INTO infos (user_info_id, num_carte, prenom, nom, email, telephone, sexe, password, date_inscription, est_actif) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1)";
            $stmt2 = mysqli_prepare($conn, $sql2);     
            mysqli_stmt_bind_param($stmt2, "isssssss", $user_id, $num_carte, $prenom, $nom, $email, $telephone, $sexe, $hashedPassword);
            mysqli_stmt_execute($stmt2);
            
            mysqli_commit($conn);
            
            $_SESSION['user_id'] = $user_id;
            $_SESSION['num_carte'] = $num_carte;
            $_SESSION['prenom'] = $prenom;
            
            header("Location: principal.php");
            exit();
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Une erreur est survenue lors de l'inscription: " . $e->getMessage();
        }
    }
    
    // Store errors in session if any
    if (!empty($errors)) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_data'] = $_POST; // To repopulate form
        header("Location: signUp.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="login.css">
    <title>UniCovoiturage - Inscription</title>
</head>

<body>
    <div class="particles">
        <div class="container">
            <form action="signUp.php" method="POST" id="signupForm">
                <div class="ins">
                    <h1 class="title1">Inscription</h1>
                    <div class="inp1">
                        <div class="lock">
                            <label for="nom"><i class="fa-solid fa-user"></i></label>
                            <input type="text" id="nom" name="nom" placeholder="Nom" value="<?= isset($_SESSION['form_data']['nom']) ? htmlspecialchars($_SESSION['form_data']['nom']) : '' ?>" required>
                        </div>
                        <div class="lock">
                            <label for="prenom"><i class="fa-solid fa-user"></i></label>
                            <input type="text" id="prenom" name="prenom" placeholder="Prénom" value="<?= isset($_SESSION['form_data']['prenom']) ? htmlspecialchars($_SESSION['form_data']['prenom']) : '' ?>" required>
                        </div>
                        <div class="lock">
                            <label for="num_carte"><i class="fa fa-id-card"></i></label>
                            <input type="text" id="num_carte" name="num_carte" placeholder="Numéro de carte Etudiant" value="<?= isset($_SESSION['form_data']['num_carte']) ? htmlspecialchars($_SESSION['form_data']['num_carte']) : '' ?>" required>
                        </div>
                        <div id="card-number-error" class="input-error"></div>
                        <div class="lock">
                            <label for="telephone"><i class="fa-solid fa-phone"></i></label>
                            <input type="tel" id="telephone" name="telephone" placeholder="Numéro de téléphone" value="<?= isset($_SESSION['form_data']['telephone']) ? htmlspecialchars($_SESSION['form_data']['telephone']) : '' ?>" required>
                        </div>
                        <div class="lock">
                            <label for="email"><i class="fas fa-envelope"></i></label>
                            <input type="email" id="email" name="email" placeholder="Email" value="<?= isset($_SESSION['form_data']['email']) ? htmlspecialchars($_SESSION['form_data']['email']) : '' ?>" required>
                        </div>
                        <div id="email-error" class="input-error"></div>
                        <div class="lock">
                            <label for="password"><i class="fa-solid fa-lock"></i></label>
                            <input type="password" id="password" name="password" placeholder="Mot de passe" required>
                            <i class="fa-solid fa-eye-slash" id="togglePassword" onclick="togglePasswordVisibility('password', this)"></i>
                        </div>
                        <div id="password-length-error" class="password-error"></div>
                        <div class="lock">
                            <label for="repeat_password"><i class="fa-solid fa-lock"></i></label>
                            <input type="password" id="repeat_password" name="repeat_password" placeholder="Répéter le mot de passe" required>
                            <i class="fa-solid fa-eye-slash" id="toggleRepeatPassword" onclick="togglePasswordVisibility('repeat_password', this)"></i>
                        </div>
                        <div id="password-match-error" class="password-error"></div>
                    </div>
                    <div class="cont">
                        <label for="sexe">Sexe :</label>
                        <select id="sexe" name="sexe" required>
                            <option value="" disabled selected>-- Sélectionnez votre sexe --</option>
                            <option value="homme" <?= (isset($_SESSION['form_data']['sexe']) && $_SESSION['form_data']['sexe'] === 'homme') ? 'selected' : '' ?>>Homme</option>
                            <option value="femme" <?= (isset($_SESSION['form_data']['sexe']) && $_SESSION['form_data']['sexe'] === 'femme') ? 'selected' : '' ?>>Femme</option>
                        </select>
                    </div>
                    <button type="submit" name="submit" class="butt1">S'inscrire</button>
                    <div class="reg1">
                        <p>Déjà un compte ?</p>
                        <a href="login.php">Se connecter</a>
                    </div>
                </div>
            </form>
            
            <?php if (!empty($_SESSION['form_errors'])): ?>
                <div id="error-messages" class="error-messages">
                    <?php foreach ($_SESSION['form_errors'] as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                </div>
                <?php 
                unset($_SESSION['form_errors']);
                unset($_SESSION['form_data']);
                ?>
            <?php endif; ?>
        </div>
    </div>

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

        // Validation en temps réel pour le numéro de carte étudiant
        document.getElementById('num_carte').addEventListener('input', function() {
            const cardNumber = this.value;
            const errorDiv = document.getElementById('card-number-error');
            
            if (cardNumber) {
                if (!/^\d+$/.test(cardNumber)) {
                    errorDiv.textContent = "Le numéro de carte doit contenir uniquement des chiffres.";
                } else if (cardNumber.length !== 8) {
                    errorDiv.textContent = "Le numéro de carte étudiant doit contenir exactement 8 chiffres.";
                } else {
                    errorDiv.textContent = "";
                }
            } else {
                errorDiv.textContent = "";
            }
        });

        document.getElementById('email').addEventListener('input', function() {
            const email = this.value;
            const errorDiv = document.getElementById('email-error');
            
            if (email && !email.toLowerCase().endsWith('.univ-bejaia.dz')) {
                errorDiv.textContent = "L'email doit se terminer par .univ-bejaia.dz";
            } else {
                errorDiv.textContent = "";
            }
        });

        document.getElementById('password').addEventListener('input', validatePassword);
        document.getElementById('repeat_password').addEventListener('input', validatePasswordMatch);

        function validatePassword() {
            const password = document.getElementById('password').value;
            const errorDiv = document.getElementById('password-length-error');
            
            if (password && password.length < 8) {
                errorDiv.textContent = "Le mot de passe doit contenir au moins 8 caractères.";
            } else {
                errorDiv.textContent = "";
            }
            
            validatePasswordMatch();
        }

        function validatePasswordMatch() {
            const password = document.getElementById('password').value;
            const repeatPassword = document.getElementById('repeat_password').value;
            const errorDiv = document.getElementById('password-match-error');
            
            if (repeatPassword && password !== repeatPassword) {
                errorDiv.textContent = "Les mots de passe ne correspondent pas.";
            } else {
                errorDiv.textContent = "";
            }
        }

        document.getElementById('signupForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const repeatPassword = document.getElementById('repeat_password').value;
            const cardNumber = document.getElementById('num_carte').value;
            let hasError = false;
            
            // Validation du numéro de carte étudiant
            if (!/^\d+$/.test(cardNumber)) {
                document.getElementById('card-number-error').textContent = "Le numéro de carte doit contenir uniquement des chiffres.";
                hasError = true;
            } else if (cardNumber.length !== 8) {
                document.getElementById('card-number-error').textContent = "Le numéro de carte étudiant doit contenir exactement 8 chiffres.";
                hasError = true;
            }
            
            if (!email.toLowerCase().endsWith('.univ-bejaia.dz')) {
                document.getElementById('email-error').textContent = "L'email doit se terminer par .univ-bejaia.dz";
                hasError = true;
            }
            
            if (password.length < 8) {
                document.getElementById('password-length-error').textContent = "Le mot de passe doit contenir au moins 8 caractères.";
                hasError = true;
            }
            
            if (password !== repeatPassword) {
                document.getElementById('password-match-error').textContent = "Les mots de passe ne correspondent pas.";
                hasError = true;
            }
            
            if (hasError) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>