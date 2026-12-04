<?php

declare(strict_types=1);

/**
 * Chargeur automatique de classes (équivalent PSR-4 de Composer).
 * Permet de lancer le projet sans installer Composer.
 *
 * Règle : le namespace App\Models\Chanson correspond au fichier src/Models/Chanson.php
 */
spl_autoload_register(function (string $classe): void {
    $prefixe = 'App\\';

    if (strncmp($classe, $prefixe, strlen($prefixe)) !== 0) {
        return;
    }

    $cheminRelatif = str_replace('\\', '/', substr($classe, strlen($prefixe)));
    $fichier = __DIR__ . '/src/' . $cheminRelatif . '.php';

    if (is_file($fichier)) {
        require $fichier;
    }
});
