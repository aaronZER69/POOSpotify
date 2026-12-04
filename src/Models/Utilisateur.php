<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;

/**
 * Utilisateur de l'application.
 * Associations : Abonnement (1-1), Playlist (1-0..*), Chanson "like" (0..*-0..*), Album (0..*-0..*).
 */
class Utilisateur
{
    private int $idUtilisateur;
    private string $pseudo;
    private string $email;
    private string $motDePasse; // toujours stocké sous forme de hash
    private ?Abonnement $abonnement = null;
    /** @var Playlist[] */
    private array $playlists = [];
    /** @var Chanson[] */
    private array $chansonsLikees = [];
    /** @var Album[] */
    private array $albums = [];

    public function __construct(int $idUtilisateur, string $pseudo, string $email, string $motDePasse)
    {
        $this->idUtilisateur = $idUtilisateur;
        $this->pseudo = $pseudo;
        $this->email = $email;
        $this->motDePasse = password_hash($motDePasse, PASSWORD_DEFAULT);
    }

    /**
     * Valide les informations du compte et attribue l'abonnement (gratuit par défaut).
     * Différence avec l'UML : paramètre optionnel $abonnement.
     */
    public function creerCompte(?Abonnement $abonnement = null): void
    {
        $this->verifierProfil($this->pseudo, $this->email);

        if ($abonnement === null && $this->abonnement === null) {
            $maintenant = new DateTimeImmutable();
            // Offre gratuite : pas d'expiration réelle (100 ans).
            $abonnement = new Abonnement($this->idUtilisateur, 'gratuit', 0.0, $maintenant, $maintenant->modify('+100 years'));
        }
        if ($abonnement !== null) {
            $this->setAbonnement($abonnement);
        }
    }

    /**
     * Différence avec l'UML : email et mot de passe en paramètres.
     */
    public function seConnecter(string $email, string $motDePasse): bool
    {
        return strcasecmp($this->email, trim($email)) === 0
            && password_verify($motDePasse, $this->motDePasse);
    }

    /**
     * Différence avec l'UML : nouvelles valeurs en paramètres ; mot de passe facultatif.
     */
    public function modifierProfil(string $pseudo, string $email, ?string $motDePasse = null): void
    {
        $this->verifierProfil($pseudo, $email);

        $this->pseudo = trim($pseudo);
        $this->email = trim($email);
        if ($motDePasse !== null) {
            $this->motDePasse = password_hash($motDePasse, PASSWORD_DEFAULT);
        }
    }

    /**
     * Recherche dans le catalogue passé en paramètre (titre de chanson ou nom d'artiste).
     *
     * @param Chanson[] $catalogue
     * @return Chanson[]
     */
    public function rechercher(string $motCle, array $catalogue): array
    {
        $motCle = trim($motCle);
        if ($motCle === '') {
            return [];
        }

        $resultats = [];
        foreach ($catalogue as $chanson) {
            if (!$chanson instanceof Chanson) {
                throw new InvalidArgumentException('Le catalogue ne doit contenir que des objets Chanson.');
            }
            if ($this->correspond($chanson, $motCle)) {
                $resultats[] = $chanson;
            }
        }

        return $resultats;
    }

    public function lire(Chanson $chanson): void
    {
        $chanson->jouer();
    }

    /**
     * Ajouter deux fois la même chanson ne crée pas de doublon (un like est unique).
     */
    public function ajouterAuxLikes(Chanson $chanson): void
    {
        if (!in_array($chanson, $this->chansonsLikees, true)) {
            $this->chansonsLikees[] = $chanson;
        }
    }

    /**
     * Crée une playlist dont l'utilisateur est le propriétaire.
     * $idPlaylist est facultatif : sans valeur, un identifiant est généré automatiquement.
     */
    public function creerPlaylist(string $nom, ?int $idPlaylist = null): Playlist
    {
        // Le constructeur de Playlist s'enregistre lui-même chez son propriétaire.
        return new Playlist($idPlaylist ?? Playlist::genererIdentifiant(), $nom, $this);
    }

    /**
     * Lie l'utilisateur à un album (association 0..*-0..*, synchronisée des deux côtés).
     */
    public function enregistrerAlbum(Album $album): void
    {
        if (in_array($album, $this->albums, true)) {
            return;
        }
        $this->albums[] = $album;
        $album->ajouterUtilisateur($this);
    }

    public function retirerAlbum(Album $album): void
    {
        if (!in_array($album, $this->albums, true)) {
            return;
        }
        $this->albums = array_values(array_filter($this->albums, fn (Album $a) => $a !== $album));
        $album->retirerUtilisateur($this);
    }

    /**
     * Association 1-1 : remplace l'abonnement courant (l'ancien est détaché).
     */
    public function setAbonnement(Abonnement $nouveau): void
    {
        if ($this->abonnement === $nouveau) {
            return;
        }
        $proprietaire = $nouveau->getUtilisateur();
        if ($proprietaire !== null && $proprietaire !== $this && $proprietaire->getAbonnement() === $nouveau) {
            throw new LogicException('Cet abonnement appartient déjà à un autre utilisateur.');
        }

        $ancien = $this->abonnement;
        $this->abonnement = $nouveau;
        if ($ancien !== null) {
            $ancien->detacherUtilisateur();
        }
        $nouveau->souscrire($this);
    }

    /**
     * Méthode d'association : appelée par le constructeur de Playlist.
     */
    public function ajouterPlaylist(Playlist $playlist): void
    {
        if ($playlist->getProprietaire() !== $this) {
            throw new LogicException("Cette playlist appartient à un autre utilisateur.");
        }
        if ($playlist->estSupprimee()) {
            throw new LogicException('Une playlist supprimée ne peut pas être réajoutée.');
        }
        if (!in_array($playlist, $this->playlists, true)) {
            $this->playlists[] = $playlist;
        }
    }

    /**
     * Méthode d'association : appelée par Playlist::supprimer().
     */
    public function retirerPlaylist(Playlist $playlist): void
    {
        if ($playlist->getProprietaire() !== $this || !$playlist->estSupprimee()) {
            throw new LogicException('Seule une playlist supprimée de cet utilisateur peut être retirée.');
        }

        $this->playlists = array_values(array_filter($this->playlists, fn (Playlist $p) => $p !== $playlist));
    }

    public function getIdUtilisateur(): int
    {
        return $this->idUtilisateur;
    }

    public function getPseudo(): string
    {
        return $this->pseudo;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getAbonnement(): ?Abonnement
    {
        return $this->abonnement;
    }

    /** @return Playlist[] */
    public function getPlaylists(): array
    {
        return $this->playlists;
    }

    /** @return Chanson[] */
    public function getChansonsLikees(): array
    {
        return $this->chansonsLikees;
    }

    /** @return Album[] */
    public function getAlbums(): array
    {
        return $this->albums;
    }

    private function verifierProfil(string $pseudo, string $email): void
    {
        if (trim($pseudo) === '') {
            throw new InvalidArgumentException('Le pseudo est obligatoire.');
        }
        if (filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("L'adresse email est invalide.");
        }
    }

    private function correspond(Chanson $chanson, string $motCle): bool
    {
        if (mb_stripos($chanson->getTitre(), $motCle) !== false) {
            return true;
        }
        foreach ($chanson->getArtistes() as $artiste) {
            if (mb_stripos($artiste->getNom(), $motCle) !== false) {
                return true;
            }
        }

        return false;
    }
}
