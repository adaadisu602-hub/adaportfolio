<?php
require_once __DIR__ . '/../php/config.php';
// Session started by config.php
requireAdmin();
$db = getDB();
$viewId = (int)($_GET['view'] ?? 0);
$activeMsg = null;
if ($viewId) {
    $stmt = $db->prepare("SELECT * FROM messages WHERE id=?");
    $stmt->execute([$viewId]);
    $activeMsg = $stmt->fetch();
    if ($activeMsg) {
        $db->prepare("UPDATE messages SET is_read=1 WHERE id=?")->execute([$viewId]);
        $db->prepare("UPDATE notifications SET is_read=1 WHERE type='message' AND reference_id=?")->execute([$viewId]);
    }
}
$messages = $db->query("SELECT * FROM messages ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Inbox | Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link rel="stylesheet" href="css/admin.css"/>
</head>
<body>
<?php include 'partials/sidebar.php'; ?>
<div class="admin-main">
  <?php include 'partials/topbar.php'; ?>
  <div class="admin-content">
    <div class="page-header">
      <h1><i class="fa-solid fa-inbox"></i> Inbox</h1>
      <p>All messages from your portfolio contact form.</p>
    </div>
    <div class="inbox-layout">
      <!-- Message List -->
      <div class="inbox-list">
        <div class="inbox-search">
          <i class="fa-solid fa-search"></i>
          <input type="text" id="msgSearch" placeholder="Search messages..."/>
        </div>
        <?php if (empty($messages)): ?>
        <div class="empty-msg"><i class="fa-solid fa-inbox"></i><p>No messages yet</p></div>
        <?php else: ?>
        <?php foreach ($messages as $msg): ?>
        <a href="?view=<?= $msg['id'] ?>" class="inbox-item <?= !$msg['is_read'] ? 'unread' : '' ?> <?= $viewId == $msg['id'] ? 'active' : '' ?>">
          <div class="inbox-avatar"><?= strtoupper(substr($msg['sender_name'], 0, 1)) ?></div>
          <div class="inbox-preview">
            <div class="inbox-name">
              <strong><?= htmlspecialchars($msg['sender_name']) ?></strong>
              <small><?= timeAgo($msg['created_at']) ?></small>
            </div>
            <span class="inbox-subject"><?= htmlspecialchars($msg['subject'] ?: 'No subject') ?></span>
            <span class="inbox-snippet"><?= htmlspecialchars(substr($msg['message'], 0, 60)) ?>...</span>
          </div>
          <?php if (!$msg['is_read']): ?><span class="unread-dot"></span><?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Message View -->
      <div class="inbox-view">
        <?php if ($activeMsg): ?>
        <div class="msg-view-header">
          <div class="msg-sender-info">
            <div class="msg-avatar-lg"><?= strtoupper(substr($activeMsg['sender_name'], 0, 1)) ?></div>
            <div>
              <h3><?= htmlspecialchars($activeMsg['sender_name']) ?></h3>
              <span><?= htmlspecialchars($activeMsg['sender_email']) ?></span>
              <?php if ($activeMsg['sender_phone']): ?>
              <span> · <?= htmlspecialchars($activeMsg['sender_phone']) ?></span>
              <?php endif; ?>
            </div>
          </div>
          <div class="msg-actions">
            <span class="msg-date"><?= date('M d, Y H:i', strtotime($activeMsg['created_at'])) ?></span>
            <?php if ($activeMsg['service_type']): ?>
            <span class="service-tag"><?= htmlspecialchars(ucfirst($activeMsg['service_type'])) ?></span>
            <?php endif; ?>
            <button class="btn-danger-sm" onclick="deleteMessage(<?= $activeMsg['id'] ?>)">
              <i class="fa-solid fa-trash"></i>
            </button>
          </div>
        </div>
        <div class="msg-subject"><strong><?= htmlspecialchars($activeMsg['subject'] ?: 'No subject') ?></strong></div>
        <div class="msg-body"><?= nl2br(htmlspecialchars($activeMsg['message'])) ?></div>

        <?php if ($activeMsg['is_replied'] && $activeMsg['reply_text']): ?>
        <div class="reply-sent">
          <div class="reply-sent-header"><i class="fa-solid fa-reply"></i> Your Reply <small><?= date('M d, Y', strtotime($activeMsg['replied_at'])) ?></small></div>
          <p><?= nl2br(htmlspecialchars($activeMsg['reply_text'])) ?></p>
        </div>
        <?php endif; ?>

        <div class="reply-box">
          <h4><i class="fa-solid fa-reply"></i> Reply to <?= htmlspecialchars($activeMsg['sender_name']) ?></h4>
          <textarea id="replyText" rows="5" placeholder="Type your reply..."><?= htmlspecialchars($activeMsg['reply_text'] ?? '') ?></textarea>
          <div class="reply-actions">
            <button class="btn-primary-sm" onclick="sendReply(<?= $activeMsg['id'] ?>)">
              <i class="fa-solid fa-paper-plane"></i> Send Reply
            </button>
            <a href="mailto:<?= htmlspecialchars($activeMsg['sender_email']) ?>?subject=Re: <?= urlencode($activeMsg['subject'] ?: 'Your message') ?>" class="btn-outline-sm">
              <i class="fa-solid fa-envelope"></i> Open in Email
            </a>
          </div>
          <div id="replyMsg" class="form-msg"></div>
        </div>
        <?php else: ?>
        <div class="inbox-empty-view">
          <i class="fa-solid fa-envelope-open"></i>
          <p>Select a message to read</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script src="js/admin.js"></script>
<script>
function sendReply(id) {
  const text = document.getElementById('replyText').value.trim();
  const msg  = document.getElementById('replyMsg');
  if (!text) { msg.className='form-msg error'; msg.textContent='Reply cannot be empty.'; return; }
  fetch('../php/admin_actions.php', {
    method: 'POST',
    body: appendCsrf(new URLSearchParams({ action: 'reply_message', id, reply: text }))
  }).then(r => r.json()).then(d => {
    msg.className = 'form-msg ' + (d.success ? 'success' : 'error');
    msg.textContent = d.message;
  });
}
function deleteMessage(id) {
  if (!confirm('Delete this message?')) return;
  fetch('../php/admin_actions.php', {
    method: 'POST',
    body: appendCsrf(new URLSearchParams({ action: 'delete_message', id }))
  }).then(() => window.location.href = 'messages.php');
}
// Search
document.getElementById('msgSearch').addEventListener('input', function() {
  const q = this.value.toLowerCase();
  document.querySelectorAll('.inbox-item').forEach(item => {
    item.style.display = item.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
});
</script>
</body>
</html>
