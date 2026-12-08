<?php
require_once 'config.php';

$requireRole = null;
require 'templates/auth_guard.php';

$db = Database::getInstance();
$search = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'all';

$results = ['users' => [], 'messages' => [], 'events' => [], 'teams' => []];

if ($search) {
    $search_term = '%' . $search . '%';
    $limit = 10;
    
    if ($type === 'all' || $type === 'users') {
        $stmt = $db->prepare("SELECT id, username, full_name, avatar FROM users WHERE username LIKE ? OR full_name LIKE ? LIMIT ?");
        $stmt->execute([$search_term, $search_term, $limit]);
        $results['users'] = $stmt->fetchAll();
    }
    
    if ($type === 'all' || $type === 'messages') {
        $stmt = $db->prepare("SELECT m.id, m.content, m.created_at, u.full_name FROM messages m JOIN users u ON m.user_id = u.id WHERE m.content LIKE ? ORDER BY m.created_at DESC LIMIT ?");
        $stmt->execute([$search_term, $limit]);
        $results['messages'] = $stmt->fetchAll();
    }
    
    if ($type === 'all' || $type === 'events') {
        $stmt = $db->prepare("SELECT id, title, event_date, location FROM events WHERE title LIKE ? OR description LIKE ? ORDER BY event_date DESC LIMIT ?");
        $stmt->execute([$search_term, $search_term, $limit]);
        $results['events'] = $stmt->fetchAll();
    }
    
    if ($type === 'all' || $type === 'teams') {
        $stmt = $db->prepare("SELECT id, name, description FROM teams WHERE name LIKE ? OR description LIKE ? LIMIT ?");
        $stmt->execute([$search_term, $search_term, $limit]);
        $results['teams'] = $stmt->fetchAll();
    }
}

$pageTitle = 'Recherche';
require 'templates/header.php';

?>
    <div class="container">
        <a href="index.php" class="back-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Retour à l'accueil
        </a>
        
        <div class="search-bar">
            <form method="GET" id="searchForm">
                <input 
                    type="search" 
                    name="q" 
                    class="search-input" 
                    placeholder="Un nom, un mot-clé, une date..." 
                    value="<?= escape($search) ?>" 
                    autofocus
                    aria-label="Recherche globale"
                >
                <input type="hidden" name="type" value="<?= escape($type) ?>">
                <div class="filters" role="tablist" aria-label="Filtres de recherche">
                    <a href="?q=<?= urlencode($search) ?>&type=all" class="filter <?= $type === 'all' ? 'active' : '' ?>" role="tab" aria-selected="<?= $type === 'all' ? 'true' : 'false' ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                        Tous
                    </a>
                    <a href="?q=<?= urlencode($search) ?>&type=users" class="filter <?= $type === 'users' ? 'active' : '' ?>" role="tab" aria-selected="<?= $type === 'users' ? 'true' : 'false' ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        Utilisateurs
                    </a>
                    <a href="?q=<?= urlencode($search) ?>&type=messages" class="filter <?= $type === 'messages' ? 'active' : '' ?>" role="tab" aria-selected="<?= $type === 'messages' ? 'true' : 'false' ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        Messages
                    </a>
                    <a href="?q=<?= urlencode($search) ?>&type=events" class="filter <?= $type === 'events' ? 'active' : '' ?>" role="tab" aria-selected="<?= $type === 'events' ? 'true' : 'false' ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/></svg>
                        Événements
                    </a>
                    <a href="?q=<?= urlencode($search) ?>&type=teams" class="filter <?= $type === 'teams' ? 'active' : '' ?>" role="tab" aria-selected="<?= $type === 'teams' ? 'true' : 'false' ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        Équipes
                    </a>
                </div>
            </form>
        </div>
        
        <?php if ($search): ?>
            <?php if (!empty($results['users'])): ?>
            <div class="section">
                <div class="section-header">
                    <h2 class="section-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        Utilisateurs
                    </h2>
                    <span class="section-count"><?= count($results['users']) ?></span>
                </div>
                <?php foreach ($results['users'] as $u): ?>
                <div class="result-item">
                    <img class="avatar" src="<?= escape($u['avatar'] ?: 'img/logo.svg') ?>" alt="" aria-hidden="true">
                    <div class="result-content">
                        <div class="result-name"><?= escape($u['full_name']) ?></div>
                        <div class="result-meta">@<?= escape($u['username']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($results['messages'])): ?>
            <div class="section">
                <div class="section-header">
                    <h2 class="section-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        Messages
                    </h2>
                    <span class="section-count"><?= count($results['messages']) ?></span>
                </div>
                <?php foreach ($results['messages'] as $m): ?>
                <div class="result-item">
                    <div class="result-content">
                        <div class="result-name"><?= escape($m['full_name']) ?></div>
                        <div class="result-snippet"><?= escape(mb_substr($m['content'], 0, 140)) ?></div>
                        <div class="result-time"><?= timeAgo($m['created_at']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($results['events'])): ?>
            <div class="section">
                <div class="section-header">
                    <h2 class="section-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/></svg>
                        Événements
                    </h2>
                    <span class="section-count"><?= count($results['events']) ?></span>
                </div>
                <?php foreach ($results['events'] as $e): ?>
                <div class="result-item">
                    <div class="result-content">
                        <div class="result-name"><?= escape($e['title']) ?></div>
                        <div class="result-meta">
                             <?= escape($e['location'] ?? 'Lieu non défini') ?> ·  <?= date('d/m/Y', strtotime($e['event_date'])) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($results['teams'])): ?>
            <div class="section">
                <div class="section-header">
                    <h2 class="section-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        Équipes
                    </h2>
                    <span class="section-count"><?= count($results['teams']) ?></span>
                </div>
                <?php foreach ($results['teams'] as $t): ?>
                <div class="result-item">
                    <div class="result-content">
                        <div class="result-name"><?= escape($t['name']) ?></div>
                        <div class="result-snippet"><?= escape(mb_substr($t['description'] ?? 'Aucune description', 0, 100)) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
             <?php 
            $total = array_sum(array_map('count', $results));
            if ($total === 0): 
            ?>
            <div class="section empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <p style="margin: 0 0 8px;">Rien pour <strong>"<?= escape($search) ?>"</strong></p>
                <p style="font-size: 13px; margin: 0;">Changez de termes ou élargissez la recherche</p>
            </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="section empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <p style="margin: 0;">Tapez quelque chose pour chercher</p>
            </div>
        <?php endif; ?>
    </div>
<?php require 'templates/footer.php'; ?>
