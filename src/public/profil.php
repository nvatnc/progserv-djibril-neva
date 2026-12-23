<?php
require __DIR__ . '/../includes/bootstrap.php';

// Page réservée aux personnes connectées
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit();
}

$utilisateurManager = new UtilisateurManager();
$ecoleManager = new EcoleManager();
$platManager = new PlatManager();

// L'utilisateur connecté (son id est dans la session)
$utilisateur = $utilisateurManager->trouverParId($_SESSION['user_id']);
$ecole = $ecoleManager->trouverParId($utilisateur->getIdEcole());
$mesPlats = $platManager->trouverParUtilisateur($utilisateur->getId());

// Message après un ajout, une modification ou une suppression (ex. profil.php?message=ajoute)
$message = "";
if (isset($_GET["message"]) && $_GET["message"] == "ajoute") {
    $message = $t['plat_ajoute'];
} elseif (isset($_GET["message"]) && $_GET["message"] == "supprime") {
    $message = $t['plat_supprime'];
} elseif (isset($_GET["message"]) && $_GET["message"] == "modifie") {
    $message = $t['plat_modifie'];
} elseif (isset($_GET["message"]) && $_GET["message"] == "profil") {
    $message = $t['profil_modifie'];
}

// Nombre total de portions données (la somme des portions de tous mes plats)
$portionsDonnees = 0;
foreach ($mesPlats as $plat) {
    $portionsDonnees = $portionsDonnees + $plat->getNombreDePortion();
}

// On affiche la photo de profil seulement si elle existe vraiment sur le serveur
$photoExiste = file_exists(__DIR__ . "/" . $utilisateur->getPhotoDeProfil());

$titre = $t['profil_onglet'] . " – Tasty Home";
$pageActive = "profil";
require __DIR__ . '/../includes/header.php';
?>

    <main>
        <!-- Bandeau noir : photo, école, nom -->
        <section class="profil-banniere">
            <?php if ($photoExiste) { ?>
                <img class="avatar avatar-grand" src="/<?= htmlspecialchars($utilisateur->getPhotoDeProfil()) ?>" alt="<?= htmlspecialchars($utilisateur->getPrenom()) ?>">
            <?php } else { ?>
                <span class="avatar avatar-grand avatar-vide"><?= htmlspecialchars(mb_substr($utilisateur->getPrenom(), 0, 1)) ?></span>
            <?php } ?>

            <div class="profil-identite">
                <p class="sur-titre"><?= htmlspecialchars($ecole->getNom()) ?></p>
                <h1 class="profil-nom"><?= htmlspecialchars($utilisateur->getNomAffiche()) ?></h1>
                <p class="profil-contact">
                    <?= htmlspecialchars($utilisateur->getEmail()) ?> · <?= $t['profil_telephone'] ?> <?= htmlspecialchars($utilisateur->getNumeroDeTelephone()) ?>
                </p>
            </div>

            <a href="profil-modifier.php" class="bouton bouton-contour"><?= $t['bouton_modifier_profil'] ?></a>
        </section>

        <!-- Les 3 chiffres -->
        <section class="profil-stats">
            <div class="profil-stat">
                <p class="profil-stat-valeur"><?= count($mesPlats) ?></p>
                <p class="sur-titre"><?= $t['profil_stat_plats'] ?></p>
            </div>
            <div class="profil-stat">
                <p class="profil-stat-valeur"><?= $portionsDonnees ?></p>
                <p class="sur-titre"><?= $t['profil_stat_portions'] ?></p>
            </div>
            <div class="profil-stat">
                <p class="profil-stat-valeur"><?= htmlspecialchars($ecole->getNom()) ?></p>
                <p class="sur-titre"><?= $t['profil_ecole'] ?></p>
            </div>
        </section>

        <?php if ($message != "") { ?>
            <div class="profil-message">
                <p class="message"><?= $message ?></p>
            </div>
        <?php } ?>

        <!-- Mes plats -->
        <div class="profil-entete-plats">
            <h2 class="profil-titre-plats"><?= $t['profil_mes_plats'] ?></h2>
            <a href="plat-ajout.php" class="bouton bouton-plein"><?= $t['bouton_publier_plat'] ?></a>
        </div>

        <?php if (empty($mesPlats)) { ?>
            <p class="aucun-plat"><?= $t['profil_aucun_plat'] ?></p>
        <?php } else { ?>
            <div class="grille-plats">
                <?php foreach ($mesPlats as $plat) {
                    $photoPlatExiste = $plat->getPhoto() !== null && file_exists(__DIR__ . '/' . $plat->getPhoto());
                ?>
                    <article class="carte-plat">
                        <a href="plat.php?id=<?= $plat->getId() ?>">
                            <?php if ($photoPlatExiste) { ?>
                                <img class="carte-photo" src="/<?= htmlspecialchars($plat->getPhoto()) ?>" alt="<?= htmlspecialchars($plat->getNom()) ?>">
                            <?php } else { ?>
                                <div class="carte-photo carte-photo-vide"></div>
                            <?php } ?>
                        </a>

                        <div class="carte-infos">
                            <a href="plat.php?id=<?= $plat->getId() ?>" class="carte-nom"><?= htmlspecialchars($plat->getNom()) ?></a>
                            <p class="carte-meta">
                                <?= date('d.m.Y', strtotime($plat->getDateDeDisponibilite())) ?> · <?= $plat->getNombreDePortion() ?> <?= $t['portions'] ?>
                            </p>

                            <div class="carte-actions">
                                <!-- Modification : lien vers le formulaire pré-rempli -->
                                <a href="plat-modifier.php?id=<?= $plat->getId() ?>" class="bouton bouton-contour bouton-petit"><?= $t['bouton_modifier'] ?></a>

                                <!-- Suppression : formulaire POST avec l'id du plat -->
                                <form action="plat-supprimer.php" method="POST">
                                    <input type="hidden" name="id" value="<?= $plat->getId() ?>">
                                    <button type="submit" class="bouton bouton-contour bouton-petit"><?= $t['bouton_supprimer'] ?></button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php } ?>
            </div>
        <?php } ?>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
