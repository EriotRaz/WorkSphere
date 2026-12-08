<?php
require_once 'config.php';

$requireRole = null;
require 'templates/auth_guard.php';

$db = Database::getInstance();
$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        
        if (!$full_name) {
            $error = 'Merci d\'indiquer votre nom.';
        } elseif (mb_strlen($full_name) < 2 || mb_strlen($full_name) > 100) {
            $error = 'Le nom doit faire entre 2 et 100 caractères.';
        } else {
            $stmt = $db->prepare("UPDATE users SET full_name = ?, bio = ? WHERE id = ?");
            $stmt->execute([$full_name, $bio, $user_id]);
            $_SESSION['full_name'] = $full_name;
            $success = 'Profil mis à jour.';
            $user['full_name'] = $full_name;
            $user['bio'] = $bio;
            audit_log('PROFILE_UPDATE', 'Profil mis à jour');
        }
    }
    
    if ($action === 'change_password') {
        $old_password = $_POST['old_password'] ?? '';
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        
        if (!password_verify($old_password, $user['password'])) {
            $error = 'L\'ancien mot de passe n\'est pas bon.';
        } elseif ($password !== $password_confirm) {
            $error = 'Les deux nouveaux mots de passe ne correspondent pas.';
        } elseif (mb_strlen($password) < 8) {
            $error = 'Le mot de passe doit faire au moins 8 caractères.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $user_id]);
            $success = 'Mot de passe modifié.';
            audit_log('PASSWORD_CHANGE', 'Mot de passe changé');
        }
    }
}

// Statistiques utilisateur
$stmt = $db->prepare("SELECT COUNT(*) as cnt FROM messages WHERE user_id = ?");
$stmt->execute([$user_id]);
$message_count = $stmt->fetch()['cnt'];

$stmt = $db->prepare("SELECT COUNT(*) as cnt FROM team_members WHERE user_id = ?");
$stmt->execute([$user_id]);
$team_count = $stmt->fetch()['cnt'];

$pageTitle = 'Mon profil';
require 'templates/header.php';

?>
    <div class="container" style="max-width: 640px; margin: 0 auto;">
        <header style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color: #fff; padding: 40px 24px; text-align: center;">
            <img class="avatar" src="<?= escape($user['avatar'] ?: 'img/logo.svg') ?>" alt="" aria-hidden="true" style="width: 96px; height: 96px; border-radius: 50%; background: rgba(255,255,255,0.2); margin: 0 auto 16px; object-fit: cover; border: 3px solid rgba(255,255,255,0.3);">
            <h1 style="font-size: 24px; font-weight: 700; margin-bottom: 4px;"><?= escape($user['full_name']) ?></h1>
            <span class="badge" style="background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 9999px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;"><?= escape(ucfirst($user['role'] ?? 'user')) ?></span>
        </header>
        
        <div class="content" style="padding: 32px;">
            <a href="index.php" class="back-link">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Retour à l'accueil
            </a>
            
            <?php if ($success): ?><div class="alert alert-success"><?= escape($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?= escape($error) ?></div><?php endif; ?>
            
            <!-- Statistiques -->
            <div class="section">
                <h2 class="section-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20V16"/></svg>
                    Votre activité
                </h2>
                <div class="stats-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px;">
                    <div class="stat-card" style="background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 20px; text-align: center;">
                        <div class="stat-value" style="font-size: 28px; font-weight: 700; color: var(--primary); line-height: 1;"><?= (int)$message_count ?></div>
                        <div class="stat-label" style="font-size: 12px; color: var(--muted); margin-top: 6px; text-transform: uppercase; letter-spacing: 0.5px;">Messages postés</div>
                    </div>
                    <div class="stat-card" style="background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 20px; text-align: center;">
                        <div class="stat-value" style="font-size: 28px; font-weight: 700; color: var(--primary); line-height: 1;"><?= (int)$team_count ?></div>
                        <div class="stat-label" style="font-size: 12px; color: var(--muted); margin-top: 6px; text-transform: uppercase; letter-spacing: 0.5px;">Équipes</div>
                    </div>
                    <div class="stat-card" style="background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 20px; text-align: center;">
                        <div class="stat-value" style="font-size: 28px; font-weight: 700; color: var(--primary); line-height: 1;"><?= date('d/m/Y', strtotime($user['created_at'])) ?></div>
                        <div class="stat-label" style="font-size: 12px; color: var(--muted); margin-top: 6px; text-transform: uppercase; letter-spacing: 0.5px;">Membre depuis</div>
                    </div>
                </div>
            </div>
            
            <!-- Avatar -->
            <div class="section">
                <h2 class="section-title">Avatar</h2>
                <form method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="upload_avatar">
                    <input type="file" name="avatar" accept="image/*" required>
                    <button type="submit" class="btn btn-primary" style="margin-top:10px;">Changer l'avatar</button>
                </form>
            </div>
            
            <!-- Modifier le profil -->
            <div class="section">
                <h2 class="section-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Profil
                </h2>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="full_name" style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--text); font-size: 14px;">Nom affiché</label>
                        <input type="text" id="full_name" name="full_name" required minlength="2" maxlength="100" value="<?= escape($user['full_name']) ?>" style="width: 100%; padding: 12px 14px; border: 1.5px solid var(--border); border-radius: 10px; font-size: 14px; font-family: inherit; color: var(--text); background: var(--card); transition: border-color 0.15s, box-shadow 0.15s;">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="bio" style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--text); font-size: 14px;">Présentation</label>
                        <textarea id="bio" name="bio" placeholder="Quelques mots sur vous, votre rôle, vos centres d'intérêt..." style="width: 100%; padding: 12px 14px; border: 1.5px solid var(--border); border-radius: 10px; font-size: 14px; font-family: inherit; color: var(--text); background: var(--card); transition: border-color 0.15s, box-shadow 0.15s; resize: vertical; min-height: 100px;"><?= escape($user['bio'] ?? '') ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </form>
            </div>
            
            <!-- Changer le mot de passe -->
            <div class="section">
                <h2 class="section-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M12 10v8"/><path d="M16 6V4a2 2 0 0 0-2-2H10a2 2 0 0 0-2 2v2"/></svg>
                    Sécurité
                </h2>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="old_password" style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--text); font-size: 14px;">Mot de passe actuel</label>
                        <input type="password" id="old_password" name="old_password" required autocomplete="current-password" style="width: 100%; padding: 12px 14px; border: 1.5px solid var(--border); border-radius: 10px; font-size: 14px; font-family: inherit; color: var(--text); background: var(--card); transition: border-color 0.15s, box-shadow 0.15s;">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="password" style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--text); font-size: 14px;">Nouveau mot de passe</label>
                        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" style="width: 100%; padding: 12px 14px; border: 1.5px solid var(--border); border-radius: 10px; font-size: 14px; font-family: inherit; color: var(--text); background: var(--card); transition: border-color 0.15s, box-shadow 0.15s;">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="password_confirm" style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--text); font-size: 14px;">Confirmation</label>
                        <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password" style="width: 100%; padding: 12px 14px; border: 1.5px solid var(--border); border-radius: 10px; font-size: 14px; font-family: inherit; color: var(--text); background: var(--card); transition: border-color 0.15s, box-shadow 0.15s;">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Modifier</button>
                </form>
            </div>
        </div>
    </div>
<?php require 'templates/footer.php'; ?>
