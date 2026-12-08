<?php
require_once 'config.php';

$requireRole = null;
require 'templates/auth_guard.php';

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'user';

// Récupérer les équipes de l'utilisateur
$stmt = $db->prepare("
    SELECT DISTINCT t.*, COUNT(tm.user_id) as member_count, u.full_name as creator_name
    FROM teams t
    LEFT JOIN team_members tm ON t.id = tm.team_id
    LEFT JOIN users u ON t.created_by = u.id
    GROUP BY t.id
    ORDER BY t.created_at DESC
");
$stmt->execute();
$teams = $stmt->fetchAll();

$success = '';
$error = '';

// Gestion des équipes (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_team') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (!$name) {
            $error = 'Merci de donner un nom à l\'équipe.';
        } elseif (mb_strlen($name) > 100) {
            $error = 'Le nom est trop long (100 caractères max).';
        } else {
            $stmt = $db->prepare("INSERT INTO teams (name, description, created_by) VALUES (?, ?, ?)");
            $stmt->execute([$name, $description, $user_id]);
            $team_id = $db->lastInsertId();
            
            $stmt = $db->prepare("INSERT INTO team_members (team_id, user_id, role) VALUES (?, ?, 'leader')");
            $stmt->execute([$team_id, $user_id]);
            
            $success = 'Équipe créée.';
            audit_log('TEAM_CREATE', "Équipe créée: $name (ID: $team_id)");
        }
    }
    
    if ($action === 'add_member') {
        $team_id = intval($_POST['team_id'] ?? 0);
        $member_id = intval($_POST['member_id'] ?? 0);
        
        $stmt = $db->prepare("SELECT role FROM team_members WHERE team_id = ? AND user_id = ?");
        $stmt->execute([$team_id, $user_id]);
        $membership = $stmt->fetch();
        
        if ($membership && ($membership['role'] === 'leader' || $user_role === 'admin')) {
            $stmt = $db->prepare("INSERT IGNORE INTO team_members (team_id, user_id, role) VALUES (?, ?, 'member')");
            $stmt->execute([$team_id, $member_id]);
            $success = 'Membre ajouté.';
            audit_log('TEAM_ADD_MEMBER', "Membre $member_id ajouté à l'équipe $team_id");
        } else {
            $error = 'Seul le responsable ou un admin peut ajouter.';
        }
    }
    
    if ($action === 'remove_member') {
        $team_id = intval($_POST['team_id'] ?? 0);
        $member_id = intval($_POST['member_id'] ?? 0);
        
        $stmt = $db->prepare("SELECT role FROM team_members WHERE team_id = ? AND user_id = ?");
        $stmt->execute([$team_id, $user_id]);
        $membership = $stmt->fetch();
        
        $isLeader = $membership && $membership['role'] === 'leader';
        $isSelf = $member_id === $user_id;
        
        if ($isLeader || $isSelf || $user_role === 'admin') {
            $stmt = $db->prepare("SELECT role FROM team_members WHERE team_id = ? AND user_id = ?");
            $stmt->execute([$team_id, $member_id]);
            $target = $stmt->fetch();
            
            if ($target && $target['role'] === 'leader' && $user_role !== 'admin') {
                $error = 'Impossible de retirer le responsable.';
            } else {
                $stmt = $db->prepare("DELETE FROM team_members WHERE team_id = ? AND user_id = ?");
                $stmt->execute([$team_id, $member_id]);
                $success = $isSelf ? 'Vous avez quitté l\'équipe.' : 'Membre retiré.';
                audit_log('TEAM_REMOVE_MEMBER', "Membre $member_id retiré de l'équipe $team_id");
            }
        } else {
            $error = 'Action non autorisée.';
        }
    }
}

$pageTitle = 'Équipes';
require 'templates/header.php';

