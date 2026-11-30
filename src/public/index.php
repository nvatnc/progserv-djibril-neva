<?php
require __DIR__ . '/../includes/bootstrap.php';

$ecoleManager = new EcoleManager();
$ecoles = $ecoleManager->trouverToutes();

$titre = 'Tasty Home';
$pageActive = '';
require __DIR__ . '/../includes/header.php';
?>

    <main class="accueil">

        <!-- Colonne de gauche : texte -->
        <section class="accueil-texte">
            <p class="sur-titre">
                <?php foreach ($ecoles as $i => $ecole) { ?>
                    <?= $i > 0 ? ' · ' : '' ?><?= htmlspecialchars($ecole->getNom()) ?>
                <?php } ?>
            </p>

            <h1 class="accueil-titre">
                <?= $t['accueil_titre_1'] ?><br>
                <span class="rouge"><?= $t['accueil_titre_2'] ?></span><br>
                <?= $t['accueil_titre_3'] ?>
            </h1>

            <hr class="separateur">

            <p class="accueil-intro">
                <?= $t['accueil_intro_1'] ?><br>
                <?= $t['accueil_intro_2'] ?><br>
                <?= $t['accueil_intro_3'] ?>
            </p>

            <div class="boutons">
                <a href="/plats.php" class="bouton bouton-plein"><?= $t['bouton_veux_plat'] ?></a>
                <a href="/plat-ajout.php" class="bouton bouton-contour"><?= $t['bouton_donne_plat'] ?></a>
            </div>
        </section>

        <!-- Colonne de droite : photo -->
        <div class="accueil-photo">
            <img src="/assets/img/accueil.jpg" alt="<?= $t['accueil_photo'] ?>">
        </div>

    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
