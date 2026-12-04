<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Album;
use App\Models\Artiste;
use App\Models\Chanson;
use App\Models\Playlist;
use App\Models\Utilisateur;
use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

final class UtilisateurTest extends TestCase
{
    public function testPlaylistEstAjouteeUneSeuleFoisEtDoitAppartenirAUtilisateur(): void
    {
        $proprietaire = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $autre = new Utilisateur(2, 'bob', 'bob@example.com', 'secret');
        $playlist = new Playlist(1, 'Favoris', $proprietaire);

        $proprietaire->ajouterPlaylist($playlist);

        self::assertCount(1, $proprietaire->getPlaylists());
        self::assertSame($proprietaire, $playlist->getProprietaire());

        try {
            $autre->ajouterPlaylist($playlist);
            self::fail('Un utilisateur ne peut pas ajouter la playlist d’un autre.');
        } catch (LogicException) {
            self::assertCount(0, $autre->getPlaylists());
            self::assertCount(1, $proprietaire->getPlaylists());
        }
    }

    public function testRetirerUnePlaylistActiveEstRefuseSansRompreAssociation(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $playlist = new Playlist(1, 'Favoris', $utilisateur);

        try {
            $utilisateur->retirerPlaylist($playlist);
            self::fail('Une playlist active ne doit pas être détachée de son propriétaire.');
        } catch (LogicException) {
            self::assertSame([$playlist], $utilisateur->getPlaylists());
            self::assertSame($utilisateur, $playlist->getProprietaire());
        }
    }

    public function testPlaylistSupprimeeNePeutPasEtreReattachee(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $playlist = new Playlist(1, 'Favoris', $utilisateur);
        $playlist->supprimer();

        $this->expectException(LogicException::class);
        $utilisateur->ajouterPlaylist($playlist);
    }

    public function testLikeEtAlbumNeSontPasDupliquesEtAlbumEstSynchronise(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $artiste = new Artiste(1, 'Artiste', 'Infos', 100);
        $chanson = new Chanson(1, 'Chanson', 180, 'Paroles fictives.', [$artiste]);
        $album = new Album(1, 'Album', 'album', new DateTimeImmutable('2026-01-01'));
        $autreAlbum = new Album(2, 'Autre album', 'album', new DateTimeImmutable('2026-01-01'));

        $utilisateur->ajouterAuxLikes($chanson);
        $utilisateur->ajouterAuxLikes($chanson);
        $utilisateur->enregistrerAlbum($album);
        $utilisateur->enregistrerAlbum($album);
        $autreAlbum->ajouterUtilisateur($utilisateur);

        self::assertSame([$chanson], $utilisateur->getChansonsLikees());
        self::assertSame([$utilisateur], $album->getUtilisateurs());
        self::assertSame([$album, $autreAlbum], $utilisateur->getAlbums());

        $album->retirerUtilisateur($utilisateur);

        self::assertSame([], $album->getUtilisateurs());
        self::assertSame([$autreAlbum], $utilisateur->getAlbums());

        $utilisateur->retirerAlbum($autreAlbum);

        self::assertSame([], $autreAlbum->getUtilisateurs());
        self::assertSame([], $utilisateur->getAlbums());
    }

    public function testRetirerAlbumDepuisUtilisateurSynchroniseLesDeuxCotes(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $album = new Album(1, 'Album', 'album', new DateTimeImmutable('2026-01-01'));
        $utilisateur->enregistrerAlbum($album);

        $utilisateur->retirerAlbum($album);

        self::assertSame([], $utilisateur->getAlbums());
        self::assertSame([], $album->getUtilisateurs());
    }

    public function testConnexionRefuseUnMauvaisEmailOuMotDePasse(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $utilisateur->creerCompte();

        self::assertTrue($utilisateur->seConnecter('alice@example.com', 'secret'));
        self::assertFalse($utilisateur->seConnecter('autre@example.com', 'secret'));
        self::assertFalse($utilisateur->seConnecter('alice@example.com', 'incorrect'));
    }

    public function testModificationProfilMetAJourLesDonneesEtLeMotDePasse(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $utilisateur->modifierProfil('Alice 2', 'alice2@example.com', 'nouveau-secret');

        self::assertSame('Alice 2', $utilisateur->getPseudo());
        self::assertSame('alice2@example.com', $utilisateur->getEmail());
        self::assertFalse($utilisateur->seConnecter('alice@example.com', 'secret'));
        self::assertTrue($utilisateur->seConnecter('alice2@example.com', 'nouveau-secret'));
    }

    public function testProfilEtCatalogueInvalidesSontRefuses(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');

        try {
            $utilisateur->modifierProfil('', 'invalide@example.com');
            self::fail('Un pseudo vide doit être refusé.');
        } catch (InvalidArgumentException) {
            self::assertSame('alice', $utilisateur->getPseudo());
            self::assertSame('alice@example.com', $utilisateur->getEmail());
        }

        $this->expectException(InvalidArgumentException::class);
        $utilisateur->rechercher('chanson', [new \stdClass()]);
    }

    public function testRechercheParArtisteEtMotCleVide(): void
    {
        $utilisateur = new Utilisateur(1, 'alice', 'alice@example.com', 'secret');
        $artiste = new Artiste(1, 'Aurore Dune', 'Infos', 100);
        $chanson = new Chanson(1, 'Brume legere', 180, 'Paroles fictives.', [$artiste]);

        self::assertSame([$chanson], $utilisateur->rechercher('aurore', [$chanson]));
        self::assertSame([], $utilisateur->rechercher('   ', [$chanson]));
    }
}
