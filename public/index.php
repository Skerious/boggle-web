<?php
require __DIR__ . '/../src/init.php';

// deja connecte : on va directement a la page des parties
if (Session::joueur() !== null) {
    header('Location: mes_parties.php');
    exit;
}

// la grille de l'accueil, juste pour le decor
$des = ['B', 'O', 'G', 'G', 'L', 'E', 'M', 'A', 'T', 'R', 'O', 'U', 'V', 'E', 'Z', 'S'];

Page::haut('Jouez au Boggle en ligne');
?>
<div class="grille-accueil">
    <?php foreach ($des as $lettre): ?>
        <span class="de"><?= $lettre ?></span>
    <?php endforeach; ?>
</div>
<p>Trouvez un maximum de mots en reliant des lettres voisines de la grille, avant la fin du sablier.</p>
<p>
    <a class="bouton" href="connexion.php">Se connecter</a>
    <a class="bouton secondaire" href="inscription.php">Creer un compte</a>
</p>
<p><a href="mot_de_passe_oublie.php">Mot de passe oublie ?</a></p>
<?php
Page::bas();
