<?php
// En-tête commun à toutes les pages.
// Avant de l'inclure, la page définit :
//     $titre      : le titre de l'onglet (ex. "Plats")
//     $pageActive : le lien du menu à souligner ("plats", "profil" ou "connexion")
// $language et $t viennent de bootstrap.php (chargé avant par la page)
$titre = $titre ?? 'Tasty Home';
$pageActive = $pageActive ?? '';
$language = $language ?? 'fr';
$t = $t ?? [];
?>
<!DOCTYPE html>
<html lang="<?= $language ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titre) ?></title>
    <link rel="icon" type="image/png" href="/assets/img/favicon.png">

    <!-- Police Inter (comme sur la maquette) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700;900&display=swap" rel="stylesheet">

    <!-- ?v=… change à chaque modification du CSS : le navigateur recharge alors la nouvelle version -->
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../public/assets/css/style.css') ?>">
</head>

<body>

    <header class="entete">
        <a href="/" class="entete-logo">
            <img src="/assets/img/logo.png" alt="Tasty Home">
        </a>

        <!-- Menu burger (téléphone) : une case à cocher cachée ouvre / ferme le menu, sans JavaScript -->
        <input type="checkbox" id="menu-ouvert" class="menu-case">
        <label for="menu-ouvert" class="menu-burger" aria-label="Menu">
            <span class="menu-burger-ouvrir">☰</span>
            <span class="menu-burger-fermer">✕</span>
        </label>

        <nav class="entete-menu">
            <a href="/plats.php" class="<?= $pageActive === 'plats' ? 'actif' : '' ?>"><?= $t['menu_plats'] ?></a>
            <a href="/profil.php" class="<?= $pageActive === 'profil' ? 'actif' : '' ?>"><?= $t['menu_profil'] ?></a>
            <?php if (($_SESSION['role'] ?? '') === 'admin') { ?>
                <!-- Lien visible seulement pour l'admin -->
                <a href="/admin.php" class="<?= $pageActive === 'admin' ? 'actif' : '' ?>"><?= $t['menu_admin'] ?></a>
            <?php } ?>
            <span class="entete-compte">
                <?php if (isset($_SESSION['user_id'])) { ?>
                    <!-- Connecté : on affiche le prénom et le lien de déconnexion -->
                    <span class="entete-prenom"><?= htmlspecialchars($_SESSION['prenom']) ?></span>
                    <span class="entete-barre">/</span>
                    <a href="/deconnexion.php"><?= $t['menu_deconnexion'] ?></a>
                <?php } else { ?>
                    <a href="/connexion.php" class="<?= $pageActive === 'connexion' ? 'actif' : '' ?>"><?= $t['menu_connexion'] ?></a>
                    <span class="entete-barre">/</span>
                    <a href="/inscription.php" class="<?= $pageActive === 'inscription' ? 'actif' : '' ?>"><?= $t['menu_inscription'] ?></a>
                <?php } ?>
            </span>

            <!-- Choix de la langue -->
            <form method="POST" class="langues">
                <button type="submit" name="language" value="fr" class="<?= $language === 'fr' ? 'actif' : '' ?>">FR</button>
                <button type="submit" name="language" value="en" class="<?= $language === 'en' ? 'actif' : '' ?>">EN</button>
            </form>
        </nav>
    </header>
