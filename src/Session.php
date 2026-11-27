<?php

// ce qu'on garde entre deux pages : le joueur connecte et le jeton anti-CSRF
class Session
{
    public static function connecter(Joueur $joueur): void
    {
        // nouvel identifiant de session a la connexion (contre le vol de session)
        session_regenerate_id(true);
        $_SESSION['joueur_id'] = $joueur->getId();
        $_SESSION['pseudo'] = $joueur->getPseudo();
    }

    public static function deconnecter(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function joueur(): ?Joueur
    {
        if (!isset($_SESSION['joueur_id'])) {
            return null;
        }
        return new Joueur($_SESSION['joueur_id'], $_SESSION['pseudo']);
    }

    // jeton cache dans chaque formulaire : prouve que le formulaire vient bien de notre site
    public static function jetonCsrf(): string
    {
        if (!isset($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['csrf'];
    }

    public static function verifierCsrf(): bool
    {
        return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    }
}
