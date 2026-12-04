# Conventions et audit UML/PHP

## Conventions de code

- Classes : `PascalCase`, un fichier par classe.
- Attributs et méthodes : `camelCase`, noms issus du diagramme quand ils existent.
- Les fichiers PHP déclarent `strict_types=1` et utilisent des types explicites.
- Les erreurs de saisie et de données déclenchent des exceptions natives explicites.
- Les associations bidirectionnelles sont synchronisées par les méthodes de liaison des deux objets, sauf les relations volontairement unidirectionnelles signalées dans l'audit ci-dessous.
- Les tests PHPUnit sont nommés `NomDeClasseTest.php`, dans le namespace `Tests`.

## Namespaces et architecture

- `App\Models` : les six classes métier du diagramme.
- `App\Data\ChargeurDonnees` : construction du graphe d'objets à partir des tableaux de données ; ce n'est pas une classe métier.
- `Tests` : tests PHPUnit.
- `autoload.php` fournit un autoload local pour `App\`; Composer fournit les dépendances de développement et les tests.

## Audit des six classes par rapport au diagramme

| Classe | Attributs UML → PHP | Opérations UML → PHP | Multiplicités et associations | Conformité |
|---|---|---|---|---|
| **Utilisateur** | `idUtilisateur:int`, `pseudo:String`, `email:String`, `motDePasse:String` → mêmes noms, types PHP `int` / `string`. Ajouts : `abonnement`, `playlists`, `chansonsLikees`, `albums`. | `creerCompte(pseudo,email,motDePasse):void` → les informations sont fournies au constructeur ; `creerCompte(?Abonnement):void` valide le compte et lie l'offre. `seConnecter(email,motDePasse):boolean` est conservée. `modifierProfil(pseudo,email):void` est étendue par un mot de passe optionnel. `rechercher(motCle):List` reçoit aussi le catalogue et retourne un tableau. `lire`, `ajouterAuxLikes`, `creerPlaylist` sont présents. Ajouts : `enregistrerAlbum`, `retirerAlbum`, opérations de liaison, getters et validation. | Abonnement 1–1 ; playlist 1–0..* ; likes 0..*–0..* ; album 0..*–0..*. Les collections d'abonnement, playlists et albums sont navigables depuis l'utilisateur ; les likes ne le sont que depuis l'utilisateur en PHP. | **Partielle** : règles métier principales présentes ; navigation inverse des likes absente. La création de compte est répartie entre constructeur et `creerCompte()`. |
| **Abonnement** | `idAbonnement:int`, `typeOffre:String`, `prix:double`, `dateDebut:Date`, `dateFin:Date` → mêmes noms ; `double` devient `float`, `Date` devient `DateTimeImmutable`. Ajout : lien inverse nullable `utilisateur`. | `souscrire():void` reçoit `Utilisateur` pour établir l'association. `renouveler()` reçoit durée et date de référence optionnelle. `resilier()` reçoit une date optionnelle. `estActif():boolean` est bien une opération du diagramme et est implémentée comme `bool`. Ajouts : `detacherUtilisateur()` et getters. | Association 1–1, synchronisée ; un abonnement ne peut être souscrit que par un utilisateur. Des objets peuvent toutefois être temporairement non liés pendant leur construction. | **Conforme avec adaptations techniques** ; liaison complète lors de la création du compte / chargement. |
| **Playlist** | `idPlaylist:int`, `nom:String`, `disponibleHorsLigne:boolean` → mêmes noms en types PHP. Ajouts : `proprietaire`, `chansons`, indicateur d'état supprimé. | `ajouterChanson`, `supprimerChanson`, `partager():String`, `supprimer():void` sont présents. Ajouts : constructeur, générateur d'identifiants, accès à la chanson suivante, getters/setters et garde d'état. | Utilisateur–Playlist : propriétaire unique obligatoire, un utilisateur peut avoir plusieurs playlists. Agrégation Playlist–Chanson 0..*–0..* ; les chansons ne sont pas détruites avec la playlist. La collection est portée par Playlist, sans navigation inverse depuis Chanson. | **Conforme avec ajouts d'implémentation** ; navigation inverse Playlist depuis Chanson absente. |
| **Chanson** | `idChanson:int`, `titre:String`, `dureeSecondes:int`, `paroles:String` → mêmes noms en types PHP. Ajouts : artistes, album nullable pendant construction, position et état de lecture. | `jouer`, `afficherParoles():String`, `skipChanson():void`, `retournerDebut()` sont présents. `skipChanson` reçoit une source Playlist ou Album et retourne la chanson suivante (`?Chanson`). Ajouts : opérations d'association, getters et contrôle de position. | Chanson–Artiste : au moins un artiste par chanson, relation synchronisée. Album–Chanson : chaque chanson est liée à un seul album après construction ; référence temporairement nullable pour permettre le chargement progressif. | **Conforme avec adaptations techniques** ; la relation à l'album n'est pas obligatoire avant la fin de construction. |
| **Artiste** | `idArtiste:int`, `nom:String`, `infos:String`, `nbAuditeursMensuels:int` → mêmes noms en types PHP. Ajouts : collections de chansons et albums. | `publier(album):void` est présent. `consulterStatistiques():Map` retourne un tableau associatif PHP (`array`). Ajouts : retraits et liaisons inverses, getters/setters et validation des auditeurs. | Chanson–Artiste : un artiste peut avoir plusieurs chansons ; chaque chanson garde au moins un artiste. Artiste–Album : un artiste peut publier plusieurs albums ; chaque album conserve au moins un artiste. Associations synchronisées. | **Conforme avec adaptation `Map` → `array` et méthodes d'association supplémentaires**. |
| **Album** | `idAlbum:int`, `titre:String`, `typeSortie:String`, `dateSortie:Date` → mêmes noms ; `Date` devient `DateTimeImmutable`. Ajouts : collections de chansons, artistes et utilisateurs. | `ajouterChanson(chanson):void` et `getDuree():int` sont présents. Ajouts : chanson suivante, gestion des artistes et utilisateurs, getters et contrôle des associations. | Composition Album–Chanson : un album est chargé avec au moins une chanson ; une chanson ne peut appartenir qu'à un album. Artiste–Album : au moins un artiste par album. Utilisateur–Album : 0..*–0..*, mais l'interprétation du double libellé UML reste à confirmer. | **Conforme dans les objets chargés** ; les minima d'album sont validés en fin de chargement, pas par son constructeur. |

### Bilan des adaptations et écarts

**Adaptations de types PHP**

- UML `String`, `boolean`, `double`, `Date`, `List` et `Map` correspondent respectivement à `string`, `bool`, `float`, `DateTimeImmutable`, `array` et `array`.
- Les associations 1..* ne peuvent pas toujours être appliquées au constructeur lorsque le graphe se construit progressivement. Le chargeur applique les contraintes de fin de construction des albums ; le constructeur de `Chanson` exige déjà au moins un artiste.

**Opérations supplémentaires d'implémentation**

`Utilisateur::setAbonnement`, `ajouterPlaylist`, `retirerPlaylist`, `enregistrerAlbum`, `retirerAlbum` ; `Abonnement::detacherUtilisateur` ; `Playlist::genererIdentifiant`, `getChansonSuivante` ; les opérations de synchronisation des artistes, chansons et albums (`ajouterArtiste`, `retirerArtiste`, `ajouterChanson`, `retirerAlbum`, `ajouterUtilisateur`, `retirerUtilisateur`, `setAlbum`) ; getters/setters et validations. `ChargeurDonnees` et les opérations web ne sont pas de nouvelles classes métier.

**Écarts ou ambiguïtés restant à justifier**

1. Le diagramme montre une association Utilisateur–Chanson « like » de multiplicité 0..* des deux côtés. Le modèle PHP conserve les likes uniquement dans `Utilisateur::$chansonsLikees` ; il n'existe pas de collection inverse sur `Chanson`. La multiplicité et l'unicité des likes sont respectées depuis l'utilisateur, mais la navigation inverse UML n'est pas implémentée.
2. Le diagramme porte les libellés « enregistre » et « gère » sur le lien Utilisateur–Album. Le modèle retient une seule association bidirectionnelle. Cette interprétation est un choix de conception visible dans le code, pas une validation de l'enseignant ; confirmer si les deux libellés désignent une ou deux associations.
3. La multiplicité minimale Album–Chanson et Album–Artiste est garantie par `ChargeurDonnees` après construction des relations. Un album construit directement en PHP peut rester vide ou sans artiste. Si le diagramme doit être garanti à tout instant hors du chargement, il faudra préciser une API de construction différente.
4. Les associations Playlist–Chanson et Chanson–Album sont stockées côté Playlist et Album respectivement, sans collection inverse depuis Chanson pour les playlists ni depuis album pour une collection distincte de chansons (la composition a bien son lien `Chanson::$album`). Leur cohérence est vérifiée à partir des objets propriétaires.

## Associations dans les données fictives

`data/donnees_test.php` retourne les sections `abonnements`, `utilisateurs`, `playlists`, `artistes`, `albums` et `chansons`. Les relations sont déclarées par identifiants : utilisateur (`idAbonnement`, `idAlbums`, `idChansonsLikees`), playlist (`idProprietaire`, `idChansons`), chanson (`idArtistes`, `idAlbum`) et album (`idArtistes`). Le chargeur crée les instances, lie les objets avec les méthodes métier et rejette identifiants dupliqués, références inconnues, abonnements partagés, listes avec doublons et albums incomplets. Les dates suivent le format `AAAA-MM-JJ`.

La fixture de démonstration comprend quatre utilisateurs et abonnements, quatre playlists, dix chansons, quatre artistes et trois albums. Les paroles sont fictives. Ces quantités sont celles du jeu de données et ne sont pas des limites imposées par le chargeur.

## Tests

Les tests PHPUnit couvrent les associations, les multiplicités, les erreurs, les méthodes métier principales et le chargement des données. Ils sont exécutés avec `./vendor/bin/phpunit -c phpunit.xml`. Les résultats datés et les limites de vérification figurent dans `docs/journal-ia.md`.
