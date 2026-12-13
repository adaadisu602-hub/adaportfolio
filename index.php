<?php
require_once __DIR__ . '/php/config.php';
// Session started by config.php
csrfToken();
$db       = getDB();
$s        = getSettings();
$projects = $db->query("SELECT * FROM projects WHERE is_visible=1 ORDER BY is_featured DESC, sort_order ASC, created_at DESC")->fetchAll();
$reviews  = $db->query("SELECT * FROM reviews WHERE is_approved=1 AND is_visible=1 ORDER BY created_at DESC")->fetchAll();
$skills   = $db->query("SELECT * FROM skills WHERE is_visible=1 ORDER BY sort_order ASC")->fetchAll();

// Derive counts from already-fetched arrays — no extra DB round-trips needed
$count_projects = count($projects);
$count_reviews  = count($reviews);
$count_skills   = count($skills);
// Messages count is admin-only info; use a single lightweight COUNT query
$count_messages = (int)$db->query("SELECT COUNT(*) FROM messages")->fetchColumn();

// Ensure new settings keys exist — only runs a write if the key is genuinely missing
try {
    $db->exec("INSERT IGNORE INTO site_settings (setting_key,setting_value) VALUES
        ('availability_status','open'),
        ('working_on_text',''),
        ('hero_image','')");
} catch(Exception $e) { /* silent */ }

// Image variables — hero and about section are independent
$heroImg    = !empty($s['hero_image'])    ? $s['hero_image']    : 'images/profile/myimage.png';
$profileImg = !empty($s['profile_image']) ? $s['profile_image'] : 'images/profile/hero-profile.jpg';
$ogImage    = !empty($s['profile_image']) ? (defined('SITE_URL') ? SITE_URL . '/' . $s['profile_image'] : $s['profile_image']) : '';

// Latest featured project — derived from already-fetched $projects array
$latest_project = null;
foreach ($projects as $p) {
    if ($p['is_featured']) { $latest_project = $p; break; }
}
if (!$latest_project && !empty($projects)) {
    $latest_project = $projects[0];
}

// Derive category lists from already-fetched arrays — no extra queries
$skill_cats   = array_values(array_unique(array_filter(array_column($skills,   'category'))));
$project_cats = array_values(array_unique(array_filter(array_column($projects, 'category'))));

// s() helper is defined in config.php
$siteUrl    = defined('SITE_URL') ? SITE_URL : '';
$seoTitle   = $s['seo_title']   ?? ($s['site_name'] ?? 'Portfolio') . ' | Portfolio';
$seoDesc    = $s['seo_description'] ?? (($s['site_name'] ?? '') . ' — ' . ($s['tagline'] ?? ''));

$social_links = [
    'telegram'  => ['fa-telegram',    'Telegram',  '2aabee'],
    'facebook'  => ['fa-facebook',    'Facebook',  '1877f2'],
    'instagram' => ['fa-instagram',   'Instagram', 'e1306c'],
    'youtube'   => ['fa-youtube',     'YouTube',   'ff0000'],
    'tiktok'    => ['fa-tiktok',      'TikTok',    '010101'],
    'twitter'   => ['fa-x-twitter',   'Twitter/X', '000000'],
    'github'    => ['fa-github',      'GitHub',    '333333'],
    'linkedin'  => ['fa-linkedin-in', 'LinkedIn',  '0a66c2'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>

  <!-- Primary SEO -->
  <title><?= htmlspecialchars($seoTitle) ?></title>
  <meta name="description" content="<?= htmlspecialchars($seoDesc) ?>"/>
  <meta name="keywords"    content="<?= s($s,'seo_keywords') ?>"/>
  <meta name="author"      content="<?= s($s,'site_name') ?>"/>
  <link rel="canonical"    href="<?= htmlspecialchars($siteUrl) ?>"/>

  <!-- Open Graph / Facebook -->
  <meta property="og:type"        content="website"/>
  <meta property="og:url"         content="<?= htmlspecialchars($siteUrl) ?>"/>
  <meta property="og:title"       content="<?= htmlspecialchars($seoTitle) ?>"/>
  <meta property="og:description" content="<?= htmlspecialchars($seoDesc) ?>"/>
  <?php if ($ogImage): ?>
  <meta property="og:image"       content="<?= htmlspecialchars($ogImage) ?>"/>
  <meta property="og:image:width" content="1200"/>
  <meta property="og:image:height"content="630"/>
  <?php endif; ?>
  <meta property="og:site_name"   content="<?= s($s,'site_name') ?>"/>
  <meta property="og:locale"      content="en_US"/>

  <!-- Twitter Card -->
  <meta name="twitter:card"        content="summary_large_image"/>
  <meta name="twitter:title"       content="<?= htmlspecialchars($seoTitle) ?>"/>
  <meta name="twitter:description" content="<?= htmlspecialchars($seoDesc) ?>"/>
  <?php if ($ogImage): ?>
  <meta name="twitter:image"       content="<?= htmlspecialchars($ogImage) ?>"/>
  <?php endif; ?>

  <!-- Favicon — SVG with brand colour, no file needed -->
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<?= rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="8" fill="%236abf4b"/><text x="50%" y="50%" dominant-baseline="central" text-anchor="middle" font-family="Arial,sans-serif" font-weight="900" font-size="14" fill="%23ffffff">' . strtoupper(substr($s['site_name'] ?? 'A', 0, 2)) . '</text></svg>') ?>"/>
  <link rel="icon" type="image/png"     href="<?= htmlspecialchars($profileImg) ?>" sizes="32x32"/>

  <!-- Theme colour for mobile browsers -->
  <meta name="theme-color" content="#6abf4b"/>

  <!-- Critical CSS — loaded first, render-blocking intentionally -->
  <link rel="stylesheet" href="css/style.css?v=11"/>

  <!-- Preload hero image so it's ready for first paint -->
  <link rel="preload" as="image" href="<?= htmlspecialchars($heroImg) ?>"/>

  <!-- Google Fonts — font-display=swap prevents invisible text while loading -->
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'"/>
  <noscript><link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet"/></noscript>

  <!-- Icon fonts — loaded async, non-blocking -->
  <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" as="style" onload="this.rel='stylesheet'"/>
  <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/></noscript>
  <link rel="preload" href="https://cdn.jsdelivr.net/gh/devicons/devicon@latest/devicon.min.css" as="style" onload="this.rel='stylesheet'"/>
  <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/devicons/devicon@latest/devicon.min.css"/></noscript>
  <!-- Inline script setting theme to prevent theme flashing on load -->
  <script>if(localStorage.getItem('theme')==='light')document.documentElement.classList.add('light-mode');</script>
</head>
<body>
<!-- ── SKELETON LOADER ── -->
<div id="skeletonLoader" aria-hidden="true">

  <!-- Skeleton Navbar -->
  <div class="sk-nav">
    <div class="sk-nav-inner">
      <div class="sk-logo">
        <div class="sk-box sk-avatar"></div>
        <div class="sk-box sk-nav-text"></div>
      </div>
      <div class="sk-nav-links">
        <div class="sk-box sk-nav-link"></div>
        <div class="sk-box sk-nav-link"></div>
        <div class="sk-box sk-nav-link"></div>
        <div class="sk-box sk-nav-link"></div>
        <div class="sk-box sk-nav-link"></div>
      </div>
      <div class="sk-box sk-nav-btn"></div>
    </div>
  </div>

  <!-- Skeleton Hero -->
  <div class="sk-hero">
    <div class="sk-hero-inner">
      <!-- Left: text content -->
      <div class="sk-hero-content">
        <div class="sk-box sk-badge"></div>
        <div class="sk-box sk-title-lg"></div>
        <div class="sk-box sk-title-md"></div>
        <div class="sk-box sk-line"></div>
        <div class="sk-box sk-line sk-line-short"></div>
        <div class="sk-hero-btns">
          <div class="sk-box sk-btn"></div>
          <div class="sk-box sk-btn"></div>
        </div>
        <div class="sk-hero-socials">
          <div class="sk-box sk-social"></div>
          <div class="sk-box sk-social"></div>
          <div class="sk-box sk-social"></div>
          <div class="sk-box sk-social"></div>
        </div>
        <!-- Stats -->
        <div class="sk-stats">
          <div class="sk-box sk-stat"></div>
          <div class="sk-box sk-stat"></div>
          <div class="sk-box sk-stat"></div>
          <div class="sk-box sk-stat"></div>
        </div>
      </div>
      <!-- Right: photo card -->
      <div class="sk-hero-card">
        <div class="sk-box sk-photo"></div>
      </div>
    </div>
  </div>

</div>
<!-- ── SCROLL PROGRESS BAR ── -->
<div id="scrollProgress" aria-hidden="true"></div>

<!-- ── STICKY HIRE ME CTA ── -->
<div class="sticky-hire" id="stickyHire">
  <a href="#contact" class="sticky-hire-btn">
    <i class="fa-solid fa-briefcase"></i>
    <span>Hire Me</span>
  </a>
</div>

<!-- ── TELEGRAM FLOAT ── -->
<?php if (!empty($s['telegram'])): ?>
<a href="<?= s($s,'telegram') ?>?text=Hi%20<?= urlencode(s($s,'site_name')) ?>%2C%20I%20want%20to%20hire%20you!"
   class="wa-float tg-float" target="_blank" rel="noopener" aria-label="Chat on Telegram" id="waFloat">
  <i class="fa-brands fa-telegram"></i>
  <span class="wa-tooltip">Chat on Telegram</span>
  <div class="wa-ping"></div>
</a>
<?php endif; ?>

<!-- NAVBAR -->
<nav id="navbar">
  <div class="nav-cursor-glow" id="navCursorGlow"></div>
  <div class="nav-inner">
    <a href="#hero" class="nav-logo">
      <div class="nav-logo-img-wrap">
        <img src="<?= htmlspecialchars($profileImg) ?>"
             alt="<?= s($s,'site_name') ?>"
             class="nav-logo-img"
             loading="eager"
             onerror="this.onerror=null;this.src='images/profile/hero-profile.jpg'"/>
      </div>
      <span class="nav-logo-text">ADISU</span>
    </a>
    <ul class="nav-links" id="navLinks">
      <li><a href="#hero" class="nav-active">Home</a></li>
      <li><a href="#about">About</a></li>
      <li><a href="#services">Services</a></li>
      <li><a href="#timeline">Journey</a></li>
      <li><a href="#skills">Skills</a></li>
      <li><a href="#projects">Projects</a></li>
      <li><a href="#reviews">Reviews</a></li>
      <li><a href="#contact">Contact</a></li>
    </ul>
    <div class="nav-actions">
      <?php if (!empty($s['cv_file'])): ?>
      <a href="<?= s($s,'cv_file') ?>" download class="btn-cv">
        <i class="fa-solid fa-download"></i> CV
      </a>
      <?php endif; ?>
      <button class="theme-toggle" id="themeToggle" aria-label="Toggle settings / mode">
        <i class="fa-solid fa-gear"></i>
      </button>
      <button class="hamburger" id="hamburger" aria-label="Open navigation menu" aria-expanded="false" aria-controls="mobileMenu">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</nav>

<!-- MOBILE MENU -->
<div class="mobile-overlay" id="mobileOverlay"></div>
<div class="mobile-menu" id="mobileMenu" role="dialog" aria-modal="true" aria-label="Navigation menu">
  <div class="mm-header">
    <a href="#hero" class="nav-logo mm-brand">
      <div class="nav-logo-img-wrap">
        <img src="<?= htmlspecialchars($profileImg) ?>"
             alt="<?= s($s,'site_name') ?>"
             class="nav-logo-img"
             loading="eager"
             onerror="this.onerror=null;this.src='images/profile/hero-profile.jpg'"/>
      </div>
      <span class="nav-logo-text"><?= s($s,'site_name') ?></span>
    </a>
    <button class="mobile-close" id="mobileClose" aria-label="Close navigation menu">
      <i class="fa-solid fa-xmark"></i>
    </button>
  </div>

  <ul role="list">
    <li><a href="#hero"     class="mobile-link"><i class="fa-solid fa-house"></i>Home</a></li>
    <li><a href="#about"    class="mobile-link"><i class="fa-solid fa-user"></i>About</a></li>
    <li><a href="#services" class="mobile-link"><i class="fa-solid fa-briefcase"></i>Services</a></li>
    <li><a href="#timeline" class="mobile-link"><i class="fa-solid fa-timeline"></i>Journey</a></li>
    <li><a href="#skills"   class="mobile-link"><i class="fa-solid fa-code"></i>Skills</a></li>
    <li><a href="#projects" class="mobile-link"><i class="fa-solid fa-folder-open"></i>Projects</a></li>
    <li><a href="#reviews"  class="mobile-link"><i class="fa-solid fa-star"></i>Reviews</a></li>
    <li><a href="#contact"  class="mobile-link"><i class="fa-solid fa-envelope"></i>Contact</a></li>
  </ul>

  <!-- Footer strip inside menu -->
  <div class="mm-footer">
    <?php if (!empty($s['cv_file'])): ?>
    <a href="<?= s($s,'cv_file') ?>" download class="mm-cv-btn">
      <i class="fa-solid fa-download"></i> Download CV
    </a>
    <?php endif; ?>
    <div class="mm-socials">
      <?php if (!empty($s['telegram'])): ?>
      <a href="<?= s($s,'telegram') ?>" target="_blank" aria-label="Telegram" style="background:#2aabee"><i class="fa-brands fa-telegram"></i></a>
      <?php endif; ?>
      <?php if (!empty($s['github'])): ?>
      <a href="<?= s($s,'github') ?>" target="_blank" aria-label="GitHub" style="background:#24292e"><i class="fa-brands fa-github"></i></a>
      <?php endif; ?>
      <?php if (!empty($s['linkedin'])): ?>
      <a href="<?= s($s,'linkedin') ?>" target="_blank" aria-label="LinkedIn" style="background:#0a66c2"><i class="fa-brands fa-linkedin-in"></i></a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════ HERO ══ -->
<section id="hero">

  <!-- Background layers -->
  <div class="hero-bg">
    <div class="hv2-grid"></div>
    <div class="hv2-glow hv2-glow-blue"></div>
    <div class="hv2-glow hv2-glow-purple"></div>
    <div class="hv2-glow hv2-glow-cyan"></div>
    <canvas id="heroParticles" aria-hidden="true"></canvas>
  </div>

  <!-- Main two-column layout -->
  <div class="hv2-inner">

    <!-- ── LEFT: content ── -->
    <div class="hv2-left">

      <!-- Hello label -->
      <div class="hv2-hello hv2-anim-1">
        <span>HELLO, I'M</span>
        <span class="hv2-hello-bar"></span>
      </div>

      <!-- Name -->
      <h1 class="hv2-name hv2-anim-2">
        <span class="hv2-firstname">Adisu</span>
        <span class="hv2-lastname">Aschale</span>
      </h1>

      <!-- Primary Role with Self-Typing Effect -->
      <h2 class="hv2-role-sub hv2-anim-3">
        <span class="typed-text" id="typedText">Computer Engineering Student</span><span class="typed-cursor" aria-hidden="true">|</span>
      </h2>
      <span id="heroRoles" data-roles="<?= s($s,'hero_subtitle','Computer Engineering Student|Full-Stack Developer|Web Developer') ?>" style="display:none"></span>

      <!-- Description -->
      <p class="hv2-desc hv2-anim-4">
        Passionate about building modern web applications,<br class="hv2-br"/>
        solving real problems and turning ideas into digital solutions.
      </p>

      <!-- Professional Role tags row -->
      <div class="hv2-tags hv2-anim-5">
        <span class="hv2-tag"><span class="hv2-tag-code">&lt;/&gt;</span> Full-Stack Developer</span>
        <span class="hv2-tag-sep">|</span>
        <span class="hv2-tag"><i class="fa-solid fa-laptop-code"></i> Web Developer</span>
        <span class="hv2-tag-sep">|</span>
        <span class="hv2-tag"><i class="fa-solid fa-graduation-cap"></i> Computer Engineering</span>
      </div>

      <!-- CTA buttons -->
      <div class="hv2-btns hv2-anim-6">
        <a href="#projects" class="hv2-btn-primary" aria-label="View My Projects">
          <i class="fa-solid fa-arrow-right"></i>
          <span>View My Projects</span>
        </a>
        <a href="#contact" class="hv2-btn-glass" aria-label="Contact Me">
          <i class="fa-regular fa-envelope"></i>
          <span>Contact Me</span>
        </a>
      </div>

      <!-- Social links -->
      <div class="hv2-socials hv2-anim-7">
        <?php if (!empty($s['telegram'])): ?>
        <a href="<?= s($s,'telegram') ?>" target="_blank" rel="noopener" aria-label="Telegram" class="hsocial telegram hv2-social">
          <i class="fa-brands fa-telegram"></i>
        </a>
        <?php else: ?>
        <a href="https://t.me/How_b21" target="_blank" rel="noopener" aria-label="Telegram" class="hsocial telegram hv2-social">
          <i class="fa-brands fa-telegram"></i>
        </a>
        <?php endif; ?>
        <?php if (!empty($s['linkedin'])): ?>
        <a href="<?= s($s,'linkedin') ?>" target="_blank" rel="noopener" aria-label="LinkedIn" class="hsocial linkedin hv2-social">
          <i class="fa-brands fa-linkedin-in"></i>
        </a>
        <?php else: ?>
        <a href="https://linkedin.com/in/adisu-aschale" target="_blank" rel="noopener" aria-label="LinkedIn" class="hsocial linkedin hv2-social">
          <i class="fa-brands fa-linkedin-in"></i>
        </a>
        <?php endif; ?>
        <?php if (!empty($s['instagram'])): ?>
        <a href="<?= s($s,'instagram') ?>" target="_blank" rel="noopener" aria-label="Instagram" class="hsocial instagram hv2-social">
          <i class="fa-brands fa-instagram"></i>
        </a>
        <?php else: ?>
        <a href="https://instagram.com/p_b21a27" target="_blank" rel="noopener" aria-label="Instagram" class="hsocial instagram hv2-social">
          <i class="fa-brands fa-instagram"></i>
        </a>
        <?php endif; ?>
        <?php if (!empty($s['youtube'])): ?>
        <a href="<?= s($s,'youtube') ?>" target="_blank" rel="noopener" aria-label="YouTube" class="hsocial youtube hv2-social">
          <i class="fa-brands fa-youtube"></i>
        </a>
        <?php else: ?>
        <a href="https://youtube.com/@ethiomantube" target="_blank" rel="noopener" aria-label="YouTube" class="hsocial youtube hv2-social">
          <i class="fa-brands fa-youtube"></i>
        </a>
        <?php endif; ?>
      </div>

    </div><!-- /hv2-left -->

    <!-- ── RIGHT: portrait ── -->
    <div class="hv2-right hv2-anim-img">

      <!-- Ambient glow behind portrait -->
      <div class="hv2-portrait-glow" aria-hidden="true"></div>

      <!-- Cyber dot matrix (4x6 grid) -->
      <div class="hv2-dot-grid" aria-hidden="true">
        <span></span><span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span><span></span><span></span>
      </div>

      <!-- Diagonal tech slashes -->
      <div class="hv2-slash hv2-slash-bl-1" aria-hidden="true"></div>
      <div class="hv2-slash hv2-slash-bl-2" aria-hidden="true"></div>
      <div class="hv2-slash hv2-slash-tr-1" aria-hidden="true"></div>
      <div class="hv2-slash hv2-slash-tr-2" aria-hidden="true"></div>

      <!-- Motivational handwritten text: Build Better Tomorrow -->
      <div class="hv2-bbt" aria-hidden="true">
        <span>Build</span>
        <span>Better</span>
        <span>Tomorrow</span>
        <div class="hv2-bbt-underline">
          <span class="hv2-bbt-u1"></span>
          <span class="hv2-bbt-u2"></span>
        </div>
      </div>

      <!-- Portrait card with glowing neon frame -->
      <div class="hv2-portrait-wrap">
        <div class="hv2-portrait-card">
          <div class="hv2-portrait-inner">
            <img src="<?= htmlspecialchars($heroImg) ?>"
                 alt="Adisu Aschale — Computer Engineering Student"
                 class="hv2-portrait-img"
                 loading="eager"
                 onerror="this.onerror=null;this.src='images/profile/myimage.png'"/>
          </div>
        </div>

        <!-- Status badge: Available for work -->
        <div class="hv2-status-badge">
          <span class="hv2-status-dot"></span>
          <span class="hv2-status-avail">Available</span>
          <span class="hv2-status-text">for work</span>
          <i class="fa-solid fa-chevron-right hv2-status-arrow"></i>
        </div>
      </div>

    </div><!-- /hv2-right -->

  </div><!-- /hv2-inner -->

  <!-- ── 4 Colorful Statistic Cards ── -->
  <div class="hv2-stats hero-stats">
    <!-- Card 1: Orange/Gold -->
    <div class="stat-item hv2-stat-1 hv2-anim-stat">
      <div class="stat-badge-pill"><i class="fa-regular fa-clock"></i></div>
      <div class="stat-center-content">
        <span class="stat-heading">Computer<br>Engineering<br>Student</span>
        <span class="second-text">YEARS EXP.</span>
      </div>
    </div>

    <!-- Card 2: Blue -->
    <div class="stat-item hv2-stat-2 hv2-anim-stat">
      <div class="stat-top-icon"><i class="fa-solid fa-folder"></i></div>
      <div class="stat-center-content">
        <span class="stat-num tip" data-target="<?= $count_projects ?>"><?= $count_projects ?>+</span>
        <span class="second-text">PROJECTS</span>
      </div>
      <div class="stat-arrow-btn"><i class="fa-solid fa-arrow-right"></i></div>
    </div>

    <!-- Card 3: Pink/Magenta -->
    <div class="stat-item hv2-stat-3 hv2-anim-stat">
      <div class="stat-top-icon"><i class="fa-solid fa-star"></i></div>
      <div class="stat-center-content">
        <span class="stat-num tip" data-target="<?= $count_reviews ?>"><?= $count_reviews ?>+</span>
        <span class="second-text">REVIEWS</span>
      </div>
      <div class="stat-arrow-btn"><i class="fa-solid fa-arrow-right"></i></div>
    </div>

    <!-- Card 4: Green -->
    <div class="stat-item hv2-stat-4 hv2-anim-stat">
      <div class="stat-top-icon"><span class="stat-code-icon">&lt;/&gt;</span></div>
      <div class="stat-center-content">
        <span class="stat-num tip" data-target="<?= $count_skills ?>"><?= $count_skills ?>+</span>
        <span class="second-text">SKILLS</span>
      </div>
      <div class="stat-arrow-btn"><i class="fa-solid fa-arrow-right"></i></div>
    </div>
  </div>

  <!-- Scroll indicator -->
  <div class="scroll-indicator" aria-hidden="true">
    <div class="scroll-mouse"><div class="scroll-wheel"></div></div>
    <span>Scroll</span>
  </div>

</section>

<!-- wave: hero → about -->
<div class="wave-divider" aria-hidden="true">
  <svg viewBox="0 0 1440 100" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M0,60 C180,100 360,20 540,60 C720,100 900,20 1080,55 C1260,90 1380,40 1440,60 L1440,100 L0,100 Z" fill="var(--bg-about)" opacity="0.4"/>
    <path d="M0,75 C240,30 480,95 720,70 C960,45 1200,90 1440,65 L1440,100 L0,100 Z" fill="var(--bg-about)"/>
  </svg>
</div>

<!-- ═══════════════════════════════════════════ ABOUT ══ -->
<section id="about">
  <div class="container">
    <div class="about-grid">

      <div class="about-img-col reveal-left">
        <?php
          $hiCards = [];
          for ($i = 1; $i <= 4; $i++) {
            $title = $s["highlight_{$i}_title"] ?? '';
            $sub   = $s["highlight_{$i}_sub"]   ?? '';
            $icon  = $s["highlight_{$i}_icon"]  ?? 'fa-star';
            if (!empty($title)) $hiCards[] = ['title'=>$title,'sub'=>$sub,'icon'=>$icon];
          }
          // Pull top 6 skills for orbit cards
          $orbitSkills = array_slice($skills, 0, 6);
          $orbitColors = [
            ['#d4a853','#f0c878','212,168,83'],
            ['#0ecb81','#34d399','14,203,129'],
            ['#3b82f6','#60a5fa','59,130,246'],
            ['#ec4899','#f472b6','236,72,153'],
            ['#8b5cf6','#a78bfa','139,92,246'],
            ['#f59e0b','#fbbf24','245,158,11'],
          ];
        ?>
        <!-- Orbit scene -->
        <div class="about-orbit-scene">

          <!-- Centre profile image -->
          <div class="about-orbit-photo">
            <div class="about-orbit-photo-ring"></div>
            <img src="<?= htmlspecialchars($profileImg) ?>"
                 alt="<?= s($s,'site_name') ?>"
                 onerror="this.src='images/profile/hero-profile.jpg'"
                 class="about-orbit-img"
                 loading="lazy"/>
            <div class="about-orbit-photo-glow"></div>
          </div>

          <!-- Orbit ring 1 (inner) — 3 cards -->
          <div class="orbit-ring orbit-ring-1">
          <?php
          // Map skill names / categories to real brand colors for FA icons
          $faBrandColors = [
            'video editing'              => ['#ff0000','255,0,0'],
            'graphic design'             => ['#ff61f6','255,97,246'],
            'phone repair & maintenance' => ['#34a853','52,168,83'],
            'phone repair'               => ['#34a853','52,168,83'],
            'problem solving'            => ['#f59e0b','245,158,11'],
          ];
          ?>
          <?php foreach(array_slice($orbitSkills,0,3) as $i=>$sk):
            [$c1,$c2,$rgb] = $orbitColors[$i];
            $isDevicon = str_starts_with($sk['icon']??'','devicon-');
            $rawIcon   = $sk['icon'] ?? 'fa-star';
            if($isDevicon && strpos($rawIcon,'colored')===false) $rawIcon.=' colored';
            // Override color for FA icons with real brand color
            $skillKey = strtolower(trim($sk['name']));
            if(!$isDevicon && isset($faBrandColors[$skillKey])){
              [$c1,$c2tmp] = $faBrandColors[$skillKey]; $rgb = $faBrandColors[$skillKey][1];
            }
          ?>
            <div class="orbit-card" style="--angle:<?= $i*120 ?>deg;--c1:<?= $c1 ?>;--c2:<?= $c2 ?>;--rgb:<?= $rgb ?>">
              <div class="orbit-card-inner">
                <?php if($isDevicon): ?>
                <i class="<?= htmlspecialchars($rawIcon) ?>"></i>
                <?php else: ?>
                <i class="fa-solid <?= htmlspecialchars($rawIcon) ?>"></i>
                <?php endif; ?>
                <span><?= htmlspecialchars($sk['name']) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
          </div>

          <!-- Orbit ring 2 (outer) — up to 3 more cards, reverse spin -->
          <?php if(count($orbitSkills)>3): ?>
          <div class="orbit-ring orbit-ring-2">
            <?php foreach(array_slice($orbitSkills,3) as $i=>$sk):
              [$c1,$c2,$rgb] = $orbitColors[$i+3];
              $isDevicon = str_starts_with($sk['icon']??'','devicon-');
              $rawIcon   = $sk['icon'] ?? 'fa-star';
              if($isDevicon && strpos($rawIcon,'colored')===false) $rawIcon.=' colored';
              // Override color for FA icons with real brand color
              $skillKey = strtolower(trim($sk['name']));
              if(!$isDevicon && isset($faBrandColors[$skillKey])){
                [$c1,$c2tmp] = $faBrandColors[$skillKey]; $rgb = $faBrandColors[$skillKey][1];
              }
            ?>
            <div class="orbit-card orbit-card-outer" style="--angle:<?= $i*120+60 ?>deg;--c1:<?= $c1 ?>;--c2:<?= $c2 ?>;--rgb:<?= $rgb ?>">
              <div class="orbit-card-inner">
                <?php if($isDevicon): ?>
                <i class="<?= htmlspecialchars($rawIcon) ?>"></i>
                <?php else: ?>
                <i class="fa-solid <?= htmlspecialchars($rawIcon) ?>"></i>
                <?php endif; ?>
                <span><?= htmlspecialchars($sk['name']) ?></span>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <!-- Background glow blobs -->
          <div class="about-blob about-blob-1"></div>
          <div class="about-blob about-blob-2"></div>
        </div>
        <!-- /about-orbit-scene -->
      </div>
      <!-- /about-img-col -->

      <!-- ── Right column: text + highlights ── -->
      <div class="about-text-col reveal-right">

        <!-- Top label row -->
        <div class="about-label-row">
          <span class="section-label">About Me</span>
          <span class="about-avail-pill">
            <span class="about-avail-dot"></span>
            <?= htmlspecialchars(s($s,'availability_badge','Available for Projects')) ?>
          </span>
        </div>

        <h2 class="section-title">Who I <span>Am</span></h2>

        <p class="about-bio"><?= nl2br(htmlspecialchars(s($s,'about_text',''))) ?></p>

        <!-- Highlight cards -->
        <div class="about-highlights">
          <?php
          $hiGradients = [
            ['#d4a853','#f0c878','212,168,83'],
            ['#0ecb81','#34d399','14,203,129'],
            ['#3b82f6','#60a5fa','59,130,246'],
            ['#ec4899','#f472b6','236,72,153'],
          ];
          foreach ($hiCards as $idx => $hc):
            [$c1,$c2,$rgb] = $hiGradients[$idx % count($hiGradients)];
          ?>
          <div class="hi-parent">
            <div class="hl-card" style="--c1:<?= $c1 ?>;--c2:<?= $c2 ?>;--rgb:<?= $rgb ?>">
              <div class="hl-card-glow"></div>
              <div class="hl-card-icon">
                <i class="fa-solid <?= htmlspecialchars($hc['icon']) ?>"></i>
              </div>
              <div class="hl-card-body">
                <strong><?= htmlspecialchars($hc['title']) ?></strong>
                <span><?= htmlspecialchars($hc['sub']) ?></span>
              </div>
              <div class="hl-card-arrow"><i class="fa-solid fa-arrow-right"></i></div>
              <div class="hl-card-shine"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- Fun facts strip -->
        <div class="about-facts reveal">
          <div class="fact-item">
            <span class="fact-num">100%</span>
            <span class="fact-label">Client Satisfaction</span>
          </div>
          <div class="fact-sep"></div>
          <div class="fact-item">
            <span class="fact-num">24h</span>
            <span class="fact-label">Response Time</span>
          </div>
          <div class="fact-sep"></div>
          <div class="fact-item">
            <span class="fact-num">∞</span>
            <span class="fact-label">Revisions</span>
          </div>
        </div>

        <div class="about-btns">
          <a href="#contact" class="btn-primary"><span>Hire Me</span><i class="fa-solid fa-arrow-right"></i></a>
          <?php if (!empty($s['cv_file'])): ?>
          <a href="<?= s($s,'cv_file') ?>" download class="btn-outline">
            <i class="fa-solid fa-download"></i><span>Download CV</span>
          </a>
          <?php endif; ?>
        </div>

      </div>
      <!-- /about-text-col -->

    </div>
  </div>
</section>

<!-- wave: about → services -->
<div class="wave-divider" aria-hidden="true">
  <svg viewBox="0 0 1440 100" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M0,50 C360,0 720,100 1080,40 C1260,10 1380,70 1440,50 L1440,100 L0,100 Z" fill="var(--bg-services)" opacity="0.35"/>
    <path d="M0,70 C200,100 500,30 720,65 C940,100 1240,30 1440,70 L1440,100 L0,100 Z" fill="var(--bg-services)"/>
  </svg>
</div>

<!-- ═══════════════════════════════════════════ SERVICES ══ -->
<section id="services">
  <div class="container">
    <div class="section-header reveal">
      <p class="section-label">What I Offer</p>
      <h2 class="section-title">My <span>Services</span></h2>
      <p class="section-desc">Professional services tailored to your needs — from websites to phone repair.</p>
    </div>
    <div class="services-grid">

      <div class="service-card reveal">
        <div class="service-icon-wrap">
          <div class="service-icon" style="--sc:#3b82f6">
            <i class="fa-solid fa-code"></i>
          </div>
        </div>
        <h3>Web Development</h3>
        <p>Custom, responsive websites and web applications built with modern technologies — HTML, CSS, JavaScript and PHP.</p>
        <ul class="service-features">
          <li><i class="fa-solid fa-check"></i> Responsive Design</li>
          <li><i class="fa-solid fa-check"></i> Admin Dashboard</li>
          <li><i class="fa-solid fa-check"></i> Database Integration</li>
        </ul>
        <a href="#contact" class="service-cta" data-service="web">Get Quote <i class="fa-solid fa-arrow-right"></i></a>
      </div>

      <div class="service-card reveal" style="--sd:0.1s">
        <div class="service-icon-wrap">
          <div class="service-icon" style="--sc:#f43f5e">
            <i class="fa-solid fa-film"></i>
          </div>
        </div>
        <h3>Video Editing</h3>
        <p>Professional video editing for YouTube, social media, ads and personal projects with motion graphics and colour grading.</p>
        <ul class="service-features">
          <li><i class="fa-solid fa-check"></i> YouTube / Reels</li>
          <li><i class="fa-solid fa-check"></i> Motion Graphics</li>
          <li><i class="fa-solid fa-check"></i> Colour Grading</li>
        </ul>
        <a href="#contact" class="service-cta" data-service="video">Get Quote <i class="fa-solid fa-arrow-right"></i></a>
      </div>

      <div class="service-card reveal" style="--sd:0.2s">
        <div class="service-icon-wrap">
          <div class="service-icon" style="--sc:#8b5cf6">
            <i class="fa-solid fa-pen-nib"></i>
          </div>
        </div>
        <h3>Graphic Design</h3>
        <p>Eye-catching logos, posters, social media graphics and brand identity design that communicates your message.</p>
        <ul class="service-features">
          <li><i class="fa-solid fa-check"></i> Logo & Branding</li>
          <li><i class="fa-solid fa-check"></i> Social Media Kits</li>
          <li><i class="fa-solid fa-check"></i> Print Design</li>
        </ul>
        <a href="#contact" class="service-cta" data-service="design">Get Quote <i class="fa-solid fa-arrow-right"></i></a>
      </div>

      <div class="service-card reveal" style="--sd:0.3s">
        <div class="service-icon-wrap">
          <div class="service-icon" style="--sc:#f59e0b">
            <i class="fa-solid fa-mobile-screen"></i>
          </div>
        </div>
        <h3>Phone Repair</h3>
        <p>Certified phone maintenance and repair service — screen replacement, battery, software issues and hardware diagnostics.</p>
        <ul class="service-features">
          <li><i class="fa-solid fa-check"></i> Screen Replacement</li>
          <li><i class="fa-solid fa-check"></i> Software Repair</li>
          <li><i class="fa-solid fa-check"></i> Hardware Diagnostics</li>
        </ul>
        <a href="#contact" class="service-cta" data-service="phone">Get Quote <i class="fa-solid fa-arrow-right"></i></a>
      </div>

    </div>
  </div>
</section>

<!-- wave: services → timeline -->
<div class="wave-divider" aria-hidden="true">
  <svg viewBox="0 0 1440 100" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M0,40 C300,90 600,10 900,60 C1100,90 1300,20 1440,50 L1440,100 L0,100 Z" fill="var(--bg-timeline)" opacity="0.4"/>
    <path d="M0,65 C180,20 400,90 720,55 C1040,20 1280,85 1440,60 L1440,100 L0,100 Z" fill="var(--bg-timeline)"/>
  </svg>
</div>

<!-- ═══════════════════════════════════════════ TIMELINE ══ -->
<section id="timeline">
  <div class="container">
    <div class="section-header reveal">
      <p class="section-label">My Journey</p>
      <h2 class="section-title">Experience & <span>Education</span></h2>
    </div>
    <div class="timeline-wrap">

      <div class="timeline-item reveal" data-side="left">
        <div class="tl-dot"><i class="fa-solid fa-graduation-cap"></i></div>
        <div class="tl-card">
          <span class="tl-year">2023 – Present</span>
          <h3 class="tl-title">Computer Engineering</h3>
          <p class="tl-place"><i class="fa-solid fa-building-columns"></i> Bahir Dar Institute of Technology (BiT)</p>
          <p class="tl-desc">Studying Computer Engineering with focus on software development, networking, and embedded systems.</p>
          <div class="tl-tags">
            <span>Software Engineering</span>
            <span>Networking</span>
            <span>Embedded Systems</span>
          </div>
        </div>
      </div>

      <div class="timeline-item reveal" data-side="right" style="--tld:0.15s">
        <div class="tl-dot"><i class="fa-solid fa-certificate"></i></div>
        <div class="tl-card">
          <span class="tl-year">2022</span>
          <h3 class="tl-title">Phone Maintenance Certificate</h3>
          <p class="tl-place"><i class="fa-solid fa-award"></i> Certified Professional Technician</p>
          <p class="tl-desc">Earned a professional certification in phone maintenance and hardware repair covering screen replacement, battery service, and software diagnostics.</p>
          <div class="tl-tags">
            <span>Hardware Repair</span>
            <span>Screen Replacement</span>
            <span>Diagnostics</span>
          </div>
        </div>
      </div>

      <div class="timeline-item reveal" data-side="left" style="--tld:0.3s">
        <div class="tl-dot"><i class="fa-solid fa-code"></i></div>
        <div class="tl-card">
          <span class="tl-year">2022 – Present</span>
          <h3 class="tl-title">Freelance Web Developer</h3>
          <p class="tl-place"><i class="fa-solid fa-laptop-code"></i> Self-employed</p>
          <p class="tl-desc">Building custom websites and web applications for clients using HTML, CSS, JavaScript and PHP with MySQL databases.</p>
          <div class="tl-tags">
            <span>PHP</span>
            <span>MySQL</span>
            <span>JavaScript</span>
          </div>
        </div>
      </div>

      <div class="timeline-item reveal" data-side="right" style="--tld:0.45s">
        <div class="tl-dot"><i class="fa-solid fa-film"></i></div>
        <div class="tl-card">
          <span class="tl-year">2021 – Present</span>
          <h3 class="tl-title">Video Editor & Content Creator</h3>
          <p class="tl-place"><i class="fa-brands fa-youtube"></i> Ethioman Tube — YouTube</p>
          <p class="tl-desc">Creating and editing educational and entertainment content for YouTube including motion graphics, colour grading and thumbnail design.</p>
          <div class="tl-tags">
            <span>Video Editing</span>
            <span>Motion Graphics</span>
            <span>YouTube</span>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- wave: timeline → skills -->
<div class="wave-divider" aria-hidden="true">
  <svg viewBox="0 0 1440 100" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M0,55 C240,10 480,95 720,50 C960,5 1200,80 1440,45 L1440,100 L0,100 Z" fill="var(--bg-skills)" opacity="0.35"/>
    <path d="M0,72 C160,100 400,35 640,72 C880,109 1120,40 1440,68 L1440,100 L0,100 Z" fill="var(--bg-skills)"/>
  </svg>
</div>

<!-- ═══════════════════════════════════════════ SKILLS ══ -->
<section id="skills">
  <div class="container">
    <div class="section-header reveal">
      <p class="section-label">What I Know</p>
      <h2 class="section-title">My <span>Skills</span></h2>
    </div>
    <div class="skills-tabs reveal">
      <button class="skill-tab active" data-cat="all">All</button>
      <?php foreach ($skill_cats as $cat): ?>
      <button class="skill-tab" data-cat="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars(ucfirst($cat)) ?></button>
      <?php endforeach; ?>
    </div>

    <!-- Tech logo marquee -->
    <div class="tech-marquee-wrap reveal">
      <div class="tech-marquee">
        <div class="tech-marquee-track">
          <?php
          $marqueeIcons = [
            ['devicon-html5-plain colored','HTML5'],
            ['devicon-css3-plain colored','CSS3'],
            ['devicon-javascript-plain colored','JavaScript'],
            ['devicon-php-plain colored','PHP'],
            ['devicon-mysql-plain colored','MySQL'],
            ['devicon-git-plain colored','Git'],
            ['devicon-vscode-plain colored','VS Code'],
            ['devicon-figma-plain colored','Figma'],
            ['devicon-bootstrap-plain colored','Bootstrap'],
            ['devicon-github-original colored','GitHub'],
          ];
          // Duplicate for seamless loop
          $all = array_merge($marqueeIcons, $marqueeIcons);
          foreach ($all as $mi):
          ?>
          <div class="tech-chip">
            <i class="<?= $mi[0] ?>"></i>
            <span><?= $mi[1] ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <!-- Skeleton skill cards -->
    <div class="skills-grid sk-skills-grid" id="skSkillsGrid" aria-hidden="true">
      <?php for ($i = 0; $i < 8; $i++): ?>
      <div class="sk-skill-card">
        <div class="sk-box sk-skill-icon"></div>
        <div class="sk-box sk-skill-name"></div>
        <div class="sk-box sk-skill-bar"></div>
      </div>
      <?php endfor; ?>
    </div>

    <div class="skills-grid" id="skillsGrid" style="display:none">
      <?php foreach ($skills as $skill):
        $raw_icon   = $skill['icon'] ?? '';
        $is_devicon = str_starts_with($raw_icon, 'devicon-');
        if ($is_devicon && strpos($raw_icon, 'colored') === false) {
          $raw_icon .= ' colored';
        }
        $level = (int)$skill['level'];

        // Category colour map — c1/c2 for gradient, rgb for glow
        $catColors = [
          'frontend'  => ['#d4a853','#f0c878','212,168,83'],
          'backend'   => ['#3b82f6','#60a5fa','59,130,246'],
          'creative'  => ['#f43f5e','#fb7185','244,63,94'],
          'technical' => ['#0ecb81','#34d399','14,203,129'],
          'soft'      => ['#8b5cf6','#a78bfa','139,92,246'],
        ];
        [$c1,$c2,$rgb] = $catColors[$skill['category']] ?? ['#6abf4b','#8dd968','106,191,75'];

        // SVG circle params for radial progress
        $r   = 26; $circ = round(2 * M_PI * $r, 2);
        $off = round($circ * (1 - $level / 100), 2);
      ?>
      <div class="sk-parent reveal" data-cat="<?= htmlspecialchars($skill['category']) ?>">
        <div class="sk-card-lux" style="--c1:<?= $c1 ?>;--c2:<?= $c2 ?>;--rgb:<?= $rgb ?>">

          <!-- Ambient glow -->
          <div class="skl-glow"></div>

          <!-- Top row: icon + radial progress -->
          <div class="skl-top">
            <div class="skl-icon-wrap">
              <?php if ($is_devicon): ?>
              <i class="<?= htmlspecialchars($raw_icon) ?>" style="font-size:2rem;line-height:1;"></i>
              <?php else: ?>
              <i class="fa-solid <?= htmlspecialchars($raw_icon ?: 'fa-star') ?>"></i>
              <?php endif; ?>
            </div>
            <!-- Radial progress ring -->
            <div class="skl-ring">
              <svg width="68" height="68" viewBox="0 0 68 68" fill="none" aria-hidden="true">
                <!-- Track -->
                <circle cx="34" cy="34" r="<?= $r ?>" stroke="rgba(255,255,255,0.1)" stroke-width="5" fill="none"/>
                <!-- Fill -->
                <circle class="skl-ring-fill" cx="34" cy="34" r="<?= $r ?>"
                  stroke="url(#skGrad<?= $skill['id'] ?>)" stroke-width="5" fill="none"
                  stroke-linecap="round"
                  stroke-dasharray="<?= $circ ?>"
                  stroke-dashoffset="<?= $circ ?>"
                  data-target-offset="<?= $off ?>"
                  transform="rotate(-90 34 34)"/>
                <defs>
                  <linearGradient id="skGrad<?= $skill['id'] ?>" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="<?= $c1 ?>"/>
                    <stop offset="100%" stop-color="<?= $c2 ?>"/>
                  </linearGradient>
                </defs>
              </svg>
              <span class="skl-pct" data-target="<?= $level ?>">0</span>
            </div>
          </div>

          <!-- Name + category -->
          <div class="skl-body">
            <strong class="skl-name"><?= htmlspecialchars($skill['name']) ?></strong>
            <span class="skl-cat"><?= htmlspecialchars(ucfirst($skill['category'])) ?></span>
          </div>

          <!-- Linear bar at bottom -->
          <div class="skl-bar-wrap">
            <div class="skl-bar-track">
              <div class="skl-bar-fill sk-bar-fill" data-width="<?= $level ?>"></div>
            </div>
          </div>

          <!-- Shine sweep -->
          <div class="skl-shine"></div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (empty($skills)): ?>
      <div class="empty-state" style="grid-column:1/-1">
        <i class="fa-solid fa-wrench"></i>
        <p>Skills coming soon!</p>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- wave: skills → projects -->
<div class="wave-divider" aria-hidden="true">
  <svg viewBox="0 0 1440 100" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M0,45 C360,100 720,5 1080,55 C1260,80 1380,30 1440,50 L1440,100 L0,100 Z" fill="var(--bg-projects)" opacity="0.4"/>
    <path d="M0,68 C220,30 500,100 760,60 C1020,20 1260,88 1440,65 L1440,100 L0,100 Z" fill="var(--bg-projects)"/>
  </svg>
</div>

<!-- ═══════════════════════════════════════════ PROJECTS ══ -->
<section id="projects">
  <div class="container">

    <!-- Section header -->
    <div class="section-header reveal">
      <p class="section-label">My Work</p>
      <h2 class="section-title">Featured <span>Projects</span></h2>
      <p class="section-desc">Explore my portfolio of web applications, creative designs, videos, posters, UI/UX concepts, and other digital projects.</p>
    </div>

    <!-- Search + Sort bar -->
    <div class="proj-toolbar reveal">
      <div class="proj-search-wrap">
        <i class="fa-solid fa-magnifying-glass proj-search-icon"></i>
        <input type="text" id="projSearch" class="proj-search" placeholder="Search projects by name, tech, or category…" autocomplete="off"/>
        <button class="proj-search-clear" id="projSearchClear" aria-label="Clear search">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
      <div class="proj-sort-wrap">
        <select id="projSort" class="proj-sort" aria-label="Sort projects">
          <option value="default">Featured First</option>
          <option value="newest">Newest</option>
          <option value="oldest">Oldest</option>
          <option value="az">A to Z</option>
        </select>
      </div>
    </div>

    <!-- Category filter chips — horizontally scrollable on mobile -->
    <div class="proj-filters-wrap reveal">
      <div class="proj-filters" id="projFilters">
        <button class="pf-chip active" data-pcat="all">
          <i class="fa-solid fa-layer-group pfc-icon"></i> All
          <span class="pfc-count" id="cnt-all"><?= count($projects) ?></span>
        </button>
        <?php
        // Build category meta: icon + label + count
        $catMeta = [
          'web'      => ['fa-globe',          'Web Apps'],
          'video'    => ['fa-film',            'Videos'],
          'design'   => ['fa-pen-nib',         'Design'],
          'graphics' => ['fa-vector-square',   'Graphics'],
          'poster'   => ['fa-image',           'Posters'],
          'ui'       => ['fa-mobile-screen',   'UI/UX'],
          'mobile'   => ['fa-mobile-screen',   'Mobile'],
          'desktop'  => ['fa-desktop',         'Desktop'],
          'branding' => ['fa-certificate',     'Branding'],
          'logo'     => ['fa-signature',       'Logos'],
          'photo'    => ['fa-camera',          'Photography'],
          'other'    => ['fa-folder-open',     'Other'],
        ];
        $catCounts = [];
        foreach ($projects as $p) {
          $c = strtolower($p['category']);
          $catCounts[$c] = ($catCounts[$c] ?? 0) + 1;
        }
        foreach ($project_cats as $cat):
          $meta  = $catMeta[strtolower($cat)] ?? ['fa-folder-open', ucfirst($cat)];
          $count = $catCounts[strtolower($cat)] ?? 0;
        ?>
        <button class="pf-chip" data-pcat="<?= htmlspecialchars($cat) ?>">
          <i class="fa-solid <?= $meta[0] ?> pfc-icon"></i>
          <?= htmlspecialchars($meta[1]) ?>
          <span class="pfc-count"><?= $count ?></span>
        </button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- No results message -->
    <div class="proj-no-results" id="projNoResults" style="display:none">
      <i class="fa-regular fa-folder-open"></i>
      <p>No projects found. Try a different search or category.</p>
    </div>

    <!-- Projects grid -->
    <!-- Skeleton project cards — hidden once real content loads -->
    <div class="projects-grid sk-projects-grid" id="skProjectsGrid" aria-hidden="true">
      <?php for ($i = 0; $i < 6; $i++): ?>
      <div class="sk-project-card">
        <div class="sk-box sk-proj-cover"></div>
        <div class="sk-proj-body">
          <div class="sk-box sk-proj-badge"></div>
          <div class="sk-box sk-proj-title"></div>
          <div class="sk-box sk-proj-line"></div>
          <div class="sk-box sk-proj-line sk-proj-line-short"></div>
          <div class="sk-proj-tags">
            <div class="sk-box sk-tag"></div>
            <div class="sk-box sk-tag"></div>
            <div class="sk-box sk-tag"></div>
          </div>
          <div class="sk-proj-btns">
            <div class="sk-box sk-proj-btn"></div>
            <div class="sk-box sk-proj-btn"></div>
          </div>
        </div>
      </div>
      <?php endfor; ?>
    </div>

    <div class="projects-grid" id="projectsGrid" style="display:none">
      <?php foreach ($projects as $p):
        $cat        = strtolower($p['category']);
        $coverImg   = !empty($p['cover_image']) ? ltrim($p['cover_image'], '/') : '';
        $localVideo = '';
        if (!empty($p['video_url']) && str_starts_with($p['video_url'], 'uploads/')) {
          $localVideo = $p['video_url'];
        } elseif (!empty($p['file_path']) && preg_match('/\.(mp4|webm|ogg)$/i', $p['file_path'])) {
          $localVideo = $p['file_path'];
        }

        // Category → badge config
        $badgeCfg = [
          'web'      => ['#3b82f6','#60a5fa','fa-globe',         'WEB APP'],
          'video'    => ['#8b5cf6','#a78bfa','fa-film',           'VIDEO'],
          'design'   => ['#ec4899','#f472b6','fa-pen-nib',        'DESIGN'],
          'graphics' => ['#f59e0b','#fbbf24','fa-vector-square',  'GRAPHICS'],
          'poster'   => ['#ef4444','#f87171','fa-image',          'POSTER'],
          'ui'       => ['#06b6d4','#22d3ee','fa-mobile-screen',  'UI/UX'],
          'mobile'   => ['#10b981','#34d399','fa-mobile-screen',  'MOBILE'],
          'desktop'  => ['#6366f1','#818cf8','fa-desktop',        'DESKTOP'],
          'branding' => ['#d4a853','#f0c878','fa-certificate',    'BRANDING'],
          'logo'     => ['#14b8a6','#2dd4bf','fa-signature',      'LOGO'],
          'photo'    => ['#84cc16','#a3e635','fa-camera',         'PHOTOGRAPHY'],
          'other'    => ['#64748b','#94a3b8','fa-folder-open',    'OTHER'],
        ];
        [$bc1,$bc2,$bicon,$blabel] = $badgeCfg[$cat] ?? ['#64748b','#94a3b8','fa-folder-open',strtoupper($cat)];

        // Placeholder gradient
        $phGrad = [
          'web'      => 'linear-gradient(135deg,#0ea5e9,#6366f1)',
          'video'    => 'linear-gradient(135deg,#6366f1,#8b5cf6)',
          'design'   => 'linear-gradient(135deg,#7c3aed,#ec4899)',
          'graphics' => 'linear-gradient(135deg,#f59e0b,#ef4444)',
          'poster'   => 'linear-gradient(135deg,#ef4444,#ec4899)',
          'ui'       => 'linear-gradient(135deg,#06b6d4,#3b82f6)',
          'mobile'   => 'linear-gradient(135deg,#10b981,#059669)',
          'desktop'  => 'linear-gradient(135deg,#6366f1,#4f46e5)',
          'branding' => 'linear-gradient(135deg,#d4a853,#b8860b)',
          'logo'     => 'linear-gradient(135deg,#14b8a6,#0d9488)',
          'photo'    => 'linear-gradient(135deg,#84cc16,#65a30d)',
          'other'    => 'linear-gradient(135deg,#64748b,#94a3b8)',
        ];
        $phGradient = $phGrad[$cat] ?? $phGrad['other'];

        $phIcons = [
          'web'      => 'fa-globe',
          'video'    => 'fa-film',
          'design'   => 'fa-pen-nib',
          'graphics' => 'fa-vector-square',
          'poster'   => 'fa-image',
          'ui'       => 'fa-mobile-screen',
          'mobile'   => 'fa-mobile-screen',
          'desktop'  => 'fa-desktop',
          'branding' => 'fa-certificate',
          'logo'     => 'fa-signature',
          'photo'    => 'fa-camera',
          'other'    => 'fa-folder-open'
        ];
        $phIcon  = $phIcons[$cat] ?? 'fa-folder-open';
      ?>
      <div class="project-card reveal"
           data-pcat="<?= htmlspecialchars($p['category']) ?>"
           data-title="<?= htmlspecialchars(strtolower($p['title'])) ?>"
           data-tech="<?= htmlspecialchars(strtolower($p['tech_stack'] ?? '')) ?>"
           data-created="<?= strtotime($p['created_at']) ?>"
           data-featured="<?= $p['is_featured'] ? '1' : '0' ?>"
           data-pid="<?= (int)$p['id'] ?>">

        <!-- Cover -->
        <div class="project-cover">
          <?php if (!empty($coverImg)): ?>
            <img src="<?= htmlspecialchars($coverImg) ?>"
                 alt="<?= htmlspecialchars($p['title']) ?>"
                 class="project-cover-img" loading="lazy"
                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex'"/>
            <div class="project-placeholder auto-placeholder fallback-ph" style="display:none;--ph-bg:<?= $phGradient ?>">
              <i class="fa-solid <?= $phIcon ?>"></i>
              <span><?= htmlspecialchars($p['title']) ?></span>
            </div>
          <?php elseif (!empty($localVideo)): ?>
            <video class="project-auto-cover" src="<?= htmlspecialchars($localVideo) ?>"
                   muted playsinline preload="metadata"></video>
          <?php else: ?>
            <div class="project-placeholder auto-placeholder" style="--ph-bg:<?= $phGradient ?>">
              <i class="fa-solid <?= $phIcon ?>"></i>
              <span><?= htmlspecialchars($p['title']) ?></span>
            </div>
          <?php endif; ?>

          <?php if (!empty($localVideo)): ?>
          <video class="project-hover-video" src="<?= htmlspecialchars($localVideo) ?>"
                 muted loop playsinline preload="none"></video>
          <?php endif; ?>

          <!-- Badges -->
          <div class="project-badges">
            <?php if ($p['is_featured']): ?>
            <span class="proj-badge proj-badge-featured"><i class="fa-solid fa-star"></i> Featured</span>
            <?php endif; ?>
            <span class="proj-badge proj-badge-type" style="--bc1:<?= $bc1 ?>;--bc2:<?= $bc2 ?>">
              <i class="fa-solid <?= $bicon ?>"></i> <?= $blabel ?>
            </span>
          </div>

          <!-- Hover overlay with quick links -->
          <div class="project-overlay">
            <div class="proj-quick-links">
              <?php if (!empty($p['demo_url'])): ?>
              <a href="<?= htmlspecialchars($p['demo_url']) ?>" target="_blank" class="pql-btn" title="Live Demo">
                <i class="fa-solid fa-arrow-up-right-from-square"></i>
              </a>
              <?php endif; ?>
              <?php if (!empty($p['github_url'])): ?>
              <a href="<?= htmlspecialchars($p['github_url']) ?>" target="_blank" class="pql-btn" title="GitHub">
                <i class="fa-brands fa-github"></i>
              </a>
              <?php endif; ?>
              <?php if (!empty($p['video_url'])): ?>
              <a href="<?= htmlspecialchars($p['video_url']) ?>" target="_blank" class="pql-btn" title="Watch">
                <i class="fa-solid fa-play"></i>
              </a>
              <?php endif; ?>
              <button class="pql-btn pql-detail"
                      data-pid="<?= (int)$p['id'] ?>"
                      title="View Details">
                <i class="fa-solid fa-expand"></i>
              </button>
            </div>
          </div>
        </div>

        <!-- Body -->
        <div class="project-body">
          <h3 class="proj-title"><?= htmlspecialchars($p['title']) ?></h3>
          <p class="proj-desc"><?= htmlspecialchars(strip_tags(mb_substr($p['description'], 0, 110))) ?><?= mb_strlen(strip_tags($p['description'])) > 110 ? '…' : '' ?></p>

          <?php if (!empty($p['tech_stack'])): ?>
          <div class="tech-tags">
            <?php foreach (array_slice(explode(',', $p['tech_stack']), 0, 4) as $tech): ?>
            <span><?= htmlspecialchars(trim($tech)) ?></span>
            <?php endforeach; ?>
            <?php $techCount = count(explode(',', $p['tech_stack'])); if ($techCount > 4): ?>
            <span class="tech-more">+<?= $techCount - 4 ?></span>
            <?php endif; ?>
          </div>
          <?php endif; ?>

          <!-- Action buttons — context-aware per category -->
          <div class="project-action-btns">
            <?php
            // Determine primary action — smart logic per category
            $hasDemo   = !empty($p['demo_url']);
            $hasVideo  = !empty($p['video_url']);
            $hasFile   = !empty($p['file_path']);
            $hasGithub = !empty($p['github_url']);
            $hasImg    = !empty($coverImg);
            $isDesign  = in_array($cat, ['design','graphics','poster','logo','branding','photo']);
            $isVideo   = ($cat === 'video');
            $isWeb     = ($cat === 'web');
            ?>

            <?php if ($isVideo && $hasVideo): ?>
              <a href="<?= htmlspecialchars($p['video_url']) ?>" target="_blank" class="proj-action-btn primary">
                <i class="fa-solid fa-play"></i> Watch Video
              </a>
            <?php elseif ($isWeb && $hasDemo): ?>
              <a href="<?= htmlspecialchars($p['demo_url']) ?>" target="_blank" class="proj-action-btn primary">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Live Demo
              </a>
            <?php elseif ($isDesign && $hasImg): ?>
              <button class="proj-action-btn primary view-design-btn"
                      data-img="<?= htmlspecialchars($coverImg) ?>"
                      data-title="<?= htmlspecialchars($p['title']) ?>">
                <i class="fa-solid fa-eye"></i> Preview
              </button>
            <?php elseif ($hasDemo): ?>
              <a href="<?= htmlspecialchars($p['demo_url']) ?>" target="_blank" class="proj-action-btn primary">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Open
              </a>
            <?php elseif ($hasVideo): ?>
              <a href="<?= htmlspecialchars($p['video_url']) ?>" target="_blank" class="proj-action-btn primary">
                <i class="fa-solid fa-play"></i> Watch
              </a>
            <?php elseif ($hasFile): ?>
              <a href="<?= htmlspecialchars($p['file_path']) ?>" download class="proj-action-btn primary">
                <i class="fa-solid fa-download"></i> Download
              </a>
            <?php else: ?>
              <span class="proj-no-link"><i class="fa-solid fa-clock"></i> Coming Soon</span>
            <?php endif; ?>

            <button class="proj-action-btn outline pql-detail" data-pid="<?= (int)$p['id'] ?>">
              <i class="fa-solid fa-circle-info"></i> Details
            </button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (empty($projects)): ?>
      <div class="empty-state">
        <i class="fa-solid fa-folder-open"></i>
        <p>Projects coming soon!</p>
      </div>
      <?php endif; ?>
    </div><!-- /#projectsGrid -->

  </div>
</section>

<!-- ═══════════════════ PROJECT DETAIL MODAL ══ -->
<div class="proj-modal-overlay" id="projModal" role="dialog" aria-modal="true" aria-label="Project details">
  <div class="proj-modal-inner">
    <button class="proj-modal-close" id="projModalClose" aria-label="Close">
      <i class="fa-solid fa-xmark"></i>
    </button>
    <div class="proj-modal-content" id="projModalContent">
      <!-- filled by JS -->
    </div>
  </div>
</div>

<!-- Hidden JSON data for all projects — read by JS modal -->
<script id="projectsData" type="application/json">
<?php
$projData = [];
foreach ($projects as $p) {
  $projData[] = [
    'id'          => (int)$p['id'],
    'title'       => $p['title'],
    'category'    => $p['category'],
    'description' => $p['description'],
    'tech_stack'  => $p['tech_stack'] ?? '',
    'cover_image' => $p['cover_image'] ?? '',
    'demo_url'    => $p['demo_url'] ?? '',
    'github_url'  => $p['github_url'] ?? '',
    'video_url'   => $p['video_url'] ?? '',
    'file_path'   => $p['file_path'] ?? '',
    'is_featured' => (bool)$p['is_featured'],
    'created_at'  => $p['created_at'],
  ];
}
echo json_encode($projData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP);
?>
</script>

<!-- wave: projects → reviews -->
<div class="wave-divider" aria-hidden="true">
  <svg viewBox="0 0 1440 100" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M0,50 C300,5 600,95 900,45 C1100,10 1300,75 1440,50 L1440,100 L0,100 Z" fill="var(--bg-reviews)" opacity="0.35"/>
    <path d="M0,70 C200,110 480,25 720,70 C960,115 1200,35 1440,65 L1440,100 L0,100 Z" fill="var(--bg-reviews)"/>
  </svg>
</div>

<!-- ═══════════════════════════════════════════ REVIEWS ══ -->
<section id="reviews">
  <div class="container">
    <div class="section-header reveal">
      <p class="section-label">Testimonials</p>
      <h2 class="section-title">What People <span>Say</span></h2>
      <p class="section-desc">Real feedback from real people I've worked with.</p>
    </div>

    <?php if (!empty($reviews)): ?>
    <!-- Skeleton review cards -->
    <div class="reviews-grid sk-reviews-grid" id="skReviewsGrid" aria-hidden="true">
      <?php for ($i = 0; $i < 3; $i++): ?>
      <div class="sk-review-card">
        <div class="sk-box sk-rv-quote"></div>
        <div class="sk-box sk-rv-line"></div>
        <div class="sk-box sk-rv-line"></div>
        <div class="sk-box sk-rv-line sk-rv-short"></div>
        <div class="sk-rv-footer">
          <div class="sk-box sk-rv-avatar"></div>
          <div class="sk-rv-info">
            <div class="sk-box sk-rv-name"></div>
            <div class="sk-box sk-rv-role"></div>
          </div>
        </div>
      </div>
      <?php endfor; ?>
    </div>

    <!-- Luxury card grid -->
    <div class="reviews-grid" id="reviewsGrid" style="display:none">
      <?php foreach ($reviews as $i => $r):
        $colors = [['#d4a853','#f0c878','212,168,83'],['#0ecb81','#34d399','14,203,129'],['#3b82f6','#60a5fa','59,130,246'],['#ec4899','#f472b6','236,72,153']];
        [$c1,$c2,$rgb] = $colors[$i % count($colors)];
      ?>
      <div class="rv-card reveal" style="--c1:<?= $c1 ?>;--c2:<?= $c2 ?>;--rgb:<?= $rgb ?>">
        <!-- Big decorative quote mark -->
        <div class="rv-quote-mark">"</div>
        <!-- Stars -->
        <div class="rv-stars">
          <?php for ($j=0;$j<5;$j++): ?>
          <i class="fa-<?= $j < (int)$r['rating'] ? 'solid' : 'regular' ?> fa-star <?= $j < (int)$r['rating'] ? 'filled' : '' ?>"></i>
          <?php endfor; ?>
        </div>
        <!-- Text -->
        <p class="rv-text"><?= htmlspecialchars($r['review_text']) ?></p>
        <!-- Author -->
        <div class="rv-author">
          <div class="rv-avatar">
            <?php if (!empty($r['reviewer_avatar'])): ?>
            <img src="<?= htmlspecialchars($r['reviewer_avatar']) ?>" alt="<?= htmlspecialchars($r['reviewer_name']) ?>" loading="lazy"/>
            <?php else: ?>
            <div class="rv-initials" style="background:linear-gradient(135deg,var(--c1),var(--c2))">
              <?= strtoupper(mb_substr($r['reviewer_name'],0,1)) ?>
            </div>
            <?php endif; ?>
          </div>
          <div class="rv-info">
            <strong><?= htmlspecialchars($r['reviewer_name']) ?></strong>
            <?php if (!empty($r['reviewer_role'])): ?>
            <span><?= htmlspecialchars($r['reviewer_role']) ?></span>
            <?php endif; ?>
          </div>
        </div>
        <!-- Card glow -->
        <div class="rv-glow"></div>
        <!-- Shine -->
        <div class="rv-shine"></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="rv-empty reveal">
      <i class="fa-regular fa-comment-dots"></i>
      <p>No reviews yet — be the first!</p>
    </div>
    <?php endif; ?>

    <!-- Leave a Review -->
    <div class="leave-review reveal">
      <div class="lr-header">
        <div class="lr-icon"><i class="fa-solid fa-pen-to-square"></i></div>
        <div>
          <h3>Leave a Review</h3>
          <p>Your honest feedback means a lot.</p>
        </div>
      </div>
      <form id="reviewForm" class="review-form">
        <?= csrfField() ?>
        <div class="form-row">
          <div class="form-group floating">
            <input type="text" name="name" id="rvname" placeholder=" " required/>
            <label for="rvname">Your Name *</label>
          </div>
          <div class="form-group floating">
            <input type="email" name="email" id="rvemail" placeholder=" "/>
            <label for="rvemail">Email (optional)</label>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group floating">
            <input type="text" name="role" id="rvrole" placeholder=" "/>
            <label for="rvrole">Your Role (e.g. Client)</label>
          </div>
          <div class="form-group rating-group">
            <label>Rating</label>
            <div class="star-rating" id="starRating">
              <?php for($si=1;$si<=5;$si++): ?>
              <i class="fa-solid fa-star" data-val="<?= $si ?>"></i>
              <?php endfor; ?>
            </div>
            <input type="hidden" name="rating" id="ratingInput" value="5"/>
          </div>
        </div>
        <div class="form-group floating">
          <textarea name="review" id="rvtext" rows="4" placeholder=" " required></textarea>
          <label for="rvtext">Your Review *</label>
        </div>
        <button type="submit" class="btn-primary">
          <span>Submit Review</span>
          <i class="fa-solid fa-paper-plane"></i>
        </button>
        <div class="form-msg" id="reviewMsg"></div>
      </form>
    </div>
  </div>
</section>

<!-- wave: reviews → contact -->
<div class="wave-divider" aria-hidden="true">
  <svg viewBox="0 0 1440 100" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
    <path d="M0,55 C180,10 400,90 680,48 C880,20 1100,80 1440,45 L1440,100 L0,100 Z" fill="var(--bg-contact)" opacity="0.4"/>
    <path d="M0,72 C360,40 600,100 840,65 C1080,30 1280,85 1440,68 L1440,100 L0,100 Z" fill="var(--bg-contact)"/>
  </svg>
</div>

<!-- ═══════════════════════════════════════════ CONTACT ══ -->
<section id="contact">
  <div class="container">
    <div class="section-header reveal">
      <p class="section-label">Get In Touch</p>
      <h2 class="section-title">Let's <span>Connect</span></h2>
      <p class="section-desc"><?= s($s,'contact_desc','Have a project in mind or need a service? I respond within 24 hours.') ?></p>
    </div>
    <div class="contact-grid">

      <div class="contact-info reveal-left">
        <p class="contact-desc"><?= s($s,'contact_desc','Feel free to reach out for projects, collaborations, or just to say hi.') ?></p>

        <div class="contact-items">
          <?php if (!empty($s['phone'])): ?>
          <a href="tel:<?= s($s,'phone') ?>" class="contact-item">
            <div class="ci-icon"><i class="fa-solid fa-phone"></i></div>
            <div><strong>Phone</strong><span><?= s($s,'phone') ?></span></div>
          </a>
          <?php endif; ?>
          <?php if (!empty($s['email'])): ?>
          <div class="contact-item contact-item-copy" id="copyEmailWrap">
            <div class="ci-icon"><i class="fa-solid fa-envelope"></i></div>
            <div style="flex:1"><strong>Email</strong><span id="emailText"><?= s($s,'email') ?></span></div>
            <button class="copy-btn" id="copyEmailBtn" aria-label="Copy email" title="Copy email">
              <i class="fa-regular fa-copy" id="copyIcon"></i>
            </button>
          </div>
          <?php endif; ?>
          <?php if (!empty($s['location'])): ?>
          <div class="contact-item">
            <div class="ci-icon"><i class="fa-solid fa-location-dot"></i></div>
            <div><strong>Location</strong><span><?= s($s,'location') ?></span></div>
          </div>
          <?php endif; ?>
        </div>

        <div class="contact-socials">
          <?php
          foreach ($social_links as $key => [$icon, $label, $color]):
            if (empty($s[$key])) continue;
          ?>
          <a href="<?= s($s,$key) ?>" target="_blank" class="social-btn <?= $key ?>" style="--brand:#<?= $color ?>">
            <i class="fa-brands <?= $icon ?>"></i>
            <span><?= $label ?></span>
          </a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="contact-form-wrap reveal-right">
        <form id="contactForm" class="contact-form">
          <?= csrfField() ?>
          <div class="form-row">
            <div class="form-group floating">
              <input type="text" name="name" id="cname" placeholder=" " required/>
              <label for="cname">Full Name *</label>
            </div>
            <div class="form-group floating">
              <input type="email" name="email" id="cemail" placeholder=" " required/>
              <label for="cemail">Email Address *</label>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group floating">
              <input type="tel" name="phone" id="cphone" placeholder=" "/>
              <label for="cphone">Phone Number</label>
            </div>
            <div class="form-group">
              <select name="service" id="cservice">
                <option value="" disabled selected>Service Needed</option>
                <?php
                // Build service options from project categories + fixed services
                $services = [
                  'web'    => 'Web Development',
                  'phone'  => 'Phone Repair',
                  'video'  => 'Video Editing',
                  'design' => 'Graphic Design',
                ];
                // Add any extra project categories not already listed
                foreach ($project_cats as $cat) {
                  if (!isset($services[$cat])) {
                    $services[$cat] = ucfirst($cat);
                  }
                }
                $services['other'] = 'Other';
                foreach ($services as $val => $label):
                ?>
                <option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group floating">
            <input type="text" name="subject" id="csubject" placeholder=" "/>
            <label for="csubject">Subject</label>
          </div>
          <div class="form-group floating">
            <textarea name="message" id="cmessage" rows="5" placeholder=" " required></textarea>
            <label for="cmessage">Your Message *</label>
          </div>
          <button type="submit" class="btn-primary btn-full">
            <span>Send Message</span>
            <i class="fa-solid fa-paper-plane"></i>
          </button>
          <div class="form-msg" id="contactMsg"></div>
        </form>
      </div>

    </div>
  </div>
</section>

<!-- ═══════════════════════════════════════════ FOOTER ══ -->
<footer id="footer">
  <!-- CTA strip above footer -->
  <div class="footer-cta-strip">
    <div class="container">
      <div class="fcs-inner">
        <div>
          <h3>Ready to work together?</h3>
          <p>Let's build something great — from websites to phone repair.</p>
        </div>
        <a href="#contact" class="btn-primary fcs-btn">
          <span>Start a Project</span>
          <i class="fa-solid fa-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>

  <div class="footer-main">
    <div class="container">
      <div class="footer-grid">

        <!-- Brand -->
        <div class="footer-brand">
          <a href="#hero" class="nav-logo footer-logo">
            <div class="nav-logo-img-wrap">
              <img src="<?= htmlspecialchars($profileImg) ?>" alt="<?= s($s,'site_name') ?>" class="nav-logo-img" loading="lazy"/>
            </div>
            <span class="nav-logo-text"><?= s($s,'site_name') ?></span>
          </a>
          <p class="footer-tagline"><?= s($s,'tagline') ?></p>
          <div class="footer-socials">
            <?php foreach ($social_links as $key => [$icon, $label, $color]):
              if (empty($s[$key])) continue; ?>
            <a href="<?= s($s,$key) ?>" target="_blank" aria-label="<?= $label ?>" class="fsocial <?= $key ?>">
              <i class="fa-brands <?= $icon ?>"></i>
            </a>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Quick links -->
        <div class="footer-col">
          <h4 class="footer-col-title">Navigate</h4>
          <ul class="footer-links">
            <li><a href="#about"><i class="fa-solid fa-chevron-right"></i>About</a></li>
            <li><a href="#services"><i class="fa-solid fa-chevron-right"></i>Services</a></li>
            <li><a href="#timeline"><i class="fa-solid fa-chevron-right"></i>Journey</a></li>
            <li><a href="#skills"><i class="fa-solid fa-chevron-right"></i>Skills</a></li>
            <li><a href="#projects"><i class="fa-solid fa-chevron-right"></i>Projects</a></li>
            <li><a href="#reviews"><i class="fa-solid fa-chevron-right"></i>Reviews</a></li>
            <li><a href="#contact"><i class="fa-solid fa-chevron-right"></i>Contact</a></li>
          </ul>
        </div>

        <!-- Services -->
        <div class="footer-col">
          <h4 class="footer-col-title">Services</h4>
          <ul class="footer-links">
            <li><a href="#services"><i class="fa-solid fa-code"></i>Web Development</a></li>
            <li><a href="#services"><i class="fa-solid fa-film"></i>Video Editing</a></li>
            <li><a href="#services"><i class="fa-solid fa-pen-nib"></i>Graphic Design</a></li>
            <li><a href="#services"><i class="fa-solid fa-mobile-screen"></i>Phone Repair</a></li>
          </ul>
        </div>

        <!-- Contact -->
        <div class="footer-col">
          <h4 class="footer-col-title">Contact</h4>
          <ul class="footer-contact-list">
            <?php if (!empty($s['email'])): ?>
            <li><i class="fa-solid fa-envelope"></i><a href="mailto:<?= s($s,'email') ?>"><?= s($s,'email') ?></a></li>
            <?php endif; ?>
            <?php if (!empty($s['phone'])): ?>
            <li><i class="fa-solid fa-phone"></i><a href="tel:<?= s($s,'phone') ?>"><?= s($s,'phone') ?></a></li>
            <?php endif; ?>
            <?php if (!empty($s['location'])): ?>
            <li><i class="fa-solid fa-location-dot"></i><span><?= s($s,'location') ?></span></li>
            <?php endif; ?>
          </ul>
        </div>

      </div>

      <!-- Bottom bar -->
      <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> <strong><?= s($s,'site_name') ?></strong>. All rights reserved.</p>
        <p class="footer-note"><?= s($s,'footer_note','Built with ❤️ in Bahir Dar, Ethiopia') ?></p>
      </div>
    </div>
  </div>
</footer>

<!-- BACK TO TOP -->
<button class="back-top" id="backTop" aria-label="Back to top">
  <i class="fa-solid fa-arrow-up"></i>
</button>

<!-- ═══════════════════════════════════════ DESIGN LIGHTBOX ══ -->
<div class="lightbox-overlay" id="designLightbox">
  <button class="lightbox-close" id="lightboxClose"><i class="fa-solid fa-xmark"></i></button>
  <div class="lightbox-inner">
    <img src="" alt="" id="lightboxImg" class="lightbox-img"/>
    <p class="lightbox-title" id="lightboxTitle"></p>
  </div>
</div>

<script src="js/main.js?v=10" defer></script>
</body>
</html>

