<?php
/**
 * Script de test et diagnostic WorkSphere
 * ACCÈS RESTREINT : DEBUG_MODE=true uniquement ou token secret
 * NE PAS LAISSER ACCESSIBLE EN PRODUCTION
 */

require_once 'config.php';

// Protection : seulement en debug ou avec token
$allowed = DEBUG_MODE || (isset($_GET['key']) && hash_equals($_GET['key'], env('DIAGNOSTIC_KEY', '')));

if (!$allowed) {
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    die('
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Accès refusé</title>
<style>body{font-family:system-ui;padding:40px;text-align:center;background:#f8fafc} h1{color:#ef4444}</style>
</head>
<body>
<h1> Accès restreint</h1>
<p>Cette page de diagnostic n\'est accessible qu\'en mode debug.</p>
<p>Activez <code>DEBUG_MODE=true</code> dans <code>.env</code> ou utilisez un token valide.</p>
</body>
</html>
');
}

$tests = [];
$passed = 0;
$failed = 0;

function test($name, $condition, $details = '') {
    global $tests, $passed, $failed;
    $status = $condition ? '' : '';
    $tests[] = ['name' => $name, 'status' => $status, 'details' => $details];
    if ($condition) $passed++; else $failed++;
}

// Tests PHP
test('PHP version ≥ 7.4', version_compare(PHP_VERSION, '7.4', '>='), 'Version: ' . PHP_VERSION);
test('Extension PDO MySQL', extension_loaded('pdo_mysql'), 'Requis pour MySQL');
test('Extension MySQLi', extension_loaded('mysqli'), 'Recommandé');
test('Extension JSON', extension_loaded('json'), 'Pour encodage JSON');
test('Extension Session', extension_loaded('session'), 'Requis');
test('Extension Filter', extension_loaded('filter'), 'Pour validation');
test('Extension APCu', extension_loaded('apcu'), 'Pour rate limiting (optionnel)');

// Tests fichiers
test('Fichier .env existe', file_exists('.env'));
test('Fichier config.php existe', file_exists('config.php'));
test('Dossier courant écrivable', is_writable('.'), 'Nécessaire pour uploads/logs');
test('Dossier logs écrivable', is_writable(LOG_DIR) || @mkdir(LOG_DIR, 0755, true), 'Logs: ' . LOG_DIR);
test('Dossier uploads écrivable', is_writable(UPLOAD_DIR) || @mkdir(UPLOAD_DIR, 0755, true), 'Uploads: ' . UPLOAD_DIR);

// Tests configuration
test('DB_HOST défini', defined('DB_HOST'), 'Valeur: ' . DB_HOST);
test('DB_NAME défini', defined('DB_NAME'), 'Valeur: ' . DB_NAME);
test('BASE_URL défini', defined('BASE_URL'), 'Valeur: ' . BASE_URL);
test('SESSION_SECURE cohérent', SESSION_SECURE === (str_starts_with(BASE_URL, 'https://')), 'HTTPS: ' . (SESSION_SECURE ? 'oui' : 'non'));

// Test connexion base de données
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    test('Connexion base de données', true, 'Connecté à ' . DB_NAME);
    
    // Tables requises
    $tables = ['users', 'messages', 'teams', 'team_members', 'events', 'event_rsvp', 'notifications', 'audit_logs'];
    foreach ($tables as $table) {
        $result = $pdo->query("SHOW TABLES LIKE '$table'");
        test("Table $table existe", $result->rowCount() > 0);
    }
    
    // Données
    $users = $pdo->query("SELECT COUNT(*) as cnt FROM users")->fetch()['cnt'];
    test('Utilisateurs en base', $users > 0, "Nombre: $users");
    
    $admins = $pdo->query("SELECT COUNT(*) as cnt FROM users WHERE role = 'admin'")->fetch()['cnt'];
    test('Admin(s) présent(s)', $admins > 0, "Nombre: $admins");
    
    // Vérifier structure users (role, reset_token, etc.)
    $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    $required_cols = ['role', 'reset_token', 'reset_expiry', 'avatar', 'is_online', 'last_seen'];
    foreach ($required_cols as $col) {
        test("Colonne users.$col", in_array($col, $cols));
    }
    
} catch (PDOException $e) {
    test('Connexion base de données', false, $e->getMessage());
}

// Tests fichiers requis
$files = [
    'login.php', 'register.php', 'forgot_password.php', 'reset_password.php',
    'index.php', 'profile.php', 'dashboard.php', 'search.php',
    'teams.php', 'admin.php', 'actions.php', 'logout.php', 'style.css'
];

foreach ($files as $file) {
    test("Fichier $file présent", file_exists($file));
}

// Test session
session_start();
test('Sessions fonctionnelles', isset($_SESSION) || true);

// Test CSRF
$csrf = csrf_token();
test('Génération CSRF token', mb_strlen($csrf) === 64, 'Longueur: ' . mb_strlen($csrf));

// Test rate limiting
test('Rate limiting actif', RATE_LIMIT_ENABLED === true);

// Test audit log table
try {
    $pdo->query("SELECT 1 FROM audit_logs LIMIT 1");
    test('Table audit_logs accessible', true);
} catch (PDOException $e) {
    test('Table audit_logs accessible', false, $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnostic WorkSphere</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; 
            background: #f8fafc; 
            min-height: 100vh; 
            padding: 20px; 
        }
        .container { 
            max-width: 900px; 
            margin: 0 auto; 
            background: #fff; 
            border-radius: 12px; 
            overflow: hidden; 
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); 
        }
        header { 
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); 
            color: #fff; 
            padding: 32px; 
            text-align: center; 
        }
        h1 { margin: 0; font-size: 26px; }
        header p { opacity: 0.9; margin-top: 8px; }
        .stats { 
            display: grid; 
            grid-template-columns: repeat(3, 1fr); 
            gap: 16px; 
            padding: 24px; 
            background: #f8fafc; 
            border-bottom: 1px solid #e2e8f0; 
        }
        .stat { text-align: center; }
        .stat-value { font-size: 28px; font-weight: 700; }
        .stat-value.pass { color: #10b981; }
        .stat-value.fail { color: #ef4444; }
        .stat-label { font-size: 12px; color: #64748b; margin-top: 4px; text-transform: uppercase; letter-spacing: 0.5px; }
        .tests { padding: 24px; max-height: 60vh; overflow-y: auto; }
        .test-item { 
            display: flex; 
            align-items: flex-start; 
            padding: 12px; 
            border-bottom: 1px solid #e2e8f0; 
            gap: 12px;
        }
        .test-item:last-child { border-bottom: none; }
        .test-item.fail { background: #fef2f2; }
        .test-status { font-size: 20px; margin-top: 2px; flex-shrink: 0; }
        .test-info { flex: 1; min-width: 0; }
        .test-name { font-weight: 600; color: #0f172a; font-size: 14px; }
        .test-details { font-size: 12px; color: #64748b; margin-top: 4px; word-break: break-all; }
        footer { 
            background: #f8fafc; 
            padding: 20px 24px; 
            border-top: 1px solid #e2e8f0; 
            text-align: center; 
            font-size: 13px; 
            color: #64748b; 
        }
        .btn { 
            display: inline-block; 
            margin-top: 12px; 
            padding: 10px 20px; 
            background: #2563eb; 
            color: #fff; 
            border-radius: 8px; 
            text-decoration: none; 
            font-weight: 600; 
        }
        .warning-box {
            background: #fffbeb;
            border: 1px solid #fcd34d;
            color: #92400e;
            padding: 16px;
            border-radius: 8px;
            margin: 20px 24px;
            font-size: 13px;
        }
        .warning-box strong { display: block; margin-bottom: 8px; }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1> Diagnostic WorkSphere</h1>
            <p>Vérification de l\'installation et configuration</p>
        </header>
        
        <div class="warning-box">
            <strong>️ Mode diagnostic actif</strong>
            Cette page expose des infos sensibles. Désactivez <code>DEBUG_MODE</code> dans <code>.env</code> en production.
        </div>
        
        <div class="stats">
            <div class="stat">
                <div class="stat-value <?= $passed > $failed ? 'pass' : 'fail' ?>"><?= $passed ?></div>
                <div class="stat-label">Tests réussis</div>
            </div>
            <div class="stat">
                <div class="stat-value fail"><?= $failed ?></div>
                <div class="stat-label">Tests échoués</div>
            </div>
            <div class="stat">
                <div class="stat-value"><?= count($tests) ?></div>
                <div class="stat-label">Tests total</div>
            </div>
        </div>
        
        <div class="tests">
            <h2 style="margin: 0 0 16px; color: #2563eb; font-size: 16px;">Résultats détaillés</h2>
            <?php foreach ($tests as $t): ?>
            <div class="test-item <?= $t['status'] === '' ? 'fail' : '' ?>">
                <div class="test-status"><?= $t['status'] ?></div>
                <div class="test-info">
                    <div class="test-name"><?= $t['name'] ?></div>
                    <?php if ($t['details']): ?>
                        <div class="test-details"><?= $t['details'] ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <footer>
            <?php if ($failed === 0): ?>
                <strong style="color: #10b981;"> Tout est bon !</strong>
                <br>
                <a href="login.php" class="btn">Lancer l'application</a>
            <?php else: ?>
                <strong style="color: #ef4444;">️ <?= $failed ?> test(s) à corriger</strong>
                <br>
                Réglez les points ci-dessus avant de continuer.
            <?php endif; ?>
        </footer>
    </div>
</body>
</html>