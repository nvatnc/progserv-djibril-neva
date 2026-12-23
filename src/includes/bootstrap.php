<?php
// Démarre la session sur toutes les pages : $_SESSION est ainsi toujours disponible
session_start();


// Charge automatiquement les classes : « new PlatManager() » charge classes/PlatManager.php
spl_autoload_register(function ($classe) {
    // Les « \ » des namespaces deviennent des « / » :
    // « PHPMailer\PHPMailer\PHPMailer » charge classes/PHPMailer/PHPMailer/PHPMailer.php
    $fichier = str_replace('\\', '/', $classe);
    require __DIR__ . '/../classes/' . $fichier . '.php';
});

// ----- Gestion multilingue (i18n) -----

// Fichier avec tous les textes du site en français et en anglais
require_once __DIR__ . '/translations.php';

// Langue par défaut
const DEFAULT_LANGUAGE = 'fr';

// Changement de langue : les boutons FR / EN du menu envoient "language" en POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['language']) && array_key_exists($_POST['language'], $translations)) {
    // On enregistre la langue choisie dans un cookie qui expire dans 30 jours
    setcookie('language', $_POST['language'], time() + (30 * 24 * 60 * 60));

    // On recharge la même page pour l'afficher dans la nouvelle langue
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

// Définit la langue par défaut
$language = DEFAULT_LANGUAGE;

// Vérifie si le cookie de langue est défini et valide
if (isset($_COOKIE['language']) && array_key_exists($_COOKIE['language'], $translations)) {
    // Si le cookie est défini et valide, utilise la langue du cookie
    $language = $_COOKIE['language'];
}

// Raccourci : $t['menu_plats'] au lieu de $translations[$language]['menu_plats']
$t = $translations[$language];
