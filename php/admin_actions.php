<?php
require_once __DIR__ . '/config.php';
// Session is started by config.php — no need to call session_start() here.
header('Content-Type: application/json');
requireAdmin();
// Verify CSRF token for all mutating (POST) requests.
// GET-only actions (get_messages, get_reviews, etc.) are read-only and safe to skip.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
}

$db = getDB();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Whitelist mapping of allowed MIME types to their corresponding extensions
define('MIME_TO_EXTENSIONS', [
    'image/jpeg' => ['jpg', 'jpeg'],
    'image/png'  => ['png'],
    'image/webp' => ['webp'],
    'image/gif'  => ['gif'],
    'video/mp4'  => ['mp4'],
    'video/webm' => ['webm'],
    'video/ogg'  => ['ogg'],
    'application/pdf' => ['pdf'],
    'application/zip' => ['zip'],
    'application/x-zip-compressed' => ['zip']
]);

function getSafeExtension(string $clientFilename, string $realMime): string {
    $whitelist = MIME_TO_EXTENSIONS;
    if (!isset($whitelist[$realMime])) {
        return '';
    }
    $ext = strtolower(pathinfo($clientFilename, PATHINFO_EXTENSION));
    if (in_array($ext, $whitelist[$realMime], true)) {
        return $ext;
    }
    return '';
}

/**
 * Convert static images (JPEG, PNG, WebP) to optimized WebP format using GD.
 *
 * @param string $sourcePath Path to the source image file
 * @param string $destPath   Target destination path for WebP image
 * @param int    $quality    Compression quality (0-100)
 * @return bool              True on success, false on failure
 */
function convertToWebp(string $sourcePath, string $destPath, int $quality = 85): bool {
    $info = getimagesize($sourcePath);
    if (!$info) return false;
    $mime = $info['mime'];
    switch ($mime) {
        case 'image/jpeg':
            $img = imagecreatefromjpeg($sourcePath);
            break;
        case 'image/png':
            $img = imagecreatefrompng($sourcePath);
            if ($img) {
                imagepalettetotruecolor($img);
                imagealphablending($img, true);
                imagesavealpha($img, true);
            }
            break;
        case 'image/gif':
            $img = imagecreatefromgif($sourcePath);
            break;
        case 'image/webp':
            $img = imagecreatefromwebp($sourcePath);
            break;
        default:
            return false;
    }
    if (!$img) return false;
    $result = imagewebp($img, $destPath, $quality);
    imagedestroy($img);
    return $result;
}

/**
 * Safely upload a file with MIME type and extension whitelisting.
 * Outputs JSON error response and terminates script on failure.
 * Converts static images to WebP format if GD library supports it.
 *
 * @param array  $file         The $_FILES entry
 * @param array  $allowedMimes Whitelisted MIME types
 * @param string $targetSubDir Subfolder name inside uploads/
 * @param string $prefix       Prefix to start the filename with
 * @param int    $maxSize      Maximum allowed file size in bytes
 * @param string $typeErrorMsg Custom error message for invalid MIME types
 * @return string              The saved relative file path to store in database
 */
function uploadFile(array $file, array $allowedMimes, string $targetSubDir, string $prefix, int $maxSize = MAX_FILE_SIZE, string $typeErrorMsg = 'Invalid file type.'): string {
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return '';
    }

    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($file['tmp_name']);

    if (!in_array($realMime, $allowedMimes, true)) {
        jsonResponse(false, $typeErrorMsg);
    }

    if ($file['size'] > $maxSize) {
        jsonResponse(false, 'File is too large.');
    }

    $ext = getSafeExtension($file['name'], $realMime);
    if (!$ext) {
        jsonResponse(false, 'Invalid file extension for the detected file type.');
    }

    // Convert images to optimized WebP format (except animated GIFs)
    $isImage = str_starts_with($realMime, 'image/') && $realMime !== 'image/gif';
    $outputExt = $isImage && function_exists('imagewebp') ? 'webp' : $ext;

    // Generate unique name
    if (str_ends_with($prefix, '_')) {
        $filename = $prefix . time() . '.' . $outputExt;
    } else {
        $filename = $prefix . '_' . time() . '_' . rand(100, 999) . '.' . $outputExt;
    }

    $destDir = __DIR__ . '/../uploads/' . $targetSubDir . '/';
    $destFile = $destDir . $filename;

    if ($isImage && function_exists('imagewebp')) {
        if (convertToWebp($file['tmp_name'], $destFile)) {
            return 'uploads/' . $targetSubDir . '/' . $filename;
        }
    }

    if (move_uploaded_file($file['tmp_name'], $destFile)) {
        return 'uploads/' . $targetSubDir . '/' . $filename;
    }

    jsonResponse(false, 'Failed to save uploaded file.');
}

