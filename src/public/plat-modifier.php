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

// On récupère l'id du plat : dans l'URL au départ (plat-modifier.php?id=3), puis dans le formulaire
$id = 0;
if (isset($_GET["id"])) {
    $id = (int) $_GET["id"];
}
if (isset($_POST["id"])) {
    $id = (int) $_POST["id"];
}

$plat = $platManager->trouverParId($id);

// Le plat n'existe pas
if ($plat === null) {
    header('Location: profil.php');
    exit();
}

// Vérifie les droits : seuls la personne qui a publié le plat et l'admin peuvent le modifier
$estAdmin = ($_SESSION['role'] ?? '') === 'admin';

if (!$plat->appartientA($_SESSION['user_id']) && !$estAdmin) {
    // Refuse l'accès avec une erreur 403 Forbidden
    http_response_code(403);
    exit();
}

// Les 7 prochains jours, à partir d'aujourd'hui (comme pour l'ajout)
$nomsDesJours = [$t['lundi'], $t['mardi'], $t['mercredi'], $t['jeudi'], $t['vendredi'], $t['samedi'], $t['dimanche']];

$jours = [];
for ($i = 0; $i < 7; $i++) {
    $date = new DateTime("+$i day");
    $jours[$date->format('Y-m-d')] = $nomsDesJours[$date->format('N') - 1] . ' ' . $date->format('d.m');
}

// Si le plat est prévu pour un autre jour (ex. une date passée), on garde aussi ce jour dans la liste
if (!array_key_exists($plat->getDateDeDisponibilite(), $jours)) {
    $dateDuPlat = new DateTime($plat->getDateDeDisponibilite());
    $jours[$plat->getDateDeDisponibilite()] = $nomsDesJours[$dateDuPlat->format('N') - 1] . ' ' . $dateDuPlat->format('d.m');
}

// Les ids des étiquettes qui existent (pour vérifier ce qui est envoyé)
$idsValides = [];
foreach ($etiquettes as $etiquette) {
    $idsValides[] = $etiquette->getId();
}

// Valeurs du formulaire : au départ, celles du plat (formulaire pré-rempli)
$nomDuPlat = $plat->getNom();
$description = $plat->getDescription();
$portions = $plat->getNombreDePortion();
$jour = $plat->getDateDeDisponibilite();
$idsEtiquettes = [];
foreach ($etiquetteManager->trouverParPlat($plat->getId()) as $etiquette) {
    $idsEtiquettes[] = $etiquette->getId();
}

$erreurs = [];

// Gère la soumission du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // On récupère les données du formulaire
    $nomDuPlat = trim($_POST["nom_du_plat"]);
    $description = trim($_POST["description"]);
    $portions = (int) $_POST["portions"];
    $jour = $_POST["jour"];
    $idsEtiquettes = array_map('intval', $_POST["etiquettes"] ?? []);

    // On valide les données (comme pour l'ajout)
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

    // Nouvelle photo facultative : on la vérifie seulement si un fichier a été choisi
    if (photoChoisie("photo")) {
        $erreurPhoto = verifierPhoto("photo");
        if ($erreurPhoto != "") {
            $erreurs[] = $t[$erreurPhoto];
        }
    }

    // S'il n'y a aucune erreur, on enregistre les modifications
    if (empty($erreurs)) {
        // On garde l'ancienne photo, sauf si une nouvelle a été envoyée
        $photo = $plat->getPhoto();
        if (photoChoisie("photo")) {
            $photo = enregistrerPhoto("photo", "plats");
            supprimerPhoto($plat->getPhoto());
        }

        // Même id et même propriétaire : seules les infos du formulaire changent
        $platModifie = new Plat($plat->getId(), $nomDuPlat, $description, $photo, $portions, $jour, $plat->getIdUtilisateur());
        $platManager->modifier($platModifie);

        // Les étiquettes : on enlève les anciennes, puis on ajoute celles cochées
        $etiquetteManager->supprimerDuPlat($plat->getId());
        foreach ($idsEtiquettes as $idEtiquette) {
            $etiquetteManager->ajouterAuPlat($plat->getId(), $idEtiquette);
        }

        header('Location: profil.php?message=modifie');
        exit();
    }
}

// On affiche la photo actuelle seulement si elle existe vraiment sur le serveur
$photoExiste = $plat->getPhoto() !== null && file_exists(__DIR__ . "/" . $plat->getPhoto());

$titre = $t['modifier_onglet'] . " – Tasty Home";
$pageActive = "profil";
require __DIR__ . '/../includes/header.php';
?>

    <main>
        <h1 class="page-titre"><?= $t['modifier_titre_1'] ?><br><span class="rouge"><?= $t['modifier_titre_2'] ?></span></h1>

        <section class="formulaire">

            <?php if (!empty($erreurs)) { ?>
                <ul class="message message-erreur">
                    <?php foreach ($erreurs as $erreur) { ?>
                        <li><?= htmlspecialchars($erreur) ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>

            <!-- enctype="multipart/form-data" est obligatoire pour envoyer un fichier -->
            <form action="plat-modifier.php" method="POST" enctype="multipart/form-data">

                <!-- L'id du plat à modifier (caché) -->
                <input type="hidden" name="id" value="<?= $plat->getId() ?>">

                <div class="champ">
                    <label for="nom_du_plat"><?= $t['champ_nom_plat'] ?></label>
                    <input type="text" id="nom_du_plat" name="nom_du_plat" value="<?= htmlspecialchars($nomDuPlat) ?>" maxlength="100" required>
                </div>

                <div class="champ">
                    <label for="description"><?= $t['champ_description'] ?></label>
                    <textarea id="description" name="description" rows="4" required><?= htmlspecialchars($description) ?></textarea>
                </div>

                <div class="champ">
                    <label for="photo"><?= $t['champ_photo_remplacer'] ?></label>
                    <?php if ($photoExiste) { ?>
                        <img class="photo-actuelle" src="/<?= htmlspecialchars($plat->getPhoto()) ?>" alt="<?= htmlspecialchars($plat->getNom()) ?>">
                    <?php } ?>
                    <!-- Le vrai champ fichier est caché : on clique sur la zone en pointillés (son <label>) -->
                    <input type="file" id="photo" name="photo" class="input-photo" accept=".jpg,.jpeg,.png,.webp">
                    <label for="photo" class="zone-photo">
                        <span class="zone-photo-titre"><?= $t['zone_photo_changer'] ?></span>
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

                <div class="boutons-formulaire">
                    <button type="submit" class="bouton bouton-plein"><?= $t['bouton_enregistrer'] ?></button>
                    <a href="profil.php" class="bouton bouton-contour"><?= $t['bouton_annuler'] ?></a>
                </div>
            </form>

        </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