?>
    <div class="container">
        <a href="index.php" class="back-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            Retour à l'accueil
        </a>
        
        <div class="header">
            <h1> Équipes</h1>
            
            <?php if ($success): ?><div class="alert alert-success"><?= escape($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?= escape($error) ?></div><?php endif; ?>
            
            <h2 class="section-title"> Nouvelle équipe</h2>
            <form method="POST" class="form-grid">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_team">
                
                <div class="form-group">
                    <label for="name">Nom *</label>
                    <input type="text" id="name" name="name" required maxlength="100" placeholder="ex: Marketing, Dev, Projet Alpha...">
                </div>
                
                <div class="form-group">
                    <label for="description">Description (optionnel)</label>
                    <textarea id="description" name="description" rows="2" placeholder="But, périmètre, membres attendus..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Créer l'équipe</button>
            </form>
        </div>
        
        <?php if (empty($teams)): ?>
        <div class="card empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            <p style="font-size: 15px; margin: 0 0 8px;">Aucune équipe pour l'instant</p>
            <p style="font-size: 13px; margin: 0;">Créez la vôtre ci-dessus pour commencer</p>
        </div>
        <?php else: ?>
        <div class="teams-grid">
            <?php foreach ($teams as $team): ?>
            <div class="team-card">
                <div class="team-header">
                    <div>
                        <div class="team-name"><?= escape($team['name']) ?></div>
                        <div class="team-meta">Créée par <?= escape($team['creator_name'] ?? 'Inconnu') ?></div>
                    </div>
                </div>
                
                <?php if ($team['description']): ?>
                <p class="team-description"><?= escape($team['description']) ?></p>
                <?php endif; ?>
                
                <div class="members-header">
                    <span>Membres (<?= (int)$team['member_count'] ?>)</span>
                    <?php if ($team['created_by'] === $user_id || $user_role === 'admin'): ?>
                    <form method="POST" style="display:inline; margin-left:12px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_member">
                        <input type="hidden" name="team_id" value="<?= (int)$team['id'] ?>">
                        <select name="member_id" required style="padding:6px 10px;border:1.5px solid var(--border);border-radius:6px;font-size:12px;background:var(--card)">
                            <option value="">Inviter quelqu'un...</option>
                            <?php
                            $stmt = $db->prepare("SELECT id, full_name FROM users WHERE id NOT IN (SELECT user_id FROM team_members WHERE team_id = ?) ORDER BY full_name");
                            $stmt->execute([$team['id']]);
                            $available = $stmt->fetchAll();
                            foreach ($available as $av): ?>
                            <option value="<?= (int)$av['id'] ?>"><?= escape($av['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary" style="padding:6px 12px;font-size:12px;margin-left:8px">Inviter</button>
                    </form>
                    <?php endif; ?>
                </div>
                
                <?php
                $stmt = $db->prepare("SELECT u.id, u.full_name, u.avatar, tm.role FROM team_members tm JOIN users u ON tm.user_id = u.id WHERE tm.team_id = ? ORDER BY tm.role DESC, u.full_name");
                $stmt->execute([$team['id']]);
                $members = $stmt->fetchAll();
                ?>
                
                <?php foreach ($members as $m): ?>
                <div class="member">
                    <div class="member-info">
                        <img class="member-avatar" src="<?= escape($m['avatar'] ?: 'img/logo.svg') ?>" alt="" aria-hidden="true">
                        <span class="member-name"><?= escape($m['full_name']) ?></span>
                        <span class="member-role <?= $m['role'] === 'leader' ? 'leader' : '' ?>"><?= escape(ucfirst($m['role'])) ?></span>
                    </div>
                    
                    <?php 
                    $isLeader = $m['role'] === 'leader';
                    $isSelf = (int)$m['id'] === $user_id;
                    $canRemove = ($team['created_by'] === $user_id || $user_role === 'admin') && !$isLeader;
                    $canLeave = !$isLeader && $isSelf;
                    ?>
                    
                    <?php if ($canRemove || $canLeave): ?>
                    <form method="POST" style="display:inline" onsubmit="return confirm('<?= $canLeave ? 'Quitter cette équipe ?' : 'Retirer ce membre de l\'équipe ?' ?>');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove_member">
                        <input type="hidden" name="team_id" value="<?= (int)$team['id'] ?>">
                        <input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>">
                        <button type="submit" class="btn btn-danger" title="<?= $canLeave ? 'Quitter' : 'Retirer' ?>">
                            <?= $canLeave ? 'Quitter' : 'Retirer' ?>
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
<?php require 'templates/footer.php'; ?>
