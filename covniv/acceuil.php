<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="acceuil.css">
    <title>UniCovoiturage</title>
  
</head>
<?php
session_start();
?>

<body>
    <div class="container">
        <!-- En-tête -->
        <header>
            <div class="logo">
                <span class="icon-car">🚗</span>
                <h1>UniCovoiturage</h1>
            </div>
            <nav>
                <ul>
                    <li><a href="login.php" class="btn-outline" id="btnConnexion">Connexion</a></li>
                    <li><a href="signUp.php" class="btn-primary" id="btnSeConnecter">S'inscrire</a></li>
                </ul>
            </nav>
        </header>

        <!-- Section principale -->
        <section class="hero">
            <div class="hero-text">
                <h2>Covoiturage pour étudiants</h2>
                <p>Partagez vos trajets et économisez de l'argent tout en réduisant votre empreinte écologique.</p>

            </div>
        </section>

        <!-- Formulaire de recherche (visible uniquement après connexion) -->
        <section class="search-box" id="recherche" style="display: none;">
            <h3>Trouvez votre trajet</h3>
            <form class="search-form">
                <div class="form-group">
                    <label>Départ</label>
                    <input type="text" placeholder="Ville de départ">
                </div>
                <div class="form-group">
                    <label>Destination</label>
                    <input type="text" placeholder="Ville d'arrivée">
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date">
                </div>
                <button type="submit" class="btn-primary">Rechercher</button>
            </form>
        </section>

        <!-- Fonctionnalités principales -->
        <section class="features" id="fonctionnalites">
            <h2>Fonctionnalités principales</h2>
            <div class="features-grid">
                <div class="feature">
                    <div class="feature-icon">📍</div>
                    <h3>Recherche de trajets</h3>
                    <p>Trouvez facilement des trajets qui correspondent à vos besoins et à votre emploi du temps
                        universitaire.</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">👥</div>
                    <h3>Mise en relation</h3>
                    <p>Connectez-vous avec d'autres étudiants de votre université pour partager vos trajets quotidiens.
                    </p>
                </div>
                <div class="feature">
                    <div class="feature-icon">🚗</div>
                    <h3>Économies</h3>
                    <p>Réduisez vos frais de transport en partageant les coûts avec d'autres étudiants du même campus.
                    </p>
                </div>
                <div class="feature">
                    <div class="feature-icon">🌿</div>
                    <h3>Écologique</h3>
                    <p>Contribuez à la réduction des émissions de CO<sub>2</sub> en partageant vos trajets avec d'autres
                        étudiants.</p>
                </div>
            </div>
        </section>

        <!-- Comment ça marche -->
        <section class="how-it-works">
            <h2>Comment ça marche ?</h2>
            <div class="steps-container">
                <div class="step">
                    <div class="step-number">1</div>
                    <h3>Inscrivez-vous</h3>
                    <p>Créez votre compte avec votre email universitaire pour rejoindre la communauté.</p>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <h3>Proposez ou cherchez</h3>
                    <p>Publiez vos trajets ou recherchez des covoiturages disponibles.</p>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <h3>Voyagez ensemble</h3>
                    <p>Rencontrez vos covoitureurs et partagez vos trajets en toute simplicité.</p>
                </div>
            </div>
        </section>
        <!-- Pied de page -->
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


</body>

</html>