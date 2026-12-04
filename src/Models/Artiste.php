<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

/**
 * Artiste. Associations : Chanson "interprète" (0..*-1..*), Album "publie" (0..*-1..*).
 */
class Artiste
{
    private int $idArtiste;
    private string $nom;
    private string $infos;
    private int $nbAuditeursMensuels;
    /** @var Chanson[] */
    private array $chansons = [];
    /** @var Album[] */
    private array $albums = [];

    public function __construct(int $idArtiste, string $nom, string $infos, int $nbAuditeursMensuels)
    {
        if (trim($nom) === '') {
            throw new InvalidArgumentException("Le nom de l'artiste est obligatoire.");
        }
        $this->verifierAuditeurs($nbAuditeursMensuels);

        $this->idArtiste = $idArtiste;
        $this->nom = $nom;
        $this->infos = $infos;
        $this->nbAuditeursMensuels = $nbAuditeursMensuels;
    }

    /**
     * Publie un album : lie l'artiste et l'album des deux côtés.
     */
    public function publier(Album $album): void
    {
        if (in_array($album, $this->albums, true)) {
            return;
        }
        $this->albums[] = $album;
        $album->ajouterArtiste($this);
    }

    /**
     * Retire un album publié (refusé si l'artiste en est le seul auteur : multiplicité 1..*).
     */
    public function retirerAlbum(Album $album): void
    {
        if (!in_array($album, $this->albums, true)) {
            return;
        }
        if ($album->aPourArtiste($this)) {
            $album->retirerArtiste($this);
            return;
        }
        $this->albums = array_values(array_filter($this->albums, fn (Album $a) => $a !== $album));
    }

    /**
     * Méthode d'association : appelée par Chanson::ajouterArtiste().
     */
    public function ajouterChanson(Chanson $chanson): void
    {
        if (in_array($chanson, $this->chansons, true)) {
            return;
        }
        $this->chansons[] = $chanson;
        $chanson->ajouterArtiste($this);
    }

    /**
     * Retire une chanson (refusé si l'artiste en est le seul interprète : multiplicité 1..*).
     */
    public function retirerChanson(Chanson $chanson): void
    {
        if (!in_array($chanson, $this->chansons, true)) {
            return;
        }
        if ($chanson->aPourArtiste($this)) {
            $chanson->retirerArtiste($this);
            return;
        }
        $this->chansons = array_values(array_filter($this->chansons, fn (Chanson $c) => $c !== $chanson));
    }

    /**
     * Retourne un tableau associatif (type Map de l'UML).
     *
     * @return array{nom: string, nbAuditeursMensuels: int, nbChansons: int, nbAlbums: int, dureeTotaleSecondes: int}
     */
    public function consulterStatistiques(): array
    {
        $dureeTotale = 0;
        foreach ($this->chansons as $chanson) {
            $dureeTotale += $chanson->getDureeSecondes();
        }

        return [
            'nom' => $this->nom,
            'nbAuditeursMensuels' => $this->nbAuditeursMensuels,
            'nbChansons' => count($this->chansons),
            'nbAlbums' => count($this->albums),
            'dureeTotaleSecondes' => $dureeTotale,
        ];
    }

    public function getIdArtiste(): int
    {
        return $this->idArtiste;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getInfos(): string
    {
        return $this->infos;
    }

    public function setInfos(string $infos): void
    {
        $this->infos = $infos;
    }

    public function getNbAuditeursMensuels(): int
    {
        return $this->nbAuditeursMensuels;
    }

    public function setNbAuditeursMensuels(int $nbAuditeursMensuels): void
    {
        $this->verifierAuditeurs($nbAuditeursMensuels);
        $this->nbAuditeursMensuels = $nbAuditeursMensuels;
    }

    /** @return Chanson[] */
    public function getChansons(): array
    {
        return $this->chansons;
    }

    /** @return Album[] */
    public function getAlbums(): array
    {
        return $this->albums;
    }

    private function verifierAuditeurs(int $nb): void
    {
        if ($nb < 0) {
            throw new InvalidArgumentException("Le nombre d'auditeurs ne peut pas être négatif.");
        }
    }
}
