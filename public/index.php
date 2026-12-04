<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/autoload.php';

use App\Data\ChargeurDonnees;
use App\Models\Playlist;

$donnees = require dirname(__DIR__) . '/data/donnees_test.php';
$catalogue = (new ChargeurDonnees())->charger($donnees);
$echapper = static fn (string|int|float $valeur): string => htmlspecialchars(
    (string) $valeur,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$formaterDuree = static function (int $secondes): string {
    return sprintf('%d:%02d', intdiv($secondes, 60), $secondes % 60);
};

$playlistDemo = reset($catalogue['playlists']);
$lectureDemo = null;
if ($playlistDemo instanceof Playlist && $playlistDemo->getChansons() !== []) {
    $premiereChanson = $playlistDemo->getChansons()[0];
    $premiereChanson->jouer();
    $chansonSuivante = $premiereChanson->skipChanson($playlistDemo);
    $lectureDemo = [
        'playlist' => $playlistDemo,
        'premiere' => $premiereChanson,
        'suivante' => $chansonSuivante,
    ];
}

$nombreObjets = array_map('count', $catalogue);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>POOSpotify — démonstration POO</title>
    <style>
        :root {
            color-scheme: dark;
            --fond: #101411;
            --surface: #1b211d;
            --surface-claire: #242d27;
            --texte: #f3f5f3;
            --muet: #b6c0b9;
            --vert: #75e0a1;
            --bordure: #354139;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--fond);
            color: var(--texte);
            font: 16px/1.55 system-ui, sans-serif;
        }
        header, main, footer { width: min(1120px, calc(100% - 32px)); margin: auto; }
        header { padding: 48px 0 24px; }
        h1, h2, h3, p { margin-top: 0; }
        h1 { font-size: clamp(2rem, 5vw, 3.5rem); line-height: 1.08; margin-bottom: 12px; }
        h2 { margin: 0 0 18px; font-size: 1.65rem; }
        h3 { margin-bottom: 8px; }
        a { color: var(--vert); }
        .intro, .muted, footer { color: var(--muet); }
        .stats, .grid { display: grid; gap: 14px; }
        .stats { grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); margin: 28px 0; }
        .grid { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
        .stat, .card, .demo {
            border: 1px solid var(--bordure);
            border-radius: 14px;
            background: var(--surface);
            padding: 18px;
        }
        .stat strong { display: block; color: var(--vert); font-size: 1.7rem; }
        section { margin: 34px 0; }
        .tag {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 99px;
            background: var(--surface-claire);
            color: var(--vert);
            font-size: .85rem;
        }
        ul { padding-left: 20px; margin-bottom: 0; }
        li + li { margin-top: 5px; }
        .demo { border-color: #3e7654; background: #17241b; }
        .two-columns { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px; }
        footer { padding: 16px 0 40px; }
    </style>
</head>
<body>
<header>
    <p class="tag">Projet pédagogique · programmation orientée objet</p>
    <h1>POOSpotify</h1>
    <p class="intro">Une petite bibliothèque musicale construite avec six classes métier, leurs associations et des données fictives.</p>
    <div class="stats" aria-label="Objets chargés">
        <?php foreach ([
            'utilisateurs' => 'utilisateurs',
            'abonnements' => 'abonnements',
            'artistes' => 'artistes',
            'albums' => 'albums',
            'chansons' => 'chansons',
            'playlists' => 'playlists',
        ] as $cle => $libelle): ?>
            <div class="stat"><strong><?= $echapper($nombreObjets[$cle]) ?></strong><?= $echapper($libelle) ?></div>
        <?php endforeach; ?>
    </div>
</header>

<main>
    <?php if ($lectureDemo !== null): ?>
        <section class="demo" aria-labelledby="lecture-title">
            <h2 id="lecture-title">Démonstration de lecture</h2>
            <p>
                Dans « <?= $echapper($lectureDemo['playlist']->getNom()) ?> »,
                <strong><?= $echapper($lectureDemo['premiere']->getTitre()) ?></strong>
                a été jouée puis passée.
                <?php if ($lectureDemo['suivante'] !== null): ?>
                    La chanson suivante est
                    <strong><?= $echapper($lectureDemo['suivante']->getTitre()) ?></strong>,
                    maintenant en lecture.
                <?php else: ?>
                    C’était la dernière chanson de la playlist.
                <?php endif; ?>
            </p>
            <p class="muted">Cette démonstration appelle réellement <code>jouer()</code> et <code>skipChanson()</code>.</p>
        </section>
    <?php endif; ?>

    <section aria-labelledby="users-title">
        <h2 id="users-title">Utilisateurs et abonnements</h2>
        <div class="grid">
            <?php foreach ($catalogue['utilisateurs'] as $utilisateur): ?>
                <article class="card">
                    <h3><?= $echapper($utilisateur->getPseudo()) ?></h3>
                    <p class="muted"><?= $echapper($utilisateur->getEmail()) ?></p>
                    <?php $abonnement = $utilisateur->getAbonnement(); ?>
                    <p>Offre <span class="tag"><?= $echapper($abonnement?->getTypeOffre() ?? 'aucune') ?></span>
                        · <?= $echapper(number_format($abonnement?->getPrix() ?? 0, 2, ',', ' ')) ?> €</p>
                    <p><strong>Playlists</strong></p>
                    <ul>
                        <?php foreach ($utilisateur->getPlaylists() as $playlist): ?>
                            <li><?= $echapper($playlist->getNom()) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p><strong>Likes</strong></p>
                    <ul>
                        <?php foreach ($utilisateur->getChansonsLikees() as $chanson): ?>
                            <li><?= $echapper($chanson->getTitre()) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p><strong>Albums enregistrés</strong></p>
                    <ul>
                        <?php foreach ($utilisateur->getAlbums() as $album): ?>
                            <li><?= $echapper($album->getTitre()) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section aria-labelledby="artists-title">
        <h2 id="artists-title">Artistes</h2>
        <div class="grid">
            <?php foreach ($catalogue['artistes'] as $artiste): ?>
                <?php $statistiques = $artiste->consulterStatistiques(); ?>
                <article class="card">
                    <h3><?= $echapper($artiste->getNom()) ?></h3>
                    <p><?= $echapper($artiste->getInfos()) ?></p>
                    <p class="muted">
                        <?= $echapper(number_format($statistiques['nbAuditeursMensuels'], 0, ',', ' ')) ?> auditeurs mensuels
                        · <?= $echapper($statistiques['nbChansons']) ?> chansons
                        · <?= $echapper($statistiques['nbAlbums']) ?> albums
                    </p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section aria-labelledby="albums-title">
        <h2 id="albums-title">Albums et composition</h2>
        <div class="grid">
            <?php foreach ($catalogue['albums'] as $album): ?>
                <article class="card">
                    <h3><?= $echapper($album->getTitre()) ?></h3>
                    <p class="muted">
                        <?= $echapper($album->getTypeSortie()) ?>
                        · publié le <?= $echapper($album->getDateSortie()->format('d/m/Y')) ?>
                    </p>
                    <p>
                        <?= $echapper(implode(', ', array_map(
                            static fn ($artiste): string => $artiste->getNom(),
                            $album->getArtistes()
                        ))) ?>
                    </p>
                    <p><strong><?= $echapper($formaterDuree($album->getDuree())) ?></strong>
                        · <?= $echapper(count($album->getChansons())) ?> chansons</p>
                    <ul>
                        <?php foreach ($album->getChansons() as $chanson): ?>
                            <li><?= $echapper($chanson->getTitre()) ?> <span class="muted">(<?= $echapper($formaterDuree($chanson->getDureeSecondes())) ?>)</span></li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section aria-labelledby="playlists-title">
        <h2 id="playlists-title">Playlists</h2>
        <div class="grid">
            <?php foreach ($catalogue['playlists'] as $playlist): ?>
                <article class="card">
                    <h3><?= $echapper($playlist->getNom()) ?></h3>
                    <p class="muted">
                        Par <?= $echapper($playlist->getProprietaire()->getPseudo()) ?>
                        · <?= $playlist->isDisponibleHorsLigne() ? 'disponible hors ligne' : 'en ligne' ?>
                    </p>
                    <ul>
                        <?php foreach ($playlist->getChansons() as $chanson): ?>
                            <li>
                                <?= $echapper($chanson->getTitre()) ?>
                                <?php if ($chanson->estEnLecture()): ?><span class="tag">en lecture</span><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section aria-labelledby="songs-title">
        <h2 id="songs-title">Catalogue des chansons</h2>
        <div class="grid">
            <?php foreach ($catalogue['chansons'] as $chanson): ?>
                <article class="card">
                    <h3><?= $echapper($chanson->getTitre()) ?></h3>
                    <p class="muted">
                        <?= $echapper(implode(', ', array_map(
                            static fn ($artiste): string => $artiste->getNom(),
                            $chanson->getArtistes()
                        ))) ?>
                        · <?= $echapper($formaterDuree($chanson->getDureeSecondes())) ?>
                    </p>
                    <p><?= $echapper($chanson->afficherParoles()) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<footer>
    Démonstration locale basée sur les données fictives de <code>data/donnees_test.php</code>.
</footer>
</body>
</html>
