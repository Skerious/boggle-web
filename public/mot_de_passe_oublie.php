<?php
require __DIR__ . '/../src/init.php';

$erreurs = [];
$envoye = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!Session::verifierCsrf()) {
        $erreurs[] = 'Formulaire expire, recommencez.';
    } else {
        $dao = new JoueurDAO(BaseDeDonnees::connexion($config));
        $jeton = $dao->creerReinitialisation($email);
        if ($jeton !== null) {
            $lien = $config['url_site'] . '/reinitialiser.php?jeton=' . $jeton;
            $courrier = new Courrier($config['envoi_mail']);
            $courrier->envoyer($email, 'Boggle : nouveau mot de passe',
                "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure) :\n$lien\n");
        }
        // meme message que l'adresse existe ou non
        $envoye = true;
    }
}

Page::haut('Mot de passe oublie');
Page::erreurs($erreurs);
?>
<?php if ($envoye): ?>
    <p class="info">Si cette adresse correspond a un compte, un mail avec un lien vient d'etre envoye.</p>
<?php else: ?>
    <form method="post">
        <?= Page::champCsrf() ?>
        <label>Adresse mail du compte <input type="email" name="email" required></label>
        <button>Recevoir un lien</button>
    </form>
<?php endif; ?>
<?php
Page::bas();
