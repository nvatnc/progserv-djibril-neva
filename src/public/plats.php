<?php
require __DIR__ . '/../includes/bootstrap.php';

// Page réservée aux personnes connectées
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit();
}

$platManager = new PlatManager();
$etiquetteManager = new EtiquetteManager();
$ecoleManager = new EcoleManager();
$utilisateurManager = new UtilisateurManager();

// ----- Les 7 prochains jours, à partir d'aujourd'hui (onglets) -----
$nomsDesJours = [$t['lundi'], $t['mardi'], $t['mercredi'], $t['jeudi'], $t['vendredi'], $t['samedi'], $t['dimanche']];

$jours = [];
for ($i = 0; $i < 7; $i++) {
    $date = new DateTime("+$i day");
    // format('N') donne le numéro du jour : 1 = lundi ... 7 = dimanche
    $jours[] = ['nom' => $nomsDesJours[$date->format('N') - 1], 'date' => $date->format('Y-m-d')];
}

// ----- Le jour choisi (dans l'URL : ?jour=2026-11-04), aujourd'hui par défaut -----
$jourChoisi = $_GET['jour'] ?? date('Y-m-d');
$dateValide = DateTime::createFromFormat('Y-m-d', $jourChoisi);
if (!$dateValide || $dateValide->format('Y-m-d') !== $jourChoisi) {
    $jourChoisi = date('Y-m-d');
}

// ----- Les filtres choisis (cases à cocher) -----
$idsEtiquettes = array_map('intval', $_GET['etiquettes'] ?? []);
$idEcole = !empty($_GET['ecole']) ? (int) $_GET['ecole'] : null;

// ----- Les données -----
$plats = $platManager->trouverParDate($jourChoisi, $idsEtiquettes, $idEcole);
$etiquettes = $etiquetteManager->trouverToutes();
$ecoles = $ecoleManager->trouverToutes();

// Les étiquettes regroupées par catégorie ("Type de plat", "Ingrédients")
$groupes = [];
foreach ($etiquettes as $etiquette) {
    $groupes[$etiquette->getCategorie()][] = $etiquette;
}

// Les filtres restent ouverts si au moins un filtre est actif
$filtresActifs = !empty($idsEtiquettes) || $idEcole !== null;

// Lien d'un onglet : on change le jour mais on garde les filtres
function lienJour(string $date, array $idsEtiquettes, ?int $idEcole): string
{
    return '?' . http_build_query(['jour' => $date, 'etiquettes' => $idsEtiquettes, 'ecole' => $idEcole]);
}

$titre = $t['plats_onglet'] . ' – Tasty Home';
$pageActive = 'plats';
require __DIR__ . '/../includes/header.php';
?>

    <main>
        <h1 class="page-titre"><?= $t['plats_titre_1'] ?><br><?= $t['plats_titre_2'] ?></h1>

        <!-- Onglets des jours -->
        <nav class="jours">
            <?php foreach ($jours as $jour) { ?>
                <a href="<?= htmlspecialchars(lienJour($jour['date'], $idsEtiquettes, $idEcole)) ?>"
                    class="<?= $jour['date'] === $jourChoisi ? 'actif' : '' ?>">
                    <?= $jour['nom'] ?>
                </a>
            <?php } ?>
        </nav>

        <!-- Filtres -->
        <details class="filtres" <?= $filtresActifs ? 'open' : '' ?>>
            <summary><?= $t['filtres'] ?></summary>

            <form method="get" class="filtres-contenu">
                <input type="hidden" name="jour" value="<?= htmlspecialchars($jourChoisi) ?>">

                <?php foreach ($groupes as $categorie => $etiquettesDuGroupe) { ?>
                    <fieldset class="filtres-groupe">
                        <legend class="sur-titre"><?= htmlspecialchars($categorie) ?></legend>

                        <?php foreach ($etiquettesDuGroupe as $etiquette) { ?>
                            <label class="tag">
                                <input type="checkbox" name="etiquettes[]" value="<?= $etiquette->getId() ?>"
                                    <?= in_array($etiquette->getId(), $idsEtiquettes) ? 'checked' : '' ?>>
                                <span><?= htmlspecialchars($etiquette->getNom()) ?></span>
                            </label>
                        <?php } ?>
                    </fieldset>
                <?php } ?>

                <fieldset class="filtres-groupe">
                    <legend class="sur-titre"><?= $t['filtre_ecole'] ?></legend>

                    <?php foreach ($ecoles as $ecole) { ?>
                        <label class="tag">
                            <input type="radio" name="ecole" value="<?= $ecole->getId() ?>"
                                <?= $ecole->getId() === $idEcole ? 'checked' : '' ?>>
                            <span><?= htmlspecialchars($ecole->getNom()) ?></span>
                        </label>
                    <?php } ?>
                </fieldset>

                <div class="filtres-boutons">
                    <button type="submit" class="bouton bouton-plein"><?= $t['bouton_appliquer'] ?></button>
                    <a href="?jour=<?= htmlspecialchars($jourChoisi) ?>" class="bouton bouton-contour"><?= $t['bouton_reinitialiser'] ?></a>
                </div>
            </form>
        </details>

        <!-- Cartes des plats -->
        <?php if (empty($plats)) { ?>
            <p class="aucun-plat"><?= $t['aucun_plat'] ?></p>
        <?php } else { ?>
            <div class="grille-plats">
                <?php foreach ($plats as $plat) {
                    $cuisinier = $utilisateurManager->trouverParId($plat->getIdUtilisateur());
                    $ecole = $ecoleManager->trouverParId($cuisinier->getIdEcole());
                    $photoExiste = $plat->getPhoto() && file_exists(__DIR__ . '/' . $plat->getPhoto());
                ?>
                    <a href="/plat.php?id=<?= $plat->getId() ?>" class="carte-plat">
                        <?php if ($photoExiste) { ?>
                            <img class="carte-photo" src="/<?= htmlspecialchars($plat->getPhoto()) ?>" alt="<?= htmlspecialchars($plat->getNom()) ?>">
                        <?php } else { ?>
                            <div class="carte-photo carte-photo-vide"></div>
                        <?php } ?>

                        <div class="carte-infos">
                            <h2 class="carte-nom"><?= htmlspecialchars($plat->getNom()) ?></h2>
                            <div class="carte-bas">
                                <span class="carte-meta">
                                    <?= htmlspecialchars($ecole->getNom()) ?> · <?= htmlspecialchars($cuisinier->getNomAffiche()) ?>
                                </span>
                                <span class="carte-portions"><?= $plat->getNombreDePortion() ?> <?= $t['portions'] ?></span>
                            </div>
                        </div>
                    </a>
                <?php } ?>
            </div>
        <?php } ?>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
