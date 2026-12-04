<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;

/**
 * Abonnement d'un utilisateur (association 1-1 avec Utilisateur).
 */
class Abonnement
{
    private int $idAbonnement;
    private string $typeOffre;
    private float $prix;
    private DateTimeImmutable $dateDebut;
    private DateTimeImmutable $dateFin;
    private ?Utilisateur $utilisateur = null;

    public function __construct(
        int $idAbonnement,
        string $typeOffre,
        float $prix,
        DateTimeImmutable $dateDebut,
        DateTimeImmutable $dateFin
    ) {
        if (trim($typeOffre) === '') {
            throw new InvalidArgumentException("Le type d'offre est obligatoire.");
        }
        if ($prix < 0) {
            throw new InvalidArgumentException('Le prix ne peut pas être négatif.');
        }
        if ($dateFin < $dateDebut) {
            throw new InvalidArgumentException('La date de fin doit être postérieure à la date de début.');
        }

        $this->idAbonnement = $idAbonnement;
        $this->typeOffre = $typeOffre;
        $this->prix = $prix;
        $this->dateDebut = $dateDebut;
        $this->dateFin = $dateFin;
    }

    /**
     * Rattache l'abonnement à un utilisateur (les deux côtés sont synchronisés).
     * Différence avec l'UML : le paramètre $utilisateur est ajouté.
     */
    public function souscrire(Utilisateur $utilisateur): void
    {
        if ($this->utilisateur === $utilisateur) {
            return;
        }
        if ($this->utilisateur !== null && $this->utilisateur->getAbonnement() === $this) {
            throw new LogicException('Cet abonnement est déjà souscrit par un autre utilisateur.');
        }

        $this->utilisateur = $utilisateur;
        $utilisateur->setAbonnement($this);
    }

    /**
     * Prolonge l'abonnement de $mois mois. S'il est terminé, il redémarre à la date courante.
     */
    public function renouveler(int $mois = 1, ?DateTimeImmutable $maintenant = null): void
    {
        if ($mois < 1) {
            throw new InvalidArgumentException('Le renouvellement doit durer au moins 1 mois.');
        }
        $maintenant ??= new DateTimeImmutable();

        if ($this->dateFin <= $maintenant) {
            $this->dateDebut = $maintenant;
            $this->dateFin = $maintenant->modify("+{$mois} months");
            return;
        }
        $this->dateFin = $this->dateFin->modify("+{$mois} months");
    }

    /**
     * Met fin à l'abonnement maintenant : la date de fin est ramenée à la date courante.
     */
    public function resilier(?DateTimeImmutable $maintenant = null): void
    {
        $maintenant ??= new DateTimeImmutable();

        if ($this->dateFin <= $maintenant) {
            throw new LogicException("L'abonnement est déjà terminé.");
        }
        $this->dateFin = $maintenant < $this->dateDebut ? $this->dateDebut : $maintenant;
    }

    /**
     * Méthode ajoutée (statut calculé, sans nouvel attribut) : actif entre dateDebut (incluse) et dateFin (exclue).
     */
    public function estActif(?DateTimeImmutable $maintenant = null): bool
    {
        $maintenant ??= new DateTimeImmutable();

        return $this->dateDebut <= $maintenant && $maintenant < $this->dateFin;
    }

    /**
     * Méthode d'association : appelée par Utilisateur::setAbonnement() quand l'abonnement est remplacé.
     */
    public function detacherUtilisateur(): void
    {
        if ($this->utilisateur !== null && $this->utilisateur->getAbonnement() === $this) {
            throw new LogicException("Impossible de détacher : l'utilisateur utilise encore cet abonnement.");
        }
        $this->utilisateur = null;
    }

    public function getIdAbonnement(): int
    {
        return $this->idAbonnement;
    }

    public function getTypeOffre(): string
    {
        return $this->typeOffre;
    }

    public function getPrix(): float
    {
        return $this->prix;
    }

    public function getDateDebut(): DateTimeImmutable
    {
        return $this->dateDebut;
    }

    public function getDateFin(): DateTimeImmutable
    {
        return $this->dateFin;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }
}
