<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Album;
use App\Models\Artiste;
use App\Models\Chanson;
use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

final class ChansonTest extends TestCase
{
    public function testAssociationArtisteEstBidirectionnelleEtSansDoublon(): void
    {
        $premier = new Artiste(1, 'Premier', 'Infos', 100);
        $second = new Artiste(2, 'Second', 'Infos', 200);
        $chanson = new Chanson(1, 'Chanson', 180, 'Paroles fictives.', [$premier]);

        $chanson->ajouterArtiste($second);
        $chanson->ajouterArtiste($second);

        self::assertSame([$premier, $second], $chanson->getArtistes());
        self::assertSame([$chanson], $premier->getChansons());
        self::assertSame([$chanson], $second->getChansons());

        $second->retirerChanson($chanson);

        self::assertSame([$premier], $chanson->getArtistes());
        self::assertSame([], $second->getChansons());
    }

    public function testLeDernierArtisteNePeutPasEtreRetire(): void
    {
        $artiste = new Artiste(1, 'Artiste', 'Infos', 100);
        $chanson = new Chanson(1, 'Chanson', 180, 'Paroles fictives.', [$artiste]);

        try {
            $artiste->retirerChanson($chanson);
            self::fail('Une chanson doit conserver au moins un artiste.');
        } catch (LogicException) {
            self::assertSame([$artiste], $chanson->getArtistes());
            self::assertSame([$chanson], $artiste->getChansons());
        }
    }

    public function testPositionDeLectureEstBorneeEtRetourDebutLaReinitialise(): void
    {
        $chanson = new Chanson(
            1,
            'Chanson',
            180,
            'Paroles fictives.',
            [new Artiste(1, 'Artiste', 'Infos', 100)]
        );
        $chanson->setPositionSecondes(180);
        $chanson->retournerDebut();
        self::assertSame(0, $chanson->getPositionSecondes());

        try {
            $chanson->setPositionSecondes(181);
            self::fail('La position ne peut pas dépasser la durée.');
        } catch (InvalidArgumentException) {
            self::assertSame(0, $chanson->getPositionSecondes());
        }

        $this->expectException(InvalidArgumentException::class);
        $chanson->setPositionSecondes(-1);
    }

    public function testPassageAlbumArreteLaChansonEtLanceLaSuivante(): void
    {
        $artiste = new Artiste(1, 'Artiste', 'Infos', 100);
        $premiere = new Chanson(1, 'Premiere', 180, 'Paroles fictives.', [$artiste]);
        $suivante = new Chanson(2, 'Suivante', 190, 'Autres paroles fictives.', [$artiste]);
        $album = new Album(1, 'Album', 'album', new DateTimeImmutable('2026-01-01'));
        $album->ajouterChanson($premiere);
        $album->ajouterChanson($suivante);
        $premiere->jouer();

        self::assertSame($suivante, $premiere->skipChanson($album));
        self::assertFalse($premiere->estEnLecture());
        self::assertTrue($suivante->estEnLecture());
    }
}