try {
    switch ($action) {

        // ---- MESSAGES ----
        case 'get_messages':
            $filter = $_GET['filter'] ?? 'all';
            $sql = "SELECT * FROM messages";
            if ($filter === 'unread') $sql .= " WHERE is_read=0";
            elseif ($filter === 'replied') $sql .= " WHERE is_replied=1";
            $sql .= " ORDER BY created_at DESC";
            $stmt = $db->query($sql);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) $r['time_ago'] = timeAgo($r['created_at']);
            echo json_encode(['success' => true, 'data' => $rows]);
            break;

        case 'get_message':
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $db->prepare("SELECT * FROM messages WHERE id=?");
            $stmt->execute([$id]);
            $msg = $stmt->fetch();
            if ($msg) {
                $db->prepare("UPDATE messages SET is_read=1 WHERE id=?")->execute([$id]);
                $db->prepare("UPDATE notifications SET is_read=1 WHERE type='message' AND reference_id=?")->execute([$id]);
                $msg['time_ago'] = timeAgo($msg['created_at']);
                echo json_encode(['success' => true, 'data' => $msg]);
            } else {
                jsonResponse(false, 'Message not found.');
            }
            break;

        case 'reply_message':
            $id    = (int)($_POST['id'] ?? 0);
            $reply = sanitize($_POST['reply'] ?? '');
            if (!$id || !$reply) jsonResponse(false, 'Missing data.');
            $stmt = $db->prepare("UPDATE messages SET reply_text=?, is_replied=1, replied_at=NOW() WHERE id=?");
            $stmt->execute([$reply, $id]);
            jsonResponse(true, 'Reply saved successfully.');
            break;

        case 'delete_message':
            $id = (int)($_POST['id'] ?? 0);
            $db->prepare("DELETE FROM messages WHERE id=?")->execute([$id]);
            $db->prepare("DELETE FROM notifications WHERE type='message' AND reference_id=?")->execute([$id]);
            jsonResponse(true, 'Message deleted.');
            break;

        case 'mark_read':
            $id = (int)($_POST['id'] ?? 0);
            $db->prepare("UPDATE messages SET is_read=1 WHERE id=?")->execute([$id]);
            jsonResponse(true, 'Marked as read.');
            break;

        // ---- REVIEWS ----
        case 'get_reviews':
            $filter = $_GET['filter'] ?? 'all';
            $sql = "SELECT * FROM reviews";
            if ($filter === 'pending') $sql .= " WHERE is_approved=0";
            elseif ($filter === 'approved') $sql .= " WHERE is_approved=1";
            $sql .= " ORDER BY created_at DESC";
            $stmt = $db->query($sql);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) $r['time_ago'] = timeAgo($r['created_at']);
            echo json_encode(['success' => true, 'data' => $rows]);
            break;

        case 'approve_review':
            $id = (int)($_POST['id'] ?? 0);
            $db->prepare("UPDATE reviews SET is_approved=1, is_visible=1 WHERE id=?")->execute([$id]);
            $db->prepare("UPDATE notifications SET is_read=1 WHERE type='review' AND reference_id=?")->execute([$id]);
            jsonResponse(true, 'Review approved and published.');
            break;

        case 'reject_review':
            $id = (int)($_POST['id'] ?? 0);
            $db->prepare("UPDATE reviews SET is_approved=0, is_visible=0 WHERE id=?")->execute([$id]);
            jsonResponse(true, 'Review rejected.');
            break;

        case 'delete_review':
            $id = (int)($_POST['id'] ?? 0);
            $db->prepare("DELETE FROM reviews WHERE id=?")->execute([$id]);
            jsonResponse(true, 'Review deleted.');
            break;

        // ---- PROJECTS ----
        case 'get_projects_admin':
            $stmt = $db->query("SELECT * FROM projects ORDER BY sort_order ASC, created_at DESC");
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) $r['time_ago'] = timeAgo($r['created_at']);
            echo json_encode(['success' => true, 'data' => $rows]);
            break;

        case 'save_project':
            $id          = (int)($_POST['id'] ?? 0);
            $title       = sanitize($_POST['title'] ?? '');
            $description = strip_tags(trim($_POST['description'] ?? ''), '<p><br><strong><b><em><i><u><s><ul><ol><li><a><blockquote><pre><code><span>');
            $category    = sanitize($_POST['category'] ?? 'web');
            $tech        = sanitize($_POST['tech_stack'] ?? '');
            $demo        = sanitize($_POST['demo_url'] ?? '');
            $github      = sanitize($_POST['github_url'] ?? '');
            $video       = sanitize($_POST['video_url'] ?? '');
            $featured    = (int)($_POST['is_featured'] ?? 0);
            $visible     = (int)($_POST['is_visible'] ?? 1);
            $sort        = (int)($_POST['sort_order'] ?? 0);

            if (!$title) jsonResponse(false, 'Title is required.');

            // Handle cover image upload
            $coverImage = sanitize($_POST['existing_cover'] ?? '');
            if (!empty($_FILES['cover_image']['name'])) {
                $coverImage = uploadFile($_FILES['cover_image'], ALLOWED_IMAGE_TYPES, 'projects', 'project', MAX_FILE_SIZE, 'Invalid image type.');
            }

            // Handle file upload
            $filePath = sanitize($_POST['existing_file'] ?? '');
            if (!empty($_FILES['project_file']['name'])) {
                $filePath = uploadFile($_FILES['project_file'], ALLOWED_FILE_TYPES, 'files', 'file', MAX_FILE_SIZE, 'Invalid file type. Only PDF and ZIP allowed.');
            }

            // Handle video upload
            if (!empty($_FILES['video_file']['name'])) {
                $video = uploadFile($_FILES['video_file'], ALLOWED_VIDEO_TYPES, 'projects', 'video', MAX_FILE_SIZE * 5, 'Invalid video type.');
            }

            if ($id > 0) {
                $stmt = $db->prepare("UPDATE projects SET title=?,description=?,category=?,tech_stack=?,cover_image=?,demo_url=?,github_url=?,video_url=?,file_path=?,is_featured=?,is_visible=?,sort_order=? WHERE id=?");
                $stmt->execute([$title,$description,$category,$tech,$coverImage,$demo,$github,$video,$filePath,$featured,$visible,$sort,$id]);
                jsonResponse(true, 'Project updated successfully.');
            } else {
                $stmt = $db->prepare("INSERT INTO projects (title,description,category,tech_stack,cover_image,demo_url,github_url,video_url,file_path,is_featured,is_visible,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$title,$description,$category,$tech,$coverImage,$demo,$github,$video,$filePath,$featured,$visible,$sort]);
                jsonResponse(true, 'Project added successfully.', ['id' => $db->lastInsertId()]);
            }
            break;

        case 'delete_project':
            $id = (int)($_POST['id'] ?? 0);
            $db->prepare("DELETE FROM projects WHERE id=?")->execute([$id]);
            jsonResponse(true, 'Project deleted.');
            break;

        case 'toggle_project':
            $id = (int)($_POST['id'] ?? 0);
            $db->prepare("UPDATE projects SET is_visible = 1 - is_visible WHERE id=?")->execute([$id]);
            jsonResponse(true, 'Project visibility toggled.');
            break;

        // ---- SETTINGS ----
        case 'save_settings':
            $allowed = ['site_name','tagline','hero_subtitle','about_text','location','phone','email',
                        'availability_badge','availability_status','footer_note','contact_desc',
                        'about_badge_icon','about_badge_text',
                        'highlight_1_title','highlight_1_sub','highlight_1_icon',
                        'highlight_2_title','highlight_2_sub','highlight_2_icon',
                        'highlight_3_title','highlight_3_sub','highlight_3_icon',
                        'highlight_4_title','highlight_4_sub','highlight_4_icon',
                        'telegram','facebook','instagram','twitter','tiktok','youtube','github','linkedin',
                        'years_experience','projects_count','clients_count','certificates_count',
                        'seo_title','seo_description','seo_keywords'];
            $stmt = $db->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
            foreach ($allowed as $key) {
                if (isset($_POST[$key])) {
                    $stmt->execute([$key, sanitize($_POST[$key])]);
                }
            }
            
            // Handle Password Change
            $new_pass = $_POST['new_password'] ?? '';
            $conf_pass = $_POST['confirm_password'] ?? '';
            if (!empty($new_pass)) {
                if ($new_pass !== $conf_pass) {
                    jsonResponse(false, 'Passwords do not match.');
                }
                if (strlen($new_pass) < 8) {
                    jsonResponse(false, 'Password must be at least 8 characters.');
                }
                $adminId = (int)($_SESSION['admin_id'] ?? 0);
                if (!$adminId) jsonResponse(false, 'Session expired. Please log in again.');
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $db->prepare("UPDATE admin_users SET password=? WHERE id=?")->execute([$hash, $adminId]);
            }
            // Handle CV upload — validate real MIME type and allow only PDF
            if (!empty($_FILES['cv_file']['name'])) {
                $cvPath = uploadFile($_FILES['cv_file'], ['application/pdf'], 'files', 'cv_addisu_', MAX_FILE_SIZE, 'CV must be a PDF file.');
                $db->prepare("INSERT INTO site_settings (setting_key,setting_value) VALUES ('cv_file',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)")->execute([$cvPath]);
            }
            // Handle profile image upload (About section)
            if (!empty($_FILES['profile_image']['name'])) {
                $profilePath = uploadFile($_FILES['profile_image'], ALLOWED_IMAGE_TYPES, 'images', 'profile', MAX_FILE_SIZE, 'Invalid image type.');
                $db->prepare("INSERT INTO site_settings (setting_key,setting_value) VALUES ('profile_image',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)")->execute([$profilePath]);
            }
            // Handle hero image upload (Hero section — separate from about photo)
            if (!empty($_FILES['hero_image']['name'])) {
                $heroPath = uploadFile($_FILES['hero_image'], ALLOWED_IMAGE_TYPES, 'images', 'hero', MAX_FILE_SIZE, 'Invalid image type.');
                $db->prepare("INSERT INTO site_settings (setting_key,setting_value) VALUES ('hero_image',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)")->execute([$heroPath]);
            }
            jsonResponse(true, 'Settings saved successfully.');
            break;

        // ---- SKILLS ----
        case 'save_skill':
            $id      = (int)($_POST['id'] ?? 0);
            $name    = sanitize($_POST['name'] ?? '');
            $cat     = sanitize($_POST['category'] ?? 'technical');
            $level   = (int)($_POST['level'] ?? 50);
            $icon    = sanitize($_POST['icon'] ?? '');
            $sort    = (int)($_POST['sort_order'] ?? 0);
            $visible = (int)($_POST['is_visible'] ?? 1);
            if (!$name) jsonResponse(false, 'Skill name required.');
            if ($id > 0) {
                $db->prepare("UPDATE skills SET name=?,category=?,level=?,icon=?,sort_order=?,is_visible=? WHERE id=?")->execute([$name,$cat,$level,$icon,$sort,$visible,$id]);
            } else {
                $db->prepare("INSERT INTO skills (name,category,level,icon,sort_order,is_visible) VALUES (?,?,?,?,?,?)")->execute([$name,$cat,$level,$icon,$sort,$visible]);
            }
            jsonResponse(true, 'Skill saved.');
            break;

        case 'delete_skill':
            $id = (int)($_POST['id'] ?? 0);
            $db->prepare("DELETE FROM skills WHERE id=?")->execute([$id]);
            jsonResponse(true, 'Skill deleted.');
            break;

        // ---- NOTIFICATIONS ----
        case 'mark_notif_read':
            $id = (int)($_POST['id'] ?? 0);
            $db->prepare("UPDATE notifications SET is_read=1 WHERE id=?")->execute([$id]);
            jsonResponse(true, 'Marked read.');
            break;

        case 'mark_all_notif_read':
            $db->query("UPDATE notifications SET is_read=1");
            jsonResponse(true, 'All marked read.');
            break;

        // ---- AUTH ----
        case 'logout':
            session_destroy();
            jsonResponse(true, 'Logged out.');
            break;

        default:
            jsonResponse(false, 'Unknown action.');
    }
} catch (Exception $e) {
    jsonResponse(false, 'Server error: ' . $e->getMessage());
}
