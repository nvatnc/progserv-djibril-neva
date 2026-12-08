<?php
// Démarre la session
session_start();

// Détruit la session : l'utilisateur est déconnecté
session_destroy();

// Retour à la page d'accueil
header('Location: index.php');
exit();
