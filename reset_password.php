<?php
require_once 'config.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$show_form = false;

if (!$token) {
    $error = 'Ce lien de réinitialisation n\'est pas valide.';
} else {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expiry > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $error = 'Ce lien a expiré ou a déjà été utilisé. Pas de panique, vous pouvez en demander un autre.';
    } else {
        $show_form = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $show_form) {
    csrf_require();
    
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    if ($password !== $password_confirm) {
        $error = 'Les deux mots de passe ne sont pas identiques.';
    } elseif (mb_strlen($password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } else {
        $db = Database::getInstance();
        
        $stmt = $db->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expiry > NOW()");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $error = 'Ce lien a expiré. Merci de refaire une demande.';
            $show_form = false;
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expiry = NULL WHERE reset_token = ?");
            $stmt->execute([$hash, $token]);
            
            $success = 'C\'est bon, votre mot de passe a été mis à jour.';
            $show_form = false;
            
            audit_log('PASSWORD_RESET_COMPLETE', "Reset effectué pour user ID: {$user['id']}");
        }
    }
}

$pageTitle = 'Nouveau mot de passe';
$inlineCss = '
    :root {
        --primary: #1a6b54;
        --primary-dark: #134e3a;
        --bg: #faf8f4;
        --card: #ffffff;
        --text: #1a2e28;
        --muted: #6b7d74;
        --border: #e8e5de;
        --radius: 12px;
        --shadow: 0 10px 25px -5px rgba(26, 46, 40, 0.1), 0 8px 10px -6px rgba(26, 46, 40, 0.05);
    }
    
    * { box-sizing: border-box; margin: 0; padding: 0; }
    
    body {
        font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg);
        padding: 20px;
    }
    
    .card {
        background: var(--card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        padding: 40px;
        width: 100%;
        max-width: 420px;
    }
    
    .logo { text-align: center; margin-bottom: 24px; }
    .logo svg { width: 56px; height: 56px; color: var(--primary); }
    
    h1 { font-size: 22px; font-weight: 700; color: var(--text); text-align: center; margin-bottom: 8px; }
    
    .form-group { margin-bottom: 20px; }
    
    label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--text); font-size: 14px; }
    
    input { width: 100%; padding: 12px 14px; border: 1.5px solid var(--border); border-radius: 10px; font-size: 15px; font-family: inherit; color: var(--text); background: var(--card); transition: border-color 0.15s, box-shadow 0.15s; }
    input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26, 107, 84, 0.15); }
    
    .btn-primary { width: 100%; padding: 14px; background: var(--primary); color: white; border: none; border-radius: 10px; font-size: 15px; font-weight: 600; cursor: pointer; transition: background 0.15s, transform 0.05s; }
    .btn-primary:hover { background: var(--primary-dark); }
    
    .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; }
    .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
    .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    
    .footer-link { text-align: center; margin-top: 24px; font-size: 14px; }
    .footer-link a { color: var(--primary); text-decoration: none; font-weight: 500; }
    .footer-link a:hover { text-decoration: underline; }
';
require 'templates/header.php';

?>
    <main class="card">
        <div class="logo">
            <svg viewBox="0 0 64 64" fill="none" aria-hidden="true">
                <circle cx="32" cy="32" r="22" stroke="currentColor" stroke-width="3"/>
                <ellipse cx="32" cy="32" rx="22" ry="8" stroke="currentColor" stroke-width="2" opacity="0.5"/>
                <ellipse cx="32" cy="32" rx="8" ry="22" stroke="currentColor" stroke-width="2" opacity="0.5"/>
                <circle cx="32" cy="10" r="4" fill="currentColor"/>
                <circle cx="50" cy="43" r="4" fill="currentColor"/>
                <circle cx="14" cy="43" r="4" fill="currentColor"/>
                <circle cx="32" cy="32" r="3" fill="currentColor"/>
            </svg>
        </div>
        
        <h1>Nouveau mot de passe</h1>
        
        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <?= escape($success) ?>
            </div>
            <p class="footer-link"><a href="login.php">Se connecter maintenant →</a></p>
        <?php elseif ($error): ?>
            <div class="alert alert-error" role="alert">
                <?= escape($error) ?>
            </div>
            <p class="footer-link"><a href="forgot_password.php">Demander un autre lien</a></p>
        <?php elseif ($show_form): ?>
            <form method="POST" novalidate>
                <?= csrf_field() ?>
                
                <div class="form-group">
                    <label for="password">Nouveau mot de passe</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required 
                        autocomplete="new-password"
                        placeholder="••••••••"
                        minlength="8"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password_confirm">Confirmer le mot de passe</label>
                    <input 
                        type="password" 
                        id="password_confirm" 
                        name="password_confirm" 
                        required 
                        autocomplete="new-password"
                        placeholder="••••••••"
                    >
                </div>
                
                <button type="submit" class="btn-primary">Valider</button>
            </form>
        <?php endif; ?>
    </main>
<?php require 'templates/footer.php'; ?>