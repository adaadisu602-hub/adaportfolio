<?php
require_once __DIR__ . '/../php/config.php';
// Session started by config.php
requireAdmin();
$db = getDB();
$adminName = $_SESSION['admin_name'] ?? 'Admin';
$s = getSettings();
$profileImg = !empty($s['profile_image']) ? '../' . $s['profile_image'] : '../images/profile/hero-profile.jpg';

$totalMessages  = $db->query("SELECT COUNT(*) FROM messages")->fetchColumn();
$unreadMessages = $db->query("SELECT COUNT(*) FROM messages WHERE is_read=0")->fetchColumn();
$totalProjects  = $db->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$pendingReviews = $db->query("SELECT COUNT(*) FROM reviews WHERE is_approved=0")->fetchColumn();
$totalReviews   = $db->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$approvedReviews= $db->query("SELECT COUNT(*) FROM reviews WHERE is_approved=1")->fetchColumn();
$totalSkills    = $db->query("SELECT COUNT(*) FROM skills")->fetchColumn();
$unreadNotifs   = $db->query("SELECT COUNT(*) FROM notifications WHERE is_read=0")->fetchColumn();
$recentMessages = $db->query("SELECT * FROM messages ORDER BY created_at DESC LIMIT 6")->fetchAll();
$recentNotifs   = $db->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 6")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Dashboard | Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link rel="stylesheet" href="css/admin.css"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<?php include 'partials/sidebar.php'; ?>
<div class="admin-main">
  <?php include 'partials/topbar.php'; ?>
  <div class="admin-content">

    <!-- ── WELCOME BANNER ── -->
    <div class="db-welcome">
      <div class="db-welcome-left">
        <div class="db-welcome-badge">
          <span class="db-online-dot"></span> System Online
        </div>
        <h1 class="db-welcome-title">Good <?php
          $h = (int)date('H');
          echo $h < 12 ? 'Morning' : ($h < 17 ? 'Afternoon' : 'Evening');
        ?>, <?= htmlspecialchars(explode(' ',$adminName)[0]) ?> 👋</h1>
        <p class="db-welcome-sub">Here's what's happening with your portfolio today.</p>
        <div class="db-quick-actions">
          <a href="projects.php" class="db-qa-btn db-qa-primary">
            <i class="fa-solid fa-plus"></i> New Project
          </a>
          <a href="messages.php" class="db-qa-btn db-qa-outline">
            <i class="fa-solid fa-inbox"></i> Inbox
            <?php if($unreadMessages>0): ?>
            <span class="db-qa-badge"><?= $unreadMessages ?></span>
            <?php endif; ?>
          </a>
          <a href="../index.php" target="_blank" class="db-qa-btn db-qa-ghost">
            <i class="fa-solid fa-eye"></i> View Site
          </a>
        </div>
      </div>
      <div class="db-welcome-right">
        <img src="<?= htmlspecialchars($profileImg) ?>" alt="Profile" class="db-welcome-avatar"/>
        <div class="db-welcome-ring db-welcome-ring-1"></div>
        <div class="db-welcome-ring db-welcome-ring-2"></div>
      </div>
    </div>

    <!-- ── STAT CARDS ── -->
    <div class="stats-grid">
      <div class="stat-card gold">
        <div class="stat-top">
          <div class="stat-icon"><i class="fa-solid fa-envelope"></i></div>
          <div class="stat-trend <?= $unreadMessages>0?'trend-up':'' ?>">
            <?php if($unreadMessages>0): ?>
            <i class="fa-solid fa-arrow-up"></i> <?= $unreadMessages ?> new
            <?php else: ?>
            <i class="fa-solid fa-check"></i> All read
            <?php endif; ?>
          </div>
        </div>
        <span class="stat-value"><?= $totalMessages ?></span>
        <span class="stat-label">Total Messages</span>
        <div class="stat-bar"><div class="stat-bar-fill" style="width:<?= min(100,$totalMessages*10) ?>%"></div></div>
      </div>
      <div class="stat-card emerald">
        <div class="stat-top">
          <div class="stat-icon"><i class="fa-solid fa-folder-open"></i></div>
          <div class="stat-trend trend-neutral"><i class="fa-solid fa-layer-group"></i> Portfolio</div>
        </div>
        <span class="stat-value"><?= $totalProjects ?></span>
        <span class="stat-label">Projects</span>
        <div class="stat-bar"><div class="stat-bar-fill" style="width:<?= min(100,$totalProjects*8) ?>%"></div></div>
      </div>
      <div class="stat-card sapphire">
        <div class="stat-top">
          <div class="stat-icon"><i class="fa-solid fa-star"></i></div>
          <div class="stat-trend <?= $pendingReviews>0?'trend-warn':'' ?>">
            <?php if($pendingReviews>0): ?>
            <i class="fa-solid fa-clock"></i> <?= $pendingReviews ?> pending
            <?php else: ?>
            <i class="fa-solid fa-check-circle"></i> All approved
            <?php endif; ?>
          </div>
        </div>
        <span class="stat-value"><?= $totalReviews ?></span>
        <span class="stat-label">Reviews</span>
        <div class="stat-bar"><div class="stat-bar-fill" style="width:<?= $totalReviews>0?round($approvedReviews/$totalReviews*100):0 ?>%"></div></div>
      </div>
      <div class="stat-card violet">
        <div class="stat-top">
          <div class="stat-icon"><i class="fa-solid fa-code"></i></div>
          <div class="stat-trend trend-neutral"><i class="fa-solid fa-bolt"></i> Active</div>
        </div>
        <span class="stat-value"><?= $totalSkills ?></span>
        <span class="stat-label">Skills</span>
        <div class="stat-bar"><div class="stat-bar-fill" style="width:<?= min(100,$totalSkills*8) ?>%"></div></div>
      </div>
    </div>

    <!-- ── CHARTS ROW ── -->
    <div class="charts-grid">
      <div class="chart-card">
        <div class="chart-card-header">
          <h3><i class="fa-solid fa-chart-line"></i> Activity Overview</h3>
          <span class="chart-badge">Last 6 months</span>
        </div>
        <div class="chart-canvas-wrap"><canvas id="activityChart"></canvas></div>
      </div>
      <div class="chart-card">
        <div class="chart-card-header">
          <h3><i class="fa-solid fa-chart-pie"></i> Content Mix</h3>
          <span class="chart-badge">Live</span>
        </div>
        <div class="chart-canvas-wrap" style="position:relative;">
          <canvas id="mixChart"></canvas>
          <div class="donut-center">
            <div class="donut-val"><?= $totalProjects + $totalReviews + $totalMessages ?></div>
            <div class="donut-lbl">Total</div>
          </div>
        </div>
      </div>
    </div>

    <!-- ── BOTTOM GRID ── -->
    <div class="dashboard-grid">

      <!-- RECENT MESSAGES -->
      <div class="dash-card">
        <div class="dash-card-header">
          <h3><i class="fa-solid fa-inbox"></i> Recent Messages</h3>
          <a href="messages.php" class="view-all">View All <i class="fa-solid fa-arrow-right" style="font-size:10px"></i></a>
        </div>
        <div class="message-list">
          <?php if(empty($recentMessages)): ?>
          <div class="empty-msg"><i class="fa-solid fa-inbox"></i><p>No messages yet</p></div>
          <?php else: ?>
          <?php foreach($recentMessages as $msg): ?>
          <a href="messages.php?view=<?= $msg['id'] ?>" class="msg-item <?= !$msg['is_read']?'unread':'' ?>">
            <div class="msg-avatar"><?= strtoupper(substr($msg['sender_name'],0,1)) ?></div>
            <div class="msg-info">
              <strong><?= htmlspecialchars($msg['sender_name']) ?></strong>
              <span><?= htmlspecialchars(substr($msg['message'],0,55)) ?>…</span>
            </div>
            <div class="msg-meta">
              <span><?= timeAgo($msg['created_at']) ?></span>
              <?php if(!$msg['is_read']): ?><span class="unread-dot"></span><?php endif; ?>
            </div>
          </a>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- NOTIFICATIONS -->
      <div class="dash-card">
        <div class="dash-card-header">
          <h3><i class="fa-solid fa-bell"></i> Notifications</h3>
          <button class="view-all" onclick="markAllRead()">
            <i class="fa-solid fa-check-double" style="font-size:10px"></i> Mark all read
          </button>
        </div>
        <div class="notif-list">
          <?php if(empty($recentNotifs)): ?>
          <div class="empty-msg"><i class="fa-solid fa-bell-slash"></i><p>No notifications</p></div>
          <?php else: ?>
          <?php foreach($recentNotifs as $n): ?>
          <div class="notif-item" data-id="<?= $n['id'] ?>">
            <div class="notif-icon <?= $n['type']==='message'?'blue':'green' ?>">
              <i class="fa-solid <?= $n['type']==='message'?'fa-envelope':'fa-star' ?>"></i>
            </div>
            <div class="notif-info">
              <strong><?= htmlspecialchars($n['title']) ?></strong>
              <span><?= htmlspecialchars(substr($n['body'],0,65)) ?></span>
              <small><i class="fa-regular fa-clock" style="font-size:10px"></i> <?= timeAgo($n['created_at']) ?></small>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

    </div><!-- /dashboard-grid -->
  </div><!-- /admin-content -->
