<?php
require_once __DIR__ . '/../php/config.php';
// Session started by config.php
requireAdmin();
$db = getDB();
$reviews = $db->query("SELECT * FROM reviews ORDER BY is_approved ASC, created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Reviews | Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link rel="stylesheet" href="css/admin.css"/>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<?php include 'partials/sidebar.php'; ?>
<div class="admin-main">
  <?php include 'partials/topbar.php'; ?>
  <div class="admin-content">
    <div class="page-header">
      <h1><i class="fa-solid fa-star"></i> Reviews</h1>
      <p>Approve or reject client reviews before they appear on your portfolio.</p>
    </div>
    <?php
    $approved = count(array_filter($reviews, fn($r) => $r['is_approved']));
    $pending  = count(array_filter($reviews, fn($r) => !$r['is_approved']));
    $avgRating = $reviews ? round(array_sum(array_column($reviews,'rating')) / count($reviews), 1) : 0;
    ?>
    <div class="charts-grid" style="margin-bottom:24px;">
      <div class="chart-card">
        <div class="chart-card-header">
          <h3><i class="fa-solid fa-chart-bar" style="color:var(--gold)"></i> &nbsp;Rating Distribution</h3>
          <span class="chart-badge">Avg <?= $avgRating ?> / 5</span>
        </div>
        <div class="chart-canvas-wrap">
          <canvas id="ratingChart"></canvas>
        </div>
      </div>
      <div class="chart-card">
        <div class="chart-card-header">
          <h3><i class="fa-solid fa-chart-pie" style="color:var(--gold)"></i> &nbsp;Approval Status</h3>
          <span class="chart-badge"><?= count($reviews) ?> total</span>
        </div>
        <div class="chart-canvas-wrap" style="position:relative;">
          <canvas id="statusChart"></canvas>
          <div class="donut-center">
            <div class="donut-val"><?= $approved ?></div>
            <div class="donut-lbl">Approved</div>
          </div>
        </div>
      </div>
    </div>

    <div class="filter-tabs">
      <button class="ftab active" data-filter="all">All (<?= count($reviews) ?>)</button>
      <button class="ftab" data-filter="pending">Pending (<?= count(array_filter($reviews, fn($r) => !$r['is_approved'])) ?>)</button>
      <button class="ftab" data-filter="approved">Approved (<?= count(array_filter($reviews, fn($r) => $r['is_approved'])) ?>)</button>
    </div>
    <div class="reviews-admin-grid" id="reviewsGrid">
      <?php if (empty($reviews)): ?>
      <div class="empty-msg"><i class="fa-solid fa-star"></i><p>No reviews yet</p></div>
      <?php else: ?>
      <?php foreach ($reviews as $r): ?>
      <div class="review-admin-card" data-status="<?= $r['is_approved'] ? 'approved' : 'pending' ?>">
        <div class="rac-header">
          <div class="rac-author">
            <div class="rac-avatar"><?= strtoupper(substr($r['reviewer_name'], 0, 1)) ?></div>
            <div>
              <strong><?= htmlspecialchars($r['reviewer_name']) ?></strong>
              <span><?= htmlspecialchars($r['reviewer_role'] ?? '') ?></span>
              <small><?= htmlspecialchars($r['reviewer_email'] ?? '') ?></small>
            </div>
          </div>
          <div class="rac-meta">
            <div class="rac-stars"><?= str_repeat('★', $r['rating']) ?><?= str_repeat('☆', 5 - $r['rating']) ?></div>
            <span class="status-badge <?= $r['is_approved'] ? 'approved' : 'pending' ?>">
              <?= $r['is_approved'] ? 'Approved' : 'Pending' ?>
            </span>
            <small><?= timeAgo($r['created_at']) ?></small>
          </div>
        </div>
        <p class="rac-text">"<?= htmlspecialchars($r['review_text']) ?>"</p>
        <div class="rac-actions">
          <?php if (!$r['is_approved']): ?>
          <button class="btn-success-sm" onclick="reviewAction(<?= $r['id'] ?>,'approve_review')">
            <i class="fa-solid fa-check"></i> Approve
          </button>
          <?php else: ?>
          <button class="btn-outline-sm" onclick="reviewAction(<?= $r['id'] ?>,'reject_review')">
            <i class="fa-solid fa-eye-slash"></i> Unpublish
          </button>
          <?php endif; ?>
          <button class="btn-danger-sm" onclick="reviewAction(<?= $r['id'] ?>,'delete_review')">
            <i class="fa-solid fa-trash"></i> Delete
          </button>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="js/admin.js"></script>
<script>
function reviewAction(id, action) {
  if (action === 'delete_review' && !confirm('Delete this review permanently?')) return;
  fetch('../php/admin_actions.php', {
    method: 'POST',
    body: appendCsrf(new URLSearchParams({ action, id }))
  }).then(r => r.json()).then(d => {
    if (d.success) location.reload();
    else alert(d.message);
  });
}
// Filter tabs
document.querySelectorAll('.ftab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.ftab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    const f = tab.dataset.filter;
    document.querySelectorAll('.review-admin-card').forEach(card => {
      card.style.display = (f === 'all' || card.dataset.status === f) ? '' : 'none';
    });
  });
});

// Rating distribution chart
const ratings = <?= json_encode(array_column($reviews, 'rating')) ?>;
const ratingCounts = [1,2,3,4,5].map(r => ratings.filter(v => v == r).length);
new Chart(document.getElementById('ratingChart'), {
  type: 'bar',
  data: {
    labels: ['1★','2★','3★','4★','5★'],
    datasets: [{
      label: 'Reviews',
      data: ratingCounts,
      backgroundColor: ['#f43f5e','#f59e0b','#3b82f6','#10b981','#f0c040'],
      borderRadius: 8, borderSkipped: false,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#9aa3b8', font:{ size:12 } } },
      y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#6b7a99', stepSize: 1 }, beginAtZero: true }
    }
  }
});

// Approval status doughnut
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: ['Approved','Pending'],
    datasets: [{
      data: [<?= $approved ?>, <?= $pending ?>],
      backgroundColor: ['#10b981','#f59e0b'],
      borderColor: '#0f1420', borderWidth: 3, hoverOffset: 6
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false, cutout: '70%',
    plugins: { legend: { position:'bottom', labels:{ color:'#9aa3b8', font:{size:11}, boxWidth:10, padding:14 } } }
  }
});
</script>
</body>
</html>
