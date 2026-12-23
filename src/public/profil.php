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

// On affiche la photo de profil seulement si elle existe vraiment sur le serveur
$photoExiste = file_exists(__DIR__ . "/" . $utilisateur->getPhotoDeProfil());

$titre = $t['profil_onglet'] . " – Tasty Home";
$pageActive = "profil";
require __DIR__ . '/../includes/header.php';
?>

    <main>
        <h1 class="page-titre"><?= $t['profil_bonjour'] ?><br><span class="rouge"><?= htmlspecialchars($utilisateur->getPrenom()) ?></span></h1>

        <section class="profil">

            <?php if ($message != "") { ?>
                <p class="message"><?= $message ?></p>
            <?php } ?>

            <!-- Mes informations -->
            <div class="profil-infos">
                <div class="profil-haut">
                    <?php if ($photoExiste) { ?>
                        <img class="avatar avatar-grand" src="/<?= htmlspecialchars($utilisateur->getPhotoDeProfil()) ?>" alt="<?= htmlspecialchars($utilisateur->getPrenom()) ?>">
                    <?php } else { ?>
                        <span class="avatar avatar-grand avatar-vide"><?= htmlspecialchars(mb_substr($utilisateur->getPrenom(), 0, 1)) ?></span>
                    <?php } ?>
                    <a href="profil-modifier.php" class="bouton bouton-contour"><?= $t['bouton_modifier_profil'] ?></a>
                </div>

                <p><span class="sur-titre"><?= $t['profil_nom'] ?></span> <?= htmlspecialchars($utilisateur->getPrenom() . ' ' . $utilisateur->getNom()) ?></p>
                <p><span class="sur-titre"><?= $t['profil_email'] ?></span> <?= htmlspecialchars($utilisateur->getEmail()) ?></p>
                <p><span class="sur-titre"><?= $t['profil_telephone'] ?></span> <?= htmlspecialchars($utilisateur->getNumeroDeTelephone()) ?></p>
                <p><span class="sur-titre"><?= $t['profil_ecole'] ?></span> <?= htmlspecialchars($ecole->getNom()) ?></p>
            </div>

            <!-- Mes plats -->
            <div class="profil-entete-plats">
                <h2><?= $t['profil_mes_plats'] ?> (<?= count($mesPlats) ?>)</h2>
                <a href="plat-ajout.php" class="bouton bouton-plein"><?= $t['bouton_publier_plat'] ?></a>
            </div>

            <?php if (empty($mesPlats)) { ?>
                <p class="aucun-plat"><?= $t['profil_aucun_plat'] ?></p>
            <?php } else { ?>
                <ul class="mes-plats">
                    <?php foreach ($mesPlats as $plat) { ?>
                        <li class="mon-plat">
                            <a href="plat.php?id=<?= $plat->getId() ?>" class="mon-plat-nom"><?= htmlspecialchars($plat->getNom()) ?></a>
                            <span class="carte-meta">
                                <?= date('d.m.Y', strtotime($plat->getDateDeDisponibilite())) ?> · <?= $plat->getNombreDePortion() ?> <?= $t['portions'] ?>
                            </span>

                            <!-- Modification : lien vers le formulaire pré-rempli -->
                            <a href="plat-modifier.php?id=<?= $plat->getId() ?>" class="bouton bouton-contour"><?= $t['bouton_modifier'] ?></a>

                            <!-- Suppression : formulaire POST avec l'id du plat -->
                            <form action="plat-supprimer.php" method="POST">
                                <input type="hidden" name="id" value="<?= $plat->getId() ?>">
                                <button type="submit" class="bouton bouton-contour"><?= $t['bouton_supprimer'] ?></button>
                            </form>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>

        </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
