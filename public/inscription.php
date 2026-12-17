<?php
require __DIR__ . '/../src/init.php';

$erreurs = [];
$pseudo = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo = trim($_POST['pseudo'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    if (!Session::verifierCsrf()) {
        $erreurs[] = 'Formulaire expire, recommencez.';
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $pseudo)) {
        $erreurs[] = 'Le pseudo doit faire 3 a 30 caracteres (lettres, chiffres, _).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse mail n'est pas valide.";
    }
    if (!Joueur::motDePasseValide($mdp)) {
        $erreurs[] = Joueur::REGLE_MOT_DE_PASSE;
    }
    if ($mdp !== $confirmation) {
        $erreurs[] = 'Les deux mots de passe sont differents.';
    }

    if (empty($erreurs)) {
        $dao = new JoueurDAO(BaseDeDonnees::connexion($config));
        $joueur = $dao->inscrire($pseudo, $mdp, $email);
        if ($joueur === null) {
            $erreurs[] = 'Ce pseudo ou cette adresse mail est deja utilise.';
        } else {
            Session::connecter($joueur);
            header('Location: mes_parties.php');
            exit;
        }
    }
}

Page::haut('Inscription');
Page::erreurs($erreurs);
?>
<form method="post">
    <?= Page::champCsrf() ?>
    <label>Pseudo <input name="pseudo" value="<?= Page::e($pseudo) ?>" required></label>
    <label>Adresse mail <input type="email" name="email" value="<?= Page::e($email) ?>" required></label>
    <label>Mot de passe <input type="password" name="mot_de_passe" id="mot_de_passe" minlength="12" maxlength="72" required></label>
    <label>Confirmation <input type="password" name="confirmation" id="confirmation" minlength="12" maxlength="72" required></label>
    <ul class="regles" id="regles" aria-live="polite">
        <li data-regle="longueur">12 caracteres minimum</li>
        <li data-regle="majuscule">Une majuscule</li>
        <li data-regle="minuscule">Une minuscule</li>
        <li data-regle="chiffre">Un chiffre</li>
        <li data-regle="special">Un caractere special (#, !, ?, ...)</li>
        <li data-regle="identiques">Les deux mots de passe sont identiques</li>
    </ul>
    <button>Creer mon compte</button>
</form>
<p>Deja un compte ? <a href="connexion.php">Se connecter</a></p>
<?php
Page::bas();
