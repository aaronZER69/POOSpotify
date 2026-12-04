# POOSpotify — projet de POO

Application pédagogique PHP inspirée d’un service de musique en streaming. Le projet met en pratique les classes, l’encapsulation, les associations UML, les exceptions et les tests automatisés. Il ne s’agit pas d’un service de streaming réel : les données et les paroles sont fictives, et la lecture est simulée en mémoire.

## Objectifs pédagogiques

- Traduire un diagramme de classes UML en classes PHP typées.
- Modéliser et synchroniser des associations entre objets.
- Appliquer les multiplicités et protéger la cohérence du modèle.
- Charger des tableaux associatifs comme un graphe d’objets.
- Vérifier le comportement avec PHPUnit.
- Présenter les objets métier dans une démonstration web simple.

## Architecture

```text
.
├── src/
│   ├── Models/                 Les six classes métier
│   └── Data/
│       └── ChargeurDonnees.php Construit les objets à partir des données
├── data/
│   └── donnees_test.php        Données fictives en tableaux associatifs
├── tests/                      Tests PHPUnit et bootstrap
├── public/
│   └── index.php               Démonstration web
├── docs/
│   ├── conventions.md          Conventions et audit UML/PHP
│   └── journal-ia.md           Historique des travaux et validations
├── autoload.php                Autoload local sans Composer
├── composer.json
├── composer.lock
└── phpunit.xml
```

## Les six classes métier

| Classe | Responsabilité |
|---|---|
| `Utilisateur` | Compte, authentification, recherche, likes, playlists et albums enregistrés. |
| `Abonnement` | Offre, prix, dates, renouvellement, résiliation et statut actif. |
| `Playlist` | Collection ordonnée de chansons, partage simulé et suppression. |
| `Chanson` | Informations d’une piste, paroles fictives, lecture simulée et artistes. |
| `Artiste` | Profil, chansons, albums publiés et statistiques. |
| `Album` | Sortie musicale, chansons, artistes, durée totale et utilisateurs associés. |

`ChargeurDonnees` est un service d’infrastructure dans `App\Data`, pas une septième classe métier.

## Associations UML

- **Utilisateur – Abonnement** : association 1–1. Chaque utilisateur et abonnement de la fixture sont reliés l’un à l’autre.
- **Utilisateur – Playlist** : un propriétaire obligatoire pour zéro à plusieurs playlists.
- **Utilisateur – Chanson** : likes 0..*–0..*, stockés du côté utilisateur dans le modèle actuel.
- **Utilisateur – Album** : 0..*–0..*, synchronisée des deux côtés. Le diagramme porte les libellés « enregistre » et « gère » sur cette relation ; leur interprétation comme une seule relation est un choix d’implémentation à confirmer avec l’enseignant.
- **Playlist – Chanson** : agrégation 0..*–0..*. La suppression de la playlist ne détruit pas les chansons.
- **Chanson – Artiste** : une chanson a au moins un artiste ; un artiste peut avoir plusieurs chansons.
- **Album – Chanson** : composition ; une chanson appartient à un seul album et un album doit contenir au moins une chanson.
- **Artiste – Album** : un album a au moins un artiste ; un artiste peut publier plusieurs albums.

L’audit détaillé des attributs, opérations, signatures, types et multiplicités est dans [docs/conventions.md](docs/conventions.md). Les adaptations PHP et les éventuels écarts d’interprétation y sont explicités.

## Prérequis

- PHP **8.1 ou plus** avec les extensions usuelles, dont `mbstring`, `dom` et `xml`.
- Composer 2 pour installer PHPUnit et ses dépendances.
- Un navigateur web pour consulter la démonstration.

## Installation

Depuis la racine du dépôt :

```bash
composer install
```

Le projet inclut un autoloader local dans `autoload.php` ; il peut charger les classes métier sans Composer. Composer est nécessaire pour exécuter PHPUnit.

## Tests

Lancer toute la suite :

```bash
./vendor/bin/phpunit -c phpunit.xml
```

Les tests couvrent les six classes, les associations, les règles de multiplicité, les erreurs attendues et le chargement des données fictives.

## Démonstration web

Démarrer le serveur PHP intégré depuis la racine :

```bash
php -S 127.0.0.1:8000 -t public
```

Ouvrir ensuite <http://127.0.0.1:8000/>. La page charge les objets par `ChargeurDonnees` et présente utilisateurs, abonnements, artistes, albums, durées, chansons, playlists et likes. Une séquence de lecture appelle les méthodes métier `jouer()` et `skipChanson()` ; aucun audio n’est diffusé.

## Données fictives

`data/donnees_test.php` fournit des tableaux associatifs avec quatre utilisateurs et abonnements, quatre playlists, dix chansons, quatre artistes et trois albums. Les associations y sont exprimées par identifiants. `App\Data\ChargeurDonnees::charger()` construit les instances dans l’ordre requis, relie les objets via les méthodes du modèle et rejette les références manquantes, doublons, abonnements partagés et albums incomplets avec une exception explicite.

Les mots de passe présents dans la fixture sont uniquement des exemples locaux. Ils ne doivent pas être réutilisés pour un compte réel.
