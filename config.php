<?php
/*
 * Réglages du serveur de Fluent Lab.
 *
 * setup_code : code demandé UNE seule fois, à la création du mot de passe
 * de l'admin (page /admin/, « Première installation »). Remplace-le par un
 * code à toi avant de mettre le site en ligne. Tant qu'il vaut « change-moi »
 * ou qu'il est vide, l'installation est refusée.
 */
return [
    'setup_code' => 'change-moi',

    // Dossier de la base de données (SQLite). Par défaut data/, protégé par
    // data/.htaccess sur Apache / LiteSpeed. Sur un serveur nginx, mets ici un
    // dossier hors du dossier public, par exemple __DIR__ . '/../fluent-lab-data'.
    'data_dir' => __DIR__ . '/data',

    // Nombre d'anciennes versions du contenu gardées pour « Revenir à une ancienne version ».
    'versions_kept' => 100,

    // Taille maximale d'une photo envoyée depuis l'admin, en mégaoctets.
    'upload_max_mb' => 6,
];
