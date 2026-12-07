# CareerPulse

CareerPulse est une application PHP/MySQL pour découvrir des formations et des offres professionnelles. Le projet propose un espace étudiant et un back-office réservé aux administrateurs.

## Fonctionnalités

- **Étudiant** : inscription avec consentement, connexion, profil, quiz de niveau, formations, offres et offres favorites.
- **Offres** : recherche et filtres par type, région, mode de travail et statut ; ajout facultatif du logo d’entreprise.
- **Progression** : preuves de fin de formation vérifiées par un administrateur, points, badges de raretés différentes, coupons et boutique d’avatars/cadres.
- **Administration** : gestion des formations, catégories, comptes, offres, types d’offres et validation des preuves, badges et points de gamification.
- **CareerPulse Match** : score de compatibilité simple entre le profil étudiant et chaque offre.

## Inscription aux formations (validation par l'administrateur)

- Quand un étudiant clique sur « S’inscrire », il envoie une **demande** (statut *en attente*). Il peut l'annuler tant qu'elle n'est pas traitée.
- Dans **Back-office > Gestion des formations**, la section « Demandes d’inscription » affiche chaque nouvelle demande, avec un badge de notification (barre latérale et cloche de l'en-tête). L'administrateur clique sur **Accepter** ou **Refuser**.
- L'étudiant ne suit la formation (et ne peut envoyer une preuve de fin) qu'une fois la demande **acceptée**. Après un refus, il peut refaire une demande.
- Base de données : tout est dans `database/formation.sql` (table `course_enrollments` avec `status` et `decided_at`). Réimportez ce fichier dans phpMyAdmin : sur une base existante, les inscriptions déjà présentes restent acceptées.

## Règles métier du module Offres

- Une offre doit avoir un titre, une entreprise, une ville, une description, un mode de travail valide et un type actif.
- Une même entreprise ne peut pas créer deux offres portant le même titre.
- Une date limite doit être valide. Une offre publiée ne peut pas avoir une date déjà passée ; une offre publiée dont la date est dépassée est clôturée automatiquement.
- Le catalogue public affiche uniquement les offres publiées, non expirées et rattachées à un type actif.
- Les noms des types sont uniques. Un type lié à une offre ne peut pas être supprimé ; un type avec des offres publiées ne peut pas être désactivé.
- Un étudiant connecté peut ajouter une offre à ses favoris une seule fois, puis la retirer.
- Le logo est facultatif ; seuls les fichiers PNG, JPG et WebP de 2 Mo maximum sont acceptés. L’administrateur peut le remplacer ou le supprimer.
- Le score CareerPulse Match est calculé avec les compétences (50 points), la filière et l’objectif (30 points), puis le niveau du quiz s’il apparaît dans les critères de l’offre (20 points). Les éléments correspondants sont affichés avec le score.

Ces règles sont vérifiées côté serveur dans `app/Controllers/Admin/OfferController.php`, `OfferTypeController.php`, `app/Controllers/OfferController.php` et `OfferQueries.php`.

## Installation locale

1. Placez le dossier du projet (avec `app`, `config` et `database`) où vous le souhaitez.
2. Démarrez **MySQL** dans XAMPP.
3. Dans phpMyAdmin, sélectionnez l’onglet **Importer** et importez `database/formation.sql`. Ce fichier contient le schéma complet et les données de démonstration, y compris la boutique.
4. Vérifiez `config/database.php` : base `formation`, hôte `localhost`, utilisateur `root` et mot de passe vide (réglages XAMPP par défaut).
5. Lancez `Lancer_CareerPulse.bat`, puis ouvrez [http://localhost:8000](http://localhost:8000).

Si la base `formation` existe déjà, sélectionnez-la dans phpMyAdmin et importez `database/migration_gamification.sql` pour ajouter les preuves, ajustements de points, badges admin, achats boutique, avatars et Pass boutique légendaire sans supprimer les données existantes.

MySQL doit rester démarré pendant l’utilisation du site.

## Organisation du projet

Le fichier `index.php`, à la racine du projet, charge l’application et transmet chaque demande au contrôleur correspondant. Le dossier `app` contient uniquement les trois parties MVC : contrôleurs, modèles et vues.

```text
app/
├── Controllers/    logique des pages et actions
├── Models/         classes des données (CourseModel, OfferModel, OfferTypeModel…)
└── Views/          pages, éléments d’interface et ressources visuelles
index.php           point d’entrée unique du site
config/             paramètres, démarrage, routes et services communs
  Core/              fichiers techniques partagés
  Docs/              notices des composants utilisés
database/           formation.sql, schéma complet pour une nouvelle installation
```

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@careerpulse.test` | `Admin@1234` |
| Étudiant | `etudiant@careerpulse.test` | `User@1234` |

Ces comptes sont destinés aux essais locaux. Changez leurs mots de passe avant toute mise en ligne.
