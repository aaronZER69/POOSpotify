<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Abonnement;
use App\Models\Album;
use App\Models\Artiste;
use App\Models\Chanson;
use App\Models\Playlist;
use App\Models\Utilisateur;
use DateTimeImmutable;
use InvalidArgumentException;

final class ChargeurDonnees
{
    /**
     * Transforme les tableaux de données en objets et synchronise leurs associations.
     *
     * @param array<string, mixed> $donnees
     * @return array{
     *     abonnements: array<int, Abonnement>,
     *     utilisateurs: array<int, Utilisateur>,
     *     playlists: array<int, Playlist>,
     *     chansons: array<int, Chanson>,
     *     artistes: array<int, Artiste>,
     *     albums: array<int, Album>
     * }
     */
    public function charger(array $donnees): array
    {
        $champsIdentifiant = [
            'abonnements' => 'idAbonnement',
            'utilisateurs' => 'idUtilisateur',
            'playlists' => 'idPlaylist',
            'chansons' => 'idChanson',
            'artistes' => 'idArtiste',
            'albums' => 'idAlbum',
        ];
        $enregistrements = [];
        foreach ($champsIdentifiant as $section => $champIdentifiant) {
            if (!array_key_exists($section, $donnees) || !is_array($donnees[$section])) {
                throw new InvalidArgumentException("La section de données « {$section} » est absente ou invalide.");
            }
            $enregistrements[$section] = $this->indexerEnregistrements(
                $donnees[$section],
                $section,
                $champIdentifiant
            );
        }

        $this->verifierAffectationsAbonnements(
            $enregistrements['utilisateurs'],
            $enregistrements['abonnements']
        );

        $abonnements = [];
        foreach ($enregistrements['abonnements'] as $id => $enregistrement) {
            $abonnements[$id] = new Abonnement(
                $id,
                $this->chaine($enregistrement, 'typeOffre', 'abonnements', $id),
                $this->nombre($enregistrement, 'prix', 'abonnements', $id),
                $this->date($enregistrement, 'dateDebut', 'abonnements', $id),
                $this->date($enregistrement, 'dateFin', 'abonnements', $id)
            );
        }

        $utilisateurs = [];
        foreach ($enregistrements['utilisateurs'] as $id => $enregistrement) {
            $idAbonnement = $this->entier($enregistrement, 'idAbonnement', 'utilisateurs', $id);
            $utilisateur = new Utilisateur(
                $id,
                $this->chaine($enregistrement, 'pseudo', 'utilisateurs', $id),
                $this->chaine($enregistrement, 'email', 'utilisateurs', $id),
                $this->chaine($enregistrement, 'motDePasse', 'utilisateurs', $id)
            );
            $utilisateur->creerCompte($abonnements[$idAbonnement]);
            $utilisateurs[$id] = $utilisateur;
        }

        $artistes = [];
        foreach ($enregistrements['artistes'] as $id => $enregistrement) {
            $artistes[$id] = new Artiste(
                $id,
                $this->chaine($enregistrement, 'nom', 'artistes', $id),
                $this->chaine($enregistrement, 'infos', 'artistes', $id),
                $this->entier($enregistrement, 'nbAuditeursMensuels', 'artistes', $id)
            );
        }

        $albums = [];
        foreach ($enregistrements['albums'] as $id => $enregistrement) {
            $albums[$id] = new Album(
                $id,
                $this->chaine($enregistrement, 'titre', 'albums', $id),
                $this->chaine($enregistrement, 'typeSortie', 'albums', $id),
                $this->date($enregistrement, 'dateSortie', 'albums', $id)
            );
        }

        $chansons = [];
        foreach ($enregistrements['chansons'] as $id => $enregistrement) {
            $contexte = "chansons #{$id}";
            $idsArtistes = $this->listeIdentifiants($enregistrement, 'idArtistes', $contexte);
            if ($idsArtistes === []) {
                throw new InvalidArgumentException("La chanson #{$id} doit avoir au moins un artiste.");
            }

            $artistesDeChanson = [];
            foreach ($idsArtistes as $idArtiste) {
                $artistesDeChanson[] = $this->objet($artistes, $idArtiste, 'artiste', $contexte);
            }

            $chanson = new Chanson(
                $id,
                $this->chaine($enregistrement, 'titre', 'chansons', $id),
                $this->entier($enregistrement, 'dureeSecondes', 'chansons', $id),
                $this->chaine($enregistrement, 'paroles', 'chansons', $id),
                $artistesDeChanson
            );
            $idAlbum = $this->entier($enregistrement, 'idAlbum', 'chansons', $id);
            $chanson->setAlbum($this->objet($albums, $idAlbum, 'album', $contexte));
            $chansons[$id] = $chanson;
        }

        foreach ($enregistrements['albums'] as $id => $enregistrement) {
            $contexte = "albums #{$id}";
            foreach ($this->listeIdentifiants($enregistrement, 'idArtistes', $contexte) as $idArtiste) {
                $albums[$id]->ajouterArtiste($this->objet($artistes, $idArtiste, 'artiste', $contexte));
            }

            if ($albums[$id]->getChansons() === []) {
                throw new InvalidArgumentException("L'album #{$id} doit contenir au moins une chanson.");
            }
            if ($albums[$id]->getArtistes() === []) {
                throw new InvalidArgumentException("L'album #{$id} doit avoir au moins un artiste.");
            }
        }

        foreach ($enregistrements['utilisateurs'] as $id => $enregistrement) {
            $contexte = "utilisateurs #{$id}";
            foreach ($this->listeIdentifiants($enregistrement, 'idAlbums', $contexte) as $idAlbum) {
                $utilisateurs[$id]->enregistrerAlbum($this->objet($albums, $idAlbum, 'album', $contexte));
            }
            foreach ($this->listeIdentifiants($enregistrement, 'idChansonsLikees', $contexte) as $idChanson) {
                $utilisateurs[$id]->ajouterAuxLikes($this->objet($chansons, $idChanson, 'chanson', $contexte));
            }
        }

        $playlists = [];
        foreach ($enregistrements['playlists'] as $id => $enregistrement) {
            $contexte = "playlists #{$id}";
            $idProprietaire = $this->entier($enregistrement, 'idProprietaire', 'playlists', $id);
            $playlist = new Playlist(
                $id,
                $this->chaine($enregistrement, 'nom', 'playlists', $id),
                $this->objet($utilisateurs, $idProprietaire, 'utilisateur', $contexte),
                $this->booleen($enregistrement, 'disponibleHorsLigne', 'playlists', $id)
            );
            foreach ($this->listeIdentifiants($enregistrement, 'idChansons', $contexte) as $idChanson) {
                $playlist->ajouterChanson($this->objet($chansons, $idChanson, 'chanson', $contexte));
            }
            $playlists[$id] = $playlist;
        }

        return [
            'abonnements' => $abonnements,
            'utilisateurs' => $utilisateurs,
            'playlists' => $playlists,
            'chansons' => $chansons,
            'artistes' => $artistes,
            'albums' => $albums,
        ];
    }

