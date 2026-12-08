<?php
require __DIR__ . '/../includes/bootstrap.php';

// Page réservée aux personnes connectées
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit();
}

// On supprime seulement depuis le formulaire (méthode POST)
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header('Location: profil.php');
    exit();
}

$platManager = new PlatManager();
$plat = $platManager->trouverParId((int) $_POST["id"]);

// Le plat n'existe pas
if ($plat === null) {
    header('Location: profil.php');
    exit();
}

// Vérifie les droits : seul la personne qui a publié le plat peut le supprimer
if (!$plat->appartientA($_SESSION['user_id'])) {
    // Refuse l'accès avec une erreur 403 Forbidden
    http_response_code(403);
    exit();
}

$platManager->supprimer($plat->getId());

header('Location: profil.php?message=supprime');
exit();
