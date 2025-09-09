<?php

require_once __DIR__ . '/Database.php';

class UserRepository {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = (new Database())->getConnection();
    }

    public function emailExists(string $email): bool {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return (bool)$stmt->fetchColumn();
    }

    public function createUser(string $name, string $email, string $password, string $gender = null, string $address = null, ?string $profileImage = null): int {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->pdo->prepare('INSERT INTO users (name, email, password_hash, gender, address, profile_image) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, $passwordHash, $gender, $address, $profileImage]);
        return (int)$this->pdo->lastInsertId();
    }

    public function findByEmail(string $email): ?array {
        $stmt = $this->pdo->prepare('SELECT uid, name, email, password_hash, gender, address, profile_image, created_at FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function verifyCredentials(string $email, string $password): ?array {
        $user = $this->findByEmail($email);
        if (!$user) return null;
        if (!password_verify($password, $user['password_hash'])) return null;
        return $user;
    }

    public function updateUserProfile(int $uid, string $name, ?string $gender, ?string $address, ?string $profileImagePath = null): void {
        if ($profileImagePath !== null) {
            $sql = 'UPDATE users SET name = ?, gender = ?, address = ?, profile_image = ? WHERE uid = ?';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$name, $gender, $address, $profileImagePath, $uid]);
        } else {
            $sql = 'UPDATE users SET name = ?, gender = ?, address = ? WHERE uid = ?';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$name, $gender, $address, $uid]);
        }
    }

    public function updatePassword(int $uid, string $newPassword): void {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE uid = ?');
        $stmt->execute([$hash, $uid]);
    }
}