</div><!-- /admin-main -->

<script src="js/admin.js"></script>
<script>
function markAllRead() {
  fetch('../php/admin_actions.php', {
    method: 'POST',
    body: appendCsrf(new URLSearchParams({ action: 'mark_all_notif_read' }))
  }).then(() => location.reload());
}

const gold = '#f0c040', emerald = '#10b981', sapphire = '#3b82f6', rose = '#f43f5e', violet = '#8b5cf6';
const isLight = document.body.classList.contains('light-mode');
const gridColor = isLight ? 'rgba(0,0,0,0.06)' : 'rgba(255,255,255,0.05)';
const tickColor = isLight ? '#64748b' : '#6b7a99';
const legendColor = isLight ? '#475569' : '#9aa3b8';

Chart.defaults.font.family = "'Inter', sans-serif";

new Chart(document.getElementById('activityChart'), {
  type: 'line',
  data: {
    labels: ['Jan','Feb','Mar','Apr','May','Jun'],
    datasets: [
      {
        label: 'Messages',
        data: [1,2,1,3,2,<?= $totalMessages ?>],
        borderColor: gold,
        backgroundColor: (ctx) => {
          const g = ctx.chart.ctx.createLinearGradient(0,0,0,200);
          g.addColorStop(0,'rgba(240,192,64,0.18)');
          g.addColorStop(1,'rgba(240,192,64,0)');
          return g;
        },
        tension: 0.45, fill: true,
        pointBackgroundColor: gold, pointBorderColor: '#0f1420',
        pointBorderWidth: 2, pointRadius: 5, pointHoverRadius: 7, borderWidth: 2.5
      },
      {
        label: 'Reviews',
        data: [0,1,0,1,1,<?= $totalReviews ?>],
        borderColor: emerald,
        backgroundColor: (ctx) => {
          const g = ctx.chart.ctx.createLinearGradient(0,0,0,200);
          g.addColorStop(0,'rgba(16,185,129,0.12)');
          g.addColorStop(1,'rgba(16,185,129,0)');
          return g;
        },
        tension: 0.45, fill: true,
        pointBackgroundColor: emerald, pointBorderColor: '#0f1420',
        pointBorderWidth: 2, pointRadius: 5, pointHoverRadius: 7, borderWidth: 2.5
      }
    ]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
      legend: { labels: { color: legendColor, font: { size: 12 }, boxWidth: 12, usePointStyle: true, pointStyle: 'circle' } },
      tooltip: {
        backgroundColor: 'rgba(13,18,32,0.95)',
        borderColor: 'rgba(240,192,64,0.25)', borderWidth: 1,
        titleColor: '#fff', bodyColor: '#9aa3b8',
        padding: 12, cornerRadius: 10,
      }
    },
    scales: {
      x: { grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 11 } }, border: { display: false } },
      y: { grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 11 }, stepSize: 1 }, beginAtZero: true, border: { display: false } }
    }
  }
});

new Chart(document.getElementById('mixChart'), {
  type: 'doughnut',
  data: {
    labels: ['Projects','Reviews','Messages'],
    datasets: [{
      data: [<?= $totalProjects ?>, <?= $totalReviews ?>, <?= $totalMessages ?>],
      backgroundColor: [gold, emerald, sapphire],
      borderColor: isLight ? '#fff' : '#0f1420',
      borderWidth: 3, hoverOffset: 10,
      hoverBorderColor: 'transparent',
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false, cutout: '72%',
    plugins: {
      legend: { position: 'bottom', labels: { color: legendColor, font: { size: 11 }, boxWidth: 10, padding: 18, usePointStyle: true, pointStyle: 'circle' } },
      tooltip: {
        backgroundColor: 'rgba(13,18,32,0.95)',
        borderColor: 'rgba(240,192,64,0.25)', borderWidth: 1,
        titleColor: '#fff', bodyColor: '#9aa3b8', padding: 12, cornerRadius: 10,
      }
    }
  }
});
</script>
</body>
</html>