    /**
     * @param array<int|string, mixed> $enregistrements
     * @return array<int, array<string, mixed>>
     */
    private function indexerEnregistrements(array $enregistrements, string $section, string $champIdentifiant): array
    {
        $index = [];
        foreach ($enregistrements as $position => $enregistrement) {
            if (!is_array($enregistrement)) {
                throw new InvalidArgumentException("L'enregistrement {$position} de « {$section} » doit être un tableau.");
            }
            $id = $this->entier($enregistrement, $champIdentifiant, $section, $position);
            if (array_key_exists($id, $index)) {
                throw new InvalidArgumentException("Identifiant dupliqué #{$id} dans la section « {$section} ».");
            }
            $index[$id] = $enregistrement;
        }

        return $index;
    }

    /**
     * @param array<int, array<string, mixed>> $utilisateurs
     * @param array<int, array<string, mixed>> $abonnements
     */
    private function verifierAffectationsAbonnements(array $utilisateurs, array $abonnements): void
    {
        $affectations = [];
        foreach ($utilisateurs as $id => $utilisateur) {
            $idAbonnement = $this->entier($utilisateur, 'idAbonnement', 'utilisateurs', $id);
            if (!array_key_exists($idAbonnement, $abonnements)) {
                throw new InvalidArgumentException(
                    "L'utilisateur #{$id} référence l'abonnement inexistant #{$idAbonnement}."
                );
            }
            if (isset($affectations[$idAbonnement])) {
                throw new InvalidArgumentException(
                    "L'abonnement #{$idAbonnement} est attribué à plusieurs utilisateurs."
                );
            }
            $affectations[$idAbonnement] = $id;
        }

        foreach ($abonnements as $id => $_) {
            if (!isset($affectations[$id])) {
                throw new InvalidArgumentException("L'abonnement #{$id} n'est attribué à aucun utilisateur.");
            }
        }
    }

