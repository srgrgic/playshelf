<?php
require_once __DIR__ . '/Database.php';

function libraryGrouped(int $userId): array {
    $stmt = db()->prepare(
        'SELECT g.id AS game_id, g.rawg_id, g.title, g.image, g.fetched_at,
                ul.status, ul.my_rating, ul.hours_played
         FROM user_library ul
         JOIN games g ON g.id = ul.game_id
         WHERE ul.user_id = ?
         ORDER BY g.title'
    );
    $stmt->execute([$userId]);

    $grouped = ['want_to_play' => [], 'playing' => [], 'completed' => []];
    foreach ($stmt->fetchAll() as $row) {
        $grouped[$row['status']][] = $row;
    }
    return $grouped;
}


function addToLibrary(int $userId, int $rawgId, string $title, ?string $image, string $status): void {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'INSERT INTO games (rawg_id, title, image, fetched_at) VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE title = VALUES(title), image = VALUES(image), fetched_at = NOW()'
        )->execute([$rawgId, $title, $image]);

        $stmt = $pdo->prepare('SELECT id FROM games WHERE rawg_id = ?');
        $stmt->execute([$rawgId]);
        $gameId = (int) $stmt->fetchColumn();

        $pdo->prepare(
            'INSERT INTO user_library (user_id, game_id, status) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status)'
        )->execute([$userId, $gameId, $status]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function libraryEntry(int $userId, int $rawgId): ?array {
    $stmt = db()->prepare(
        'SELECT ul.game_id, ul.status, ul.my_rating, ul.hours_played
         FROM user_library ul
         JOIN games g ON g.id = ul.game_id
         WHERE ul.user_id = ? AND g.rawg_id = ?'
    );
    $stmt->execute([$userId, $rawgId]);
    return $stmt->fetch() ?: null;
}

function updateLibraryEntry(int $userId, int $gameId, string $status, ?int $rating, float $hours): void {
    db()->prepare(
        'UPDATE user_library SET status = ?, my_rating = ?, hours_played = ?
         WHERE user_id = ? AND game_id = ?'
    )->execute([$status, $rating, min(99999.9, max(0.0, $hours)), $userId, $gameId]);
}

function removeFromLibrary(int $userId, int $gameId): void {
    db()->prepare('DELETE FROM user_library WHERE user_id = ? AND game_id = ?')
        ->execute([$userId, $gameId]);
}