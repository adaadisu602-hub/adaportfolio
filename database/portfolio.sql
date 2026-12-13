
CREATE TABLE IF NOT EXISTS admin_users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  username   VARCHAR(100) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  full_name  VARCHAR(150),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);



-- ============================================================
--  PROJECTS
-- ============================================================
CREATE TABLE IF NOT EXISTS projects (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  description TEXT,
  category    VARCHAR(50)  DEFAULT 'web',
  tech_stack  VARCHAR(255),
  cover_image VARCHAR(255),
  demo_url    VARCHAR(255),
  github_url  VARCHAR(255),
  video_url   VARCHAR(255),
  file_path   VARCHAR(255),
  is_featured TINYINT(1)   DEFAULT 0,
  is_visible  TINYINT(1)   DEFAULT 1,
  sort_order  INT          DEFAULT 0,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
--  MESSAGES (Contact Inbox)
-- ============================================================
CREATE TABLE IF NOT EXISTS messages (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  sender_name  VARCHAR(150) NOT NULL,
  sender_email VARCHAR(150) NOT NULL,
  sender_phone VARCHAR(50),
  subject      VARCHAR(255),
  message      TEXT NOT NULL,
  service_type VARCHAR(100),
  is_read      TINYINT(1)   DEFAULT 0,
  is_replied   TINYINT(1)   DEFAULT 0,
  reply_text   TEXT,
  replied_at   TIMESTAMP    NULL,
  ip_address   VARCHAR(50),
  created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
--  REVIEWS / TESTIMONIALS
--  is_approved=0 by default — admin must approve before display
-- ============================================================
CREATE TABLE IF NOT EXISTS reviews (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  reviewer_name   VARCHAR(150) NOT NULL,
  reviewer_email  VARCHAR(150),
  reviewer_role   VARCHAR(100),
  reviewer_avatar VARCHAR(255),
  rating          INT          DEFAULT 5,
  review_text     TEXT         NOT NULL,
  is_approved     TINYINT(1)   DEFAULT 0,
  is_visible      TINYINT(1)   DEFAULT 0,
  created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
--  SKILLS
-- ============================================================
CREATE TABLE IF NOT EXISTS skills (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  category   VARCHAR(50)  DEFAULT 'technical',
  level      INT          DEFAULT 50,
  icon       VARCHAR(100),
  sort_order INT          DEFAULT 0,
  is_visible TINYINT(1)   DEFAULT 1
);

INSERT IGNORE INTO skills (name, category, level, icon, sort_order) VALUES
('HTML5',                     'frontend',  75, 'devicon-html5-plain colored',       1),
('CSS3',                      'frontend',  75, 'devicon-css3-plain colored',        2),
('JavaScript',                'frontend',  55, 'devicon-javascript-plain colored',  3),
('PHP',                       'backend',   45, 'devicon-php-plain colored',         4),
('MySQL',                     'backend',   50, 'devicon-mysql-plain colored',       5),
('Video Editing',             'creative',  60, 'fa-film',                           6),
('Graphic Design',            'creative',  55, 'fa-pen-nib',                        7),
('Phone Repair & Maintenance','technical', 85, 'fa-mobile-screen',                  8),
('Problem Solving',           'soft',      80, 'fa-lightbulb',                      9);

-- ============================================================
--  SITE SETTINGS
--  NOTE: projects, reviews, skills counts are computed live
--        from the DB — no need to store them here.
-- ============================================================
CREATE TABLE IF NOT EXISTS site_settings (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  setting_key   VARCHAR(100) NOT NULL UNIQUE,
  setting_value TEXT,
  updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES
-- Identity
('site_name',          'Addisu Aschale'),
('tagline',            'Building the Future, One Line at a Time'),
('hero_subtitle',      'Computer Engineering Student|Frontend Developer|Phone Technician|Video Editor|Graphic Designer'),
('about_text',         'I am Addisu Aschale, a Computer Engineering student at Bahir Dar Institute of Technology (BiT). I am passionate about building web applications, creating digital content, and solving real-world problems through technology. I also specialize in phone maintenance and repair, holding a professional certificate in the field.'),
('availability_badge', 'Available for Projects'),

-- Stats (only years_experience is manual; others are counted from DB)
('years_experience',   '2'),

-- Contact & Location
('location',           'Bahir Dar, Ethiopia'),
('phone',              '+2519yourphone'),
('email',              'youremail@gmail.com'),
('contact_desc',       'Have a project, need a website, want phone repair, or just want to say hi? I am always open to new opportunities.'),

-- Social links
('telegram',           'https://t.me/yourusername'),
('facebook',           ''),
('instagram',          'https://instagram.com/p_b21a27'),
('twitter',            ''),
('tiktok',             ''),
('youtube',            'https://youtube.com/@ethiomantube'),
('github',             ''),
('linkedin',           'https://linkedin.com/in/adisu-aschale'),

-- Files
('cv_file',            ''),
('profile_image',      ''),

-- Footer
('footer_note',        'Built with heart in Bahir Dar, Ethiopia'),

-- About section highlights (4 items, leave title empty to hide)
('highlight_1_title',  'Computer Engineering'),
('highlight_1_sub',    'Bahir Dar Institute of Technology'),
('highlight_1_icon',   'fa-graduation-cap'),
('highlight_2_title',  'Phone Maintenance'),
('highlight_2_sub',    'Certified Professional Technician'),
('highlight_2_icon',   'fa-mobile-screen'),
('highlight_3_title',  'Frontend Developer'),
('highlight_3_sub',    'HTML · CSS · JavaScript · PHP'),
('highlight_3_icon',   'fa-code'),
('highlight_4_title',  'Creative Skills'),
('highlight_4_sub',    'Video Editing · Graphic Design'),
('highlight_4_icon',   'fa-film'),

-- About image badge
('about_badge_icon',   'fa-certificate'),
('about_badge_text',   'Certified Technician'),

-- New settings added during development
('hero_image',         ''),
('availability_status','open'),
('working_on_text',    '');

-- ============================================================
--  NOTIFICATIONS LOG
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  type         VARCHAR(50)  NOT NULL,
  reference_id INT,
  title        VARCHAR(255),
  body         TEXT,
  is_read      TINYINT(1)   DEFAULT 0,
  created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
--  RATE LIMITS (brute-force / spam protection)
-- ============================================================
CREATE TABLE IF NOT EXISTS rate_limits (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  action_key VARCHAR(200) NOT NULL UNIQUE,
  attempts   INT          DEFAULT 1,
  expires_at DATETIME     NOT NULL,
  INDEX idx_action_key (action_key),
  INDEX idx_expires (expires_at)
);
