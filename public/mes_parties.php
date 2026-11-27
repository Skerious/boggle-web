<?php
require __DIR__ . '/../src/init.php';

$joueur = Session::joueur();
if ($joueur === null) {
    header('Location: connexion.php');
    exit;
}

$dao = new JoueurDAO(BaseDeDonnees::connexion($config));
$parties = $dao->parties($joueur->getId(), 20);

Page::haut('Mes parties');
?>
<p>Bonjour <strong><?= Page::e($joueur->getPseudo()) ?></strong> !</p>
<p><a class="bouton" href="nouvelle_partie.php">Nouvelle partie</a></p>
<?php if (empty($parties)): ?>
    <p>Vous n'avez pas encore joue de partie.</p>
<?php else: ?>
    <table>
        <tr><th>Date</th><th>Grille</th><th>Score</th><th>Mots</th></tr>
        <?php foreach ($parties as $partie): ?>
            <tr>
                <td><?= Page::e($partie['date']) ?></td>
                <td class="grille"><?= Page::e($partie['grille']) ?></td>
                <td><?= $partie['score'] ?></td>
                <td><?= Page::e($partie['mots']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php
Page::bas();
