<?php
/**
 * WorkSphere - Template Alert
 * Reusable alert component
 * Usage:
 *   $alertMsg = 'Message';
 *   $alertType = 'success' | 'error' | 'warning' | 'info';
 *   require 'templates/alert.php';
 */

$alertType = $alertType ?? 'info';
$alertClasses = [
    'success' => 'alert-success',
    'error'   => 'alert-error',
    'warning' => 'alert-warning',
    'info'    => 'alert-info',
];
$alertClass = $alertClasses[$alertType] ?? 'alert-info';

?>
<?php if (!empty($alertMsg)): ?>
    <div class="alert <?= $alertClass ?>" role="alert"><?= escape($alertMsg) ?></div>
<?php endif; ?>
