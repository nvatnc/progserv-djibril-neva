<?php
require __DIR__ . '/../includes/bootstrap.php';

// Vérifie si l'utilisateur est authentifié
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit();
}

// Vérifie les droits d'accès de l'utilisateur
if (($_SESSION['role'] ?? '') !== 'admin') {
    // Refuse l'accès avec une erreur 403 Forbidden
    http_response_code(403);
    exit();
}

// L'utilisateur est authentifié et autorisé à accéder à la page
$platManager = new PlatManager();
$utilisateurManager = new UtilisateurManager();

$plats = $platManager->trouverTous();

// Message après une suppression (admin.php?message=supprime)
$message = "";
if (isset($_GET["message"]) && $_GET["message"] == "supprime") {
    $message = $t['admin_plat_supprime'];
}

$titre = $t['admin_onglet'] . " – Tasty Home";
$pageActive = "admin";
require __DIR__ . '/../includes/header.php';
?>

    <main>
        <h1 class="page-titre"><?= $t['admin_titre_1'] ?><br><span class="rouge"><?= $t['admin_titre_2'] ?></span></h1>

        <section class="profil">

            <?php if ($message != "") { ?>
                <p class="message"><?= $message ?></p>
            <?php } ?>

            <h2><?= $t['admin_tous_plats'] ?> (<?= count($plats) ?>)</h2>

            <?php if (empty($plats)) { ?>
                <p class="aucun-plat"><?= $t['admin_aucun_plat'] ?></p>
            <?php } else { ?>
                <ul class="mes-plats">
                    <?php foreach ($plats as $plat) {
                        $cuisinier = $utilisateurManager->trouverParId($plat->getIdUtilisateur());
                    ?>
                        <li class="mon-plat">
                            <a href="plat.php?id=<?= $plat->getId() ?>" class="mon-plat-nom"><?= htmlspecialchars($plat->getNom()) ?></a>
                            <span class="carte-meta">
                                <?= htmlspecialchars($cuisinier->getNomAffiche()) ?> · <?= date('d.m.Y', strtotime($plat->getDateDeDisponibilite())) ?> · <?= $plat->getNombreDePortion() ?> <?= $t['portions'] ?>
                            </span>

                            <!-- Suppression : on indique qu'on revient ensuite sur la page admin -->
                            <form action="plat-supprimer.php" method="POST">
                                <input type="hidden" name="id" value="<?= $plat->getId() ?>">
                                <input type="hidden" name="retour" value="admin">
                                <button type="submit" class="bouton bouton-contour"><?= $t['bouton_supprimer'] ?></button>
                            </form>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>

        </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
