# Tasty Home

**Tasty Home** est une application web d'entraide entre étudiant·e·s des hautes écoles vaudoises (HEIG-VD, EPFL, UNIL). Les étudiant·e·s qui cuisinent peuvent **donner gratuitement** leurs plats faits maison à d'autres étudiant·e·s, pour réduire le gaspillage et créer de l'entraide.

Projet réalisé dans le cadre du cours **ProgServ2** à la [HEIG-VD](https://heig-vd.ch).

- 🌐 **Application en ligne** : <https://tastyhome.bikenb.ch/>
- 📄 **Cahier des charges** : [`cahierdescharges.md`](cahierdescharges.md)
- 🗂️ **Schémas de la base de données** : [`schemas/MCDMLD.png`](schemas/MCDMLD.png)

## Équipe

- Djibril Dieye
- Neva Tunca

## Table des matières

- [Fonctionnalités](#fonctionnalités)
- [Technologies](#technologies)
- [Structure du projet](#structure-du-projet)
- [Base de données](#base-de-données)
- [Programmation orientée objet](#programmation-orientée-objet)
- [Sécurité](#sécurité)
- [Gestion multilingue (i18n)](#gestion-multilingue-i18n)
- [Lancer le projet en local](#lancer-le-projet-en-local)
- [Déploiement sur Infomaniak](#déploiement-sur-infomaniak)
- [Avancement du projet](#avancement-du-projet)
- [Utilisation de l'IA](#utilisation-de-lia)

## Fonctionnalités

### Réalisées

| Page | Description |
| --- | --- |
| **Accueil** (`index.php`) | Présentation de l'application, liste des écoles lue depuis la base de données, boutons « Je veux un plat » et « Je donne un plat ». |
| **Plats disponibles** (`plats.php`) | Onglets des 7 jours de la semaine, cartes des plats du jour choisi (photo, nom, école et cuisinier·ère, portions) et filtres combinables par étiquettes et par école. |
| **Détail d'un plat** (`plat.php?id=…`) | Photo, cuisinier·ère et école, description, date de disponibilité, portions restantes, étiquettes et bouton **« Contacter sur WhatsApp »**. |
| **Inscription** (`inscription.php`) | Création de compte avec validation des champs, adresse e-mail d'école obligatoire (@heig-vd.ch, @epfl.ch, @unil.ch) et mot de passe haché. |
| **Langue FR / EN** | Toutes les pages sont disponibles en français et en anglais. Le choix est mémorisé dans un cookie. |

### À venir

- Connexion et déconnexion (sessions)
- Profil de l'utilisateur·trice et liste de ses plats
- Ajout, modification et suppression de ses propres plats
- Envoi d'e-mails

## Technologies

- **PHP 8** (programmation orientée objet, PDO)
- **MariaDB / MySQL**
- **HTML / CSS** (sans framework, d'après la maquette Figma)
- **Docker Compose** pour le développement : Apache, MariaDB, phpMyAdmin, Mailpit
- **Infomaniak** pour l'hébergement

## Structure du projet

Seul le dossier `src/public/` est accessible depuis le navigateur. Les classes, la configuration et les traductions sont en dehors, donc impossibles à ouvrir avec une URL.

```text
progserv-djibril-neva/
├── db/
│   ├── schema.sql            # Création des tables (MPD)
│   └── insert.sql            # Données de départ (écoles, catégories, étiquettes, données de test)
├── schemas/
│   └── MCDMLD.png            # Modèles conceptuel et logique
├── src/
│   ├── config/               # PRIVÉ
│   │   ├── database.ini          # Identifiants de la base (jamais versionné)
│   │   └── database.ini.example  # Modèle à copier
│   ├── classes/              # PRIVÉ : classes PHP (POO)
│   │   ├── Database.php
│   │   ├── Manager.php
│   │   ├── Ecole.php          + EcoleManager.php
│   │   ├── Plat.php           + PlatManager.php
│   │   ├── Utilisateur.php    + UtilisateurManager.php
│   │   └── Etiquette.php      + EtiquetteManager.php
│   ├── includes/             # PRIVÉ : fichiers communs à toutes les pages
│   │   ├── bootstrap.php         # Chargement des classes et de la langue
│   │   ├── translations.php      # Textes en français et en anglais
│   │   ├── header.php            # En-tête et menu
│   │   └── footer.php
│   └── public/               # PUBLIC : les pages du site
│       ├── index.php
│       ├── plats.php
│       ├── plat.php
│       ├── inscription.php
│       └── assets/
│           ├── css/style.css
│           └── img/
├── cahierdescharges.md
├── compose.yaml
└── README.md
```

## Base de données

La base contient 6 tables :

| Table | Rôle |
| --- | --- |
| `ecoles` | Les écoles (HEIG-VD, EPFL, UNIL). |
| `utilisateurs` | Les comptes : prénom, nom, e-mail d'école, mot de passe haché, photo, numéro WhatsApp et école. |
| `plats` | Les plats proposés : nom, description, photo, nombre de portions, date de disponibilité et cuisinier·ère. |
| `categories` | Les groupes d'étiquettes (« Type de plat », « Ingrédients »). |
| `etiquettes` | Les étiquettes utilisées pour les filtres (Boeuf, Poulet, Végétarien, Gluten, Lactose…). |
| `plats_etiquettes` | Table de liaison : un plat peut avoir plusieurs étiquettes. |

Le MCD et le MLD sont dans [`schemas/MCDMLD.png`](schemas/MCDMLD.png), et le MPD dans [`db/schema.sql`](db/schema.sql).

## Programmation orientée objet

Le code est organisé en classes, chargées automatiquement par `src/includes/bootstrap.php` (autoloader).

| Classe | Rôle |
| --- | --- |
| `Database` | Crée la connexion PDO **une seule fois** (propriété `static`) à partir de `config/database.ini`. |
| `Manager` | Classe **abstraite** parente de tous les managers. Elle récupère la connexion, et les managers en **héritent**. |
| `Ecole`, `Plat`, `Utilisateur`, `Etiquette` | Représentent une ligne de la base : attributs `private`, constructeur et getters (**encapsulation**). |
| `EcoleManager`, `PlatManager`, `UtilisateurManager`, `EtiquetteManager` | Contiennent **toutes les requêtes SQL** : chercher, ajouter, modifier, supprimer. |

Les pages ne contiennent aucune requête SQL. Elles appellent les managers, par exemple :

```php
require __DIR__ . '/../includes/bootstrap.php';

$platManager = new PlatManager();
$plats = $platManager->trouverParDate('2026-12-01');
```

## Sécurité

| Attaque | Protection |
| --- | --- |
| **Injection SQL** | Toutes les requêtes sont **préparées** avec des paramètres nommés et `bindValue()`. |
| **XSS** | Toutes les données affichées (formulaire, base de données, URL) passent par `htmlspecialchars()`. |
| **Mots de passe** | Hachés avec `password_hash()` avant d'être enregistrés, jamais stockés en clair. |
| **Données invalides** | Validation côté serveur : champs obligatoires, format de l'e-mail (`filter_var`), domaine d'école, longueur du mot de passe, e-mail et numéro uniques, nombre de portions positif. |
| **Fichiers sensibles** | `config/database.ini` est en dehors de `public/` et n'est pas versionné (`.gitignore`). |
| **Cookie de langue** | Sa valeur est vérifiée avec `array_key_exists()` : seules `fr` et `en` sont acceptées. |

Exemple de requête préparée :

```php
$sql = "SELECT * FROM utilisateurs WHERE email = :email";
$stmt = $this->pdo->prepare($sql);
$stmt->bindValue(':email', $email);
$stmt->execute();
```

## Gestion multilingue (i18n)

- Tous les textes de l'interface sont dans `src/includes/translations.php`, avec un tableau `fr` et un tableau `en` qui ont les mêmes clés.
- Les boutons **FR / EN** du menu envoient la langue choisie en POST. Elle est enregistrée dans un cookie `language` pendant 30 jours avec `setcookie()`, puis la page est rechargée.
- À chaque page, `bootstrap.php` lit `$_COOKIE['language']`. La langue par défaut est le français.
- Dans les pages, les textes sont affichés avec `$t['cle']`, par exemple `<?= $t['menu_plats'] ?>`.

Les contenus de la base de données (noms des plats, des écoles et des étiquettes) ne sont pas traduits : seule l'interface l'est.

## Lancer le projet en local

**Prérequis** : [Docker Desktop](https://www.docker.com/products/docker-desktop/) et [Visual Studio Code](https://code.visualstudio.com/).

1. Cloner le dépôt et l'ouvrir dans Visual Studio Code.
2. Créer le fichier de configuration à partir du modèle :

   ```bash
   cp src/config/database.ini.example src/config/database.ini
   ```

3. Démarrer les services :

   ```bash
   docker compose up -d
   ```

4. Ouvrir phpMyAdmin sur <http://localhost:9090> (utilisateur `username`, mot de passe `password`), sélectionner la base `my_database`, puis importer `db/schema.sql` et ensuite `db/insert.sql`.
5. Ouvrir l'application sur <http://localhost:8080>.

| Service | Adresse |
| --- | --- |
| Application | <http://localhost:8080> |
| phpMyAdmin | <http://localhost:9090> |
| Mailpit (e-mails de test) | <http://localhost:8025> |

Pour arrêter les services : `docker compose down`.

> Les plats de test ont des dates fixes. Pour les voir dans les onglets de la semaine en cours, on peut décaler leurs dates dans phpMyAdmin, par exemple :
> `UPDATE plats SET date_de_disponibilite = DATE_ADD(date_de_disponibilite, INTERVAL 7 DAY);`

## Déploiement sur Infomaniak

L'application est déployée sur <https://tastyhome.bikenb.ch/>.

1. **Base de données** : dans le Manager Infomaniak, créer la base MariaDB et un utilisateur, puis donner à cet utilisateur les droits sur la base.
2. **Tables** : dans phpMyAdmin, sélectionner la base, puis importer `db/schema.sql` (sans la ligne `USE my_database;`, car la base porte un autre nom) et `db/insert.sql`.
3. **Fichiers** : se connecter en SFTP (par exemple avec FileZilla) et envoyer `src/classes/`, `src/config/`, `src/includes/` et `src/public/` dans le dossier du site (`sites/tastyhome.bikenb.ch/`).
4. **Configuration** : sur le serveur, remplir `config/database.ini` avec les identifiants Infomaniak (hôte, nom de la base, utilisateur, mot de passe). Ce fichier n'est jamais versionné.
5. **Dossier du site** : dans le Manager, menu « Avancé » du site, définir l'emplacement du site sur `/sites/tastyhome.bikenb.ch/public`, pour que seul ce dossier soit accessible depuis Internet.

**Vérification** : <https://tastyhome.bikenb.ch/> affiche la page d'accueil avec les écoles lues depuis la base, et <https://tastyhome.bikenb.ch/config/database.ini> renvoie une erreur 404.

## Avancement du projet

| # | Critère | État |
| --- | --- | --- |
| 1 | Cahier des charges | ✅ |
| 2 | Maquette (Figma) | ✅ |
| 3 | MCD, MLD et MPD | ✅ |
| 4 | Déploiement sur Infomaniak | ✅ |
| 5 | Programmation orientée objet | ✅ |
| 6 | Sécurité (injection SQL, XSS) | ✅ |
| 7 | Gestion multilingue (i18n) | ✅ |
| 8 | Sessions, authentification et autorisation | ✅ |
| 9 | Envoi d'e-mails | ✅ |

## Utilisation de l'IA

- Mise en page du cahier des charges
- Aide sur l'avancement du projet : éclaircissement des différents sujets
- Aide à la maquette
- Aide sur l'ensemble du projet notamment à la mise en place de la structure POO, de la sécurité, de la gestion multilingue et des pages (Claude). Le code a ensuite été relu afin d'être adapté au cours et testé par l'équipe
