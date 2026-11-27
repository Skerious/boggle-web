<?php
require __DIR__ . '/../src/init.php';

// seulement par le bouton du site (POST + jeton) : un lien pieges ne peut pas deconnecter
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Session::verifierCsrf()) {
    Session::deconnecter();
}
header('Location: index.php');
