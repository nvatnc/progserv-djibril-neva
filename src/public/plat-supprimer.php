<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/photos.php';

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

// Vérifie les droits : seuls la personne qui a publié le plat et l'admin peuvent le supprimer
$estAdmin = ($_SESSION['role'] ?? '') === 'admin';

if (!$plat->appartientA($_SESSION['user_id']) && !$estAdmin) {
    // Refuse l'accès avec une erreur 403 Forbidden
    http_response_code(403);
    exit();
}

// On supprime aussi la photo du plat sur le serveur
supprimerPhoto($plat->getPhoto());

$platManager->supprimer($plat->getId());

// L'admin qui supprime depuis sa page y retourne, les autres retournent au profil
if (isset($_POST["retour"]) && $_POST["retour"] == "admin") {
    header('Location: admin.php?message=supprime');
} else {
    header('Location: profil.php?message=supprime');
}
exit();
