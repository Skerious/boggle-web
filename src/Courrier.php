<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// envoi des mails, selon le mode choisi dans config.php :
// 'fichier' : ecrit dans le dossier mails/ (pour tester sans serveur mail)
// 'smtp'    : PHPMailer avec le compte etudiant (en local)
// 'api'     : relais d'envoi de M. Fressin (obligatoire en ligne, Render bloque le SMTP)
class Courrier
{
    private const ADRESSE_RELAIS = 'https://tfressin.fr/elearning/api/v1/send';

    public function __construct(private string $mode)
    {
    }

    // mail "mot de passe oublie" avec le lien de reinitialisation
    public function envoyerReinitialisation(string $destinataire, string $lien): bool
    {
        if ($this->mode === 'api') {
            // le relais fixe lui-meme le sujet et le texte : on donne seulement le type et le lien
            return $this->envoyerRelais([
                'type' => 'password_reset',
                'to' => $destinataire,
                'link' => $lien,
            ]);
        }
        return $this->envoyer($destinataire, 'Boggle : nouveau mot de passe',
            "Pour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure) :\n$lien\n");
    }

    private function envoyer(string $destinataire, string $sujet, string $texte): bool
    {
        if ($this->mode === 'smtp') {
            return $this->envoyerSmtp($destinataire, $sujet, $texte);
        }
        $dossier = __DIR__ . '/../mails';
        if (!is_dir($dossier)) {
            mkdir($dossier);
        }
        $contenu = "A : $destinataire\nSujet : $sujet\n\n$texte\n";
        $fichier = $dossier . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.txt';
        return file_put_contents($fichier, $contenu) !== false;
    }

    // la cle du relais est lue dans l'environnement (RELAY_API_KEY), jamais dans le code
    private function envoyerRelais(array $donnees): bool
    {
        $cle = getenv('RELAY_API_KEY');
        if ($cle === false || $cle === '') {
            error_log('Relais : variable RELAY_API_KEY absente');
            return false;
        }

        // requete HTTP faite par PHP lui-meme (pas besoin de l'extension curl)
        $contexte = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Authorization: Bearer $cle\r\nContent-Type: application/json\r\n",
            'content' => json_encode($donnees, JSON_UNESCAPED_SLASHES),
            'timeout' => 10, // pas plus de 10 secondes d'attente
            'ignore_errors' => true, // pour lire aussi la reponse quand le code n'est pas 2xx
        ]]);
        $reponse = @file_get_contents(self::ADRESSE_RELAIS, false, $contexte);
        // la premiere ligne d'en-tete ressemble a "HTTP/1.1 202 Accepted"
        // (http_get_last_response_headers existe depuis PHP 8.4, sinon la variable $http_response_header)
        $entetes = function_exists('http_get_last_response_headers')
            ? http_get_last_response_headers()
            : ($http_response_header ?? null);
        $code = 0;
        if (isset($entetes[0]) && preg_match('/^HTTP\/\S+ (\d{3})/', $entetes[0], $m)) {
            $code = (int) $m[1];
        }

        if ($code === 202) {
            return true;
        }
        // dans le journal : le code et l'erreur du relais seulement, jamais l'adresse ni le lien
        $erreur = is_string($reponse) ? (json_decode($reponse, true)['error'] ?? '') : 'pas de reponse';
        error_log("Relais : code $code $erreur");
        return false;
    }

    // l'identifiant et le mot de passe SMTP sont lus dans l'environnement, jamais dans le code
    private function envoyerSmtp(string $destinataire, string $sujet, string $texte): bool
    {
        require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
        require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
        require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = getenv('SMTP_HOST') ?: 'partage.univ-eiffel.fr';
            $mail->SMTPAuth = true;
            $mail->Username = getenv('SMTP_USER');
            $mail->Password = getenv('SMTP_PASS');
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = 465;
            $mail->Timeout = 10; // pas plus de 10 secondes d'attente
            $mail->CharSet = 'UTF-8';
            $mail->setFrom(getenv('SMTP_USER'), 'Boggle');
            $mail->addAddress($destinataire);
            $mail->Subject = $sujet;
            $mail->Body = $texte;
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log('Envoi du mail impossible : ' . $mail->ErrorInfo);
            return false;
        }
    }
}
