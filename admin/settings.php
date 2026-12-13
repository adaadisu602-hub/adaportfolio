<?php
require_once __DIR__ . '/../php/config.php';
// Session started by config.php
requireAdmin();
$s = getSettings();
$saved = false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Settings | Admin Panel</title>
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
      <h1><i class="fa-solid fa-gear"></i> Settings</h1>
      <p>Update your portfolio information, contact details, and social links.</p>
    </div>
    <form id="settingsForm" enctype="multipart/form-data">
      <input type="hidden" name="action" value="save_settings"/>
      <div class="settings-grid">

        <!-- Personal Info -->
        <div class="settings-card">
          <h3><i class="fa-solid fa-user"></i> Personal Information</h3>
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="site_name" value="<?= htmlspecialchars($s['site_name'] ?? '') ?>"/>
          </div>
          <div class="form-group">
            <label>Tagline</label>
            <input type="text" name="tagline" value="<?= htmlspecialchars($s['tagline'] ?? '') ?>"/>
          </div>
          <div class="form-group">
            <label>Hero Typed Roles <small style="color:var(--text-muted);font-weight:400">(pipe-separated, e.g. Frontend Developer|Video Editor)</small></label>
            <input type="text" name="hero_subtitle" value="<?= htmlspecialchars($s['hero_subtitle'] ?? '') ?>" placeholder="Role 1|Role 2|Role 3"/>
          </div>
          <div class="form-group">
            <label>Hero Availability Badge</label>
            <input type="text" name="availability_badge" value="<?= htmlspecialchars($s['availability_badge'] ?? 'Available for Projects') ?>"/>
          </div>
          <div class="form-group">
            <label>Availability Status <small style="color:var(--text-muted);font-weight:400">(open / busy / closed)</small></label>
            <select name="availability_status">
              <?php foreach(['open'=>'🟢 Open to Work','busy'=>'🟡 Busy — Limited Availability','closed'=>'🔴 Not Available'] as $val=>$lbl): ?>
              <option value="<?= $val ?>" <?= ($s['availability_status']??'open')===$val?'selected':'' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>About Text</label>
            <textarea name="about_text" rows="5"><?= htmlspecialchars($s['about_text'] ?? '') ?></textarea>
          </div>
          <div class="form-group">
            <label>Contact Section Description</label>
            <textarea name="contact_desc" rows="3"><?= htmlspecialchars($s['contact_desc'] ?? '') ?></textarea>
          </div>
          <div class="form-group">
            <label>Footer Note</label>
            <input type="text" name="footer_note" value="<?= htmlspecialchars($s['footer_note'] ?? '') ?>"/>
          </div>
          <div class="form-group">
            <label>About Section Photo <small style="color:var(--text-muted);font-weight:400">— shown in the About orbit section</small></label>
            <input type="file" name="profile_image" accept="image/*"/>
            <?php if (!empty($s['profile_image'])): ?>
            <img src="../<?= htmlspecialchars($s['profile_image']) ?>" style="max-height:80px;margin-top:8px;border-radius:8px;"/>
            <?php endif; ?>
          </div>
          <div class="form-group">
            <label>Hero Section Photo <small style="color:var(--text-muted);font-weight:400">— shown on the landing hero card (if empty, uses About photo)</small></label>
            <input type="file" name="hero_image" accept="image/*"/>
            <?php if (!empty($s['hero_image'])): ?>
            <img src="../<?= htmlspecialchars($s['hero_image']) ?>" style="max-height:80px;margin-top:8px;border-radius:8px;"/>
            <?php elseif (!empty($s['profile_image'])): ?>
            <p style="font-size:12px;color:var(--text-muted);margin-top:6px;"><i class="fa-solid fa-circle-info"></i> Currently using About photo as fallback</p>
            <?php endif; ?>
          </div>
          <div class="form-group">
            <label>CV / Resume (PDF)</label>
            <input type="file" name="cv_file" accept=".pdf"/>
            <?php if (!empty($s['cv_file'])): ?>
            <a href="../<?= htmlspecialchars($s['cv_file']) ?>" target="_blank" class="file-link">
              <i class="fa-solid fa-file-pdf"></i> Current CV
            </a>
            <?php endif; ?>
          </div>
        </div>

        <!-- About Highlights -->
        <div class="settings-card">
          <h3><i class="fa-solid fa-list-check"></i> About Highlights</h3>
          <p style="font-size:12px;color:var(--text-muted);margin-bottom:1rem;">These 4 items appear in the About section. Leave title empty to hide an item.</p>
          <?php for ($i = 1; $i <= 4; $i++): ?>
          <div style="border:1px solid var(--border);border-radius:8px;padding:1rem;margin-bottom:1rem;">
            <p style="font-size:12px;font-weight:600;color:var(--primary);margin-bottom:0.8rem;">Highlight <?= $i ?></p>
            <div class="form-row">
              <div class="form-group">
                <label>Title</label>
                <input type="text" name="highlight_<?= $i ?>_title" value="<?= htmlspecialchars($s["highlight_{$i}_title"] ?? '') ?>"/>
              </div>
              <div class="form-group">
                <label>Subtitle</label>
                <input type="text" name="highlight_<?= $i ?>_sub" value="<?= htmlspecialchars($s["highlight_{$i}_sub"] ?? '') ?>"/>
              </div>
            </div>
            <div class="form-group">
              <label>Icon (Font Awesome class, e.g. fa-code)</label>
              <input type="text" name="highlight_<?= $i ?>_icon" value="<?= htmlspecialchars($s["highlight_{$i}_icon"] ?? 'fa-star') ?>"/>
            </div>
          </div>
          <?php endfor; ?>
          <div class="form-row">
            <div class="form-group">
              <label>About Badge Icon (FA class)</label>
              <input type="text" name="about_badge_icon" value="<?= htmlspecialchars($s['about_badge_icon'] ?? 'fa-certificate') ?>"/>
            </div>
            <div class="form-group">
              <label>About Badge Text</label>
              <input type="text" name="about_badge_text" value="<?= htmlspecialchars($s['about_badge_text'] ?? '') ?>"/>
            </div>
          </div>
        </div>

        <!-- Stats -->
        <div class="settings-card">
          <h3><i class="fa-solid fa-chart-bar"></i> Stats</h3>
          <p style="font-size:12px;color:var(--text-muted);margin-bottom:1rem;">
            <i class="fa-solid fa-circle-info" style="color:var(--primary)"></i>
            Projects, Reviews and Skills counts are <strong>automatically counted live from the database</strong>. Only Years Experience is manually set here.
          </p>
          <div class="form-group">
            <label>Years Experience <small style="color:var(--text-muted);font-weight:400">(number or text, e.g. "2" or "Student")</small></label>
            <input type="text" name="years_experience" value="<?= htmlspecialchars($s['years_experience'] ?? '2') ?>" placeholder="e.g. 2 or Student"/>
          </div>
        </div>

        <!-- Contact -->
        <div class="settings-card">
          <h3><i class="fa-solid fa-address-book"></i> Contact Details</h3>
          <div class="form-group">
            <label>Location</label>
            <input type="text" name="location" value="<?= htmlspecialchars($s['location'] ?? '') ?>"/>
          </div>
          <div class="form-group">
            <label>Phone</label>
            <input type="tel" name="phone" value="<?= htmlspecialchars($s['phone'] ?? '') ?>"/>
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($s['email'] ?? '') ?>"/>
          </div>
        </div>

        <!-- SEO Settings -->
        <div class="settings-card">
          <h3><i class="fa-solid fa-magnifying-glass"></i> SEO Settings</h3>
          <p style="font-size:12px;color:var(--text-muted);margin-bottom:1rem;">Optimize how your portfolio appears on Google and social media.</p>
          <div class="form-group">
            <label>SEO Title</label>
            <input type="text" name="seo_title" value="<?= htmlspecialchars($s['seo_title'] ?? '') ?>" placeholder="Addisu Aschale | Premium Web Developer"/>
          </div>
          <div class="form-group">
            <label>SEO Description</label>
            <textarea name="seo_description" rows="3" placeholder="Brief description of your services..."><?= htmlspecialchars($s['seo_description'] ?? '') ?></textarea>
          </div>
          <div class="form-group">
            <label>SEO Keywords</label>
            <input type="text" name="seo_keywords" value="<?= htmlspecialchars($s['seo_keywords'] ?? '') ?>" placeholder="web developer, portfolio, php, ethiopia"/>
          </div>
        </div>

        <!-- Security -->
        <div class="settings-card">
          <h3><i class="fa-solid fa-lock"></i> Security</h3>
          <p style="font-size:12px;color:var(--text-muted);margin-bottom:1rem;">Update your admin password. Leave blank if you don't want to change it.</p>
          <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" placeholder="Enter new password"/>
          </div>
          <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" placeholder="Confirm new password"/>
          </div>
        </div>

        <!-- Social Media -->
        <div class="settings-card">
          <h3><i class="fa-solid fa-share-nodes"></i> Social Media</h3>
          <?php
          $socials = [
            'telegram'  => ['Telegram',  'fa-telegram'],
            'facebook'  => ['Facebook',  'fa-facebook'],
            'instagram' => ['Instagram', 'fa-instagram'],
            'twitter'   => ['Twitter/X', 'fa-x-twitter'],
            'tiktok'    => ['TikTok',    'fa-tiktok'],
            'youtube'   => ['YouTube',   'fa-youtube'],
            'github'    => ['GitHub',    'fa-github'],
            'linkedin'  => ['LinkedIn',  'fa-linkedin-in'],
          ];
          foreach ($socials as $key => [$label, $icon]):
          ?>
          <div class="form-group social-input">
            <label><i class="fa-brands <?= $icon ?>"></i> <?= $label ?></label>
            <input type="url" name="<?= $key ?>" value="<?= htmlspecialchars($s[$key] ?? '') ?>" placeholder="https://..."/>
          </div>
          <?php endforeach; ?>
        </div>

      </div>
      <div class="settings-footer">
        <button type="submit" class="btn-primary-sm">
          <i class="fa-solid fa-save"></i> Save All Settings
        </button>
        <div id="settingsMsg" class="form-msg"></div>
      </div>
    </form>
  </div>
</div>
<script src="js/admin.js"></script>
<script>
document.getElementById('settingsForm').addEventListener('submit', async e => {
  e.preventDefault();
  const msg = document.getElementById('settingsMsg');
  const btn = e.target.querySelector('button[type="submit"]');
  btn.disabled = true;
  const fd = new FormData(e.target);
  const res = await fetch('../php/admin_actions.php', { method: 'POST', body: appendCsrf(fd) });
  const data = await res.json();
  msg.className = 'form-msg ' + (data.success ? 'success' : 'error');
  msg.textContent = data.message;
  btn.disabled = false;
  setTimeout(() => { msg.className = 'form-msg'; msg.textContent = ''; }, 4000);
});
</script>
</body>
</html>
