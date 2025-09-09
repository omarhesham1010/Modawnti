<?php

require_once __DIR__ . '/Database.php';

class PostRepository {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = (new Database())->getConnection();
    }

    public function createPost(int $userId, string $title, string $body, ?string $imagePath = null): int {
        $stmt = $this->pdo->prepare('INSERT INTO posts (uid, title, body, image_path) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $title, $body, $imagePath]);
        return (int)$this->pdo->lastInsertId();
    }

    public function getLatestPosts(int $limit = 20): array {
        $sql = 'SELECT p.pid, p.title, p.body, p.image_path, p.created_at, u.uid, u.name AS author_name
                FROM posts p
                JOIN users u ON u.uid = p.uid
                ORDER BY p.created_at DESC
                LIMIT ?';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findPostById(int $pid): ?array {
        $sql = 'SELECT p.pid, p.title, p.body, p.image_path, p.created_at, u.uid AS author_id, u.name AS author_name
                FROM posts p
                JOIN users u ON u.uid = p.uid
                WHERE p.pid = ?';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$pid]);
        $post = $stmt->fetch();
        if (!$post) return null;

        // load comments
        $csql = 'SELECT c.id, c.body, c.created_at, u.uid AS author_id, u.name AS author_name
                 FROM comments c
                 JOIN users u ON u.uid = c.uid
                 WHERE c.pid = ?
                 ORDER BY c.created_at ASC';
        $cstmt = $this->pdo->prepare($csql);
        $cstmt->execute([$pid]);
        $post['comments'] = $cstmt->fetchAll();
        return $post;
    }

    public function addComment(int $pid, int $uid, string $body): int {
        $stmt = $this->pdo->prepare('INSERT INTO comments (pid, uid, body) VALUES (?, ?, ?)');
        $stmt->execute([$pid, $uid, $body]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updatePost(int $pid, int $ownerUid, string $title, string $body, ?string $imagePath = null, bool $removeImage = false): bool {
        if ($removeImage) {
            $sql = 'UPDATE posts SET title = ?, body = ?, image_path = NULL WHERE pid = ? AND uid = ?';
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$title, $body, $pid, $ownerUid]);
        }
        if ($imagePath !== null) {
            $sql = 'UPDATE posts SET title = ?, body = ?, image_path = ? WHERE pid = ? AND uid = ?';
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$title, $body, $imagePath, $pid, $ownerUid]);
        }
        $sql = 'UPDATE posts SET title = ?, body = ? WHERE pid = ? AND uid = ?';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$title, $body, $pid, $ownerUid]);
    }

    public function deletePost(int $pid, int $ownerUid): bool {
        $stmt = $this->pdo->prepare('DELETE FROM posts WHERE pid = ? AND uid = ?');
        return $stmt->execute([$pid, $ownerUid]);
    }
}


