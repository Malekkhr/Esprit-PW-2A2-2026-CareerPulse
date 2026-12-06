# CareerPulse

CareerPulse est une application PHP/MySQL pour découvrir des formations et des offres professionnelles. Le projet propose un espace étudiant et un back-office réservé aux administrateurs.

## Fonctionnalités

- **Étudiant** : inscription avec consentement, connexion, profil, quiz de niveau, formations, offres et offres favorites.
- **Offres** : recherche et filtres par type, région, mode de travail et statut ; ajout facultatif du logo d’entreprise.
- **Progression** : points, badges et récompenses après la validation de formations.
- **Administration** : gestion des formations, catégories, comptes, offres et types d’offres.

## Installation locale

1. Placez le dossier du projet (avec `app`, `config` et `database`) où vous le souhaitez.
2. Démarrez **MySQL** dans XAMPP.
3. Dans phpMyAdmin, sélectionnez l’onglet **Importer** et importez `database/formation.sql`. Ce fichier contient le schéma complet et les données de démonstration.
4. Vérifiez `config/database.php` : base `formation`, hôte `localhost`, utilisateur `root` et mot de passe vide (réglages XAMPP par défaut).
5. Lancez `Lancer_CareerPulse.bat`, puis ouvrez [http://localhost:8000](http://localhost:8000).

Si la base `formation` existe déjà avec une ancienne structure, sauvegardez vos données. Pour une installation propre, supprimez cette base dans phpMyAdmin, recréez-la en important `database/formation.sql`, puis relancez le site.

MySQL doit rester démarré pendant l’utilisation du site.

## Organisation du projet

Le point d’entrée `app/index.php` charge l’application et transmet chaque demande au contrôleur correspondant.

```text
app/
├── Controllers/    logique des pages et actions
├── Models/         classes des données (CourseModel, OfferModel, OfferTypeModel…)
├── Views/          pages, éléments d’interface et ressources visuelles
└── index.php       point d’entrée unique du site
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
