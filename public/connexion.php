<?php
require __DIR__ . '/../src/init.php';

$erreurs = [];
$pseudo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo = trim($_POST['pseudo'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';

    if (!Session::verifierCsrf()) {
        $erreurs[] = 'Formulaire expire, recommencez.';
    } else {
        $dao = new JoueurDAO(BaseDeDonnees::connexion($config));
        // 5 essais rates en 15 minutes : le pseudo est bloque (contre la force brute)
        if ($dao->essaisRates($pseudo) >= 5) {
            $erreurs[] = "Trop d'essais rates. Reessayez dans 15 minutes.";
        } else {
            $joueur = $dao->connecter($pseudo, $mdp);
            if ($joueur === null) {
                $dao->noterEchec($pseudo);
                // meme message dans les deux cas : on ne dit pas si le pseudo existe
                $erreurs[] = 'Pseudo ou mot de passe incorrect.';
            } else {
                $dao->effacerEchecs($pseudo);
                Session::connecter($joueur);
                header('Location: mes_parties.php');
                exit;
            }
        }
    }
}

Page::haut('Connexion');
Page::erreurs($erreurs);
?>
<form method="post">
    <?= Page::champCsrf() ?>
    <label>Pseudo <input name="pseudo" value="<?= Page::e($pseudo) ?>" required></label>
    <label>Mot de passe <input type="password" name="mot_de_passe" required></label>
    <button>Se connecter</button>
</form>
<p><a href="mot_de_passe_oublie.php">Mot de passe oublie ?</a></p>
<?php
Page::bas();
