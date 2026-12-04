<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;

/**
 * Album. Composition avec Chanson (1-1..*), association avec Artiste "publie" (0..*-1..*)
 * et avec Utilisateur (0..*-0..*, libellés « enregistre » / « gère » lus comme une seule association).
 */
class Album
{
    private int $idAlbum;
    private string $titre;
    private string $typeSortie;
    private DateTimeImmutable $dateSortie;
    /** @var Chanson[] */
    private array $chansons = [];
    /** @var Artiste[] */
    private array $artistes = [];
    /** @var Utilisateur[] */
    private array $utilisateurs = [];

    public function __construct(int $idAlbum, string $titre, string $typeSortie, DateTimeImmutable $dateSortie)
    {
        if (trim($titre) === '') {
            throw new InvalidArgumentException("Le titre de l'album est obligatoire.");
        }

        $this->idAlbum = $idAlbum;
        $this->titre = $titre;
        $this->typeSortie = $typeSortie;
        $this->dateSortie = $dateSortie;
    }

    /**
     * Ajoute une chanson à l'album (composition : la chanson ne peut appartenir qu'à cet album).
     */
    public function ajouterChanson(Chanson $chanson): void
    {
        if (in_array($chanson, $this->chansons, true)) {
            return;
        }
        $autreAlbum = $chanson->getAlbum();
        if ($autreAlbum !== null && $autreAlbum !== $this) {
            throw new LogicException('Cette chanson appartient déjà à un autre album.');
        }
        $this->chansons[] = $chanson;
        $chanson->setAlbum($this);
    }

    /**
     * Durée totale de l'album en secondes.
     */
    public function getDuree(): int
    {
        $total = 0;
        foreach ($this->chansons as $chanson) {
            $total += $chanson->getDureeSecondes();
        }

        return $total;
    }

    /**
     * Mécanisme utilisé par Chanson::skipChanson() : chanson suivante dans l'ordre d'ajout, ou null à la fin.
     */
    public function getChansonSuivante(Chanson $chanson): ?Chanson
    {
        $position = array_search($chanson, $this->chansons, true);
        if ($position === false) {
            throw new InvalidArgumentException("Cette chanson n'est pas dans l'album.");
        }

        return $this->chansons[$position + 1] ?? null;
    }

    /**
     * Méthode d'association : appelée par Artiste::publier().
     */
    public function ajouterArtiste(Artiste $artiste): void
    {
        if (in_array($artiste, $this->artistes, true)) {
            return;
        }
        $this->artistes[] = $artiste;
        $artiste->publier($this);
    }

    /**
     * Refuse de retirer le dernier artiste (multiplicité 1..*).
     */
    public function retirerArtiste(Artiste $artiste): void
    {
        if (!in_array($artiste, $this->artistes, true)) {
            return;
        }
        if (count($this->artistes) === 1) {
            throw new LogicException('Un album doit garder au moins un artiste.');
        }
        $this->artistes = array_values(array_filter($this->artistes, fn (Artiste $a) => $a !== $artiste));
        $artiste->retirerAlbum($this);
    }

    public function aPourArtiste(Artiste $artiste): bool
    {
        return in_array($artiste, $this->artistes, true);
    }

    /**
     * Méthode d'association : appelée par Utilisateur::enregistrerAlbum().
     */
    public function ajouterUtilisateur(Utilisateur $utilisateur): void
    {
        if (in_array($utilisateur, $this->utilisateurs, true)) {
            return;
        }
        $this->utilisateurs[] = $utilisateur;
        $utilisateur->enregistrerAlbum($this);
    }

    /**
     * Méthode d'association : appelée par Utilisateur::retirerAlbum().
     */
    public function retirerUtilisateur(Utilisateur $utilisateur): void
    {
        if (!in_array($utilisateur, $this->utilisateurs, true)) {
            return;
        }
        $this->utilisateurs = array_values(array_filter($this->utilisateurs, fn (Utilisateur $u) => $u !== $utilisateur));
        $utilisateur->retirerAlbum($this);
    }

    public function getIdAlbum(): int
    {
        return $this->idAlbum;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function getTypeSortie(): string
    {
        return $this->typeSortie;
    }

    public function getDateSortie(): DateTimeImmutable
    {
        return $this->dateSortie;
    }

    /** @return Chanson[] */
    public function getChansons(): array
    {
        return $this->chansons;
    }

    /** @return Artiste[] */
    public function getArtistes(): array
    {
        return $this->artistes;
    }

    /** @return Utilisateur[] */
    public function getUtilisateurs(): array
    {
        return $this->utilisateurs;
    }
}
