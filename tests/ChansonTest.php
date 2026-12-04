<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Artiste;
use App\Models\Chanson;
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
}
