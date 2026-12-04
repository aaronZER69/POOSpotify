<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Artiste;
use App\Models\Chanson;
use App\Models\Playlist;
use App\Models\Utilisateur;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

final class PlaylistTest extends TestCase
{
    public function testDoublonEtSuppressionDeChanson(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $playlist = new Playlist(1, 'Favoris', $utilisateur);
        $chanson = new Chanson(1, 'Chanson', 180, 'Paroles fictives.', [new Artiste(1, 'Artiste', 'Infos', 100)]);
        $playlist->ajouterChanson($chanson);

        try {
            $playlist->ajouterChanson($chanson);
            self::fail('Une chanson ne peut être ajoutée deux fois à la même playlist.');
        } catch (InvalidArgumentException) {
            self::assertSame([$chanson], $playlist->getChansons());
        }

        $playlist->supprimerChanson($chanson);

        self::assertSame([], $playlist->getChansons());
        self::assertSame('Chanson', $chanson->getTitre());
    }

    public function testSuppressionRetireLaPlaylistEtConserveLesChansons(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $playlist = new Playlist(1, 'Favoris', $utilisateur);
        $chanson = new Chanson(1, 'Chanson', 180, 'Paroles fictives.', [new Artiste(1, 'Artiste', 'Infos', 100)]);
        $playlist->ajouterChanson($chanson);

        $playlist->supprimer();

        self::assertTrue($playlist->estSupprimee());
        self::assertSame([], $utilisateur->getPlaylists());
        self::assertSame([], $playlist->getChansons());
        self::assertSame('Chanson', $chanson->getTitre());
    }

    public function testPlaylistSupprimeeNePeutPasEtreSupprimeeDeuxFois(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $playlist = new Playlist(1, 'Favoris', $utilisateur);
        $playlist->supprimer();

        $this->expectException(LogicException::class);
        $playlist->supprimer();
    }

    public function testPlaylistSupprimeeNePeutPasServirDeSourceDeLecture(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $playlist = new Playlist(1, 'Favoris', $utilisateur);
        $chanson = new Chanson(1, 'Chanson', 180, 'Paroles fictives.', [new Artiste(1, 'Artiste', 'Infos', 100)]);
        $playlist->ajouterChanson($chanson);
        $playlist->supprimer();

        $this->expectException(LogicException::class);
        $playlist->getChansonSuivante($chanson);
    }
}
