<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/mail.php';

// Déjà connecté ? Pas besoin de créer un compte
if (isset($_SESSION['user_id'])) {
    header('Location: profil.php');
    exit();
}

$ecoleManager = new EcoleManager();
$utilisateurManager = new UtilisateurManager();
$ecoles = $ecoleManager->trouverToutes();

// Seules les adresses e-mail de ces écoles sont acceptées
// Chaque nom de domaine est associé au nom de son école (comme dans la table ecoles)
$domainesAutorises = [
    "heig-vd.ch" => "HEIG-VD",
    "epfl.ch" => "EPFL",
    "unil.ch" => "UNIL",
];

// Valeurs du formulaire (vides au départ)
$prenom = "";
$nom = "";
$email = "";
$telephone = "";
$idEcole = 0;

$erreurs = [];
$compteCree = false;
$emailEnvoye = false;

// Gère la soumission du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // On récupère les données du formulaire
    $prenom = trim($_POST["prenom"]);
    $nom = trim($_POST["nom"]);
    $email = trim($_POST["email"]);
    $telephone = trim($_POST["telephone"]);
    $idEcole = (int) $_POST["ecole"];
    $motDePasse = $_POST["mot_de_passe"];
    $confirmation = $_POST["confirmation"];

    // On valide les données
    if (empty($prenom)) {
        $erreurs[] = $t['erreur_prenom'];
    }

    if (empty($nom)) {
        $erreurs[] = $t['erreur_nom'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = $t['erreur_email'];
    } else {
        // On récupère ce qu'il y a après le @ (ex. "heig-vd.ch")
        $morceaux = explode("@", $email);
        $domaine = $morceaux[1];

        if (!array_key_exists($domaine, $domainesAutorises)) {
            $erreurs[] = $t['erreur_email_ecole'];
        } elseif ($utilisateurManager->trouverParEmail($email) !== null) {
            $erreurs[] = $t['erreur_email_existe'];
        }
    }

    if (empty($telephone)) {
        $erreurs[] = $t['erreur_telephone'];
    } elseif ($utilisateurManager->trouverParTelephone($telephone) !== null) {
        $erreurs[] = $t['erreur_telephone_existe'];
    }

    $ecole = $ecoleManager->trouverParId($idEcole);

    if ($ecole === null) {
        $erreurs[] = $t['erreur_ecole'];
    } elseif (isset($domaine) && array_key_exists($domaine, $domainesAutorises) && $ecole->getNom() != $domainesAutorises[$domaine]) {
        // L'école choisie doit être celle de l'adresse e-mail (ex. @heig-vd.ch → HEIG-VD)
        $erreurs[] = $t['erreur_ecole_email'];
    }

    if (strlen($motDePasse) < 8) {
        $erreurs[] = $t['erreur_mot_de_passe'];
    } elseif ($motDePasse != $confirmation) {
        $erreurs[] = $t['erreur_confirmation'];
    }

    // S'il n'y a aucune erreur, on crée le compte
    if (empty($erreurs)) {
        // On hache le mot de passe : il n'est jamais enregistré en clair
        $motDePasseHache = password_hash($motDePasse, PASSWORD_DEFAULT);

        $utilisateur = new Utilisateur(
            null,
            $prenom,
            $nom,
            $email,
            $motDePasseHache,
            "assets/img/avatar-defaut.png",
            $telephone,
            $idEcole
        );
        $utilisateurManager->ajouter($utilisateur);

        $compteCree = true;

        // On envoie un e-mail de bienvenue (le compte est créé même si l'envoi échoue)
        $sujet = $t['email_bienvenue_sujet'];
        $corpsHtml = "<h1>" . $t['email_bienvenue_titre'] . " " . htmlspecialchars($prenom) . " !</h1>"
            . "<p>" . $t['email_bienvenue_texte'] . "</p>"
            . "<p>" . $t['email_bienvenue_signature'] . "</p>";
        $corpsTexte = $t['email_bienvenue_titre'] . " " . $prenom . " !\n\n"
            . $t['email_bienvenue_texte'] . "\n\n"
            . $t['email_bienvenue_signature'];

        $emailEnvoye = envoyerEmail($email, $prenom . " " . $nom, $sujet, $corpsHtml, $corpsTexte);
    }
}

$titre = $t['inscription_onglet'] . " – Tasty Home";
$pageActive = "inscription";
require __DIR__ . '/../includes/header.php';
?>

    <main>
        <h1 class="page-titre"><?= $t['inscription_titre_1'] ?><br><span class="rouge"><?= $t['inscription_titre_2'] ?></span></h1>

        <section class="formulaire">

            <?php if ($compteCree) { ?>

                <p class="message">
                    <?= $t['compte_cree'] ?> <?= htmlspecialchars($prenom) ?> !
                    <?php if ($emailEnvoye) { ?>
                        <br><?= $t['email_bienvenue_envoye'] ?>
                    <?php } ?>
                </p>
                <a href="connexion.php" class="bouton bouton-plein"><?= $t['bouton_me_connecter'] ?></a>

            <?php } else { ?>

                <?php if (!empty($erreurs)) { ?>
                    <ul class="message message-erreur">
                        <?php foreach ($erreurs as $erreur) { ?>
                            <li><?= htmlspecialchars($erreur) ?></li>
                        <?php } ?>
                    </ul>
                <?php } ?>

                <form action="inscription.php" method="POST">

                    <div class="champ">
                        <label for="prenom"><?= $t['champ_prenom'] ?></label>
                        <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($prenom) ?>" required>
                    </div>

                    <div class="champ">
                        <label for="nom"><?= $t['champ_nom'] ?></label>
                        <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>" required>
                    </div>

                    <div class="champ">
                        <label for="email"><?= $t['champ_email'] ?></label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="prenom.nom@heig-vd.ch" required>
                    </div>

                    <div class="champ">
                        <label for="telephone"><?= $t['champ_telephone'] ?></label>
                        <input type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($telephone) ?>" placeholder="079 123 45 67" required>
                    </div>

                    <div class="champ">
                        <label for="ecole"><?= $t['champ_ecole'] ?></label>
                        <select id="ecole" name="ecole" required>
                            <option value=""><?= $t['choisir_ecole'] ?></option>
                            <?php foreach ($ecoles as $ecole) { ?>
                                <option value="<?= $ecole->getId() ?>" <?php if ($ecole->getId() == $idEcole) { ?>selected<?php } ?>>
                                    <?= htmlspecialchars($ecole->getNom()) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="champ">
                        <label for="mot_de_passe"><?= $t['champ_mot_de_passe'] ?></label>
                        <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" required>
                    </div>

                    <div class="champ">
                        <label for="confirmation"><?= $t['champ_confirmation'] ?></label>
                        <input type="password" id="confirmation" name="confirmation" minlength="8" required>
                    </div>

                    <button type="submit" class="bouton bouton-plein"><?= $t['bouton_creer_compte'] ?></button>
                </form>

            <?php } ?>

        </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
