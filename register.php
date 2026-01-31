<?php
// register.php - simple registration handler storing users in users.json
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

$usersFile = __DIR__ . DIRECTORY_SEPARATOR . 'users.json';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $fullname = isset($_POST['fullname']) ? trim($_POST['fullname']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';

    if (strlen($username) < 4 || strlen($password) < 4) {
        $errors[] = 'Username and password must be at least 4 characters.';
    } elseif (!preg_match('/^[A-Za-z0-9_\-]{4,30}$/', $username)) {
        $errors[] = 'Username may contain letters, numbers, underscore and dash only.';
    } else {
        // load existing users
        $users = [];
        if (file_exists($usersFile)) {
            $json = file_get_contents($usersFile);
            $users = json_decode($json, true) ?: [];
        }

        if (isset($users[$username])) {
            $errors[] = 'Username already exists. Pick another.';
        } else {
            // hash and store
            $users[$username] = password_hash($password, PASSWORD_DEFAULT);
            $saved = file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT), LOCK_EX);
            if ($saved === false) {
                $errors[] = 'Failed to save user. Check file permissions.';
            } else {
                // Registration successful — auto-login, show confirmation and redirect to home.html after 2 seconds
                session_regenerate_id(true);
                $_SESSION['user'] = $username;
                // set persistent session cookie for 30 days
                setcookie(session_name(), session_id(), time() + 60 * 60 * 24 * 30, '/', '', $secure, true);

                $safeUser = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
                $redir = 'home.html?user=' . rawurlencode($username);
                echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Registered</title></head><body>';
                echo '<script>alert(' . json_encode('You have been registered.') . '); setTimeout(function(){ window.location.href = ' . json_encode($redir) . '; }, 2000);</script>';
                echo '<p style="font-family:Arial,Helvetica,sans-serif;padding:20px;text-align:center;">Registration successful. Redirecting to home...</p>';
                echo '</body></html>';
                exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Register</title>
</head>
<body>
<?php if (!empty($errors)): ?>
    <script>
        alert(<?php echo json_encode($errors[0]); ?>);
        window.history.back();
    </script>
<?php else: ?>
    <p>Invalid request. Please use the registration form.</p>
    <p><a href="login.html">Back to register</a></p>
<?php endif; ?>
</body>
</html>
