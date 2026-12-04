<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Abonnement;
use App\Models\Utilisateur;
use DateTimeImmutable;
use InvalidArgumentException;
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

    public function testAbonnementExpireEstInactifEtSonRenouvellementRepartDeMaintenant(): void
    {
        $abonnement = new Abonnement(
            1,
            'premium',
            9.99,
            new DateTimeImmutable('2025-01-01'),
            new DateTimeImmutable('2025-02-01')
        );
        $maintenant = new DateTimeImmutable('2026-03-15');

        self::assertFalse($abonnement->estActif($maintenant));

        $abonnement->renouveler(2, $maintenant);

        self::assertEquals($maintenant, $abonnement->getDateDebut());
        self::assertEquals(new DateTimeImmutable('2026-05-15'), $abonnement->getDateFin());
        self::assertTrue($abonnement->estActif($maintenant));
    }

    public function testResiliationRendAbonnementInactifEtResiliationRepeteEstRefusee(): void
    {
        $abonnement = $this->creerAbonnement(1);
        $maintenant = new DateTimeImmutable('2026-01-15');
        $abonnement->resilier($maintenant);

        self::assertSame($maintenant, $abonnement->getDateFin());
        self::assertFalse($abonnement->estActif($maintenant));

        $this->expectException(LogicException::class);
        $abonnement->resilier($maintenant);
    }

    public function testUnRenouvellementDeDureeNulleEstRefuse(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->creerAbonnement(1)->renouveler(0, new DateTimeImmutable('2026-01-01'));
    }

    public function testDatesIncoherentesSontRefusees(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Abonnement(
            1,
            'premium',
            9.99,
            new DateTimeImmutable('2026-02-01'),
            new DateTimeImmutable('2026-01-01')
        );
    }

    private function creerAbonnement(int $id): Abonnement
    {
        $debut = new DateTimeImmutable('2026-01-01');

        return new Abonnement($id, 'premium', 9.99, $debut, $debut->modify('+1 month'));
    }
}
