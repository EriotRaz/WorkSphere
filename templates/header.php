<?php
/**
 * WorkSphere - Template Header
 * HTML doctype, head, opening body with offline indicator
 * Usage:
 *   $pageTitle = 'Ma Page';
 *   require 'templates/header.php';
 */

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escape($pageTitle ?? APP_NAME) ?> - <?= escape(APP_NAME) ?></title>
    <link rel="stylesheet" href="style.css">
    <?= $inlineCss ?? '' ?>
</head>
<body>
    <!-- Offline indicator -->
    <div class="offline-indicator" role="status" aria-live="polite">
         Hors ligne — les actions seront synchronisées automatiquement
    </div>
