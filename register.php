<?php
require_once 'config.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!rate_limit_check('register', 10, 3600)) {
        http_response_code(429);
        die('Trop de tentatives. Revenez dans un moment.');
    }
    
    csrf_require();
    
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (strtolower($username) === 'admin') {
        $error = "Ce nom d'utilisateur n'est pas disponible.";
    } elseif (empty($username) || empty($email) || empty($full_name) || empty($password)) {
        $error = 'Tous les champs sont requis.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "L'adresse email n'est pas valide.";
    } elseif (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
        $error = "Le nom d'utilisateur doit faire entre 3 et 50 caractères.";
    } elseif (mb_strlen($full_name) < 2 || mb_strlen($full_name) > 100) {
        $error = "Le nom complet doit faire entre 2 et 100 caractères.";
    } elseif (mb_strlen($password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($password !== $password_confirm) {
        $error = 'Les deux mots de passe ne sont pas identiques.';
    } else {
        $db = Database::getInstance();

        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$email, $username]);
        if ($stmt->fetch()) {
            $error = 'Un compte existe déjà avec cet email ou ce nom d\'utilisateur.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, email, password, full_name, avatar, role, created_at) VALUES (?, ?, ?, ?, NULL, 'user', NOW())");
            $stmt->execute([$username, $email, $hash, $full_name]);

            $user_id = $db->lastInsertId();

            session_regenerate_id(true);
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $username;
            $_SESSION['full_name'] = $full_name;
            $_SESSION['role'] = 'user';

            $stmt = $db->prepare("UPDATE users SET is_online = TRUE, last_seen = NOW() WHERE id = ?");
            $stmt->execute([$user_id]);

            audit_log('REGISTER', "Nouvel utilisateur inscrit: $email");

            redirect('/index.php');
        }
    }
}

$pageTitle = 'Créer un compte';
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
    
    .register-card {
        background: var(--card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        padding: 40px;
        width: 100%;
        max-width: 480px;
    }
    
.logo { text-align: center; margin-bottom: 32px; margin-top: 60px; padding-top: 40px; overflow: visible; }
.logo svg { width: 56px; height: 56px; color: var(--primary); overflow: visible; display: block; margin: 0 auto; }
    
    h1 { font-size: 24px; font-weight: 700; color: var(--text); text-align: center; margin-bottom: 8px; }
    
    .subtitle { text-align: center; color: var(--muted); margin-bottom: 32px; font-size: 15px; }
    
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    @media (max-width: 480px) { .form-row { grid-template-columns: 1fr; } }
    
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
    
    .footer-link { text-align: center; margin-top: 24px; font-size: 14px; color: var(--muted); }
    .footer-link a { color: var(--primary); text-decoration: none; font-weight: 500; }
    .footer-link a:hover { text-decoration: underline; }
    
    .password-hint { display: block; margin-top: 6px; font-size: 12px; color: var(--muted); }
</style>";
require 'templates/header.php';

?>
    <main class="register-card">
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
        
        <h1>Créer votre compte</h1>
        <p class="subtitle">Quelques secondes pour rejoindre votre équipe sur <?= escape(APP_NAME) ?></p>
        
        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <?= escape($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" novalidate>
            <?= csrf_field() ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="username">Nom d'utilisateur</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        required 
                        autocomplete="username"
                        placeholder="votre_nom"
                        minlength="3"
                        maxlength="50"
                        value="<?= escape($_POST['username'] ?? '') ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="full_name">Nom complet</label>
                    <input 
                        type="text" 
                        id="full_name" 
                        name="full_name" 
                        required 
                        autocomplete="name"
                        placeholder="Prénom Nom"
                        minlength="2"
                        maxlength="100"
                        value="<?= escape($_POST['full_name'] ?? '') ?>"
                    >
                </div>
            </div>
            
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
            
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required 
                        autocomplete="new-password"
                        placeholder="••••••••"
                        minlength="8"
                    >
                    <span class="password-hint">8 caractères minimum</span>
                </div>
                
                <div class="form-group">
                    <label for="password_confirm">Confirmer</label>
                    <input 
                        type="password" 
                        id="password_confirm" 
                        name="password_confirm" 
                        required 
                        autocomplete="new-password"
                        placeholder="••••••••"
                    >
                </div>
            </div>
            
            <button type="submit" class="btn-primary">Créer mon compte</button>
        </form>
        
        <p class="footer-link">
            Déjà un compte ? <a href="login.php">Se connecter</a>
        </p>
    </main>
<?php require 'templates/footer.php'; ?>
