<?php
$unreadNotifs = getDB()->query("SELECT COUNT(*) FROM notifications WHERE is_read=0")->fetchColumn();
$s = getSettings();
$topbarProfile = !empty($s['profile_image']) ? '../' . $s['profile_image'] : '../images/profile/hero-profile.jpg';
?>
<!-- CSRF meta tag — read by admin.js for all fetch requests -->
<meta name="csrf-token" content="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"/>
<header class="admin-topbar">
  <button class="sidebar-toggle" id="sidebarToggle">
    <i class="fa-solid fa-bars"></i>
  </button>
  <div class="topbar-right">
    <button class="admin-theme-toggle" id="adminThemeToggle" aria-label="Toggle dark/light mode">
      <i class="fa-solid fa-moon icon-moon"></i>
      <i class="fa-solid fa-sun icon-sun"></i>
    </button>
    <div class="notif-btn" id="notifBtn">
      <i class="fa-solid fa-bell"></i>
      <?php if ($unreadNotifs > 0): ?>
      <span class="notif-count"><?= $unreadNotifs ?></span>
      <?php endif; ?>
    </div>
    <div class="admin-user">
      <img src="<?= htmlspecialchars($topbarProfile) ?>" alt="Admin" class="user-avatar"/>
      <span><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></span>
    </div>
  </div>
</header>
