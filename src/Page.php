<?php

// le haut et le bas communs a toutes les pages
class Page
{
    public static function haut(string $titre): void
    {
        $joueur = Session::joueur();
        ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= self::e($titre) ?> - Boggle</title>
    <link rel="stylesheet" href="style.css">
    <script src="mot_de_passe.js" defer></script>
</head>
<body>
<header>
    <a href="index.php" class="logo" aria-label="Boggle, accueil"><span>B</span><span>O</span><span>G</span><span>G</span><span>L</span><span>E</span></a>
    <nav>
        <?php if ($joueur !== null): ?>
            <span><?= self::e($joueur->getPseudo()) ?></span>
            <form method="post" action="deconnexion.php" class="deconnexion">
                <?= self::champCsrf() ?>
                <button>Deconnexion</button>
            </form>
        <?php else: ?>
            <a href="connexion.php">Connexion</a>
            <a href="inscription.php">Inscription</a>
        <?php endif; ?>
    </nav>
</header>
<main>
    <h1><?= self::e($titre) ?></h1>
        <?php
    }

    public static function bas(): void
    {
        ?>
</main>
</body>
</html>
        <?php
    }

    // affiche les erreurs d'un formulaire
    public static function erreurs(array $erreurs): void
    {
        foreach ($erreurs as $erreur) {
            echo '<p class="erreur">' . self::e($erreur) . "</p>\n";
        }
    }

    public static function champCsrf(): string
    {
        return '<input type="hidden" name="csrf" value="' . Session::jetonCsrf() . '">';
    }

    // a utiliser pour tout texte venant de l'utilisateur (contre l'injection de HTML)
    public static function e(string $texte): string
    {
        return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
    }
}
