<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$user = requireAuth();
$db = getDB();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // --- Send a new message (create thread) ---
    case 'send':
        if (!verifyCsrf()) jsonResponse(['error' => 'Invalid security token.'], 403);

        $category = $_POST['category'] ?? 'other';
        $subject = trim(mb_substr($_POST['subject'] ?? '', 0, 255));
        $content = trim($_POST['content'] ?? '');

        $validCats = ['review', 'problem', 'visual_creation', 'collaboration', 'other'];
        if (!in_array($category, $validCats)) $category = 'other';
        if (mb_strlen($subject) < 3) jsonResponse(['error' => 'Subject must be at least 3 characters.'], 400);
        if (mb_strlen($content) < 10) jsonResponse(['error' => 'Message must be at least 10 characters.'], 400);

        $receiverId = ADMIN_USER_ID;
        $sanitizedContent = sanitizeHtml($content);

        // Create the thread-starting message
        $stmt = $db->prepare('INSERT INTO messages (sender_id, receiver_id, category, subject, content, is_thread_start) VALUES (?, ?, ?, ?, ?, 1)');
        $stmt->execute([$user['id'], $receiverId, $category, $subject, $sanitizedContent]);
        $msgId = (int) $db->lastInsertId();

        // Set thread_id to its own ID (self-referencing thread start)
        $db->prepare('UPDATE messages SET thread_id = ? WHERE id = ?')->execute([$msgId, $msgId]);

        // Handle visual creation request
        if ($category === 'visual_creation') {
            $server = $_POST['vc_server'] ?? 'PC-EU';
            $gameHandle = trim($_POST['vc_handle'] ?? '');
            $houseName = trim($_POST['vc_house'] ?? '');
            $camera = $_POST['vc_camera'] ?? 'no_preference';
            $specificAreas = trim($_POST['vc_areas'] ?? '');
            $tourLength = $_POST['vc_tour_length'] ?? 'standard';
            $secretRoom = !empty($_POST['vc_secret_room']) ? 1 : 0;
            $secretLocation = trim($_POST['vc_secret_location'] ?? '');
            $timeOfDay = trim($_POST['vc_time_of_day'] ?? '');
            $disableReshade = !empty($_POST['vc_disable_reshade']) ? 1 : 0;
            $additionalNotes = trim($_POST['vc_notes'] ?? '');

            $stmt = $db->prepare('INSERT INTO visual_requests (message_id, user_id, server, game_handle, house_name, camera_perspective, specific_areas, tour_length, secret_room, secret_room_location, time_of_day, disable_reshade, additional_notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$msgId, $user['id'], $server, $gameHandle, $houseName, $camera, $specificAreas ?: null, $tourLength, $secretRoom, $secretLocation ?: null, $timeOfDay ?: null, $disableReshade, $additionalNotes ?: null]);
        }

        // Send email notification to admin
        $adminStmt = $db->prepare('SELECT email FROM users WHERE id = ?');
        $adminStmt->execute([ADMIN_USER_ID]);
        $adminEmail = $adminStmt->fetchColumn();
        if ($adminEmail) {
            sendMessageNotificationEmail($adminEmail, $user['display_name'] ?? $user['username'], $subject, strip_tags($sanitizedContent));
        }

        jsonResponse(['success' => true, 'message' => 'Message sent successfully.', 'thread_id' => $msgId]);
        break;

    // --- Reply to a thread ---
    case 'reply':
        if (!verifyCsrf()) jsonResponse(['error' => 'Invalid security token.'], 403);

        $threadId = (int) ($_POST['thread_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');

        if (!$threadId) jsonResponse(['error' => 'Invalid thread.'], 400);
        if (mb_strlen($content) < 2) jsonResponse(['error' => 'Reply too short.'], 400);

        // Verify thread exists and user is participant
        $stmt = $db->prepare('SELECT * FROM messages WHERE id = ? AND thread_id = ? AND is_thread_start = 1');
        $stmt->execute([$threadId, $threadId]);
        $thread = $stmt->fetch();
        if (!$thread) jsonResponse(['error' => 'Thread not found.'], 404);

        if ($thread['sender_id'] !== $user['id'] && $thread['receiver_id'] !== $user['id'] && $user['role'] !== 'admin') {
            jsonResponse(['error' => 'Access denied.'], 403);
        }

        // Determine receiver
        $receiverId = ($user['id'] === $thread['sender_id']) ? $thread['receiver_id'] : $thread['sender_id'];
        $sanitizedContent = sanitizeHtml($content);

        $stmt = $db->prepare('INSERT INTO messages (thread_id, sender_id, receiver_id, category, subject, content) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$threadId, $user['id'], $receiverId, $thread['category'], $thread['subject'], $sanitizedContent]);

        // Send email notification
        $recvStmt = $db->prepare('SELECT email, display_name FROM users WHERE id = ?');
        $recvStmt->execute([$receiverId]);
        $receiver = $recvStmt->fetch();
        if ($receiver) {
            sendMessageNotificationEmail($receiver['email'], $user['display_name'] ?? $user['username'], 'Re: ' . $thread['subject'], strip_tags($sanitizedContent));
        }

        jsonResponse([
            'success' => true,
            'message' => 'Reply sent.',
            'reply' => [
                'sender' => $user['display_name'] ?? $user['username'],
                'avatar' => getAvatarSymbol($user['avatar']),
                'content' => $sanitizedContent,
                'time' => 'just now'
            ]
        ]);
        break;

    // --- List threads for user ---
    case 'threads':
        $category = $_GET['category'] ?? null;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $where = '(m.sender_id = ? OR m.receiver_id = ?) AND m.is_thread_start = 1';
        $params = [$user['id'], $user['id']];

        if ($category && $category !== 'all') {
            $where .= ' AND m.category = ?';
            $params[] = $category;
        }

        $stmt = $db->prepare("
            SELECT m.*, u.display_name as sender_name, u.avatar as sender_avatar,
                (SELECT COUNT(*) FROM messages m2 WHERE m2.thread_id = m.id AND m2.receiver_id = ? AND m2.is_read = 0) as unread_count,
                (SELECT MAX(m3.created_at) FROM messages m3 WHERE m3.thread_id = m.id) as last_activity
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE {$where}
            ORDER BY last_activity DESC
            LIMIT {$perPage} OFFSET {$offset}
        ");
        $stmt->execute(array_merge([$user['id']], $params));
        $threads = $stmt->fetchAll();

        // Get total count
        $countStmt = $db->prepare("SELECT COUNT(*) FROM messages m WHERE {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        jsonResponse(['threads' => $threads, 'total' => $total, 'page' => $page, 'per_page' => $perPage]);
        break;

    // --- Get messages in a thread ---
    case 'thread':
        $threadId = (int) ($_GET['thread_id'] ?? 0);
        if (!$threadId) jsonResponse(['error' => 'Invalid thread.'], 400);

        // Verify access
        $stmt = $db->prepare('SELECT * FROM messages WHERE id = ? AND thread_id = ? AND is_thread_start = 1');
        $stmt->execute([$threadId, $threadId]);
        $thread = $stmt->fetch();
        if (!$thread) jsonResponse(['error' => 'Thread not found.'], 404);

        if ($thread['sender_id'] !== $user['id'] && $thread['receiver_id'] !== $user['id'] && $user['role'] !== 'admin') {
            jsonResponse(['error' => 'Access denied.'], 403);
        }

        // Get all messages in thread
        $stmt = $db->prepare('
            SELECT m.*, u.display_name, u.avatar, u.username
            FROM messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.thread_id = ?
            ORDER BY m.created_at ASC
        ');
        $stmt->execute([$threadId]);
        $messages = $stmt->fetchAll();

        // Mark unread messages as read
        $db->prepare('UPDATE messages SET is_read = 1 WHERE thread_id = ? AND receiver_id = ? AND is_read = 0')
            ->execute([$threadId, $user['id']]);

        // Get visual request if applicable
        $visualRequest = null;
        if ($thread['category'] === 'visual_creation') {
            $stmt = $db->prepare('SELECT * FROM visual_requests WHERE message_id = ?');
            $stmt->execute([$threadId]);
            $visualRequest = $stmt->fetch();
        }

        jsonResponse([
            'thread' => $thread,
            'messages' => $messages,
            'visual_request' => $visualRequest
        ]);
        break;

    // --- Mark thread as read ---
    case 'mark_read':
        $threadId = (int) ($_POST['thread_id'] ?? 0);
        $db->prepare('UPDATE messages SET is_read = 1 WHERE thread_id = ? AND receiver_id = ?')
            ->execute([$threadId, $user['id']]);
        jsonResponse(['success' => true]);
        break;

    default:
        jsonResponse(['error' => 'Unknown action.'], 400);
}
