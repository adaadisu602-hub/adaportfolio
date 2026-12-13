<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

$type = $_GET['type'] ?? '';

try {
    $db = getDB();

    switch ($type) {
        case 'projects':
            $cat = $_GET['category'] ?? 'all';
            if ($cat !== 'all') {
                $stmt = $db->prepare("SELECT * FROM projects WHERE is_visible=1 AND category=? ORDER BY is_featured DESC, sort_order ASC, created_at DESC");
                $stmt->execute([$cat]);
            } else {
                $stmt = $db->query("SELECT * FROM projects WHERE is_visible=1 ORDER BY is_featured DESC, sort_order ASC, created_at DESC");
            }
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'reviews':
            $stmt = $db->query("SELECT * FROM reviews WHERE is_approved=1 AND is_visible=1 ORDER BY created_at DESC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'skills':
            $stmt = $db->query("SELECT * FROM skills WHERE is_visible=1 ORDER BY sort_order ASC");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'settings':
            echo json_encode(['success' => true, 'data' => getSettings()]);
            break;

        case 'notifications':
            requireAdmin();
            $stmt = $db->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 50");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'unread_count':
            requireAdmin();
            $msgs = $db->query("SELECT COUNT(*) as c FROM messages WHERE is_read=0")->fetch()['c'];
            $revs = $db->query("SELECT COUNT(*) as c FROM reviews WHERE is_approved=0")->fetch()['c'];
            $notifs = $db->query("SELECT COUNT(*) as c FROM notifications WHERE is_read=0")->fetch()['c'];
            echo json_encode(['success' => true, 'messages' => $msgs, 'reviews' => $revs, 'notifications' => $notifs]);
            break;

        default:
            jsonResponse(false, 'Unknown data type.');
    }
} catch (Exception $e) {
    jsonResponse(false, 'Error fetching data.');
}
