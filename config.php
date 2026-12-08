<?php
/**
 * WorkSphere - Configuration centrale
 * Charge les variables d'environnement depuis .env
 * Ne pas modifier directement : utilisez .env
 */

// ============================================================
// CHARGEUR .ENV SIMPLE (sans dépendance externe)
// ============================================================
function loadEnv(string $path = __DIR__ . '/.env'): void {
    if (!file_exists($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (strpos($line, '=') === false) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        // Retirer guillemets optionnels
        if (preg_match('/^["\'](.*)["\']$/', $value, $m)) {
            $value = $m[1];
        }
        // Ne pas écraser si déjà défini (ex: via serveur)
        if (!array_key_exists($key, $_SERVER) && !array_key_exists($key, $_ENV)) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}
loadEnv();

// ============================================================
// HELPERS ENV
// ============================================================
function env(string $key, $default = null) {
    $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($val === false || $val === '') return $default;
    // Booléens
    if (strtolower($val) === 'true') return true;
    if (strtolower($val) === 'false') return false;
    // Entiers
    if (ctype_digit($val)) return (int)$val;
    return $val;
}

// ============================================================
// CONSTANTES APPLICATION
// ============================================================
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', 'intranet_entreprise'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('BASE_URL', rtrim(env('BASE_URL', 'http://localhost/worksphere'), '/'));
define('APP_NAME', env('APP_NAME', 'WorkSphere'));

// Session
define('SESSION_NAME', env('SESSION_NAME', 'WORKSPHERE_SESSION'));
define('SESSION_LIFETIME', env('SESSION_LIFETIME', 86400));
define('SESSION_SECURE', env('SESSION_SECURE', false));
define('SESSION_SAMESITE', env('SESSION_SAMESITE', 'lax'));

// Sécurité
define('FORCE_HTTPS', env('FORCE_HTTPS', false));
define('LOGIN_ATTEMPTS_LIMIT', env('LOGIN_ATTEMPTS_LIMIT', 5));
define('LOGIN_ATTEMPTS_TIMEOUT', env('LOGIN_ATTEMPTS_TIMEOUT', 900));
define('RATE_LIMIT_ENABLED', env('RATE_LIMIT_ENABLED', true));
define('RATE_LIMIT_REQUESTS', env('RATE_LIMIT_REQUESTS', 100));
define('RATE_LIMIT_PER_IP', env('RATE_LIMIT_PER_IP', 50));
define('RESET_TOKEN_LIFETIME', env('RESET_TOKEN_LIFETIME', 3600));
define('CSRF_TOKEN_LIFETIME', env('CSRF_TOKEN_LIFETIME', 7200));

// Upload
define('UPLOAD_DIR', env('UPLOAD_DIR', 'uploads'));
define('MAX_UPLOAD_SIZE', env('MAX_UPLOAD_SIZE', 5242880));
define('ALLOWED_FILE_TYPES', array_map('trim', explode(',', env('ALLOWED_FILE_TYPES', 'jpg,jpeg,png,gif,pdf,doc,docx'))));

// Logs
define('ENABLE_LOGS', env('ENABLE_LOGS', true));
define('LOG_LEVEL', env('LOG_LEVEL', 'INFO'));
define('LOG_DIR', env('LOG_DIR', 'logs'));

// Debug
define('DEBUG_MODE', env('DEBUG_MODE', false));

// Timezone
date_default_timezone_set(env('APP_TIMEZONE', 'Indian/Antananarivo'));
define('DB_TIMEZONE', env('DB_TIMEZONE', '+00:00'));

// ============================================================
// CONFIGURATION SESSION SÉCURISÉE (AVANT session_start)
// ============================================================
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', SESSION_SAMESITE);
if (SESSION_SECURE || FORCE_HTTPS) {
    ini_set('session.cookie_secure', '1');
}
ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
ini_set('session.sid_length', '48');
ini_set('session.sid_bits_per_character', '6');

// Nom de session personnalisé
session_name(SESSION_NAME);
session_start();

// Mise à jour de la présence en ligne
if (isset($_SESSION['user_id'])) {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
        $stmt = $pdo->prepare("UPDATE users SET is_online = TRUE, last_seen = NOW() WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } catch (Throwable $e) {
    }
}

// Régénérer l'ID de session périodiquement (anti-fixation)
if (!isset($_SESSION['_created'])) {
    $_SESSION['_created'] = time();
} elseif (time() - $_SESSION['_created'] > 1800) { // 30 min
    session_regenerate_id(true);
    $_SESSION['_created'] = time();
}

// ============================================================
// CONNEXION BASE DE DONNÉES (SINGLETON PDO)
// ============================================================
class Database {
    private static ?PDO $instance = null;

    private function __construct() {}

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '" . DB_TIMEZONE . "'",
            ];
            self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
        }
        return self::$instance;
    }
}

// ============================================================
// FONCTIONS UTILITAIRES
// ============================================================

// Vérifier connexion utilisateur
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Redirection
function redirect(string $url): never {
    header("Location: " . BASE_URL . $url);
    exit();
}

