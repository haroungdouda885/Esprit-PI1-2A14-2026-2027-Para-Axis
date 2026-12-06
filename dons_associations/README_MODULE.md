# Module 3 – Dons et associations – projet autonome

Ce projet contient la base commune de Paraxis (User, connexion, inscription, profil, gestion des utilisateurs, tableau de bord, mise en page) et **uniquement ce module**. Les fichiers sont ceux de votre intégration, copiés tels quels.

## Installation (XAMPP)
1. Copier le dossier `paraxis_module3_dons_associations` dans `C:\xampp\htdocs\`.
2. Importer `database/paraxis.sql` dans phpMyAdmin (base complète, inchangée).
3. Ouvrir **toujours via index.php** :
   - Front office : http://localhost/paraxis_module3_dons_associations/index.php?action=donations
   - Back office (compte admin) : http://localhost/paraxis_module3_dons_associations/index.php?action=associations

Ne pas ouvrir directement un fichier de `views/` (ex. `views/BackOffice/admin.php`) : les vues ont besoin du contrôleur et des fonctions chargées par `index.php`, sinon PHP affiche « Failed to open stream » et « Call to undefined function e() ».

## Métiers avancés du module
- Barre de progression d'objectif (ex. 350 / 1000 DT) : DonationsController::index(), AssociationsController::index()

## Ce qui diffère de l'intégration complète
- Le menu du front office et la barre latérale du back office sont **identiques** à l'intégration complète : tous les modules restent visibles.
- Quand on clique sur un module qui n'est pas dans ce projet, la page s'ouvre avec le menu mais **sans contenu** (le back office reste réservé aux admins).
- Fichiers touchés : seulement `index.php` (les routes des autres modules affichent la page vide) et un nouveau fichier `views/FrontOffice/placeholder.php` (page vide du front, sur le modèle de `views/BackOffice/placeholder.php` qui existait déjà). Aucune logique métier n'a été modifiée.

Quelques modèles ou services d'autres modules sont présents car des pages communes en ont besoin pour se charger (accueil, tableau de bord).

Le lien envoyé dans les emails utilise `app.url` dans `config/config.php` (ou `config.local.php`) : mettez-y `http://localhost/paraxis_module3_dons_associations` si vous testez les emails.
