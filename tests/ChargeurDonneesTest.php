<?php

declare(strict_types=1);

namespace Tests;

use App\Data\ChargeurDonnees;
use App\Models\Abonnement;
use App\Models\Album;
use App\Models\Artiste;
use App\Models\Chanson;
use App\Models\Playlist;
use App\Models\Utilisateur;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ChargeurDonneesTest extends TestCase
{
    public function testChargeLesQuantitesMinimalesEnInstances(): void
    {
        $catalogue = $this->chargerFixture();

        self::assertCount(4, $catalogue['utilisateurs']);
        self::assertCount(4, $catalogue['abonnements']);
        self::assertCount(4, $catalogue['playlists']);
        self::assertCount(10, $catalogue['chansons']);
        self::assertCount(4, $catalogue['artistes']);
        self::assertCount(3, $catalogue['albums']);

        self::assertContainsOnlyInstancesOf(Abonnement::class, $catalogue['abonnements']);
        self::assertContainsOnlyInstancesOf(Utilisateur::class, $catalogue['utilisateurs']);
        self::assertContainsOnlyInstancesOf(Playlist::class, $catalogue['playlists']);
        self::assertContainsOnlyInstancesOf(Chanson::class, $catalogue['chansons']);
        self::assertContainsOnlyInstancesOf(Artiste::class, $catalogue['artistes']);
        self::assertContainsOnlyInstancesOf(Album::class, $catalogue['albums']);
    }

    public function testToutesLesAssociationsChargeesSontCoherentes(): void
    {
        $catalogue = $this->chargerFixture();

        foreach ($catalogue['utilisateurs'] as $utilisateur) {
            $abonnement = $utilisateur->getAbonnement();
            self::assertNotNull($abonnement);
            self::assertSame($utilisateur, $abonnement->getUtilisateur());

            foreach ($utilisateur->getPlaylists() as $playlist) {
                self::assertSame($utilisateur, $playlist->getProprietaire());
            }
            foreach ($utilisateur->getChansonsLikees() as $chanson) {
                self::assertSame($chanson, $catalogue['chansons'][$chanson->getIdChanson()]);
            }
            foreach ($utilisateur->getAlbums() as $album) {
                self::assertContains($utilisateur, $album->getUtilisateurs());
            }
        }

        foreach ($catalogue['playlists'] as $playlist) {
            self::assertContains($playlist, $playlist->getProprietaire()->getPlaylists());
            foreach ($playlist->getChansons() as $chanson) {
                self::assertSame($chanson, $catalogue['chansons'][$chanson->getIdChanson()]);
            }
        }

        foreach ($catalogue['chansons'] as $chanson) {
            self::assertNotEmpty($chanson->getArtistes());
            foreach ($chanson->getArtistes() as $artiste) {
                self::assertContains($chanson, $artiste->getChansons());
            }

            $album = $chanson->getAlbum();
            self::assertNotNull($album);
            self::assertContains($chanson, $album->getChansons());
        }

        foreach ($catalogue['albums'] as $album) {
            self::assertNotEmpty($album->getChansons());
            self::assertNotEmpty($album->getArtistes());
            foreach ($album->getArtistes() as $artiste) {
                self::assertContains($album, $artiste->getAlbums());
            }
            foreach ($album->getUtilisateurs() as $utilisateur) {
                self::assertContains($album, $utilisateur->getAlbums());
            }
        }
    }

    public function testObjetsChargesPeuventEtreUtilisesParLesMethodesMetier(): void
    {
        $catalogue = $this->chargerFixture();
        $utilisateur = $catalogue['utilisateurs'][1];
        $playlist = $catalogue['playlists'][1];
        $premiereChanson = $catalogue['chansons'][1];
        $chansonSuivante = $catalogue['chansons'][2];

        self::assertTrue($utilisateur->seConnecter('alice@example.test', 'demo-alice-2026'));
        self::assertSame([$premiereChanson], $utilisateur->rechercher('Brume legere', $catalogue['chansons']));
        self::assertSame($chansonSuivante, $premiereChanson->skipChanson($playlist));
        self::assertTrue($chansonSuivante->estEnLecture());
    }

    public function testRefuseUnAlbumSansChanson(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['chansons'] = array_values(array_filter(
            $donnees['chansons'],
            static fn (array $chanson): bool => $chanson['idAlbum'] !== 1
        ));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("L'album #1 doit contenir au moins une chanson.");
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testRefuseUnAlbumSansArtiste(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['albums'][0]['idArtistes'] = [];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("L'album #1 doit avoir au moins un artiste.");
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testSignaleUneReferenceVersUneChansonAbsente(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['playlists'][0]['idChansons'] = [999];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'playlists #1 référence l\'identifiant #999 d\'un objet de type « chanson » absent.'
        );
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testSignaleUnArtisteAbsentDansUneChanson(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['chansons'][0]['idArtistes'] = [999];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'chansons #1 référence l\'identifiant #999 d\'un objet de type « artiste » absent.'
        );
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testSignaleUnAbonnementReferenceAbsent(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['utilisateurs'][0]['idAbonnement'] = 999;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("L'utilisateur #1 référence l'abonnement inexistant #999.");
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testSignaleUnePlaylistAvecProprietaireAbsent(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['playlists'][0]['idProprietaire'] = 999;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'playlists #1 référence l\'identifiant #999 d\'un objet de type « utilisateur » absent.'
        );
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testSignaleUnLikeVersUneChansonAbsente(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['utilisateurs'][0]['idChansonsLikees'] = [999];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'utilisateurs #1 référence l\'identifiant #999 d\'un objet de type « chanson » absent.'
        );
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testSignaleUnAlbumEnregistreAbsent(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['utilisateurs'][0]['idAlbums'] = [999];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'utilisateurs #1 référence l\'identifiant #999 d\'un objet de type « album » absent.'
        );
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testSignaleUnAlbumReferenceParChansonAbsent(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['chansons'][0]['idAlbum'] = 999;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'chansons #1 référence l\'identifiant #999 d\'un objet de type « album » absent.'
        );
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testSignaleUnArtisteAbsentDansUnAlbum(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['albums'][0]['idArtistes'] = [999];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'albums #1 référence l\'identifiant #999 d\'un objet de type « artiste » absent.'
        );
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testRefuseUnAbonnementPartageEntreDeuxUtilisateurs(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['utilisateurs'][1]['idAbonnement'] = 1;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("L'abonnement #1 est attribué à plusieurs utilisateurs.");
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testRefuseLesDoublonsDansUneAssociation(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['chansons'][0]['idArtistes'] = [1, 1];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("La liste « idArtistes » de chansons #1 contient l'identifiant #1 en double.");
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testRefuseUnIdentifiantDupliqueDansUneSection(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['artistes'][1]['idArtiste'] = $donnees['artistes'][0]['idArtiste'];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Identifiant dupliqué #1 dans la section « artistes ».');
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testRefuseUneSectionDeDonneesAbsente(): void
    {
        $donnees = $this->donneesFixture();
        unset($donnees['playlists']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('La section de données « playlists » est absente ou invalide.');
        (new ChargeurDonnees())->charger($donnees);
    }

    public function testRefuseUneDateInvalide(): void
    {
        $donnees = $this->donneesFixture();
        $donnees['abonnements'][0]['dateDebut'] = '2026-02-30';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('La date « 2026-02-30 »');
        (new ChargeurDonnees())->charger($donnees);
    }

    /**
     * @return array<string, mixed>
     */
    private function chargerFixture(): array
    {
        return (new ChargeurDonnees())->charger($this->donneesFixture());
    }

    /**
     * @return array<string, mixed>
     */
    private function donneesFixture(): array
    {
        return require __DIR__ . '/../data/donnees_test.php';
    }
}
