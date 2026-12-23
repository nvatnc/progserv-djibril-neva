<?php
// Envoi de photos (photo d'un plat, photo de profil)

// Taille maximale d'une photo : 2 Mo
const TAILLE_MAX_PHOTO = 2 * 1024 * 1024;

// Extensions d'image acceptées
const EXTENSIONS_PHOTO = ["jpg", "jpeg", "png", "webp"];

// Types réels de fichier acceptés
const TYPES_PHOTO = ["image/jpeg", "image/png", "image/webp"];

// Retourne true si une photo a été choisie dans le champ du formulaire
function photoChoisie(string $champ): bool
{
    return isset($_FILES[$champ]) && $_FILES[$champ]["error"] != UPLOAD_ERR_NO_FILE;
}

// Vérifie la photo envoyée : retourne la clé du message d'erreur, ou "" si tout est bon
function verifierPhoto(string $champ): string
{
    // On récupère l'extension du fichier (ex. "jpg")
    $extension = strtolower(pathinfo($_FILES[$champ]["name"], PATHINFO_EXTENSION));

    if ($_FILES[$champ]["error"] != UPLOAD_ERR_OK || $_FILES[$champ]["size"] > TAILLE_MAX_PHOTO) {
        return 'erreur_photo_taille';
    }

    // mime_content_type() lit le vrai type du fichier : un faux ".jpg" est refusé
    $type = mime_content_type($_FILES[$champ]["tmp_name"]);
    if (!in_array($extension, EXTENSIONS_PHOTO) || !in_array($type, TYPES_PHOTO)) {
        return 'erreur_photo_type';
    }

    return "";
}

// Enregistre la photo dans public/assets/img/<dossier>/ et retourne son chemin
// (ex. "assets/img/plats/plats_6755a1b2c3d4e.jpg")
function enregistrerPhoto(string $champ, string $dossier): string
{
    $extension = strtolower(pathinfo($_FILES[$champ]["name"], PATHINFO_EXTENSION));

    // Le dossier est créé s'il n'existe pas encore
    $cheminDossier = __DIR__ . "/../public/assets/img/" . $dossier . "/";
    if (!is_dir($cheminDossier)) {
        mkdir($cheminDossier, 0755, true);
    }

    // Nom unique pour ne jamais écraser une autre photo
    $nomFichier = uniqid($dossier . "_") . "." . $extension;
    move_uploaded_file($_FILES[$champ]["tmp_name"], $cheminDossier . $nomFichier);

    return "assets/img/" . $dossier . "/" . $nomFichier;
}

// Supprime une photo du serveur, si elle existe
function supprimerPhoto(?string $photo): void
{
    if ($photo !== null && $photo != "" && file_exists(__DIR__ . "/../public/" . $photo)) {
        unlink(__DIR__ . "/../public/" . $photo);
    }
}
