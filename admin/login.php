<?php
require_once __DIR__ . '/../php/config.php';
// Session started by config.php
if (isAdminLoggedIn()) { header('Location: index.php'); exit; }

$s = getSettings();
$profileImg = !empty($s['profile_image']) ? '../' . $s['profile_image'] : '../images/profile/hero-profile.jpg';
$siteName = $s['site_name'] ?? "Addisu";

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username && $password) {
        // Brute-force protection: max 10 attempts per 15 minutes per IP
        checkRateLimit('login', 10, 900);

        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM admin_users WHERE username=? OR email=? LIMIT 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            // Clear failed attempts on success
            clearRateLimit('login');
            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);
            $_SESSION[ADMIN_SESSION]   = true;
            $_SESSION['admin_name']    = $user['full_name'];
            $_SESSION['admin_id']      = (int)$user['id'];
            header('Location: index.php'); exit;
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Admin Login | Addisu Portfolio</title>
  <script>
    // Apply saved theme before paint to avoid flash
    if (localStorage.getItem('adminTheme') === 'light') document.documentElement.classList.add('light-mode');
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link rel="stylesheet" href="css/admin.css"/>
</head>
<body class="login-page">
  <div class="login-wrap">
    <div class="login-card split-layout">
      
      <!-- LEFT PANEL -->
      <div class="login-left">
        <h2 class="login-title">Welcome Back</h2>
        <p class="login-subtitle">Sign in to manage your portfolio</p>
        
        <?php
        try { getDB(); } catch(Exception $e) {
          echo '<div class="alert alert-error"><i class="fa-solid fa-database"></i> Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        ?>
        <?php if ($error): ?>
        <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" class="login-form minimal-form">
          <?= csrfField() ?>
          <div class="form-group input-line">
            <input type="text" name="username" placeholder="Username or Email" required autofocus/>
            <i class="fa-regular fa-user"></i>
          </div>
          <div class="form-group input-line">
            <input type="password" name="password" placeholder="Password" required/>
            <i class="fa-solid fa-lock"></i>
          </div>
          <button type="submit" class="btn-login pill">Login</button>
        </form>
        
        <div class="login-footer">
          <a href="../index.php">back to page view</a>
        </div>
      </div>
      
      <!-- RIGHT PANEL -->
      <div class="login-right">
        <div class="right-content">
          <img src="<?= htmlspecialchars($profileImg) ?>" alt="Profile" class="profile-logo"/>
          <p><?= htmlspecialchars($siteName) ?></p>
          <small>Admin Dashboard</small>
        </div>
      </div>
      
    </div>
  </div>
<script src="js/admin.js"></script>
</body>
</html>
