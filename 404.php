<?php
require_once __DIR__ . '/php/config.php';
$s = getSettings();
// s() helper is defined in config.php
$profileImg = !empty($s['profile_image']) ? $s['profile_image'] : 'images/profile/hero-profile.jpg';
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>404 — Page Not Found | <?= s($s,'site_name','Portfolio') ?></title>
  <link rel="stylesheet" href="css/style.css?v=10"/>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Syne:wght@700;800&display=swap&display=swap" rel="stylesheet" media="print" onload="this.media='all'"/>
  <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Syne:wght@700;800&display=swap" rel="stylesheet"/></noscript>
  <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" as="style" onload="this.rel='stylesheet'"/>
  <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/></noscript>
  <script>if(localStorage.getItem('theme')==='light')document.documentElement.classList.add('light-mode');</script>
  <style>
    .err-page{
      min-height:100vh;display:flex;flex-direction:column;
      align-items:center;justify-content:center;
      background:var(--bg-hero);position:relative;overflow:hidden;
      padding:2rem;text-align:center;
    }
    .err-glow{
      position:absolute;width:600px;height:600px;border-radius:50%;
      background:radial-gradient(circle,rgba(106,191,75,0.1) 0%,transparent 70%);
      filter:blur(80px);top:50%;left:50%;transform:translate(-50%,-50%);
      pointer-events:none;animation:errGlow 5s ease-in-out infinite;
    }
    @keyframes errGlow{0%,100%{opacity:0.5;}50%{opacity:1;}}
    .err-num{
      font-family:'Syne',sans-serif;font-size:clamp(8rem,20vw,14rem);
      font-weight:900;line-height:1;
      background:linear-gradient(135deg,var(--gold),#ec4899,#3b82f6);
      background-size:200% auto;
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;
      animation:numShift 4s ease infinite;margin-bottom:0;
    }
    @keyframes numShift{0%{background-position:0%}50%{background-position:100%}100%{background-position:0%}}
    .err-icon{
      font-size:3rem;margin-bottom:1.5rem;
      background:linear-gradient(135deg,var(--gold),var(--emerald));
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;
    }
    .err-title{
      font-family:'Syne',sans-serif;font-size:clamp(1.5rem,4vw,2.5rem);
      font-weight:800;color:#fff;margin-bottom:1rem;
    }
    .err-desc{color:rgba(200,216,200,0.7);font-size:1rem;max-width:480px;line-height:1.8;margin-bottom:2.5rem;}
    .err-btns{display:flex;gap:1rem;flex-wrap:wrap;justify-content:center;}
    .err-back{
      display:inline-flex;align-items:center;gap:0.6rem;
      padding:0.85rem 2rem;border-radius:50px;font-size:0.9rem;font-weight:700;
      background:linear-gradient(135deg,#ec4899,#db2777);color:#fff;
      box-shadow:0 4px 20px rgba(236,72,153,0.4);
      text-decoration:none;transition:all 0.3s ease;
    }
    .err-back:hover{transform:translateY(-3px);box-shadow:0 8px 30px rgba(236,72,153,0.6);}
    .err-home{
      display:inline-flex;align-items:center;gap:0.6rem;
      padding:0.85rem 2rem;border-radius:50px;font-size:0.9rem;font-weight:600;
      border:2px solid rgba(255,255,255,0.3);color:#fff;
      text-decoration:none;transition:all 0.3s ease;
      background:rgba(255,255,255,0.05);backdrop-filter:blur(8px);
    }
    .err-home:hover{border-color:var(--gold);color:var(--gold);transform:translateY(-3px);}
    .err-grid{
      position:absolute;inset:0;
      background-image:linear-gradient(rgba(106,191,75,0.03) 1px,transparent 1px),
                       linear-gradient(90deg,rgba(106,191,75,0.03) 1px,transparent 1px);
      background-size:60px 60px;pointer-events:none;
    }
  </style>
</head>
<body>
<div class="err-page">
  <div class="err-grid"></div>
  <div class="err-glow"></div>
  <div style="position:relative;z-index:2">
    <p class="err-num">404</p>
    <i class="fa-solid fa-compass-drafting err-icon"></i>
    <h1 class="err-title">Page Not Found</h1>
    <p class="err-desc">
      The page you're looking for doesn't exist or has been moved.
      Let's get you back on track.
    </p>
    <div class="err-btns">
      <a href="javascript:history.back()" class="err-back">
        <i class="fa-solid fa-arrow-left"></i> Go Back
      </a>
      <a href="index.php" class="err-home">
        <i class="fa-solid fa-house"></i> Home
      </a>
    </div>
  </div>
</div>
</body>
</html>
