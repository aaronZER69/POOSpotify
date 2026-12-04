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

final class ArtisteTest extends TestCase
{
    public function testRetirerUneChansonDepuisArtisteSynchroniseLesDeuxCotes(): void
    {
        $artiste = new Artiste(1, 'Artiste', 'Infos', 100);
        $autre = new Artiste(2, 'Autre', 'Infos', 200);
        $chanson = new Chanson(1, 'Chanson', 180, 'Paroles fictives.', [$artiste, $autre]);

        $artiste->retirerChanson($chanson);

        self::assertSame([$autre], $chanson->getArtistes());
        self::assertSame([], $artiste->getChansons());
        self::assertSame([$chanson], $autre->getChansons());
    }

    public function testRetirerLeDernierAlbumPublieEstRefuse(): void
    {
        $artiste = new Artiste(1, 'Artiste', 'Infos', 100);
        $album = new Album(1, 'Album', 'album', new DateTimeImmutable('2026-01-01'));
        $artiste->publier($album);

        try {
            $artiste->retirerAlbum($album);
            self::fail('Un album doit conserver au moins un artiste.');
        } catch (LogicException) {
            self::assertSame([$album], $artiste->getAlbums());
            self::assertSame([$artiste], $album->getArtistes());
        }
    }

    public function testStatistiquesEtModificationDesInformations(): void
    {
        $artiste = new Artiste(1, 'Artiste', 'Infos initiales', 100);
        $chanson = new Chanson(1, 'Chanson', 180, 'Paroles fictives.', [$artiste]);
        $album = new Album(1, 'Album', 'album', new DateTimeImmutable('2026-01-01'));
        $artiste->publier($album);
        $artiste->setInfos('Nouvelles infos');
        $artiste->setNbAuditeursMensuels(250);

        self::assertSame('Nouvelles infos', $artiste->getInfos());
        self::assertSame(250, $artiste->getNbAuditeursMensuels());
        self::assertSame([
            'nom' => 'Artiste',
            'nbAuditeursMensuels' => 250,
            'nbChansons' => 1,
            'nbAlbums' => 1,
            'dureeTotaleSecondes' => 180,
        ], $artiste->consulterStatistiques());

        $this->expectException(InvalidArgumentException::class);
        $artiste->setNbAuditeursMensuels(-1);
    }
}
