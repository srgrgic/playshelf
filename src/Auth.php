<?php
require_once __DIR__ . '/Database.php';

function registerUser(string $name, string $email, string $password): int {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = db()->prepare(
        'INSERT INTO users (name, email, password, role_id) VALUES (?, ?, ?, 2)'
    );
    $stmt->execute([$name, $email, $hash]);
    return (int) db()->lastInsertId();
}

function loginUser(string $email, string $password): ?array {
    $stmt = db()->prepare(
        'SELECT u.id, u.name, u.email, u.password, u.active, r.name AS role
         FROM users u
         JOIN roles r ON r.id = u.role_id
         WHERE u.email = ?'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !$user['active'] || !password_verify($password, $user['password'])) {
        return null;
    }

    session_regenerate_id(true);
    unset($user['password']);
    $_SESSION['user'] = $user;
    return $user;
}

function logoutUser(): void {
    $_SESSION = [];
    session_destroy();
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function requireRole(array $allowedRoles): void {
    $user = currentUser();
    if (!$user) {
        http_response_code(401);
        exit('Please log in.');
    }
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        exit('You do not have permission for this action.');
    }
}

function updateProfile(int $id, string $name, string $email): ?string {
    if ($name === '' || mb_strlen($name) > 60) {
        return 'Name is required (max 60 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
        return 'Please enter a valid email address.';
    }
    try {
        db()->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?')
            ->execute([$name, $email, $id]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return 'This email address is already used by another account.';
        }
        throw $e;
    }
    return null;
}

function deleteOwnAccount(int $id, string $password): ?string {
    $stmt = db()->prepare(
        'SELECT u.password, r.name AS role
         FROM users u JOIN roles r ON r.id = u.role_id
         WHERE u.id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($password, $row['password'])) {
        return 'The password is incorrect.';
    }
    if ($row['role'] === 'admin') {
        return 'Administrator accounts cannot be deleted here. Ask another administrator.';
    }

    $count = db()->prepare('SELECT COUNT(*) FROM news WHERE author_id = ?');
    $count->execute([$id]);
    if ((int) $count->fetchColumn() > 0) {
        return 'You still have articles. Delete them first, then delete your account.';
    }

    try {
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    } catch (PDOException $e) {
        error_log('[Auth] ' . $e->getMessage());
        return 'The account could not be deleted. Please try again later.';
    }
    return null;
}