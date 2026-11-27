<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// envoi des mails : par SMTP avec PHPMailer, ou dans un fichier pour tester
class Courrier
{
    public function __construct(private string $mode)
    {
    }

    public function envoyer(string $destinataire, string $sujet, string $texte): bool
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
