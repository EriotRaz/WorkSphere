<?php
require_once 'config.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    rate_limit_login();
    csrf_require();
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password)) {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'] ?? 'user';
            
            $stmt = $db->prepare("UPDATE users SET is_online = TRUE, last_seen = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            audit_log('LOGIN', "Connexion réussie pour {$user['email']}");
            
            redirect('/index.php');
        } else {
            audit_log('LOGIN_FAILED', "Tentative échouée pour email: $email");
            $error = 'Cet email ou ce mot de passe ne correspond à aucun compte. Vérifiez et réessayez.';
        }
    } else {
        $error = 'Merci de remplir les deux champs.';
    }
}

$pageTitle = 'Connexion';
$inlineCss = "<style>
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
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--bg);
        padding: 20px;
    }
    
    .login-card {
        background: var(--card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        padding: 40px;
        width: 100%;
        max-width: 420px;
    }
    
.logo { text-align: center; margin-bottom: 32px; margin-top: 60px; padding-top: 40px; overflow: visible; }
.logo svg { width: 56px; height: 56px; color: var(--primary); overflow: visible; display: block; margin: 0 auto; }
    
    h1 { font-size: 24px; font-weight: 700; color: var(--text); text-align: center; margin-bottom: 8px; }
    
    .subtitle { text-align: center; color: var(--muted); margin-bottom: 32px; font-size: 15px; }
    
    .form-group { margin-bottom: 20px; }
    
    label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--text); font-size: 14px; }
    
    input { width: 100%; padding: 12px 14px; border: 1.5px solid var(--border); border-radius: 10px; font-size: 15px; font-family: inherit; color: var(--text); background: var(--card); transition: border-color 0.15s, box-shadow 0.15s; }
    input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26, 107, 84, 0.15); }
    input::placeholder { color: #b5c4bd; }
    
    .btn-primary { width: 100%; padding: 14px; background: var(--primary); color: white; border: none; border-radius: 10px; font-size: 15px; font-weight: 600; cursor: pointer; transition: background 0.15s, transform 0.05s; }
    .btn-primary:hover { background: var(--primary-dark); }
    .btn-primary:active { transform: scale(0.99); }
    
    .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; animation: slideIn 0.2s ease-out; }
    @keyframes slideIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }
    .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    
    .footer-links { display: flex; justify-content: center; gap: 16px; margin-top: 24px; font-size: 14px; }
    .footer-links a { color: var(--primary); text-decoration: none; font-weight: 500; }
    .footer-links a:hover { text-decoration: underline; }
    
    .demo-notice { margin-top: 24px; padding: 16px; background: #f0f7f4; border: 1px solid #c8ddd3; border-radius: 10px; font-size: 13px; color: #134e3a; }
    .demo-notice strong { display: block; margin-bottom: 8px; font-size: 13px; }
    .demo-notice code { background: rgba(19, 78, 58, 0.1); padding: 2px 6px; border-radius: 4px; font-family: 'Monaco', 'Menlo', monospace; font-size: 12px; }
</style>";
require 'templates/header.php';

?>
    <main class="login-card">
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
        
        <h1><?= escape(APP_NAME) ?></h1>
        <p class="subtitle">Bienvenue. Connectez-vous pour retrouver votre équipe.</p>
        
        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <?= escape($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" novalidate>
            <?= csrf_field() ?>
            
            <div class="form-group">
                <label for="email">Email professionnel</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    required 
                    autocomplete="email"
                    placeholder="prenom.nom@entreprise.com"
                    value="<?= escape($_POST['email'] ?? '') ?>"
                >
            </div>
            
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    required 
                    autocomplete="current-password"
                    placeholder="••••••••"
                >
            </div>
            
            <button type="submit" class="btn-primary">Se connecter</button>
        </form>
        
        <div class="footer-links">
            <a href="forgot_password.php">Mot de passe oublié ?</a>
            <span aria-hidden="true">·</span>
            <a href="register.php">Pas encore de compte ?</a>
        </div>
        
        <div class="demo-notice" style="display: <?= DEBUG_MODE ? 'block' : 'none' ?>">
            <strong>Comptes de démo (mode debug) :</strong>
            Email: <code>admin@entreprise.mg</code> (admin)<br>
            Email: <code>sary@entreprise.mg</code> · <code>marie@entreprise.mg</code> · <code>jean@entreprise.mg</code><br>
            <strong>Mot de passe :</strong> <code>password</code>
        </div>
    </main>
<?php require 'templates/footer.php'; ?>
