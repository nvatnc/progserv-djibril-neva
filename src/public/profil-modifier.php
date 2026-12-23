<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/photos.php';

// Page réservée aux personnes connectées
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit();
}

$utilisateurManager = new UtilisateurManager();

// L'utilisateur connecté : on ne peut modifier que son propre profil (son id est dans la session)
$utilisateur = $utilisateurManager->trouverParId($_SESSION['user_id']);

// Valeurs du formulaire : au départ, celles du profil (formulaire pré-rempli)
$prenom = $utilisateur->getPrenom();
$nom = $utilisateur->getNom();
$telephone = $utilisateur->getNumeroDeTelephone();

$erreurs = [];

// Gère la soumission du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // On récupère les données du formulaire
    $prenom = trim($_POST["prenom"]);
    $nom = trim($_POST["nom"]);
    $telephone = trim($_POST["telephone"]);

    // On valide les données
    if (empty($prenom)) {
        $erreurs[] = $t['erreur_prenom'];
    }

    if (empty($nom)) {
        $erreurs[] = $t['erreur_nom'];
    }

    // Le numéro ne doit pas être déjà utilisé par quelqu'un d'autre
    $autreUtilisateur = $utilisateurManager->trouverParTelephone($telephone);
    if (empty($telephone)) {
        $erreurs[] = $t['erreur_telephone'];
    } elseif ($autreUtilisateur !== null && $autreUtilisateur->getId() != $utilisateur->getId()) {
        $erreurs[] = $t['erreur_telephone_existe'];
    }

    // La photo est facultative : on la vérifie seulement si un fichier a été choisi
    if (photoChoisie("photo")) {
        $erreurPhoto = verifierPhoto("photo");
        if ($erreurPhoto != "") {
            $erreurs[] = $t[$erreurPhoto];
        }
    }

    // S'il n'y a aucune erreur, on enregistre les modifications
    if (empty($erreurs)) {
        // On garde l'ancienne photo, sauf si une nouvelle a été envoyée
        $photo = $utilisateur->getPhotoDeProfil();
        if (photoChoisie("photo")) {
            $photo = enregistrerPhoto("photo", "profils");

            // On supprime l'ancienne photo (mais jamais l'avatar par défaut, partagé par tout le monde)
            if ($utilisateur->getPhotoDeProfil() != "assets/img/avatar-defaut.png") {
                supprimerPhoto($utilisateur->getPhotoDeProfil());
            }
        }

        // L'e-mail, le mot de passe, l'école et le rôle ne changent pas
        $utilisateurModifie = new Utilisateur(
            $utilisateur->getId(),
            $prenom,
            $nom,
            $utilisateur->getEmail(),
            $utilisateur->getMotDePasse(),
            $photo,
            $telephone,
            $utilisateur->getIdEcole(),
            $utilisateur->getRole()
        );
        $utilisateurManager->modifier($utilisateurModifie);

        // Le prénom affiché dans le menu vient de la session : on le met à jour
        $_SESSION['prenom'] = $prenom;

        header('Location: profil.php?message=profil');
        exit();
    }
}

$titre = $t['profil_modifier_onglet'] . " – Tasty Home";
$pageActive = "profil";
require __DIR__ . '/../includes/header.php';
?>

    <main>
        <h1 class="page-titre"><?= $t['profil_modifier_titre_1'] ?><br><span class="rouge"><?= $t['profil_modifier_titre_2'] ?></span></h1>

        <section class="formulaire">

            <?php if (!empty($erreurs)) { ?>
                <ul class="message message-erreur">
                    <?php foreach ($erreurs as $erreur) { ?>
                        <li><?= htmlspecialchars($erreur) ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>

            <!-- enctype="multipart/form-data" est obligatoire pour envoyer un fichier -->
            <form action="profil-modifier.php" method="POST" enctype="multipart/form-data">

                <div class="champ">
                    <label for="prenom"><?= $t['champ_prenom'] ?></label>
                    <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($prenom) ?>" required>
                </div>

                <div class="champ">
                    <label for="nom"><?= $t['champ_nom'] ?></label>
                    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>" required>
                </div>

                <div class="champ">
                    <label for="telephone"><?= $t['champ_telephone'] ?></label>
                    <input type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($telephone) ?>" required>
                </div>

                <div class="champ">
                    <label for="photo"><?= $t['champ_photo_profil'] ?></label>
                    <!-- Le vrai champ fichier est caché : on clique sur la zone en pointillés (son <label>) -->
                    <input type="file" id="photo" name="photo" class="input-photo" accept=".jpg,.jpeg,.png,.webp">
                    <label for="photo" class="zone-photo">
                        <span class="zone-photo-titre"><?= $t['zone_photo_ajouter'] ?></span>
                        <span class="zone-photo-info"><?= $t['zone_photo_info'] ?></span>
                    </label>
                </div>

                <p class="info"><?= $t['profil_email_info'] ?></p>

                <div class="boutons-formulaire">
                    <button type="submit" class="bouton bouton-plein"><?= $t['bouton_enregistrer'] ?></button>
                    <a href="profil.php" class="bouton bouton-contour"><?= $t['bouton_annuler'] ?></a>
                </div>
            </form>

        </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
