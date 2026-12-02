<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/../vendor/autoload.php';


function cleanHtml(string $html): string {
    static $purifier = null;
    if ($purifier === null) {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'p,br,b,i,strong,em,u,ul,ol,li,h2,h3,a[href],img[src|alt]');
        $config->set('Cache.DefinitionImpl', null);
        $purifier = new HTMLPurifier($config);
    }
    return $purifier->purify($html);
}

function allCategories(): array {
    return db()->query('SELECT id, name, description FROM categories ORDER BY name')->fetchAll();
}


function publishedNews(int $page = 1, int $perPage = 6, int $categoryId = 0, string $search = ''): array {
    $where = ["n.status = 'published'"];
    $params = [];
    if ($categoryId > 0) {
        $where[] = 'n.category_id = :category';
        $params[':category'] = $categoryId;
    }
    if ($search !== '') {
        $where[] = '(n.title LIKE :search OR n.content LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }
    $from = 'FROM news n
             JOIN categories c ON c.id = n.category_id
             JOIN users u ON u.id = n.author_id
             WHERE ' . implode(' AND ', $where);

    $count = db()->prepare('SELECT COUNT(*) ' . $from);
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $stmt = db()->prepare(
        'SELECT n.id, n.title, n.summary, n.published_at, c.name AS category, u.name AS author '
        . $from . ' ORDER BY n.published_at DESC LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
    $stmt->execute();

    return [
        'items' => $stmt->fetchAll(),
        'total' => $total,
        'pages' => max(1, (int) ceil($total / $perPage)),
        'page'  => $page,
    ];
}

function newsById(int $id, bool $publishedOnly = true): ?array {
    $sql = 'SELECT n.*, c.name AS category, u.name AS author
            FROM news n
            JOIN categories c ON c.id = n.category_id
            JOIN users u ON u.id = n.author_id
            WHERE n.id = ?';
    if ($publishedOnly) {
        $sql .= " AND n.status = 'published'";
    }
    $stmt = db()->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}


function adminNewsList(array $user, string $search = ''): array {
    $sql = 'SELECT n.id, n.title, n.status, n.author_id, n.updated_at, c.name AS category, u.name AS author
            FROM news n
            JOIN categories c ON c.id = n.category_id
            JOIN users u ON u.id = n.author_id';
    $where  = [];
    $params = [];

    if ($user['role'] === 'editor') {
        $where[]          = 'n.author_id = :author';
        $params[':author'] = $user['id'];
    }
    if ($search !== '') {
        $where[]           = '(n.title LIKE :search OR n.content LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $stmt = db()->prepare($sql . ' ORDER BY n.updated_at DESC');
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function canEditNews(array $user, array $news): bool {
    if ($user['role'] === 'admin') {
        return true;
    }
    return $user['role'] === 'editor' && (int) $news['author_id'] === (int) $user['id'];
}

function saveNews(array $user, array $d, ?int $id): int {
    if ($id === null) {
        $stmt = db()->prepare(
            "INSERT INTO news (author_id, category_id, title, summary, content, status, published_at)
             VALUES (?, ?, ?, ?, ?, ?, IF(? = 'published', NOW(), NULL))"
        );
        $stmt->execute([
            $user['id'], $d['category_id'], $d['title'], $d['summary'],
            $d['content'], $d['status'], $d['status'],
        ]);
        return (int) db()->lastInsertId();
    }

    $stmt = db()->prepare(
        "UPDATE news SET category_id = ?, title = ?, summary = ?, content = ?, status = ?,
                published_at = IF(? = 'published', COALESCE(published_at, NOW()), published_at)
         WHERE id = ?"
    );
    $stmt->execute([
        $d['category_id'], $d['title'], $d['summary'], $d['content'],
        $d['status'], $d['status'], $id,
    ]);
    return $id;
}

function setNewsStatus(int $id, string $status): void {
    db()->prepare(
        "UPDATE news SET status = ?,
                published_at = IF(? = 'published', COALESCE(published_at, NOW()), published_at)
         WHERE id = ?"
    )->execute([$status, $status, $id]);
}

function deleteNews(int $id): void {
    removeNewsImage($id);
    db()->prepare('DELETE FROM news WHERE id = ?')->execute([$id]);
}

function newsImage(int $newsId): ?string {
    $stmt = db()->prepare('SELECT path FROM images WHERE news_id = ? LIMIT 1');
    $stmt->execute([$newsId]);
    return $stmt->fetchColumn() ?: null;
}

function removeNewsImage(int $newsId): void {
    $path = newsImage($newsId);
    db()->prepare('DELETE FROM images WHERE news_id = ?')->execute([$newsId]);
    if ($path) {
        @unlink(__DIR__ . '/../public' . $path);
    }
}

function attachImage(int $newsId, array $img): void {
    removeNewsImage($newsId);
    db()->prepare('INSERT INTO images (news_id, path, mime_type, file_size) VALUES (?, ?, ?, ?)')
        ->execute([$newsId, $img['path'], $img['mime'], $img['size']]);
}


function saveUpload(?array $file): ?array {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image could not be uploaded.');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('The image must be smaller than 2 MB.');
    }

    
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null) {
        throw new RuntimeException('Only JPG, PNG and WEBP images are allowed.');
    }

    $dir = __DIR__ . '/../public/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) {
        throw new RuntimeException('The image could not be saved.');
    }
    return ['path' => "/uploads/$name", 'mime' => $mime, 'size' => $file['size']];
}

function validateNewsInput(array $input): array {
    $errors = [];

    if (!isset($input['title']) || !is_string($input['title']) || trim($input['title']) === '') {
        $errors['title'] = 'Title is required.';
    } elseif (mb_strlen($input['title']) > 200) {
        $errors['title'] = 'Title can have at most 200 characters.';
    }

    if (isset($input['summary']) && (!is_string($input['summary']) || mb_strlen($input['summary']) > 300)) {
        $errors['summary'] = 'Summary must be a string of at most 300 characters.';
    }

    if (!isset($input['content']) || !is_string($input['content']) || trim(strip_tags($input['content'])) === '') {
        $errors['content'] = 'Content is required.';
    }

    if (!isset($input['category_id']) || !is_int($input['category_id']) || $input['category_id'] < 1) {
        $errors['category_id'] = 'category_id must be a positive integer.';
    }

    if (isset($input['status']) && !in_array($input['status'], ['draft', 'published'], true)) {
        $errors['status'] = 'Status must be "draft" or "published".';
    }

    return $errors;
}