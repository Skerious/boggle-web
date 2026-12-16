<?php

// un joueur connecte
class Joueur
{
    public function __construct(
        private int $id,
        private string $pseudo
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getPseudo(): string
    {
        return $this->pseudo;
    }

    // message affiche quand le mot de passe ne respecte pas la regle
    public const REGLE_MOT_DE_PASSE = 'Le mot de passe doit faire au moins 12 caracteres, avec une majuscule, '
        . 'une minuscule, un chiffre et un caractere special, sans contenir le pseudo.';

    // regle du site : 12 a 72 caracteres, majuscule, minuscule, chiffre, caractere special,
    // et pas le pseudo dedans (sinon "admin" avec "Admin1234!xyz" passerait)
    // bcrypt ne lit que les 72 premiers octets : au-dela, on refuse
    public static function motDePasseValide(string $mdp, string $pseudo = ''): bool
    {
        if (strlen($mdp) < 12 || strlen($mdp) > 72) {
            return false;
        }
        if (!preg_match('/[A-Z]/', $mdp) || !preg_match('/[a-z]/', $mdp)) {
            return false;
        }
        if (!preg_match('/[0-9]/', $mdp) || !preg_match('/[^A-Za-z0-9]/', $mdp)) {
            return false;
        }
        if ($pseudo !== '' && stripos($mdp, $pseudo) !== false) {
            return false;
        }
        return true;
    }
}
