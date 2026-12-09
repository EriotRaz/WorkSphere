<?php
require_once 'config.php';
$requireRole = null;
require 'templates/auth_guard.php';
$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$recipient_id = intval($_GET['to'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_private_message') {
    // handled by actions.php? redirect
}
$pageTitle = 'Chat privé';
require 'templates/header.php';
?>
<div class="container">
    <h1>Chat privé</h1>
    <form method="GET" style="margin-bottom:16px;">
        <select name="to" onchange="this.form.submit()">
            <option value="">Choisir un contact</option>
            <?php foreach ($db->query("SELECT id, full_name FROM users WHERE id != $user_id") as $u): ?>
                <option value="<?= (int)$u['id'] ?>" <?= $recipient_id === (int)$u['id'] ? 'selected' : '' ?>><?= escape($u['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php if ($recipient_id): ?>
        <div style="border:1px solid var(--border);border-radius:10px;padding:16px;max-height:400px;overflow:auto;margin-bottom:16px;">
            <?php
            $stmt = $db->prepare("SELECT pm.*, u.full_name FROM private_messages pm JOIN users u ON pm.sender_id = u.id WHERE (sender_id=? AND recipient_id=?) OR (sender_id=? AND recipient_id=?) ORDER BY created_at ASC");
            $stmt->execute([$user_id, $recipient_id, $recipient_id, $user_id]);
            foreach ($stmt->fetchAll() as $m):
            ?>
                <div style="margin-bottom:8px;">
                    <strong><?= escape($m['full_name']) ?>:</strong> <?= escape($m['content']) ?>
                    <span style="font-size:11px;color:var(--muted);"><?= timeAgo($m['created_at']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <form method="POST" action="actions.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="send_private_message">
            <input type="hidden" name="recipient_id" value="<?= $recipient_id ?>">
            <input type="text" name="content" required style="width:70%;padding:10px;">
            <button type="submit" class="btn btn-primary" style="padding:10px 14px;">Envoyer</button>
        </form>
    <?php endif; ?>
</div>
<?php require 'templates/footer.php'; ?>
