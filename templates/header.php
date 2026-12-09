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
    <div id="notif-badge" style="position:fixed;top:12px;right:12px;background:#991b1b;color:#fff;padding:4px 8px;border-radius:999px;font-size:12px;display:none;z-index:9999;">0</div>
    <!-- Offline indicator -->
    <div class="offline-indicator" role="status" aria-live="polite">
         Hors ligne — les actions seront synchronisées automatiquement
    </div>