    /**
     * @param array<int, object> $objets
     * @return object
     */
    private function objet(array $objets, int $id, string $type, string $contexte): object
    {
        if (!array_key_exists($id, $objets)) {
            throw new InvalidArgumentException(
                "{$contexte} référence l'identifiant #{$id} d'un objet de type « {$type} » absent."
            );
        }

        return $objets[$id];
    }

    /**
     * @param array<string, mixed> $enregistrement
     */
    private function valeur(array $enregistrement, string $champ, string $section, int|string $id): mixed
    {
        if (!array_key_exists($champ, $enregistrement)) {
            throw new InvalidArgumentException("Le champ « {$champ} » manque dans {$section} #{$id}.");
        }

        return $enregistrement[$champ];
    }

    /**
     * @param array<string, mixed> $enregistrement
     */
    private function chaine(array $enregistrement, string $champ, string $section, int $id): string
    {
        $valeur = $this->valeur($enregistrement, $champ, $section, $id);
        if (!is_string($valeur)) {
            throw new InvalidArgumentException("Le champ « {$champ} » de {$section} #{$id} doit être une chaîne.");
        }

        return $valeur;
    }

    /**
     * @param array<string, mixed> $enregistrement
     */
    private function entier(array $enregistrement, string $champ, string $section, int|string $id): int
    {
        $valeur = $this->valeur($enregistrement, $champ, $section, $id);
        if (!is_int($valeur)) {
            throw new InvalidArgumentException("Le champ « {$champ} » de {$section} #{$id} doit être un entier.");
        }

        return $valeur;
    }

    /**
     * @param array<string, mixed> $enregistrement
     */
    private function nombre(array $enregistrement, string $champ, string $section, int $id): float
    {
        $valeur = $this->valeur($enregistrement, $champ, $section, $id);
        if ((!is_int($valeur) && !is_float($valeur)) || !is_finite((float) $valeur)) {
            throw new InvalidArgumentException("Le champ « {$champ} » de {$section} #{$id} doit être un nombre fini.");
        }

        return (float) $valeur;
    }

    /**
     * @param array<string, mixed> $enregistrement
     */
    private function booleen(array $enregistrement, string $champ, string $section, int $id): bool
    {
        $valeur = $this->valeur($enregistrement, $champ, $section, $id);
        if (!is_bool($valeur)) {
            throw new InvalidArgumentException("Le champ « {$champ} » de {$section} #{$id} doit être un booléen.");
        }

        return $valeur;
    }

    /**
     * @param array<string, mixed> $enregistrement
     * @return int[]
     */
    private function listeIdentifiants(array $enregistrement, string $champ, string $contexte): array
    {
        if (!array_key_exists($champ, $enregistrement) || !is_array($enregistrement[$champ])) {
            throw new InvalidArgumentException("Le champ « {$champ} » de {$contexte} doit être une liste d'identifiants.");
        }
        if (!array_is_list($enregistrement[$champ])) {
            throw new InvalidArgumentException("Le champ « {$champ} » de {$contexte} doit être une liste numérique.");
        }

        $ids = [];
        foreach ($enregistrement[$champ] as $id) {
            if (!is_int($id)) {
                throw new InvalidArgumentException("La liste « {$champ} » de {$contexte} contient un identifiant non entier.");
            }
            if (in_array($id, $ids, true)) {
                throw new InvalidArgumentException("La liste « {$champ} » de {$contexte} contient l'identifiant #{$id} en double.");
            }
            $ids[] = $id;
        }

        return $ids;
    }

    /**
     * @param array<string, mixed> $enregistrement
     */
    private function date(array $enregistrement, string $champ, string $section, int $id): DateTimeImmutable
    {
        $valeur = $this->chaine($enregistrement, $champ, $section, $id);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        $erreurs = DateTimeImmutable::getLastErrors();
        if ($date === false
            || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))
            || $date->format('Y-m-d') !== $valeur
        ) {
            throw new InvalidArgumentException(
                "La date « {$valeur} » du champ « {$champ} » de {$section} #{$id} est invalide (format AAAA-MM-JJ attendu)."
            );
        }

        return $date;
    }
}
