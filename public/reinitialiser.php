<?php
require __DIR__ . '/../src/init.php';

$jeton = $_GET['jeton'] ?? '';
$dao = new JoueurDAO(BaseDeDonnees::connexion($config));
$erreurs = [];
$fini = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mdp = $_POST['mot_de_passe'] ?? '';
    if (!Session::verifierCsrf()) {
        $erreurs[] = 'Formulaire expire, recommencez.';
    } elseif (strlen($mdp) < 8 || strlen($mdp) > 72) {
        $erreurs[] = 'Le mot de passe doit faire entre 8 et 72 caracteres.';
    } elseif ($mdp !== ($_POST['confirmation'] ?? '')) {
        $erreurs[] = 'Les deux mots de passe sont differents.';
    } elseif ($dao->reinitialiser($jeton, $mdp)) {
        $fini = true;
    } else {
        $erreurs[] = 'Ce lien a expire ou a deja servi.';
    }
}

Page::haut('Nouveau mot de passe');
Page::erreurs($erreurs);
?>
<?php if ($fini): ?>
    <p class="info">Mot de passe change. <a href="connexion.php">Se connecter</a></p>
<?php elseif (!$dao->jetonValide($jeton)): ?>
    <p class="erreur">Ce lien a expire ou a deja servi. <a href="mot_de_passe_oublie.php">Recommencer</a></p>
<?php else: ?>
    <form method="post">
        <?= Page::champCsrf() ?>
        <label>Nouveau mot de passe <input type="password" name="mot_de_passe" minlength="8" maxlength="72" required></label>
        <label>Confirmation <input type="password" name="confirmation" minlength="8" maxlength="72" required></label>
        <button>Changer le mot de passe</button>
    </form>
<?php endif; ?>
<?php
Page::bas();
