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

final class AlbumTest extends TestCase
{
    public function testCompositionAvecChansonEstBidirectionnelleEtExclusivementLiee(): void
    {
        $artiste = new Artiste(1, 'Artiste', 'Infos', 100);
        $chanson = new Chanson(1, 'Chanson', 180, 'Paroles fictives.', [$artiste]);
        $autreChanson = new Chanson(2, 'Autre chanson', 200, 'Paroles fictives.', [$artiste]);
        $album = $this->creerAlbum(1);
        $autreAlbum = $this->creerAlbum(2);

        $album->ajouterChanson($chanson);
        $album->ajouterChanson($chanson);
        $autreChanson->setAlbum($album);
        $autreChanson->setAlbum($album);

        self::assertSame([$chanson, $autreChanson], $album->getChansons());
        self::assertSame($album, $chanson->getAlbum());
        self::assertSame($album, $autreChanson->getAlbum());
        self::assertSame(380, $album->getDuree());

        try {
            $autreAlbum->ajouterChanson($chanson);
            self::fail('Une chanson ne peut appartenir qu’à un seul album.');
        } catch (LogicException) {
            self::assertSame([], $autreAlbum->getChansons());
            self::assertSame($album, $chanson->getAlbum());
        }
    }

    public function testAssociationAvecArtisteEstBidirectionnelleEtPreserveLaMultiplicite(): void
    {
        $premier = new Artiste(1, 'Premier', 'Infos', 100);
        $second = new Artiste(2, 'Second', 'Infos', 200);
        $album = $this->creerAlbum(1);

        $premier->publier($album);
        $album->ajouterArtiste($premier);
        $album->ajouterArtiste($second);

        self::assertSame([$premier, $second], $album->getArtistes());
        self::assertSame([$album], $premier->getAlbums());
        self::assertSame([$album], $second->getAlbums());

        $album->retirerArtiste($premier);

        self::assertSame([$second], $album->getArtistes());
        self::assertSame([], $premier->getAlbums());
        self::assertSame([$album], $second->getAlbums());

        $this->expectException(LogicException::class);
        $second->retirerAlbum($album);
    }

    public function testChansonAbsenteDeLAlbumNePeutPasEtreUtiliseePourPasserLaSuite(): void
    {
        $artiste = new Artiste(1, 'Artiste', 'Infos', 100);
        $chanson = new Chanson(1, 'Chanson', 180, 'Paroles fictives.', [$artiste]);
        $album = $this->creerAlbum(1);

        $this->expectException(InvalidArgumentException::class);
        $album->getChansonSuivante($chanson);
    }

    private function creerAlbum(int $id): Album
    {
        return new Album($id, 'Album ' . $id, 'album', new DateTimeImmutable('2026-01-01'));
    }
}
