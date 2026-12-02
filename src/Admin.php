<?php
require_once __DIR__ . '/Database.php';

function createCategory(string $name, string $description): bool {
    try {
        db()->prepare('INSERT INTO categories (name, description) VALUES (?, ?)')
            ->execute([$name, $description]);
        return true;
    } catch (PDOException $e) {
        return false; 
    }
}

function categoryById(int $id): ?array {
    $stmt = db()->prepare('SELECT id, name, description FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}


function updateCategory(int $id, string $name, string $description): bool {
    try {
        db()->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?')
            ->execute([$name, $description, $id]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}


function deleteCategory(int $id): bool {
    try {
        db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function allUsers(): array {
    return db()->query(
        'SELECT u.id, u.name, u.email, u.active, r.name AS role
         FROM users u JOIN roles r ON r.id = u.role_id
         ORDER BY u.id'
    )->fetchAll();
}

function setUserRole(int $id, string $role): void {
    db()->prepare('UPDATE users SET role_id = (SELECT id FROM roles WHERE name = ?) WHERE id = ?')
        ->execute([$role, $id]);
}

function setUserActive(int $id, bool $active): void {
    db()->prepare('UPDATE users SET active = ? WHERE id = ?')
        ->execute([$active ? 1 : 0, $id]);
}


function saveUsers(int $adminId, array $roles, array $actives): void {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach (allUsers() as $u) {
            $id = (int) $u['id'];

        
            if ($id === $adminId) {
                continue;
            }

            $role = $roles[$id] ?? $u['role'];
            if (!is_string($role) || !in_array($role, ['user', 'editor', 'admin'], true)) {
                continue;
            }
            $active = isset($actives[$id]);

            if ($role !== $u['role']) {
                setUserRole($id, $role);
            }
            if ($active !== (bool) $u['active']) {
                setUserActive($id, $active);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}