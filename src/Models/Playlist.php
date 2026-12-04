<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;
use LogicException;

/**
 * Playlist créée par un utilisateur (association 1-0..*).
 * Agrégation avec Chanson : les chansons existent indépendamment de la playlist.
 */
class Playlist
{
    private static int $compteurIdentifiant = 1000;

    private int $idPlaylist;
    private string $nom;
    private bool $disponibleHorsLigne;
    private Utilisateur $proprietaire;
    /** @var Chanson[] */
    private array $chansons = [];
    private bool $supprimee = false;

    public function __construct(
        int $idPlaylist,
        string $nom,
        Utilisateur $proprietaire,
        bool $disponibleHorsLigne = false
    ) {
        $this->verifierNom($nom);

        $this->idPlaylist = $idPlaylist;
        $this->nom = trim($nom);
        $this->proprietaire = $proprietaire;
        $this->disponibleHorsLigne = $disponibleHorsLigne;

        $proprietaire->ajouterPlaylist($this);
    }

    /**
     * Identifiants générés à partir de 1000 (les données de test utilisent des identifiants plus petits).
     */
    public static function genererIdentifiant(): int
    {
        return ++self::$compteurIdentifiant;
    }

    public function ajouterChanson(Chanson $chanson): void
    {
        $this->verifierActive();
        if (in_array($chanson, $this->chansons, true)) {
            throw new InvalidArgumentException('Cette chanson est déjà dans la playlist.');
        }
        $this->chansons[] = $chanson;
    }

    public function supprimerChanson(Chanson $chanson): void
    {
        $this->verifierActive();
        if (!in_array($chanson, $this->chansons, true)) {
            throw new InvalidArgumentException("Cette chanson n'est pas dans la playlist.");
        }
        $this->chansons = array_values(array_filter($this->chansons, fn (Chanson $c) => $c !== $chanson));
    }

    /**
     * Retourne un lien de partage fictif (aucun vrai serveur dans ce TP).
     */
    public function partager(): string
    {
        $this->verifierActive();

        return 'https://spotify.example/playlist/' . $this->idPlaylist;
    }

    /**
     * Retire la playlist de son propriétaire et la vide. Les chansons ne sont pas supprimées (agrégation).
     */
    public function supprimer(): void
    {
        $this->verifierActive();
        $this->supprimee = true;
        $this->proprietaire->retirerPlaylist($this);
        $this->chansons = [];
    }

    /**
     * Mécanisme utilisé par Chanson::skipChanson() : chanson suivante dans l'ordre d'ajout, ou null à la fin.
     */
    public function getChansonSuivante(Chanson $chanson): ?Chanson
    {
        $this->verifierActive();
        $position = array_search($chanson, $this->chansons, true);
        if ($position === false) {
            throw new InvalidArgumentException("Cette chanson n'est pas dans la playlist.");
        }

        return $this->chansons[$position + 1] ?? null;
    }

    public function getIdPlaylist(): int
    {
        return $this->idPlaylist;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $this->verifierActive();
        $this->verifierNom($nom);
        $this->nom = trim($nom);
    }

    public function isDisponibleHorsLigne(): bool
    {
        return $this->disponibleHorsLigne;
    }

    public function setDisponibleHorsLigne(bool $disponibleHorsLigne): void
    {
        $this->verifierActive();
        $this->disponibleHorsLigne = $disponibleHorsLigne;
    }

    public function getProprietaire(): Utilisateur
    {
        return $this->proprietaire;
    }

    /** @return Chanson[] */
    public function getChansons(): array
    {
        return $this->chansons;
    }

    public function estSupprimee(): bool
    {
        return $this->supprimee;
    }

    private function verifierNom(string $nom): void
    {
        if (trim($nom) === '') {
            throw new InvalidArgumentException('Le nom de la playlist est obligatoire.');
        }
    }

    private function verifierActive(): void
    {
        if ($this->supprimee) {
            throw new LogicException('Cette playlist a été supprimée.');
        }
    }
}
