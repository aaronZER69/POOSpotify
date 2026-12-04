<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Abonnement;
use App\Models\Utilisateur;
use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\TestCase;

final class AbonnementTest extends TestCase
{
    public function testAssociationBidirectionnelleEtRemplacement(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $ancien = $this->creerAbonnement(1);
        $nouveau = $this->creerAbonnement(2);

        $ancien->souscrire($utilisateur);
        self::assertSame($ancien, $utilisateur->getAbonnement());
        self::assertSame($utilisateur, $ancien->getUtilisateur());

        $utilisateur->setAbonnement($nouveau);

        self::assertNull($ancien->getUtilisateur());
        self::assertSame($nouveau, $utilisateur->getAbonnement());
        self::assertSame($utilisateur, $nouveau->getUtilisateur());
    }

    public function testUnAbonnementNePeutPasEtrePartageEntreDeuxUtilisateurs(): void
    {
        $premier = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $second = new Utilisateur(2, 'bob', 'bob@example.com', 'secret');
        $abonnement = $this->creerAbonnement(1);
        $abonnement->souscrire($premier);

        try {
            $second->setAbonnement($abonnement);
            self::fail('Un abonnement déjà souscrit ne doit pas être partagé.');
        } catch (LogicException) {
            self::assertSame($abonnement, $premier->getAbonnement());
            self::assertSame($premier, $abonnement->getUtilisateur());
            self::assertNull($second->getAbonnement());
        }
    }

    private function creerAbonnement(int $id): Abonnement
    {
        $debut = new DateTimeImmutable('2026-01-01');

        return new Abonnement($id, 'premium', 9.99, $debut, $debut->modify('+1 month'));
    }
}
