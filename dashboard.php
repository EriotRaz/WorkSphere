<?php
require_once 'config.php';

$requireRole = null;
require 'templates/auth_guard.php';

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'user';

// Statistiques globales
$users_count = $db->query("SELECT COUNT(*) as cnt FROM users")->fetch()['cnt'];
$messages_count = $db->query("SELECT COUNT(*) as cnt FROM messages")->fetch()['cnt'];
$events_count = $db->query("SELECT COUNT(*) as cnt FROM events WHERE event_date >= CURDATE()")->fetch()['cnt'];
$teams_count = $db->query("SELECT COUNT(*) as cnt FROM teams")->fetch()['cnt'];

// Utilisateur courant
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$current_user = $stmt->fetch();

// Activité récente
$recent_activity = $db->query("
    SELECT 'message' as type, m.id, m.created_at, u.full_name, CONCAT('Message de ', u.full_name) as action
    FROM messages m
    JOIN users u ON m.user_id = u.id
    UNION ALL
    SELECT 'event', e.id, e.created_at, u.full_name, CONCAT('Événement: ', e.title)
    FROM events e
    JOIN users u ON e.created_by = u.id
    ORDER BY created_at DESC
    LIMIT 10
")->fetchAll();

$pageTitle = 'Tableau de bord';
require 'templates/header.php';

?>
    <div class="container">
        <a href="index.php" class="back-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Retour à l'accueil
        </a>
        
        <div class="header">
            <h1> Tableau de bord</h1>
            <p>Bonjour <?= escape($current_user['full_name'] ?? 'Utilisateur') ?>, voici l'essentiel.</p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= (int)$users_count ?></div>
                <div class="stat-label">Membres</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= (int)$messages_count ?></div>
                <div class="stat-label">Messages échangés</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= (int)$events_count ?></div>
                <div class="stat-label">Événements à venir</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= (int)$teams_count ?></div>
                <div class="stat-label">Équipes actives</div>
            </div>
        </div>
        
        <div class="section">
            <h2 class="section-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="18 13 22 9 18 5M22 9H10m0 0l-4 4m4-4v10"/></svg>
                Accès rapide
            </h2>
            <div class="links-grid">
                <a href="index.php" class="link-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    Messages
                </a>
                <a href="teams.php" class="link-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    Équipes
                </a>
                <a href="search.php" class="link-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    Rechercher
                </a>
                <a href="profile.php" class="link-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Mon profil
                </a>
                <?php if ($user_role === 'admin'): ?>
                <a href="admin.php" class="link-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/></svg>
                    Administration
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="section">
            <h2 class="section-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                Activité récente
            </h2>
            <?php if (!empty($recent_activity)): ?>
            <div class="activity-list">
                <?php foreach ($recent_activity as $activity): ?>
                <div class="activity-item">
                    <span class="activity-action"><?= escape($activity['action']) ?></span>
                    <span class="activity-time"><?= timeAgo($activity['created_at']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <p>Rien de nouveau pour l'instant.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
<?php require 'templates/footer.php'; ?>
