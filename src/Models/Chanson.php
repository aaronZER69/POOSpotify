<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use LogicException;

/**
 * Chanson.
 * Associations : Artiste (1..*-0..*), Album (composition : une chanson appartient à exactement 1 album).
 */
class Chanson
{
    private int $idChanson;
    private string $titre;
    private int $dureeSecondes;
    private string $paroles;
    /** @var Artiste[] */
    private array $artistes = [];
    private ?Album $album = null;
    private int $positionSecondes = 0;
    private bool $enLecture = false;

    /**
     * @param Artiste[] $artistes au moins un artiste (multiplicité 1..*)
     */
    public function __construct(int $idChanson, string $titre, int $dureeSecondes, string $paroles, array $artistes)
    {
        if (trim($titre) === '') {
            throw new InvalidArgumentException('Le titre est obligatoire.');
        }
        if ($dureeSecondes <= 0) {
            throw new InvalidArgumentException('La durée doit être supérieure à 0 seconde.');
        }
        if ($artistes === []) {
            throw new InvalidArgumentException('Une chanson doit avoir au moins un artiste.');
        }

        $this->idChanson = $idChanson;
        $this->titre = $titre;
        $this->dureeSecondes = $dureeSecondes;
        $this->paroles = $paroles;

        foreach ($artistes as $artiste) {
            if (!$artiste instanceof Artiste) {
                throw new InvalidArgumentException('La liste doit contenir uniquement des objets Artiste.');
            }
            $this->ajouterArtiste($artiste);
        }
    }

    /**
     * Démarre la lecture (repart du début si la chanson était terminée).
     */
    public function jouer(): void
    {
        if ($this->positionSecondes >= $this->dureeSecondes) {
            $this->positionSecondes = 0;
        }
        $this->enLecture = true;
    }

    public function afficherParoles(): string
    {
        return $this->paroles;
    }

    /**
     * Arrête la chanson courante et lance la suivante de la playlist ou de l'album donné.
     * Retourne la chanson suivante, ou null si c'était la dernière.
     * Différence avec l'UML : paramètre $source et valeur de retour.
     */
    public function skipChanson(Playlist|Album $source): ?Chanson
    {
        $suivante = $source->getChansonSuivante($this);

        $this->enLecture = false;
        $this->positionSecondes = 0;
        $suivante?->jouer();

        return $suivante;
    }

    public function retournerDebut(): void
    {
        $this->positionSecondes = 0;
    }

    public function ajouterArtiste(Artiste $artiste): void
    {
        if (in_array($artiste, $this->artistes, true)) {
            return;
        }
        $this->artistes[] = $artiste;
        $artiste->ajouterChanson($this);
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
            throw new LogicException('Une chanson doit garder au moins un artiste.');
        }
        $this->artistes = array_values(array_filter($this->artistes, fn (Artiste $a) => $a !== $artiste));
        $artiste->retirerChanson($this);
    }

    public function aPourArtiste(Artiste $artiste): bool
    {
        return in_array($artiste, $this->artistes, true);
    }

    /**
     * Méthode d'association : appelée par Album::ajouterChanson(). Une chanson ne change jamais d'album (composition).
     */
    public function setAlbum(Album $album): void
    {
        if ($this->album === $album) {
            return;
        }
        if ($this->album !== null) {
            throw new LogicException('Cette chanson appartient déjà à un autre album.');
        }
        $this->album = $album;
        $album->ajouterChanson($this);
    }

    public function getIdChanson(): int
    {
        return $this->idChanson;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function getDureeSecondes(): int
    {
        return $this->dureeSecondes;
    }

    /** @return Artiste[] */
    public function getArtistes(): array
    {
        return $this->artistes;
    }

    public function getAlbum(): ?Album
    {
        return $this->album;
    }

    public function getPositionSecondes(): int
    {
        return $this->positionSecondes;
    }

    /**
     * Simule l'avancement de la lecture (pas de vrai lecteur audio dans ce TP).
     */
    public function setPositionSecondes(int $positionSecondes): void
    {
        if ($positionSecondes < 0 || $positionSecondes > $this->dureeSecondes) {
            throw new InvalidArgumentException('La position doit être comprise entre 0 et la durée de la chanson.');
        }
        $this->positionSecondes = $positionSecondes;
    }

    public function estEnLecture(): bool
    {
        return $this->enLecture;
    }
}
