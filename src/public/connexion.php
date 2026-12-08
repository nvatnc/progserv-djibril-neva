<?php
require __DIR__ . '/../includes/bootstrap.php';

// Déjà connecté ? On va directement à son profil
if (isset($_SESSION['user_id'])) {
    header('Location: profil.php');
    exit();
}

$utilisateurManager = new UtilisateurManager();

$email = "";
$erreur = "";

// Gère la soumission du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // On récupère les données du formulaire
    $email = trim($_POST["email"]);
    $motDePasse = $_POST["mot_de_passe"];

    // On cherche l'utilisateur avec cet e-mail
    $utilisateur = $utilisateurManager->trouverParEmail($email);

    // On vérifie le mot de passe
    if ($utilisateur !== null && password_verify($motDePasse, $utilisateur->getMotDePasse())) {
        // Authentification réussie : on stocke les infos dans la session
        $_SESSION['user_id'] = $utilisateur->getId();
        $_SESSION['prenom'] = $utilisateur->getPrenom();
        $_SESSION['role'] = $utilisateur->getRole();

        // On redirige vers les plats
        header('Location: plats.php');
        exit();
    } else {
        // Authentification échouée
        $erreur = $t['erreur_connexion'];
    }
}

$titre = $t['connexion_onglet'] . " – Tasty Home";
$pageActive = "connexion";
require __DIR__ . '/../includes/header.php';
?>

    <main>
        <h1 class="page-titre"><?= $t['connexion_titre_1'] ?><br><span class="rouge"><?= $t['connexion_titre_2'] ?></span></h1>

        <section class="formulaire">

            <?php if ($erreur != "") { ?>
                <p class="message message-erreur"><?= htmlspecialchars($erreur) ?></p>
            <?php } ?>

            <form action="connexion.php" method="POST">

                <div class="champ">
                    <label for="email"><?= $t['champ_email'] ?></label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
                </div>

                <div class="champ">
                    <label for="mot_de_passe"><?= $t['champ_mot_de_passe_connexion'] ?></label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required>
                </div>

                <button type="submit" class="bouton bouton-plein"><?= $t['bouton_connexion'] ?></button>
            </form>

            <p class="lien-bas"><?= $t['pas_de_compte'] ?> <a href="inscription.php"><?= $t['lien_inscription'] ?></a></p>

        </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
