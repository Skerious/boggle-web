<?php

// une seule connexion PDO pour toute la page
class BaseDeDonnees
{
    private static ?PDO $pdo = null;

    public static function connexion(array $config): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO($config['dsn'], $config['utilisateur'], $config['mot_de_passe'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }
        return self::$pdo;
    }
}
