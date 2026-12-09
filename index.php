<?php
require_once 'config.php';

$requireRole = null;
require 'templates/auth_guard.php';

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];

// Récupérer les informations de l'utilisateur
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$current_user = $stmt->fetch();

// Récupérer les messages
$messages = $db->query("
    SELECT m.*, u.full_name, u.avatar 
    FROM messages m 
    JOIN users u ON m.user_id = u.id 
    ORDER BY m.is_pinned DESC, m.created_at DESC 
    LIMIT 50
")->fetchAll();

// Récupérer les équipes
$teams = $db->query("
    SELECT t.*, COUNT(tm.user_id) as member_count 
    FROM teams t 
    LEFT JOIN team_members tm ON t.id = tm.team_id 
    GROUP BY t.id
")->fetchAll();

// Récupérer les événements
$events = $db->query("
    SELECT e.*, u.full_name as creator_name 
    FROM events e 
    JOIN users u ON e.created_by = u.id 
    WHERE e.event_date >= CURDATE() 
    ORDER BY e.event_date ASC
")->fetchAll();

// Récupérer les utilisateurs en ligne (requête préparée - CORRECTION INJECTION SQL)
$stmt = $db->prepare("
    SELECT * FROM users 
    WHERE is_online = TRUE AND id != ? AND last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE) 
    ORDER BY full_name
");
$stmt->execute([$user_id]);
$online_users = $stmt->fetchAll();

$pageTitle = APP_NAME . ' - Communication d\'Entreprise';
$inlineCss = '<link rel="stylesheet" href="css/app.css">';
require 'templates/header.php';

?>
    <!-- Overlay mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>
    
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar" role="navigation" aria-label="Navigation principale">
        <div class="sidebar-brand">
            <svg viewBox="0 0 64 64" fill="none" aria-hidden="true">
                <circle cx="32" cy="32" r="22" stroke="currentColor" stroke-width="3"/>
                <ellipse cx="32" cy="32" rx="22" ry="8" stroke="currentColor" stroke-width="2" opacity="0.5"/>
                <ellipse cx="32" cy="32" rx="8" ry="22" stroke="currentColor" stroke-width="2" opacity="0.5"/>
                <circle cx="32" cy="10" r="4" fill="currentColor"/>
                <circle cx="50" cy="43" r="4" fill="currentColor"/>
                <circle cx="14" cy="43" r="4" fill="currentColor"/>
                <circle cx="32" cy="32" r="3" fill="currentColor"/>
            </svg>
            <h2><?= escape(APP_NAME) ?></h2>
        </div>
        
        <nav class="nav" id="main-nav">
            <a href="#" data-view="home" class="active" aria-current="page">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Accueil
            </a>
            <a href="#" data-view="messages">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                Messages
            </a>
            <a href="#" data-view="teams">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Équipes
            </a>
            <a href="#" data-view="events">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                Événements
            </a>
            <a href="#" data-view="docs">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                Documents
            </a>
        </nav>
        
        <div class="sidebar-user">
            <div class="sidebar-user-label">Connecté en tant que</div>
            <div class="sidebar-user-name"><?= escape($current_user['full_name']) ?></div>
        </div>
        
        <?php if (($current_user['role'] ?? 'user') === 'admin'): ?>
        <a href="admin.php" class="sidebar-admin-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:inline-block;margin-right:6px;vertical-align:middle"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
            Administration
        </a>
        <?php endif; ?>
        
        <form action="logout.php" method="POST">
            <?= csrf_field() ?>
            <button type="submit" class="btn-logout">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Déconnexion
            </button>
        </form>
    </aside>
    
    <!-- Main -->
    <div class="main">
        <header class="topbar" role="banner">
            <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="sidebar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            
            <div class="topbar-search" role="search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input 
                    type="search" 
                    id="searchInput" 
                    placeholder="Rechercher un collègue, un message, un événement..." 
                    aria-label="Recherche globale"
                >
            </div>
            
            <div class="topbar-user">
                <span class="topbar-user-name"><?= escape($current_user['full_name']) ?></span>
                <span aria-hidden="true">·</span>
                <span class="badge badge-primary"><?= escape(ucfirst($current_user['role'] ?? 'user')) ?></span>
            </div>
        </header>
        
        <div class="content">
            <!-- Left Panel -->
            <section class="panel left-panel" role="main" aria-label="Contenu principal">
                <!-- Home View -->
                <div id="view-home" class="view" role="tabpanel" aria-labelledby="home-tab">
                    <div class="card" style="padding: 24px; margin-bottom: 16px;">
                        <h3 style="margin: 0 0 8px; font-size: 16px;"> Fil d'actualités</h3>
                        <p class="text-muted" style="margin: 0;">Votre espace pour partager, informer, collaborer.</p>
                    </div>
                    
                    <div class="card" style="padding: 20px;">
                        <h3 style="margin: 0 0 16px; font-size: 15px;">Activité récente</h3>
                        <?php if (!empty($messages)): ?>
                            <?php foreach (array_slice($messages, 0, 3) as $msg): ?>
                            <div style="padding: 12px 0; border-bottom: 1px solid var(--light-gray);">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
                                    <strong><?= escape($msg['full_name']) ?></strong>
                                    <span class="text-muted"><?= timeAgo($msg['created_at']) ?></span>
                                </div>
                                <p style="margin: 0; font-size: 14px; color: var(--text-dark);">
                                    <?= escape(mb_substr($msg['content'], 0, 120)) ?><?= mb_strlen($msg['content']) > 120 ? '…' : '' ?>
                                </p>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                <p style="margin: 0;">Rien pour l'instant. Soyez le premier à poster !</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Messages View -->
                <div id="view-messages" class="view hidden" role="tabpanel" aria-labelledby="messages-tab">
                    <div class="card composer">
                        <h3 style="margin: 0 0 16px;">️ Écrire un message</h3>
                        <form method="POST" action="actions.php" id="messageForm">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="add_message">
                            <textarea name="content" placeholder="Qu'avez-vous à partager ? Une info, une idée, une question..." required></textarea>
                            <div class="composer-footer">
                                <span class="composer-meta">Publié sous votre nom : <strong><?= escape($current_user['full_name']) ?></strong></span>
                                <button type="submit" class="btn btn-primary">Publier</button>
                            </div>
                        </form>
                    </div>
                    
                    <div id="messages-list" class="list">
                        <?php if (!empty($messages)): ?>
                            <?php foreach ($messages as $msg): ?>
                            <div class="card post">
                                <div class="post-header">
                                    <img class="post-avatar" src="<?= escape($msg['avatar'] ?: 'img/logo.svg') ?>" alt="" aria-hidden="true" />
                                    <div>
                                        <span class="post-author"><?= escape($msg['full_name']) ?></span>
                                        <span class="post-time"><?= timeAgo($msg['created_at']) ?></span>
                                    </div>
                                </div>
                                <div class="post-body"><?= escape($msg['content']) ?></div>
                                <?php if (($current_user['role'] ?? 'user') === 'admin'): ?>
                                <form method="POST" action="actions.php" style="margin-top:8px;display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_pin_message">
                                    <input type="hidden" name="message_id" value="<?= (int)$msg['id'] ?>">
                                    <button type="submit" class="btn btn-primary" style="padding:4px 8px;font-size:12px;">Epingle</button>
                                </form>
                                <?php endif; ?>
                                <?php if ($msg['user_id'] === $user_id || ($current_user['role'] ?? 'user') === 'admin'): ?>
                                <form method="POST" action="actions.php" style="margin-top:8px;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_message">
                                    <input type="hidden" name="message_id" value="<?= (int)$msg['id'] ?>">
                                    <button type="submit" class="btn btn-primary" style="padding:4px 8px;font-size:12px;background:#991b1b;">Supprimer</button>
                                </form>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="card empty-state">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                <p>Aucun message pour l'instant. Lancez la conversation !</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Teams View -->
                <div id="view-teams" class="view hidden" role="tabpanel" aria-labelledby="teams-tab">
                    <div class="card" style="padding: 20px; margin-bottom: 16px;">
                        <h3 style="margin: 0 0 8px;"> Vos équipes</h3>
                        <p class="text-muted" style="margin: 0 0 16px;">Travaillez ensemble, restez alignés.</p>
                        <form method="POST" action="actions.php" style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="add_team">
                            <input type="text" name="name" placeholder="Nom de l'équipe" required style="flex: 1; min-width: 200px; padding: 10px 12px; border: 1.5px solid var(--light-gray); border-radius: 10px; font-size: 14px;" />
                            <button type="submit" class="btn btn-primary">Créer</button>
                        </form>
                    </div>
                    
                    <div id="teams-list" class="card" style="padding: 16px;">
                        <?php if (!empty($teams)): ?>
                            <?php foreach ($teams as $team): ?>
                            <div class="team-item">
                                <div class="team-icon"><?= escape(mb_strtoupper(mb_substr($team['name'], 0, 1))) ?></div>
                                <div class="team-info">
                                    <div class="team-name"><?= escape($team['name']) ?></div>
                                    <div class="team-meta"><?= (int)$team['member_count'] ?> membre<?= $team['member_count'] > 1 ? 's' : '' ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                                <p>Aucune équipe encore. Créez la vôtre !</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Events View -->
                <div id="view-events" class="view hidden" role="tabpanel" aria-labelledby="events-tab">
                    <div class="card" style="padding: 20px; margin-bottom: 16px;">
                        <h3 style="margin: 0 0 8px;"> Événements à venir</h3>
                        <p class="text-muted" style="margin: 0 0 16px;">Ne manquez rien d'important.</p>
                        <form method="POST" action="actions.php" style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="add_event">
                            <input type="text" name="title" placeholder="Titre de l'événement" required style="flex: 2; min-width: 180px; padding: 10px 12px; border: 1.5px solid var(--light-gray); border-radius: 10px; font-size: 14px;" />
                            <input type="date" name="event_date" required style="padding: 10px 12px; border: 1.5px solid var(--light-gray); border-radius: 10px; font-size: 14px;" />
                            <input type="time" name="event_time" style="padding: 10px 12px; border: 1.5px solid var(--light-gray); border-radius: 10px; font-size: 14px;" />
                            <input type="text" name="location" placeholder="Lieu (optionnel)" style="flex: 1; min-width: 140px; padding: 10px 12px; border: 1.5px solid var(--light-gray); border-radius: 10px; font-size: 14px;" />
                            <button type="submit" class="btn btn-primary">Ajouter</button>
                        </form>
                    </div>
                    
                    <div id="events-list" class="card" style="padding: 16px;">
                        <?php if (!empty($events)): ?>
                            <?php foreach ($events as $event): ?>
                            <div class="event-item">
                                <div>
                                    <div class="event-title"><?= escape($event['title']) ?></div>
                                    <div class="event-date"><?= date('d/m/Y', strtotime($event['event_date'])) ?> · <?= $event['location'] ? escape($event['location']) : 'Lieu non défini' ?></div>
                                </div>
                                    <span class="event-countdown"><?= daysUntil($event['event_date']) ?></span>
                                    <?php
                                    $rsvpStmt = $db->prepare("SELECT status, COUNT(*) c FROM event_rsvp WHERE event_id = ? GROUP BY status");
                                    $rsvpStmt->execute([(int)$event['id']]);
                                    $counts = ['yes'=>0,'no'=>0,'maybe'=>0];
                                    foreach ($rsvpStmt->fetchAll() as $r) { $counts[$r['status']] = (int)$r['c']; }
                                    ?>
                                    <div style="margin-top:8px;font-size:12px;">
                                        <form method="POST" action="actions.php" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="rsvp_event">
                                            <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                                            <input type="hidden" name="status" value="yes">
                                            <button type="submit" class="btn btn-primary" style="padding:4px 8px;font-size:12px;">Oui (<?= $counts['yes'] ?>)</button>
                                        </form>
                                        <form method="POST" action="actions.php" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="rsvp_event">
                                            <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                                            <input type="hidden" name="status" value="maybe">
                                            <button type="submit" class="btn btn-primary" style="padding:4px 8px;font-size:12px;background:#b45309;">Peut-etre (<?= $counts['maybe'] ?>)</button>
                                        </form>
                                        <form method="POST" action="actions.php" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="rsvp_event">
                                            <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                                            <input type="hidden" name="status" value="no">
                                            <button type="submit" class="btn btn-primary" style="padding:4px 8px;font-size:12px;background:#991b1b;">Non (<?= $counts['no'] ?>)</button>
                                        </form>
                                    </div>
                                    <?php if ($event['created_by'] === $user_id || ($current_user['role'] ?? 'user') === 'admin'): ?>
                                    <form method="POST" action="actions.php" style="display:inline;margin-left:8px;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_event">
                                        <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                                        <button type="submit" class="btn btn-primary" style="padding:4px 8px;font-size:12px;background:#991b1b;">Supprimer</button>
                                    </form>
                                    <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <p>Rien de prévu. Ajoutez le premier événement !</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Documents View -->
                <div id="view-docs" class="view hidden" role="tabpanel" aria-labelledby="docs-tab">
                    <div class="card" style="padding: 20px; margin-bottom: 16px;">
                        <h3 style="margin: 0 0 16px;"> Documents</h3>
                        <form method="POST" action="actions.php" enctype="multipart/form-data" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="upload_document">
                            <input type="file" name="document" required style="flex: 1; min-width: 200px;">
                            <button type="submit" class="btn btn-primary">Téléverser</button>
                        </form>
                    </div>
                    <div class="card" style="padding: 16px;">
                        <?php
                        $docs = $db->query("SELECT d.*, u.full_name FROM documents d JOIN users u ON d.user_id = u.id ORDER BY d.created_at DESC")->fetchAll();
                        ?>
                        <?php if (!empty($docs)): ?>
                            <?php foreach ($docs as $d): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--light-gray);">
                                <div>
                                    <strong><?= escape($d['original_name']) ?></strong>
                                    <div class="text-muted" style="font-size: 12px;"><?= escape($d['full_name']) ?> · <?= round($d['size'] / 1024, 1) ?> Ko · <?= timeAgo($d['created_at']) ?></div>
                                </div>
                                <div style="display: flex; gap: 8px;">
                                    <a href="uploads/<?= escape($d['filename']) ?>" download class="btn btn-primary" style="padding: 6px 10px; font-size: 12px;">Télécharger</a>
                                    <?php if ($d['user_id'] === $user_id || ($current_user['role'] ?? 'user') === 'admin'): ?>
                                    <form method="POST" action="actions.php" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_document">
                                        <input type="hidden" name="doc_id" value="<?= (int)$d['id'] ?>">
                                        <button type="submit" class="btn btn-primary" style="padding: 6px 10px; font-size: 12px; background:#991b1b;">Supprimer</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted" style="margin: 0;">Aucun document pour l'instant.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
            
            <!-- Right Panel -->
            <aside class="panel right-panel" aria-label="Informations annexes">
                <div class="card" style="padding: 20px; margin-bottom: 16px;">
                    <h3 style="margin: 0 0 16px; font-size: 15px;"> En ligne</h3>
                    <div id="online-list">
                        <?php if (!empty($online_users)): ?>
                            <?php foreach ($online_users as $user): ?>
                            <div class="online-user">
                                <img class="online-avatar" src="<?= escape($user['avatar'] ?: 'img/logo.svg') ?>" alt="" aria-hidden="true" />
                                <span class="online-name"><?= escape($user['full_name']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted" style="margin: 0;">Vous êtes seul pour l'instant</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card" style="padding: 20px; margin-bottom: 16px;">
                    <h3 style="margin: 0 0 16px; font-size: 15px;"> Prochains événements</h3>
                    <div id="quick-events">
                        <?php if (!empty($events)): ?>
                            <?php foreach (array_slice($events, 0, 3) as $ev): ?>
                            <div style="margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid var(--light-gray);">
                                <div style="font-weight: 600; font-size: 13px; color: var(--text-dark);"><?= escape($ev['title']) ?></div>
                                <div class="text-muted" style="font-size: 12px;"><?= date('d/m', strtotime($ev['event_date'])) ?> · <?= daysUntil($ev['event_date']) ?></div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted" style="margin: 0;">Rien de prévu pour l'instant</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card" style="padding: 20px;">
                    <h3 style="margin: 0 0 12px; font-size: 15px;">À propos</h3>
                    <p class="text-muted" style="margin: 0; font-size: 13px;"><?= escape(APP_NAME) ?> — Plateforme collaborative pour vos équipes : messages, événements, documents et chat en un seul endroit.</p>
                </div>
            </aside>
        </div>
    </div>
    
    <script>
        // ===== NAVIGATION ENTRE VUES =====
        const nav = document.getElementById('main-nav');
        const views = document.querySelectorAll('.view');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const menuBtn = document.getElementById('mobileMenuBtn');
        
        function showView(viewName) {
            views.forEach(v => v.classList.add('hidden'));
            const target = document.getElementById('view-' + viewName);
            if (target) target.classList.remove('hidden');
            
            // Mettre à jour nav active
            document.querySelectorAll('#main-nav a').forEach(a => {
                a.classList.remove('active');
                a.removeAttribute('aria-current');
            });
            const activeLink = document.querySelector('#main-nav a[data-view="' + viewName + '"]');
            if (activeLink) {
                activeLink.classList.add('active');
                activeLink.setAttribute('aria-current', 'page');
            }
            
            // Fermer sidebar mobile
            sidebar.classList.remove('open');
            overlay.classList.remove('open');
            menuBtn.setAttribute('aria-expanded', 'false');
        }
        
        nav.addEventListener('click', (e) => {
            const link = e.target.closest('a[data-view]');
            if (!link) return;
            e.preventDefault();
            showView(link.dataset.view);
        });
        
        // Mobile menu toggle
        menuBtn.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('open');
            overlay.classList.toggle('open', isOpen);
            menuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('open');
            menuBtn.setAttribute('aria-expanded', 'false');
        });
        
        // ===== RECHERCHE CÔTÉ CLIENT (sur DOM chargé) =====
        const searchInput = document.getElementById('searchInput');
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase().trim();
            const items = document.querySelectorAll('.post, .team-item, .event-item');
            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                item.style.display = text.includes(query) ? '' : 'none';
            });
        });
        
        // ===== FORM MESSAGE - FEEDBACK VISUEL =====
        const messageForm = document.getElementById('messageForm');
        if (messageForm) {
            messageForm.addEventListener('submit', function(e) {
                const btn = this.querySelector('button[type="submit"]');
                const textarea = this.querySelector('textarea');
                if (textarea.value.trim() === '') {
                    e.preventDefault();
                    textarea.focus();
                    return;
                }
                btn.disabled = true;
                btn.textContent = 'Publication…';
                // Le rechargement de page gère le reste
            });
        }
        
        // Raccourci clavier : / pour focus search
        document.addEventListener('keydown', (e) => {
            if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
                e.preventDefault();
                searchInput.focus();
            }
            if (e.key === 'Escape') {
                searchInput.blur();
                sidebar.classList.remove('open');
                overlay.classList.remove('open');
            }
        });
    </script>
<?php require 'templates/footer.php'; ?>
