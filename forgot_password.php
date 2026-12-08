<?php
require_once 'config.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!rate_limit_check('forgot_password', 5, 3600)) {
        http_response_code(429);
        die('Trop de demandes. Réessayez dans une heure.');
    }
    
    csrf_require();
    
    $email = trim($_POST['email'] ?? '');
    
    if (!$email) {
        $error = 'Merci d\'indiquer votre email.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "L'adresse email n'est pas valide.";
    } else {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id, full_name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+' . (RESET_TOKEN_LIFETIME / 60) . ' minutes'));
            
            $stmt = $db->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE id = ?");
            $stmt->execute([$token, $expiry, $user['id']]);
            
            $reset_link = BASE_URL . '/reset_password.php?token=' . $token;
            
            $subject = 'Réinitialisation de votre mot de passe - ' . APP_NAME;
            $message = "Bonjour {$user['full_name']},\n\nCliquez sur ce lien pour réinitialiser votre mot de passe :\n$reset_link\n\nCe lien expire dans " . (RESET_TOKEN_LIFETIME / 60) . " minutes.";
            $headers = "From: no-reply@localhost\r\n";
            @mail($email, $subject, $message, $headers);
            
            if (DEBUG_MODE) {
                $success = "Lien de réinitialisation (mode debug) : <br><code style='word-break:break-all'>" . escape($reset_link) . "</code>";
            } else {
                $success = "C'est noté. Si l'adresse correspond à un compte, vous recevrez un lien par email dans quelques minutes.";
            }
            
            audit_log('PASSWORD_RESET_REQUEST', "Demande reset pour: $email");
        } else {
            $success = "C'est noté. Si l'adresse correspond à un compte, vous recevrez un lien par email dans quelques minutes.";
        }
    }
}

$pageTitle = 'Mot de passe oublié';
$inlineCss = '<style>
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
    
    .subtitle { text-align: center; color: var(--muted); margin-bottom: 32px; font-size: 15px; }
    
    .form-group { margin-bottom: 20px; }
    
    label { display: block; margin-bottom: 8px; font-weight: 600; color: var(--text); font-size: 14px; }
    
    input { width: 100%; padding: 12px 14px; border: 1.5px solid var(--border); border-radius: 10px; font-size: 15px; font-family: inherit; color: var(--text); background: var(--card); transition: border-color 0.15s, box-shadow 0.15s; }
    input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(26, 107, 84, 0.15); }
    
    .btn-primary { width: 100%; padding: 14px; background: var(--primary); color: white; border: none; border-radius: 10px; font-size: 15px; font-weight: 600; cursor: pointer; transition: background 0.15s, transform 0.05s; }
    .btn-primary:hover { background: var(--primary-dark); }
    
    .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; line-height: 1.5; }
    .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
    .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    
    .footer-link { text-align: center; margin-top: 24px; font-size: 14px; }
    .footer-link a { color: var(--primary); text-decoration: none; font-weight: 500; }
    .footer-link a:hover { text-decoration: underline; }
</style>';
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
        
        <h1>Mot de passe oublié</h1>
        <p class="subtitle">Pas de souci, ça arrive. On vous aide à le réinitialiser.</p>
        
        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <?= $success ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <?= escape($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" novalidate>
            <?= csrf_field() ?>
            
            <div class="form-group">
                <label for="email">Votre email professionnel</label>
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
            
            <button type="submit" class="btn-primary">Recevoir le lien</button>
        </form>
        
        <p class="footer-link">
            <a href="login.php">← Retour à la connexion</a>
        </p>
    </main>
<?php require 'templates/footer.php'; ?>