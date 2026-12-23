<?php
// Envoi d'e-mails avec PHPMailer (comme dans le support de cours, séance 10)

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

const MAIL_CONFIGURATION_FILE = __DIR__ . '/../config/mail.ini';

// Envoie un e-mail et retourne true si l'envoi a réussi, false sinon
function envoyerEmail(string $destinataireEmail, string $destinataireNom, string $sujet, string $corpsHtml, string $corpsTexte): bool
{
    $mail = new PHPMailer(true);

    try {
        // On lit la configuration du serveur SMTP (Mailpit en local, Infomaniak en ligne)
        $config = parse_ini_file(MAIL_CONFIGURATION_FILE, true);

        if (!$config) {
            throw new Exception("Erreur lors de la lecture du fichier de configuration : " . MAIL_CONFIGURATION_FILE);
        }

        $host = $config['host'];
        $port = filter_var($config['port'], FILTER_VALIDATE_INT);
        $authentication = filter_var($config['authentication'], FILTER_VALIDATE_BOOLEAN);
        $username = $config['username'];
        $password = $config['password'];
        $from_email = $config['from_email'];
        $from_name = $config['from_name'];

        // Configuration du serveur SMTP
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->Port = $port;
        $mail->SMTPAuth = $authentication;
        if ($authentication) {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Username = $username;
            $mail->Password = $password;
        }
        $mail->CharSet = "UTF-8";
        $mail->Encoding = "base64";

        // Expéditeur et destinataire
        $mail->setFrom($from_email, $from_name);
        $mail->addAddress($destinataireEmail, $destinataireNom);

        // Contenu du mail
        $mail->isHTML(true);
        $mail->Subject = $sujet;
        $mail->Body = $corpsHtml;
        $mail->AltBody = $corpsTexte;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // L'e-mail n'a pas pu être envoyé : on ne bloque pas le site pour autant
        return false;
    }
}
