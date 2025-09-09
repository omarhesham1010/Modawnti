<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require __DIR__ . '/db.php';

// Expect multipart/form-data with fields: title, body, authorId, and optional file: post_image
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$title = trim($_POST['title'] ?? '');
$body = trim($_POST['body'] ?? '');
$uid = isset($_POST['authorId']) ? (int)$_POST['authorId'] : 0;

if ($title === '' || $body === '' || $uid <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

try {
    // Ensure user exists
    $stmt = $pdo->prepare('SELECT uid, name FROM users WHERE uid = ?');
    $stmt->execute([$uid]);
    $user = $stmt->fetch();
    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }

    $imagePath = null;
    if (!empty($_FILES['post_image']['name']) && is_uploaded_file($_FILES['post_image']['tmp_name'])) {
        $uploadDir = dirname(__DIR__) . '/uploads/posts/';
        if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
        $ext = strtolower(pathinfo($_FILES['post_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (!in_array($ext, $allowed, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid image type']);
            exit;
        }
        $safeName = 'post_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = $uploadDir . $safeName;
        if (!move_uploaded_file($_FILES['post_image']['tmp_name'], $target)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to save image']);
            exit;
        }
        $imagePath = 'uploads/posts/' . $safeName; // web path
    }

    $stmt = $pdo->prepare('INSERT INTO posts (uid, title, body, image_path) VALUES (?, ?, ?, ?)');
    $stmt->execute([$uid, $title, $body, $imagePath]);
    $pid = (int)$pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'post' => [
            'pid' => $pid,
            'uid' => $uid,
            'title' => $title,
            'body' => $body,
            'image_path' => $imagePath,
            'authorName' => $user['name'] ?? null
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Insert failed', 'details' => $e->getMessage()]);
}


