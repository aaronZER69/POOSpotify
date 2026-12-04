# Projet Spotify (TP POO - BUT MMI, phase 4)

Application PHP orientée objet construite à partir du diagramme de classes de la phase 3.

> README provisoire : il sera complété à la fin du projet (chargement des données, exécution, tests).

## Prérequis
- PHP 8.1 ou plus (testé avec PHP 8.3)
- PHPUnit 9.6 (via Composer ou via le paquet système)

## Organisation des fichiers
```
projet-spotify/
├── src/
│   └── Models/        6 classes métier du diagramme UML
├── data/
│   └── donnees_test.php
├── tests/             tests PHPUnit et bootstrap
├── public/
│   └── index.php      démonstration
├── docs/              conventions et journal du travail avec l'IA
├── autoload.php       chargement automatique des classes sans Composer
├── composer.json
├── phpunit.xml
└── .gitignore
```
Les conventions de nommage sont décrites dans `docs/conventions.md`. L'application et les tests utilisent `autoload.php` ; Composer peut aussi générer son propre autoloader.
