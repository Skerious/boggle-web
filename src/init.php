<?php
// inclus au debut de chaque page

// charge automatiquement src/NomDeClasse.php quand on utilise une classe
spl_autoload_register(function ($classe) {
    $fichier = __DIR__ . '/' . $classe . '.php';
    if (is_file($fichier)) {
        require $fichier;
    }
});

$config = require __DIR__ . '/../config.php';

// les erreurs techniques vont dans le journal du serveur, jamais a l'ecran
ini_set('display_errors', $config['afficher_erreurs'] ? '1' : '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'Le site rencontre un probleme, reessayez dans quelques minutes.';
});

// en-tetes de securite
header("Content-Security-Policy: default-src 'self'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer'); // le lien de reinitialisation ne part pas vers d'autres sites
// en ligne (https) : le navigateur refusera ensuite de revenir en http pendant 1 an
if (str_starts_with($config['url_site'], 'https://')) {
    header('Strict-Transport-Security: max-age=31536000');
}

// cookie de session : pas lisible en JavaScript, pas envoye depuis un autre site, https en ligne
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => str_starts_with($config['url_site'], 'https://'),
]);
ini_set('session.use_strict_mode', '1');
session_start();

// deconnexion automatique apres 30 minutes sans rien faire
if (isset($_SESSION['derniere_action']) && time() - $_SESSION['derniere_action'] > 1800) {
    Session::deconnecter();
    session_start();
}
$_SESSION['derniere_action'] = time();
