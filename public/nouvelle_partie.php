<?php
require __DIR__ . '/../src/init.php';

// page provisoire : le vrai jeu (moteur C) arrive avec le travail de groupe
if (Session::joueur() === null) {
    header('Location: connexion.php');
    exit;
}

Page::haut('Nouvelle partie');
?>
<p>Grille en preparation : la partie commence bientot.</p>
<p><a href="mes_parties.php">Retour a mes parties</a></p>
<?php
Page::bas();