// Échappement HTML (anti-XSS)
function escape($data): string {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

// Formatage temps relatif
function timeAgo(string $timestamp): string {
    $diff = time() - strtotime($timestamp);
    if ($diff < 60) return $diff . 's';
    if ($diff < 3600) return floor($diff / 60) . 'm';
    if ($diff < 86400) return floor($diff / 3600) . 'h';
    if ($diff < 604800) return floor($diff / 86400) . 'j';
    return date('d/m/Y', strtotime($timestamp));
}

function daysUntil(string $date): string {
    $target = strtotime($date);
    $today = strtotime(date('Y-m-d'));
    $diff = ceil(($target - $today) / 86400);
    if ($diff > 1) return $diff . ' jours';
    if ($diff === 1) return 'Demain';
    if ($diff === 0) return "Aujourd'hui";
    return abs($diff) . ' jours passés';
}

// ============================================================
// CSRF PROTECTION (Synchronizer Token Pattern)
// ============================================================
function csrf_token(): string {
    if (empty($_SESSION['csrf_token']) || (time() - ($_SESSION['csrf_token_time'] ?? 0) > CSRF_TOKEN_LIFETIME)) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . escape(csrf_token()) . '">';
}

function csrf_verify(string $token): bool {
    if (empty($_SESSION['csrf_token'])) return false;
    if (time() - ($_SESSION['csrf_token_time'] ?? 0) > CSRF_TOKEN_LIFETIME) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_require(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!csrf_verify($token)) {
            http_response_code(403);
            if (DEBUG_MODE) {
                die('CSRF token invalide ou expiré. Rechargez la page.');
            }
            die('Requête invalide. Veuillez réessayer.');
        }
    }
}

// ============================================================
// RATE LIMITING (Simple, basé sur IP + session)
// ============================================================
function rate_limit_check(string $key, int $maxRequests = RATE_LIMIT_REQUESTS, int $window = 60): bool {
    if (!RATE_LIMIT_ENABLED) return true;
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $limitKey = "ratelimit:$key:$ip";
    
    // Utiliser APCu si dispo, sinon fichier
    if (extension_loaded('apcu')) {
        $data = apcu_fetch($limitKey) ?? ['count' => 0, 'window_start' => time()];
        if (time() - $data['window_start'] > $window) {
            $data = ['count' => 0, 'window_start' => time()];
        }
        $data['count']++;
        apcu_store($limitKey, $data, $window);
        return $data['count'] <= $maxRequests;
    }
    
    // Fallback fichier
    $file = sys_get_temp_dir() . '/' . md5($limitKey) . '.rl';
    $data = file_exists($file) ? json_decode(file_get_contents($file), true) : ['count' => 0, 'window_start' => time()];
    if (time() - $data['window_start'] > $window) {
        $data = ['count' => 0, 'window_start' => time()];
    }
    $data['count']++;
    file_put_contents($file, json_encode($data), LOCK_EX);
    return $data['count'] <= $maxRequests;
}

function rate_limit_login(): void {
    if (!rate_limit_check('login', LOGIN_ATTEMPTS_LIMIT, LOGIN_ATTEMPTS_TIMEOUT)) {
        http_response_code(429);
        $retry = LOGIN_ATTEMPTS_TIMEOUT;
        header("Retry-After: $retry");
        die('Trop de tentatives. Réessayez dans ' . ceil($retry / 60) . ' minutes.');
    }
}

// ============================================================
// HEADERS DE SÉCURITÉ HTTP
// ============================================================
function security_headers(): void {
    // Empêcher le clickjacking
    header('X-Frame-Options: DENY');
    // Empêcher MIME sniffing
    header('X-Content-Type-Options: nosniff');
    // Protection XSS navigateur (legacy mais inoffensif)
    header('X-XSS-Protection: 1; mode=block');
    // Referrer policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Permissions policy (feature policy)
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    
    // CSP - à ajuster selon vos besoins (scripts inline, styles, etc.)
    $csp = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' https://fonts.gstatic.com data:",
        "img-src 'self' data: https: blob:",
        "connect-src 'self'",
        "frame-ancestors 'none'",
        "base-uri 'self'",
        "form-action 'self'",
    ];
    header('Content-Security-Policy: ' . implode('; ', $csp));
    
    // HSTS si HTTPS forcé
    if (FORCE_HTTPS || SESSION_SECURE) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    }
    
    // Cache control pour pages sensibles
    if (isLoggedIn()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
    }
}

// ============================================================
// LOGGING SIMPLE
// ============================================================
function log_event(string $level, string $message, array $context = []): void {
    if (!ENABLE_LOGS) return;
    $levels = ['DEBUG' => 0, 'INFO' => 1, 'WARNING' => 2, 'ERROR' => 3];
    $currentLevel = $levels[LOG_LEVEL] ?? 1;
    if (($levels[$level] ?? 0) < $currentLevel) return;
    
    $logDir = LOG_DIR;
    if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
    $file = $logDir . '/app-' . date('Y-m-d') . '.log';
    
    $entry = [
        'time' => date('Y-m-d H:i:s'),
        'level' => $level,
        'message' => $message,
        'context' => $context,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
        'user' => $_SESSION['user_id'] ?? null,
        'url' => $_SERVER['REQUEST_URI'] ?? '',
    ];
    
    file_put_contents($file, json_encode($entry, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
}

// ============================================================
// AUDIT LOG (actions sensibles)
// ============================================================
function audit_log(string $action, string $details = '', ?int $userId = null): void {
    try {
        $db = Database::getInstance();
        $stmt = $db->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $userId ?? $_SESSION['user_id'] ?? null,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch (Throwable $e) {
        // Ne pas faire échouer l'action principale
        log_event('ERROR', 'Audit log failed', ['error' => $e->getMessage()]);
    }
}

// ============================================================
// INITIALISATION AUTOMATIQUE
// ============================================================
security_headers();

// Log de démarrage en debug
if (DEBUG_MODE) {
    log_event('DEBUG', 'Config loaded', ['base_url' => BASE_URL, 'db' => DB_NAME]);
}

?>