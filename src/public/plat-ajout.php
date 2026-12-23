<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/photos.php';

// Page réservée aux personnes connectées
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit();
}

$platManager = new PlatManager();
$etiquetteManager = new EtiquetteManager();
$etiquettes = $etiquetteManager->trouverToutes();

// Les 7 prochains jours, à partir d'aujourd'hui (les mêmes que sur la page des plats)
$nomsDesJours = [$t['lundi'], $t['mardi'], $t['mercredi'], $t['jeudi'], $t['vendredi'], $t['samedi'], $t['dimanche']];

$jours = [];
for ($i = 0; $i < 7; $i++) {
    $date = new DateTime("+$i day");
    // ex. $jours['2026-12-08'] = "Mardi 08.12"
    $jours[$date->format('Y-m-d')] = $nomsDesJours[$date->format('N') - 1] . ' ' . $date->format('d.m');
}

// Les ids des étiquettes qui existent (pour vérifier ce qui est envoyé)
$idsValides = [];
foreach ($etiquettes as $etiquette) {
    $idsValides[] = $etiquette->getId();
}

// Valeurs du formulaire (vides au départ)
$nomDuPlat = "";
$description = "";
$portions = 1;
$jour = date('Y-m-d');
$idsEtiquettes = [];

$erreurs = [];

// Gère la soumission du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // On récupère les données du formulaire
    $nomDuPlat = trim($_POST["nom_du_plat"]);
    $description = trim($_POST["description"]);
    $portions = (int) $_POST["portions"];
    $jour = $_POST["jour"];
    $idsEtiquettes = array_map('intval', $_POST["etiquettes"] ?? []);

    // On valide les données
    if (empty($nomDuPlat)) {
        $erreurs[] = $t['erreur_nom_plat'];
    }

    if (empty($description)) {
        $erreurs[] = $t['erreur_description'];
    }

    if ($portions < 1 || $portions > 20) {
        $erreurs[] = $t['erreur_portions'];
    }

    if (!array_key_exists($jour, $jours)) {
        $erreurs[] = $t['erreur_jour'];
    }

    foreach ($idsEtiquettes as $idEtiquette) {
        if (!in_array($idEtiquette, $idsValides)) {
            $erreurs[] = $t['erreur_etiquette'];
            break;
        }
    }

    // La photo est facultative : on la vérifie seulement si un fichier a été choisi
    if (photoChoisie("photo")) {
        $erreurPhoto = verifierPhoto("photo");
        if ($erreurPhoto != "") {
            $erreurs[] = $t[$erreurPhoto];
        }
    }

    // S'il n'y a aucune erreur, on enregistre le plat au nom de l'utilisateur connecté
    if (empty($erreurs)) {
        // Pas de photo par défaut, sinon on enregistre celle envoyée
        $photo = null;
        if (photoChoisie("photo")) {
            $photo = enregistrerPhoto("photo", "plats");
        }

        $plat = new Plat(null, $nomDuPlat, $description, $photo, $portions, $jour, $_SESSION['user_id']);
        $idPlat = $platManager->ajouter($plat);

        foreach ($idsEtiquettes as $idEtiquette) {
            $etiquetteManager->ajouterAuPlat($idPlat, $idEtiquette);
        }

        header('Location: profil.php?message=ajoute');
        exit();
    }
}

$titre = $t['ajout_onglet'] . " – Tasty Home";
$pageActive = "profil";
require __DIR__ . '/../includes/header.php';
?>

    <main>
        <h1 class="page-titre"><?= $t['ajout_titre_1'] ?><br><span class="rouge"><?= $t['ajout_titre_2'] ?></span></h1>

        <section class="formulaire">

            <?php if (!empty($erreurs)) { ?>
                <ul class="message message-erreur">
                    <?php foreach ($erreurs as $erreur) { ?>
                        <li><?= htmlspecialchars($erreur) ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>

            <!-- enctype="multipart/form-data" est obligatoire pour envoyer un fichier -->
            <form action="plat-ajout.php" method="POST" enctype="multipart/form-data">

                <div class="champ">
                    <label for="nom_du_plat"><?= $t['champ_nom_plat'] ?></label>
                    <input type="text" id="nom_du_plat" name="nom_du_plat" value="<?= htmlspecialchars($nomDuPlat) ?>" maxlength="100" required>
                </div>

                <div class="champ">
                    <label for="description"><?= $t['champ_description'] ?></label>
                    <textarea id="description" name="description" rows="4" required><?= htmlspecialchars($description) ?></textarea>
                </div>

                <div class="champ">
                    <label for="photo"><?= $t['champ_photo'] ?></label>
                    <!-- Le vrai champ fichier est caché : on clique sur la zone en pointillés (son <label>) -->
                    <input type="file" id="photo" name="photo" class="input-photo" accept=".jpg,.jpeg,.png,.webp">
                    <label for="photo" class="zone-photo">
                        <span class="zone-photo-titre"><?= $t['zone_photo_ajouter'] ?></span>
                        <span class="zone-photo-info"><?= $t['zone_photo_info'] ?></span>
                    </label>
                </div>

                <div class="champ">
                    <label for="portions"><?= $t['champ_portions'] ?></label>
                    <input type="number" id="portions" name="portions" value="<?= $portions ?>" min="1" max="20" required>
                </div>

                <div class="champ">
                    <label for="jour"><?= $t['champ_jour'] ?></label>
                    <select id="jour" name="jour" required>
                        <?php foreach ($jours as $date => $nomDuJour) { ?>
                            <option value="<?= $date ?>" <?php if ($date == $jour) { ?>selected<?php } ?>><?= $nomDuJour ?></option>
                        <?php } ?>
                    </select>
                </div>

                <fieldset class="champ">
                    <legend class="sur-titre"><?= $t['champ_etiquettes'] ?></legend>
                    <div class="liste-tags">
                        <?php foreach ($etiquettes as $etiquette) { ?>
                            <label class="tag">
                                <input type="checkbox" name="etiquettes[]" value="<?= $etiquette->getId() ?>"
                                    <?php if (in_array($etiquette->getId(), $idsEtiquettes)) { ?>checked<?php } ?>>
                                <span><?= htmlspecialchars($etiquette->getNom()) ?></span>
                            </label>
                        <?php } ?>
                    </div>
                </fieldset>

                <button type="submit" class="bouton bouton-plein"><?= $t['bouton_publier'] ?></button>
            </form>

        </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
