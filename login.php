<?php
// Professional login handler and form
// Features:
// - secure session cookie params
// - CSRF protection
// - basic rate limiting (per-session)
// - loads users from users.json and uses password_verify
// - clear success/error handling and redirect to home.html on success

// Enable development error reporting (remove or disable in production)
@ini_set('display_errors', '1');
@error_reporting(E_ALL);
declare(strict_types=1);

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Configuration
$USERS_FILE = __DIR__ . DIRECTORY_SEPARATOR . 'users.json';
$MAX_ATTEMPTS = 5;
$LOCKOUT_SECONDS = 300; // 5 minutes

// Prepare errors container and helper
$errors = [];
function show_and_exit(string $msg)
{
    echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login</title></head><body>';
    echo '<script>alert(' . json_encode($msg) . '); window.location.href = "login.html";</script>';
    echo '</body></html>';
    exit;
}

// Load users
$users = [];
if (is_readable($USERS_FILE)) {
    $json = @file_get_contents($USERS_FILE);
    $data = @json_decode($json, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
        $users = $data;
    } else {
        // corrupt users.json -> treat as empty but notify admin
        $errors[] = 'User database is unavailable. Contact administrator.';
    }
}

// Helper: generate or return CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
}
$csrf_token = $_SESSION['csrf_token'];

// Rate limiting state in session
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = ['count' => 0, 'last' => 0];
}
$attempts =& $_SESSION['login_attempts'];

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        setcookie(session_name(), '', time() - 42000, '/');
    }
    session_destroy();
    header('Location: login.html');
    exit;
}

// If already logged in, show a small page with logout option
if (!empty($_SESSION['user'])) {
    $user = htmlspecialchars((string)$_SESSION['user'], ENT_QUOTES, 'UTF-8');
    echo "<!doctype html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Welcome</title></head><body>";
    echo "<h2>Welcome, {$user}</h2>";
    echo "<p><a href=\"login.php?action=logout\">Logout</a></p>";
    echo "</body></html>";
    exit;
}

// If there are server-side errors (e.g. users.json corrupt), show them on the login page for debugging
// POST: process login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // basic CSRF check
    $post_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], (string)$post_token)) {
        show_and_exit('Invalid request (CSRF).');
    }

    // rate limiting
    $now = time();
    if ($attempts['count'] >= $MAX_ATTEMPTS && ($now - $attempts['last']) < $LOCKOUT_SECONDS) {
        $wait = $LOCKOUT_SECONDS - ($now - $attempts['last']);
        show_and_exit("Too many attempts. Try again in {$wait} seconds.");
    }

    $username = isset($_POST['username']) ? trim((string)$_POST['username']) : '';
    $password = $_POST['password'] ?? '';

    if (strlen($username) < 4 || strlen($password) < 4) {
        $attempts['count']++;
        $attempts['last'] = $now;
        show_and_exit('Username and password must be at least 4 characters.');
    }

    // verify user exists
    if (!isset($users[$username])) {
        $attempts['count']++;
        $attempts['last'] = $now;
        show_and_exit('Invalid username or password.');
    }

    $hash = $users[$username];
    if (!is_string($hash) || !password_verify($password, $hash)) {
        $attempts['count']++;
        $attempts['last'] = $now;
        show_and_exit('Invalid username or password.');
    }

    // Success: reset attempts, establish session and show centered welcome, then redirect to home
    $attempts['count'] = 0;
    session_regenerate_id(true);
    $_SESSION['user'] = $username;
    // persistent cookie for convenience (optional)
    setcookie(session_name(), session_id(), time() + 60 * 60 * 24 * 30, '/', '', $secure, true);

    $safeUser = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
    $redirect = 'home.html?user=' . rawurlencode($username);
    // Output a small page with centered welcome message and redirect after 2 seconds
    echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Welcome</title>';
    echo '<style>body{margin:0;height:100vh;display:flex;align-items:center;justify-content:center;background:#f7f7f7;font-family:Arial,Helvetica,sans-serif} .welcome{background:#fff;padding:30px 40px;border-radius:10px;box-shadow:0 6px 20px rgba(0,0,0,.12);text-align:center} .welcome h1{margin:0 0 8px;font-size:22px} .welcome p{margin:0;color:#666}</style>';
    echo '</head><body>';
    echo '<div class="welcome"><h1>Welcome, ' . $safeUser . '</h1><p>You will be redirected to the home screen...</p></div>';
    echo '<script>setTimeout(function(){window.location.href=' . json_encode($redirect) . ';}, 2000);</script>';
    echo '</body></html>';
    exit;
}

// GET: show login form (used by login.html or direct access)
$prefill = '';
if (isset($_GET['username'])) {
    $prefill = htmlspecialchars(trim((string)$_GET['username']), ENT_QUOTES, 'UTF-8');
}

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Login</title>
  <style>
    body{font-family:Arial,Helvetica,sans-serif;background:#f7f7f7;padding:40px}
    .card{background:#fff;padding:20px;max-width:420px;margin:40px auto;border-radius:6px;box-shadow:0 2px 8px rgba(0,0,0,.08)}
    input{width:100%;padding:10px;margin:6px 0;border:1px solid #ccc;border-radius:4px}
    button{padding:10px 14px;border:0;background:#007bff;color:#fff;border-radius:4px;cursor:pointer}
    .small{font-size:90%;color:#666}
  </style>
</head>
<body>
<div class="card">
<?php if (!empty($errors)): ?>
    <script>alert(<?php echo json_encode($errors[0]); ?>);</script>
<?php endif; ?>
  <h2>Login</h2>
  <form method="post" action="login.php" novalidate>
    <label>Username</label>
    <input name="username" type="text" minlength="4" required placeholder="Enter username" value="<?php echo $prefill;?>">
    <label>Password</label>
    <input name="password" type="password" minlength="4" required placeholder="Enter password">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token;?>">
    <div style="margin-top:10px;">
      <button type="submit">Login</button>
    </div>
  </form>
  <p class="small">Don't have an account? <a href="register.html">Register</a></p>
</div>
</body>
</html>
