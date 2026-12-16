<?php
// Reglages du site.
// En ligne, tout est donne par des variables d'environnement de l'hebergeur :
// aucun mot de passe n'est ecrit ici (ce fichier est dans le depot Git).

return [
    // connexion a la base du module L2 (PostgreSQL)
    // par defaut : base locale "boggle" avec l'utilisateur du systeme
    'dsn' => getenv('BOGGLE_DSN') ?: 'pgsql:dbname=boggle',
    'utilisateur' => getenv('BOGGLE_BDD_UTILISATEUR') ?: null,
    'mot_de_passe' => getenv('BOGGLE_BDD_MDP') ?: null,

    // adresse du site, pour le lien du mail "mot de passe oublie"
    'url_site' => getenv('BOGGLE_URL') ?: 'http://localhost:8000',

    // 'fichier' : les mails sont ecrits dans le dossier mails/ (pour tester sans serveur mail)
    // 'smtp' : envoi avec PHPMailer (variables SMTP_USER et SMTP_PASS), en local
    // 'api' : relais d'envoi de l'enseignant (variable RELAY_API_KEY), obligatoire en ligne
    'envoi_mail' => getenv('BOGGLE_ENVOI_MAIL') ?: 'fichier',

    // a mettre a 1 seulement sur sa machine, pour voir les erreurs PHP
    'afficher_erreurs' => getenv('BOGGLE_DEBUG') === '1',
];
