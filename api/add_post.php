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

// Expect JSON: { title, body, authorId }
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['title']) || empty($input['body']) || empty($input['authorId'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

$title = trim($input['title']);
$body = trim($input['body']);
$uid = (int)$input['authorId'];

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

    $stmt = $pdo->prepare('INSERT INTO posts (uid, title, body) VALUES (?, ?, ?)');
    $stmt->execute([$uid, $title, $body]);
    $pid = (int)$pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'post' => [
            'pid' => $pid,
            'uid' => $uid,
            'title' => $title,
            'body' => $body,
            'authorName' => $user['name'] ?? null
        ]
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Insert failed', 'details' => $e->getMessage()]);
}


