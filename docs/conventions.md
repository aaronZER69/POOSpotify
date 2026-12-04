# Conventions du projet

## Nommage
- Classes : `PascalCase`, noms identiques au diagramme UML (`Utilisateur`, `Chanson`...).
- Un fichier = une classe, nom du fichier = nom de la classe.
- Attributs : `camelCase`, privés, noms identiques au diagramme (`idChanson`, `dureeSecondes`...).
- Méthodes : `camelCase`, noms du diagramme conservés (`ajouterAuxLikes`, `skipChanson`...).
- Getters : `getXxx()`, setters : `setXxx()`, booléens : `estXxx()`.
- Tests : `NomDeLaClasseTest.php`, méthodes `test...` en français.

## Namespaces
- `App\Models` : les 6 classes métier du diagramme.
- `App\Data` : `ChargeurDonnees` (transforme les tableaux de test en objets, hors modèle).
- `Tests` : les tests PHPUnit.

## Règles de code
- `declare(strict_types=1);` dans chaque fichier PHP.
- PSR-12, types sur tous les paramètres, retours et propriétés.
- Erreurs signalées par des exceptions natives (`InvalidArgumentException`, `LogicException`).
- Associations bidirectionnelles : la modification d'un côté met à jour l'autre côté.

## Interprétation du diagramme : association Utilisateur–Album
Une seule ligne relie Utilisateur et Album (multiplicité 0..* de chaque côté), mais elle porte **deux libellés** : « enregistre » et « gère ».
Ces deux libellés ont été interprétés comme **une seule association**, pour ne pas inventer une seconde relation absente du diagramme.
- Utilisateur : collection `albums`, méthodes `enregistrerAlbum(Album)` et `retirerAlbum(Album)`, getter `getAlbums()`.
- Album : collection `utilisateurs` (côté inverse), méthodes `ajouterUtilisateur()` / `retirerUtilisateur()` appelées automatiquement pour garder les deux côtés synchronisés.
- Si l'enseignant demande deux associations distinctes, seul ce couple de méthodes et ces deux collections seraient à dupliquer.

## Associations : comment elles sont codées
| Association | Type | Côté Utilisateur / côté opposé | Règle de multiplicité appliquée |
|---|---|---|---|
| Abonnement – Utilisateur | 1–1 | `Utilisateur::$abonnement` / `Abonnement::$utilisateur` | un abonnement ne peut appartenir qu'à un seul utilisateur (LogicException sinon) ; remplacer l'abonnement détache l'ancien |
| Utilisateur – Playlist | 1–0..* | `Utilisateur::$playlists[]` / `Playlist::$proprietaire` | propriétaire obligatoire à la construction ; seule `Playlist::supprimer()` peut retirer la playlist du propriétaire |
| Utilisateur – Chanson (like) | 0..*–0..* | `Utilisateur::$chansonsLikees[]` (sens unique) | pas de doublon |
| Utilisateur – Album | 0..*–0..* | voir ci-dessus | pas de doublon, synchronisé des deux côtés |
| Playlist – Chanson | agrégation 0..*–0..* | `Playlist::$chansons[]` (sens unique) | doublon refusé ; les chansons survivent à la playlist |
| Chanson – Artiste | 0..*–1..* | `Chanson::$artistes[]` / `Artiste::$chansons[]` | au moins 1 artiste (constructeur + refus de retirer le dernier) |
| Album – Chanson | composition 1–1..* | `Album::$chansons[]` / `Chanson::$album` | une chanson ne peut appartenir qu'à un album ; pas de retrait possible (la chanson vit avec son album) ; « au moins 1 chanson » vérifié à la fin du chargement |
| Artiste – Album | 0..*–1..* | `Artiste::$albums[]` / `Album::$artistes[]` | au moins 1 artiste par album (refus de retirer le dernier) ; « au moins 1 artiste » vérifié à la fin du chargement |

**Synchronisation des deux côtés** : chaque méthode d'association commence par « si le lien existe déjà, ne rien faire », puis modifie son côté et appelle la méthode de l'autre côté. Cela évite les boucles infinies et garantit que les deux objets se retrouvent.

## Vérification des associations
Les tests dédiés vérifient les deux côtés des associations navigables, les doublons, les suppressions et les multiplicités minimales. `Utilisateur::retirerPlaylist()` est un callback de suppression : il refuse désormais de détacher une playlist encore active ou appartenant à un autre utilisateur. Une playlist supprimée ne peut pas être réajoutée, et ses opérations de lecture sont refusées. La suppression marque la playlist comme supprimée avant le callback, puis vide son agrégation de chansons ; les objets `Chanson` eux-mêmes restent valides.

Les albums sont reliés progressivement aux chansons et aux artistes : pendant cette phase de construction, un album peut être temporairement incomplet. Les contraintes « au moins une chanson » et « au moins un artiste » doivent être vérifiées à la fin du chargement des données ; elles ne peuvent pas être garanties au constructeur sans empêcher la construction progressive prévue.

## Écarts par rapport au diagramme (signatures)
| UML | PHP | Raison |
|---|---|---|
| `Abonnement::souscrire()` | `souscrire(Utilisateur $utilisateur): void` | il faut savoir qui souscrit |
| `Abonnement::renouveler()` | `renouveler(int $mois = 1, ?DateTimeImmutable $maintenant = null): void` | durée et date de référence (tests) |
| `Abonnement::resilier()` | `resilier(?DateTimeImmutable $maintenant = null): void` | ramène `dateFin` à la date courante |
| (absent) | `Abonnement::estActif(?DateTimeImmutable): bool` | statut calculé, sans nouvel attribut |
| `Utilisateur::creerCompte()` | `creerCompte(?Abonnement $abonnement = null): void` | valide le compte et donne un abonnement gratuit par défaut |
| `Utilisateur::seConnecter(): boolean` | `seConnecter(string $email, string $motDePasse): bool` | comparer les identifiants |
| `Utilisateur::modifierProfil()` | `modifierProfil(string $pseudo, string $email, ?string $motDePasse = null): void` | nouvelles valeurs |
| `Utilisateur::rechercher(motCle): List` | `rechercher(string $motCle, array $catalogue): array` | catalogue passé en paramètre |
| `Utilisateur::creerPlaylist(nom)` | `creerPlaylist(string $nom, ?int $idPlaylist = null): Playlist` | identifiant généré si absent |
| `Chanson::skipChanson(): void` | `skipChanson(Playlist\|Album $source): ?Chanson` | passer à la chanson suivante de la liste (retourne `null` à la fin) |
| `Artiste::consulterStatistiques(): Map` | `array` associatif | type Map inexistant en PHP |
| `Date`, `double`, `List`, `Map` | `DateTimeImmutable`, `float`, `array` | types PHP |

Méthodes ajoutées uniquement pour gérer les associations ou le contrôle : `ajouterArtiste`, `retirerArtiste`, `ajouterChanson` (Artiste), `retirerChanson`, `retirerAlbum`, `ajouterUtilisateur`, `retirerUtilisateur`, `getChansonSuivante`, `setAbonnement`, `detacherUtilisateur`, `ajouterPlaylist`, `retirerPlaylist`, `setAlbum`, plus les getters/setters.

## Choix de test (pas des contraintes UML)
Les 4 utilisateurs de test et les 4 types d'offre (gratuit, premium, famille, étudiant) sont des choix du jeu de données. Le diagramme impose seulement la multiplicité 1–1 entre Utilisateur et Abonnement.
