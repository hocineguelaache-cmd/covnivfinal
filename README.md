# UniCovoiturage

[![Démo en ligne](https://img.shields.io/badge/Demo-Live_Site-brightgreen?style=for-the-badge)](https://covnivfinal.site.je/covniv)

Projet Universitaire — 2ème année ING (Module pluridisciplinaire)

Université Abderrahmane Mira de Béjaïa | Faculté des Sciences Exactes | Département Informatique

Application web de covoiturage pour les étudiants de l'Université Abderrahmane Mira de Béjaïa (campus d'El Kseur, Aboudaou et Targa Ouzemour).

Elle met en relation conducteurs et passagers pour partager leurs trajets entre campus, ou entre un campus et un autre lieu.

Projet pluridisciplinaire encadré par Dr Zamouche Djamila. Le rapport complet est disponible ici : [docs/rapport_projet_pluri.pdf](docs/rapport_projet_pluri.pdf).

## Fonctionnalités
- Inscription et connexion
- Publication et recherche de trajets
- Réservation de places et gestion des demandes par le conducteur
- Messagerie entre étudiants
- Historique des trajets et profil utilisateur

## Technologies
PHP, MySQL, HTML, CSS, JavaScript (environnement XAMPP)

## Installation
1. Copier le dossier `covniv/` dans `htdocs/` de XAMPP.
2. Démarrer Apache et MySQL.
3. Créer une base de données `covnivii` dans phpMyAdmin.
4. Importer `covniv/bdd_(0).sql`.
5. Ouvrir `http://localhost/covniv/acceuil.php`.

## Configuration
La connexion à la base utilise ces variables d'environnement (valeurs XAMPP par défaut sinon) :

| Variable | Défaut |
|---|---|
| `DB_HOST` | `localhost` |
| `DB_USER` | `root` |
| `DB_PASS` | (vide) |
| `DB_NAME` | `covnivii` |

## Équipe
Guelaache Hocine ,Hama Yanis, Ghoul Sami, Mansour Abderezak, Mamouni Badreddine, Ouhenia Mohand Cherif

Encadrante : Dr Zamouche Djamila
