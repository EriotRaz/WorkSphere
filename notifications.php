<?php
require_once 'config.php';
require 'templates/auth_guard.php';
header('Content-Type: application/json');

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    $stmt = $db->prepare("SELECT id, type, message, reference_id, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
    $stmt->execute([$user_id]);
    echo json_encode(['notifications' => $stmt->fetchAll()]);
    exit;
}
if ($action === 'mark_read') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    echo json_encode(['ok' => true]);
    exit;
}
if ($action === 'mark_all') {
    $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ?");
    $stmt->execute([$user_id]);
    echo json_encode(['ok' => true]);
    exit;
}
echo json_encode(['error' => 'unknown action']);
