<?php
require __DIR__ . '/../includes/bootstrap.php';

// Page réservée aux personnes connectées
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit();
}

$platManager = new PlatManager();
$etiquetteManager = new EtiquetteManager();
$utilisateurManager = new UtilisateurManager();
$ecoleManager = new EcoleManager();

// On récupère l'id du plat dans l'URL (ex. plat.php?id=3)
$id = 0;
if (isset($_GET["id"])) {
    $id = (int) $_GET["id"];
}

$plat = $platManager->trouverParId($id);

if ($plat !== null) {
    $cuisinier = $utilisateurManager->trouverParId($plat->getIdUtilisateur());
    $ecole = $ecoleManager->trouverParId($cuisinier->getIdEcole());
    $etiquettes = $etiquetteManager->trouverParPlat($plat->getId());

    // On vérifie si les photos existent vraiment sur le serveur
    $photoPlatExiste = $plat->getPhoto() !== null && file_exists(__DIR__ . "/" . $plat->getPhoto());
    $photoCuisinierExiste = file_exists(__DIR__ . "/" . $cuisinier->getPhotoDeProfil());

    // Date de disponibilité affichée comme sur la maquette (ex. "Lundi 3 nov.")
    $nomsDesJours = [
        1 => $t["lundi"],
        2 => $t["mardi"],
        3 => $t["mercredi"],
        4 => $t["jeudi"],
        5 => $t["vendredi"],
        6 => $t["samedi"],
        7 => $t["dimanche"],
    ];
    $timestamp = strtotime($plat->getDateDeDisponibilite());
    $numeroDuJour = date("N", $timestamp);   // de 1 (lundi) à 7 (dimanche)
    $numeroDuMois = date("n", $timestamp);   // de 1 (janvier) à 12 (décembre)
    $dateAffichee = $nomsDesJours[$numeroDuJour] . " " . date("j", $timestamp) . " " . $t["mois_" . $numeroDuMois];

    // Numéro pour le lien WhatsApp : 079 123 45 67 devient 41791234567
    $numero = str_replace([" ", ".", "-", "+"], "", $cuisinier->getNumeroDeTelephone());
    if (substr($numero, 0, 2) === "00") {
        $numero = substr($numero, 2);
    } elseif (substr($numero, 0, 1) === "0") {
        $numero = "41" . substr($numero, 1);
    }
    $lienWhatsapp = "https://wa.me/" . $numero;

    $titre = $plat->getNom() . " – Tasty Home";
} else {
    $titre = "Tasty Home";
}

$pageActive = "plats";
require __DIR__ . '/../includes/header.php';
?>

    <main>
        <div class="barre-retour">
            <a href="plats.php"><?= $t["retour_plats"] ?></a>
        </div>

        <?php if ($plat === null) { ?>

            <p class="aucun-plat"><?= $t["plat_introuvable"] ?></p>

        <?php } else { ?>

            <div class="plat-detail">

                <!-- Colonne de gauche : photo du plat -->
                <div class="plat-photo">
                    <?php if ($photoPlatExiste) { ?>
                        <img src="/<?= htmlspecialchars($plat->getPhoto()) ?>" alt="<?= htmlspecialchars($plat->getNom()) ?>">
                    <?php } ?>
                </div>

                <!-- Colonne de droite : informations -->
                <section class="plat-infos">
                    <h1 class="plat-titre"><?= htmlspecialchars($plat->getNom()) ?></h1>

                    <div class="cuisinier">
                        <?php if ($photoCuisinierExiste) { ?>
                            <img class="avatar" src="/<?= htmlspecialchars($cuisinier->getPhotoDeProfil()) ?>" alt="<?= htmlspecialchars($cuisinier->getNomAffiche()) ?>">
                        <?php } else { ?>
                            <span class="avatar avatar-vide"><?= htmlspecialchars(mb_substr($cuisinier->getPrenom(), 0, 1)) ?></span>
                        <?php } ?>

                        <div>
                            <p class="cuisinier-nom"><?= htmlspecialchars($cuisinier->getNomAffiche()) ?></p>
                            <p class="cuisinier-ecole"><?= htmlspecialchars($ecole->getNom()) ?></p>
                        </div>

                        <span class="badge-ecole"><?= htmlspecialchars($ecole->getNom()) ?></span>
                    </div>

                    <hr class="separateur-fin">

                    <p class="plat-description"><?= htmlspecialchars($plat->getDescription()) ?></p>

                    <div class="plat-chiffres">
                        <div>
                            <p class="plat-label"><?= $t["disponibilite"] ?></p>
                            <p class="plat-valeur"><?= htmlspecialchars($dateAffichee) ?></p>
                        </div>
                        <div>
                            <p class="plat-label"><?= $t["portions_restantes"] ?></p>
                            <p class="plat-valeur"><?= $plat->getNombreDePortion() ?> <?= $t["portions"] ?></p>
                        </div>
                    </div>

                    <hr class="separateur-fin">

                    <?php if (!empty($etiquettes)) { ?>
                        <div class="plat-etiquettes">
                            <?php foreach ($etiquettes as $etiquette) { ?>
                                <span class="etiquette"><?= htmlspecialchars($etiquette->getNom()) ?></span>
                            <?php } ?>
                        </div>
                    <?php } ?>

                    <a href="<?= htmlspecialchars($lienWhatsapp) ?>" class="bouton-whatsapp" target="_blank">
                        <?= $t["contacter_whatsapp"] ?>
                    </a>
                </section>

            </div>

        <?php } ?>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
