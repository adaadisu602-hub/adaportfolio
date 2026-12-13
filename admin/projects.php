<?php
require_once __DIR__ . '/../php/config.php';
// Session started by config.php
requireAdmin();
$db = getDB();
$projects = $db->query("SELECT * FROM projects ORDER BY is_featured DESC, sort_order ASC, created_at DESC")->fetchAll();

// Category config — matches index.php
$catConfig = [
  'web'      => ['fa-globe',         '#3b82f6','Web App'],
  'video'    => ['fa-film',          '#8b5cf6','Video'],
  'design'   => ['fa-pen-nib',       '#ec4899','Design'],
  'graphics' => ['fa-vector-square', '#f59e0b','Graphics'],
  'poster'   => ['fa-image',         '#ef4444','Poster'],
  'ui'       => ['fa-mobile-screen', '#06b6d4','UI/UX'],
  'mobile'   => ['fa-mobile-screen', '#10b981','Mobile'],
  'desktop'  => ['fa-desktop',       '#6366f1','Desktop'],
  'branding' => ['fa-certificate',   '#d4a853','Branding'],
  'logo'     => ['fa-signature',     '#14b8a6','Logo'],
  'photo'    => ['fa-camera',        '#84cc16','Photography'],
  'other'    => ['fa-folder-open',   '#64748b','Other'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Projects | Admin Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet"/>
  <link rel="stylesheet" href="css/admin.css"/>
</head>
<body>
<?php include 'partials/sidebar.php'; ?>
<div class="admin-main">
  <?php include 'partials/topbar.php'; ?>
  <div class="admin-content">

    <!-- Page header -->
    <div class="page-header">
      <div>
        <h1 style="display:flex;align-items:center;gap:0.6rem;">
          <i class="fa-solid fa-folder-open" style="color:var(--gold)"></i> Projects
        </h1>
        <p style="color:var(--text-muted);font-size:13px;margin-top:4px;">
          <?= count($projects) ?> project<?= count($projects) !== 1 ? 's' : '' ?> total
        </p>
      </div>
      <button class="btn-primary-sm" onclick="openProjectModal()" style="display:flex;align-items:center;gap:8px;">
        <i class="fa-solid fa-plus"></i> New Project
      </button>
    </div>

    <!-- Stats strip -->
    <?php
    $feat  = count(array_filter($projects, fn($p) => $p['is_featured']));
    $vis   = count(array_filter($projects, fn($p) => $p['is_visible']));
    $cats  = count(array_unique(array_column($projects, 'category')));
    ?>
    <div style="display:flex;gap:1rem;margin-bottom:2rem;flex-wrap:wrap;">
      <div class="proj-stat-pill" style="--pc:#f59e0b">
        <i class="fa-solid fa-layer-group"></i>
        <span><?= count($projects) ?> Total</span>
      </div>
      <div class="proj-stat-pill" style="--pc:#10b981">
        <i class="fa-solid fa-eye"></i>
        <span><?= $vis ?> Visible</span>
      </div>
      <div class="proj-stat-pill" style="--pc:#f0c040">
        <i class="fa-solid fa-star"></i>
        <span><?= $feat ?> Featured</span>
      </div>
      <div class="proj-stat-pill" style="--pc:#3b82f6">
        <i class="fa-solid fa-tags"></i>
        <span><?= $cats ?> Categories</span>
      </div>
    </div>

    <!-- Project cards grid -->
    <div class="proj-admin-grid">
      <?php if (empty($projects)): ?>
      <div class="proj-empty-state">
        <i class="fa-solid fa-folder-plus"></i>
        <h3>No projects yet</h3>
        <p>Click "New Project" to add your first project.</p>
        <button class="btn-primary-sm" onclick="openProjectModal()">
          <i class="fa-solid fa-plus"></i> Add First Project
        </button>
      </div>
      <?php else: ?>
      <?php foreach ($projects as $p):
        $cat = strtolower($p['category']);
        [$catIcon, $catColor, $catLabel] = $catConfig[$cat] ?? ['fa-folder-open','#64748b',ucfirst($cat)];
      ?>
      <div class="proj-admin-card <?= !$p['is_visible'] ? 'is-hidden' : '' ?>">
        <!-- Thumbnail -->
        <div class="pac-thumb">
          <?php if (!empty($p['cover_image'])): ?>
          <img src="../<?= htmlspecialchars($p['cover_image']) ?>" alt="" loading="lazy"/>
          <?php elseif (!empty($p['video_url']) && str_starts_with($p['video_url'],'uploads/')): ?>
          <video src="../<?= htmlspecialchars($p['video_url']) ?>" muted preload="metadata" class="pac-video-thumb"></video>
          <?php else: ?>
          <div class="pac-thumb-ph" style="background:linear-gradient(135deg,<?= $catColor ?>22,<?= $catColor ?>44)">
            <i class="fa-solid <?= $catIcon ?>" style="color:<?= $catColor ?>"></i>
          </div>
          <?php endif; ?>

          <!-- Overlay badges -->
          <div class="pac-badges">
            <?php if ($p['is_featured']): ?>
            <span class="pac-badge pac-badge-feat"><i class="fa-solid fa-star"></i> Featured</span>
            <?php endif; ?>
            <?php if (!$p['is_visible']): ?>
            <span class="pac-badge pac-badge-hidden"><i class="fa-solid fa-eye-slash"></i> Hidden</span>
            <?php endif; ?>
          </div>

          <!-- Hover actions overlay -->
          <div class="pac-overlay">
            <button class="pac-action-btn" onclick='editProject(<?= json_encode($p) ?>)' title="Edit">
              <i class="fa-solid fa-pen"></i>
            </button>
            <button class="pac-action-btn pac-action-toggle <?= $p['is_visible'] ? 'on' : 'off' ?>"
                    onclick="toggleProject(<?= $p['id'] ?>, this)" title="Toggle visibility">
              <i class="fa-solid <?= $p['is_visible'] ? 'fa-eye' : 'fa-eye-slash' ?>"></i>
            </button>
            <button class="pac-action-btn pac-action-del" onclick="deleteProject(<?= $p['id'] ?>)" title="Delete">
              <i class="fa-solid fa-trash"></i>
            </button>
          </div>
        </div>

        <!-- Body -->
        <div class="pac-body">
          <div class="pac-cat-badge" style="--cc:<?= $catColor ?>">
            <i class="fa-solid <?= $catIcon ?>"></i>
            <?= htmlspecialchars($catLabel) ?>
          </div>
          <h4 class="pac-title"><?= htmlspecialchars($p['title']) ?></h4>
          <?php if (!empty($p['tech_stack'])): ?>
          <div class="pac-tech">
            <?php foreach (array_slice(explode(',', $p['tech_stack']), 0, 3) as $t): ?>
            <span><?= htmlspecialchars(trim($t)) ?></span>
            <?php endforeach;
            $tc = count(explode(',', $p['tech_stack']));
            if ($tc > 3): ?><span>+<?= $tc-3 ?></span><?php endif; ?>
          </div>
          <?php endif; ?>
          <div class="pac-links">
            <?php if (!empty($p['demo_url'])): ?>
            <a href="<?= htmlspecialchars($p['demo_url']) ?>" target="_blank" class="pac-link" title="Demo">
              <i class="fa-solid fa-arrow-up-right-from-square"></i>
            </a>
            <?php endif; ?>
            <?php if (!empty($p['github_url'])): ?>
            <a href="<?= htmlspecialchars($p['github_url']) ?>" target="_blank" class="pac-link" title="GitHub">
              <i class="fa-brands fa-github"></i>
            </a>
            <?php endif; ?>
            <?php if (!empty($p['video_url'])): ?>
            <a href="<?= htmlspecialchars($p['video_url']) ?>" target="_blank" class="pac-link" title="Video">
              <i class="fa-solid fa-play"></i>
            </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div><!-- /proj-admin-grid -->

  </div><!-- /admin-content -->
</div><!-- /admin-main -->

<!-- ═══════════ PROJECT MODAL ═══════════ -->
<div class="modal-overlay" id="projectModal">
  <div class="modal proj-modal-lux">
    <div class="modal-header">
      <div style="display:flex;align-items:center;gap:0.7rem;">
        <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,var(--gold),var(--gold-dark));display:flex;align-items:center;justify-content:center;color:#06080f;font-size:0.9rem;">
          <i class="fa-solid fa-folder-plus"></i>
        </div>
        <h3 id="modalTitle" style="font-size:1.1rem;font-weight:800;">Add Project</h3>
      </div>
      <button class="modal-close" onclick="closeProjectModal()"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <form id="projectForm" enctype="multipart/form-data">
      <input type="hidden" name="action" value="save_project"/>
      <input type="hidden" name="id" id="pId" value="0"/>
      <input type="hidden" name="existing_cover" id="pExistingCover"/>
      <input type="hidden" name="existing_file" id="pExistingFile"/>
      <input type="hidden" name="description" id="pDescInput"/>

      <div class="modal-body">

        <!-- Title + Category -->
        <div class="form-row">
          <div class="form-group">
            <label><i class="fa-solid fa-heading" style="color:var(--gold);margin-right:5px"></i> Title *</label>
            <input type="text" name="title" id="pTitle" placeholder="My Awesome Project" required/>
          </div>
          <div class="form-group">
            <label><i class="fa-solid fa-tags" style="color:var(--sapphire);margin-right:5px"></i> Category</label>
            <div style="display:flex;align-items:center;gap:0.7rem;">
              <span id="pCategoryIconWrap" style="width:38px;height:38px;border-radius:var(--radius-sm);background:rgba(255,255,255,0.03);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:1.1rem;flex-shrink:0;">
                <i class="fa-solid fa-folder-open" id="pCategoryIcon"></i>
              </span>
              <select name="category" id="pCategory" style="flex:1;">
                <option value="web">Web App</option>
                <option value="video">Video</option>
                <option value="design">Design</option>
                <option value="graphics">Graphics</option>
                <option value="poster">Poster</option>
                <option value="ui">UI/UX</option>
                <option value="mobile">Mobile App</option>
                <option value="desktop">Desktop App</option>
                <option value="branding">Branding</option>
                <option value="logo">Logo</option>
                <option value="photo">Photography</option>
                <option value="other">Other</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Description -->
        <div class="form-group" style="margin-bottom:1.8rem;">
          <label><i class="fa-solid fa-align-left" style="color:var(--emerald);margin-right:5px"></i> Description</label>
          <div id="pDescEditor" style="height:120px;border-radius:0 0 var(--radius-sm) var(--radius-sm);"></div>
        </div>

        <!-- Tech Stack -->
        <div class="form-group">
          <label><i class="fa-solid fa-code" style="color:var(--violet);margin-right:5px"></i> Tech Stack
            <small style="color:var(--text-muted);font-weight:400"> — comma separated</small>
          </label>
          <input type="text" name="tech_stack" id="pTech" placeholder="HTML, CSS, JavaScript, PHP, MySQL"/>
        </div>

        <!-- Cover image -->
        <div class="form-group">
          <label><i class="fa-solid fa-image" style="color:#f59e0b;margin-right:5px"></i> Cover Image / Thumbnail</label>
          <div class="lux-file-drop" id="coverDropZone" onclick="document.getElementById('pCover').click()">
            <i class="fa-solid fa-cloud-arrow-up"></i>
            <span>Click or drag image here</span>
            <small>JPG, PNG, WebP, GIF</small>
          </div>
          <input type="file" name="cover_image" id="pCover" accept="image/*" style="display:none"/>
          <div id="pCoverPreview" class="file-preview-wrap"></div>
        </div>

        <!-- Video upload + URL -->
        <div class="form-row">
          <div class="form-group">
            <label><i class="fa-solid fa-video" style="color:#8b5cf6;margin-right:5px"></i> Upload Video</label>
            <input type="file" name="video_file" id="pVideoFile" accept="video/*" class="lux-file-input"/>
          </div>
          <div class="form-group">
            <label><i class="fa-brands fa-youtube" style="color:#ff0000;margin-right:5px"></i> OR Video URL</label>
            <input type="url" name="video_url" id="pVideo" placeholder="https://youtube.com/watch?v=..."/>
          </div>
        </div>

        <!-- Demo + GitHub -->
        <div class="form-row">
          <div class="form-group">
            <label><i class="fa-solid fa-arrow-up-right-from-square" style="color:#10b981;margin-right:5px"></i> Live Demo URL</label>
            <input type="url" name="demo_url" id="pDemo" placeholder="https://myproject.com"/>
          </div>
          <div class="form-group">
            <label><i class="fa-brands fa-github" style="color:var(--text-dim);margin-right:5px"></i> GitHub URL</label>
            <input type="url" name="github_url" id="pGithub" placeholder="https://github.com/user/repo"/>
          </div>
        </div>

        <!-- File + Sort -->
        <div class="form-row">
          <div class="form-group">
            <label><i class="fa-solid fa-paperclip" style="color:var(--text-muted);margin-right:5px"></i> Project File (PDF/ZIP)</label>
            <input type="file" name="project_file" id="pFile" accept=".pdf,.zip,.rar" class="lux-file-input"/>
            <div id="pFileExisting" style="font-size:12px;color:var(--text-muted);margin-top:4px;"></div>
            <input type="hidden" name="existing_file" id="pExistingFileDup"/>
          </div>
          <div class="form-group">
            <label><i class="fa-solid fa-sort" style="color:var(--text-muted);margin-right:5px"></i> Sort Order</label>
            <input type="number" name="sort_order" id="pSort" value="0" min="0"/>
          </div>
        </div>

        <!-- Toggles -->
        <div class="form-row" style="gap:1.5rem;">
          <div class="form-group lux-toggle-group">
            <label class="lux-toggle-label">
              <input type="checkbox" name="is_featured" id="pFeatured" value="1"/>
              <span class="lux-toggle-track"></span>
              <span><i class="fa-solid fa-star" style="color:var(--gold)"></i> Featured Project</span>
            </label>
          </div>
          <div class="form-group lux-toggle-group">
            <label class="lux-toggle-label">
              <input type="checkbox" name="is_visible" id="pVisible" value="1" checked/>
              <span class="lux-toggle-track"></span>
              <span><i class="fa-solid fa-eye" style="color:var(--emerald)"></i> Visible on Portfolio</span>
            </label>
          </div>
        </div>

      </div><!-- /modal-body -->

      <div class="modal-footer">
        <button type="button" class="btn-outline-sm" onclick="closeProjectModal()">
          <i class="fa-solid fa-xmark"></i> Cancel
        </button>
        <button type="submit" class="btn-primary-sm" id="pSubmitBtn">
          <i class="fa-solid fa-save"></i> Save Project
        </button>
      </div>
      <div id="projectFormMsg" class="form-msg" style="margin:0 1.5rem 1rem;"></div>
    </form>
  </div>
</div>

<script src="js/admin.js"></script>
<script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
<script>
/* ── Quill editor ── */
var quill = new Quill('#pDescEditor', {
  theme: 'snow',
  placeholder: 'Describe your project — what it does, your role, key features...',
  modules: {
    toolbar: [
      ['bold','italic','underline','strike'],
      [{'list':'ordered'},{'list':'bullet'}],
      ['link','clean']
    ]
  }
});

/* ── Cover image drag/drop preview ── */
document.getElementById('pCover').addEventListener('change', function() {
  const f = this.files[0];
  if (!f) return;
  const reader = new FileReader();
  reader.onload = e => {
    document.getElementById('pCoverPreview').innerHTML =
      `<img src="${e.target.result}" alt="preview"/>
       <button type="button" class="remove-preview" onclick="removeCoverPreview()">
         <i class="fa-solid fa-xmark"></i>
       </button>`;
    document.getElementById('coverDropZone').style.display='none';
  };
  reader.readAsDataURL(f);
});
function removeCoverPreview() {
  document.getElementById('pCover').value = '';
  document.getElementById('pCoverPreview').innerHTML = '';
  document.getElementById('coverDropZone').style.display = '';
}

/* ── Category dynamic icon preview ── */
const catIcons = {
  web: 'fa-globe',
  video: 'fa-film',
  design: 'fa-pen-nib',
  graphics: 'fa-vector-square',
  poster: 'fa-image',
  ui: 'fa-mobile-screen',
  mobile: 'fa-mobile-screen',
  desktop: 'fa-desktop',
  branding: 'fa-certificate',
  logo: 'fa-signature',
  photo: 'fa-camera',
  other: 'fa-folder-open'
};
function updateCategoryIcon() {
  const select = document.getElementById('pCategory');
  const icon = document.getElementById('pCategoryIcon');
  if (select && icon) {
    const val = select.value;
    icon.className = 'fa-solid ' + (catIcons[val] || 'fa-folder-open');
  }
}
document.getElementById('pCategory').addEventListener('change', updateCategoryIcon);

/* ── Video cover first frame ── */
document.querySelectorAll('.pac-video-thumb').forEach(v => {
  v.addEventListener('loadedmetadata', () => { v.currentTime = 0.5; });
});

/* ── Modal open/close ── */
function openProjectModal(data) {
  document.getElementById('projectModal').classList.add('open');
  document.getElementById('modalTitle').textContent = data ? 'Edit Project' : 'New Project';
  document.getElementById('projectFormMsg').textContent = '';
  document.getElementById('projectFormMsg').className = 'form-msg';
  document.getElementById('pCover').value = '';
  document.getElementById('pFile').value = '';
  if (document.getElementById('pVideoFile')) document.getElementById('pVideoFile').value = '';
  document.getElementById('pCoverPreview').innerHTML = '';
  document.getElementById('pFileExisting').innerHTML = '';
  document.getElementById('coverDropZone').style.display = '';
  document.body.style.overflow = 'hidden';
  updateCategoryIcon();
}
function closeProjectModal() {
  document.getElementById('projectModal').classList.remove('open');
  document.getElementById('projectForm').reset();
  document.getElementById('pId').value = 0;
  document.getElementById('pCoverPreview').innerHTML = '';
  quill.root.innerHTML = '';
  document.getElementById('coverDropZone').style.display = '';
  document.body.style.overflow = '';
}

/* ── Edit project ── */
function editProject(p) {
  openProjectModal(p);
  document.getElementById('pId').value        = p.id;
  document.getElementById('pTitle').value     = p.title       || '';
  document.getElementById('pCategory').value  = p.category    || 'web';
  document.getElementById('pTech').value      = p.tech_stack  || '';
  document.getElementById('pDemo').value      = p.demo_url    || '';
  document.getElementById('pGithub').value    = p.github_url  || '';
  document.getElementById('pVideo').value     = p.video_url   || '';
  document.getElementById('pSort').value      = p.sort_order  || 0;
  document.getElementById('pFeatured').checked = p.is_featured == 1;
  document.getElementById('pVisible').checked  = p.is_visible  == 1;
  document.getElementById('pExistingCover').value    = p.cover_image || '';
  document.getElementById('pExistingFileDup').value  = p.file_path   || '';
  quill.root.innerHTML = p.description || '';
  updateCategoryIcon();

  if (p.cover_image) {
    document.getElementById('coverDropZone').style.display = 'none';
    document.getElementById('pCoverPreview').innerHTML =
      `<img src="../${p.cover_image}" alt="cover"/>
       <button type="button" class="remove-preview" onclick="removeCoverPreview()">
         <i class="fa-solid fa-xmark"></i>
       </button>`;
  }
  if (p.file_path) {
    document.getElementById('pFileExisting').innerHTML =
      `<i class="fa-solid fa-paperclip"></i> File attached: <strong>${p.file_path.split('/').pop()}</strong>`;
  }
}

/* ── Delete ── */
function deleteProject(id) {
  if (!confirm('Delete this project permanently? This cannot be undone.')) return;
  fetch('../php/admin_actions.php', {
    method:'POST',
    body: appendCsrf(new URLSearchParams({ action:'delete_project', id }))
  }).then(r=>r.json()).then(d=>{ if(d.success) location.reload(); });
}

/* ── Toggle visibility ── */
function toggleProject(id, btn) {
  fetch('../php/admin_actions.php', {
    method:'POST',
    body: appendCsrf(new URLSearchParams({ action:'toggle_project', id }))
  }).then(r=>r.json()).then(d=>{
    if (d.success) {
      btn.classList.toggle('on'); btn.classList.toggle('off');
      const icon = btn.querySelector('i');
      if (icon) { icon.className = btn.classList.contains('on') ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash'; }
      // update card hidden class
      const card = btn.closest('.proj-admin-card');
      if (card) card.classList.toggle('is-hidden', btn.classList.contains('off'));
    }
  });
}

/* ── Submit ── */
document.getElementById('projectForm').addEventListener('submit', async e => {
  e.preventDefault();
  document.getElementById('pDescInput').value = quill.root.innerHTML;
  const msg = document.getElementById('projectFormMsg');
  const btn = document.getElementById('pSubmitBtn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving…';
  const fd = new FormData(e.target);
  if (!document.getElementById('pFeatured').checked) fd.set('is_featured','0');
  if (!document.getElementById('pVisible').checked)  fd.set('is_visible','0');
  const res  = await fetch('../php/admin_actions.php', { method:'POST', body:appendCsrf(fd) });
  const data = await res.json();
  msg.className = 'form-msg ' + (data.success ? 'success' : 'error');
  msg.textContent = data.message;
  btn.disabled = false;
  btn.innerHTML = '<i class="fa-solid fa-save"></i> Save Project';
  if (data.success) setTimeout(() => { closeProjectModal(); location.reload(); }, 900);
});

/* Close modal on overlay click */
document.getElementById('projectModal').addEventListener('click', e => {
  if (e.target === document.getElementById('projectModal')) closeProjectModal();
});
</script>
</body>
</html>
