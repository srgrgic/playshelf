<?php
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();
date_default_timezone_set('Europe/Zagreb');

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/RawgClient.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/Library.php';
require_once __DIR__ . '/../src/News.php';
require_once __DIR__ . '/../src/Admin.php';

header_remove('X-Powered-By');


function e(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfCheck(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid request. Please refresh the page and try again.');
    }
}

function flash(string $message): void {
    $_SESSION['flash'] = $message;
}

function render(string $template, array $data = []): void {
    extract($data);
    require __DIR__ . '/../templates/header.php';
    require __DIR__ . '/../templates/' . $template . '.php';
    require __DIR__ . '/../templates/footer.php';
}

function redirect(string $path): void {
    header("Location: $path");
    exit;
}

function notFound(): void {
    http_response_code(404);
    render('error', ['message' => 'Page not found.']);
    exit;
}

function forbidden(): void {
    http_response_code(403);
    render('error', ['message' => 'You do not have permission to view this page.']);
    exit;
}

function apiError(int $code, string $message, array $fields = []): void {
    http_response_code($code);
    $error = ['message' => $message];
    if ($fields) {
        $error['fields'] = $fields;
    }
    echo json_encode(['data' => null, 'error' => $error]);
    exit;
}

function jsonBody(): array {
    $type = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (!str_starts_with($type, 'application/json')) {
        apiError(415, 'Content-Type must be application/json');
    }
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        apiError(400, 'Request body must be valid JSON');
    }
    return $input;
}

function categoryExists(int $id): bool {
    foreach (allCategories() as $c) {
        if ((int) $c['id'] === $id) {
            return true;
        }
    }
    return false;
}

function requireLogin(): array {
    $user = currentUser();
    if (!$user) {
        redirect('/login');
    }
    return $user;
}

function requireRoles(array $roles): array {
    $user = requireLogin();
    if (!in_array($user['role'], $roles, true)) {
        forbidden();
    }
    return $user;
}

function syncSessionUser(): void {
    $user = currentUser();
    if (!$user) {
        return;
    }
    $stmt = db()->prepare(
        'SELECT u.id, u.name, u.email, u.active, r.name AS role
         FROM users u JOIN roles r ON r.id = u.role_id
         WHERE u.id = ?'
    );
    $stmt->execute([$user['id']]);
    $fresh = $stmt->fetch();

    if (!$fresh || !$fresh['active']) {
        logoutUser();
        return;
    }
    $_SESSION['user'] = $fresh;
}

function handleNewsForm(?int $id): void {
    $user = requireRoles(['editor', 'admin']);

    $news = null;
    if ($id !== null) {
        $news = newsById($id, false);
        if (!$news || !canEditNews($user, $news)) {
            forbidden();
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrfCheck();

        $data = [
            'title'       => trim($_POST['title'] ?? ''),
            'summary'     => trim($_POST['summary'] ?? ''),
            'content'     => cleanHtml($_POST['content'] ?? ''),
            'category_id' => (int) ($_POST['category_id'] ?? 0),
            'status'      => ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft',
        ];

        $errors = [];
        if ($data['title'] === '' || mb_strlen($data['title']) > 200) {
            $errors[] = 'Title is required (max 200 characters).';
        }
        if (mb_strlen($data['summary']) > 300) {
            $errors[] = 'Summary can have at most 300 characters.';
        }
        if ($data['category_id'] === 0 || !categoryExists($data['category_id'])) {
            $errors[] = 'Please choose a category.';
        }
        if (trim(strip_tags($data['content'])) === '') {
            $errors[] = 'Content is required.';
        }

        $image = null;
        try {
            $image = saveUpload($_FILES['image'] ?? null);
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }

        if (!$errors) {
            $newId = saveNews($user, $data, $id);
            if ($image) {
                attachImage($newId, $image);
            }
            flash($id === null ? 'Article created.' : 'Article saved.');
            redirect('/admin/news');
        }

        render('admin/news-form', [
            'errors'     => $errors,
            'news'       => array_merge($data, ['id' => $id]),
            'categories' => allCategories(),
            'image'      => $id ? newsImage($id) : null,
        ]);
        exit;
    }

    render('admin/news-form', [
        'errors'     => [],
        'news'       => $news ?? [
            'id' => null, 'title' => '', 'summary' => '', 'content' => '',
            'category_id' => 0, 'status' => 'draft',
        ],
        'categories' => allCategories(),
        'image'      => $id ? newsImage($id) : null,
    ]);
    exit;
}


syncSessionUser();

$path   = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];


if (str_starts_with($path, '/api/')) {
    header('Content-Type: application/json; charset=utf-8');

   
    set_exception_handler(function (Throwable $e) {
        error_log('[API] ' . $e->getMessage());
        apiError(500, 'Internal server error');
    });

    if ($path === '/api/v1/games' && $method === 'GET') {
        $query = trim($_GET['q'] ?? '');
        $page  = max(1, (int) ($_GET['page'] ?? 1));
        try {
            $res     = rawgSearchGames($query, $page);
            $payload = $res['payload'];
            $items   = array_values(array_filter($payload['results'], fn($g) => isset($g['id'], $g['name'])));

            echo json_encode([
                'data' => [
                    'total' => (int) $payload['count'],
                    'page'  => $page,
                    'games' => array_map(fn($g) => [
                        'id'       => $g['id'],
                        'title'    => $g['name'],
                        'image'    => $g['background_image'] ?? null,
                        'rating'   => $g['rating'] ?? null,
                        'released' => $g['released'] ?? null,
                    ], $items),
                ],
                'meta'  => ['fetched_at' => date('c', $res['fetched_at']), 'stale' => $res['stale']],
                'error' => null,
            ], JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $e) {
            apiError(502, 'External service unavailable');
        }
        exit;
    }

    if ($path === '/api/v1/news' && $method === 'GET') {
        $result = publishedNews(
            max(1, (int) ($_GET['page'] ?? 1)),
            10,
            (int) ($_GET['category'] ?? 0),
            trim($_GET['q'] ?? '')
        );
        echo json_encode([
            'data'  => $result['items'],
            'meta'  => ['total' => $result['total'], 'page' => $result['page'], 'pages' => $result['pages']],
            'error' => null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (preg_match('#^/api/v1/news/(\d+)$#', $path, $m) && $method === 'GET') {
        $news = newsById((int) $m[1]);
        if (!$news) {
            apiError(404, 'Article not found');
        }
        echo json_encode(['data' => $news, 'error' => null], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($path === '/api/v1/categories' && $method === 'GET') {
        echo json_encode(['data' => allCategories(), 'error' => null], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($path === '/api/v1/news' && $method === 'POST') {
        $user = currentUser();
        if (!$user) {
            apiError(401, 'Authentication required');
        }
        if (!in_array($user['role'], ['editor', 'admin'], true)) {
            apiError(403, 'You do not have permission to create articles');
        }
        if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            apiError(403, 'Invalid CSRF token');
        }

        $input  = jsonBody();
        $errors = validateNewsInput($input);
        if (!$errors && !categoryExists($input['category_id'])) {
            $errors['category_id'] = 'The category does not exist.';
        }
        if ($errors) {
            apiError(400, 'Validation failed', $errors);
        }

        $id = saveNews($user, [
            'title'       => trim($input['title']),
            'summary'     => trim($input['summary'] ?? ''),
            'content'     => cleanHtml($input['content']),
            'category_id' => $input['category_id'],
            'status'      => $input['status'] ?? 'draft',
        ], null);

        http_response_code(201);
        echo json_encode(['data' => ['id' => $id], 'error' => null]);
        exit;
    }

    if (preg_match('#^/api/v1/news/(\d+)$#', $path, $m) && in_array($method, ['PATCH', 'DELETE'], true)) {
        $user = currentUser();
        if (!$user) {
            apiError(401, 'Authentication required');
        }
        if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
            apiError(403, 'Invalid CSRF token');
        }

        $id   = (int) $m[1];
        $news = newsById($id, false);
        if (!$news) {
            apiError(404, 'Article not found');
        }
        if (!canEditNews($user, $news)) {
            apiError(403, 'You can only change your own articles');
        }

        if ($method === 'DELETE') {
            deleteNews($id);
            http_response_code(204);
            exit;
        }

    
        $input  = jsonBody();
        $merged = [
            'title'       => $input['title']       ?? $news['title'],
            'summary'     => $input['summary']     ?? $news['summary'],
            'content'     => $input['content']     ?? $news['content'],
            'category_id' => $input['category_id'] ?? (int) $news['category_id'],
            'status'      => $input['status']      ?? $news['status'],
        ];
        $errors = validateNewsInput($merged);
        if (!$errors && !categoryExists($merged['category_id'])) {
            $errors['category_id'] = 'The category does not exist.';
        }
        if ($errors) {
            apiError(400, 'Validation failed', $errors);
        }

        saveNews($user, [
            'title'       => trim($merged['title']),
            'summary'     => trim((string) $merged['summary']),
            'content'     => cleanHtml($merged['content']),
            'category_id' => (int) $merged['category_id'],
            'status'      => $merged['status'],
        ], $id);

        echo json_encode(['data' => ['id' => $id], 'error' => null]);
        exit;
    }

    apiError(404, 'Route not found');
}


if ($path === '/register' && $method === 'POST') {
    csrfCheck();
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $errors = [];
    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if (!$errors) {
        try {
            registerUser($name, $email, $password);
            loginUser($email, $password);
            redirect('/');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'An account with this email already exists.';
            } else {
                http_response_code(500);
                exit('Something went wrong. Please try again later.');
            }
        }
    }

    render('register', ['errors' => $errors, 'name' => $name, 'email' => $email]);
    exit;
}

if ($path === '/login' && $method === 'POST') {
    csrfCheck();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (loginUser($email, $password)) {
        redirect('/');
    }
    
    render('login', ['error' => 'Incorrect email or password.', 'email' => $email]);
    exit;
}

if ($path === '/logout' && $method === 'POST') {
    csrfCheck();
    logoutUser();
    redirect('/');
}

if ($path === '/library/add' && $method === 'POST') {
    $user = requireLogin();
    csrfCheck();

    $status = $_POST['status'] ?? 'want_to_play';
    if (!in_array($status, ['want_to_play', 'playing', 'completed'], true)) {
        http_response_code(400);
        exit('Invalid status.');
    }

    $rawgId = (int) ($_POST['rawg_id'] ?? 0);
    if ($rawgId <= 0) {
        http_response_code(400);
        exit('Invalid game.');
    }

    
    try {
        $game = rawgGame($rawgId)['payload'];
    } catch (RuntimeException $e) {
        flash('RAWG is not responding, so the game could not be added. Please try again later.');
        redirect("/games/$rawgId");
    }

    $image = $game['background_image'] ?? null;
    if (!is_string($image) || mb_strlen($image) > 500) {
        $image = null;
    }

    addToLibrary((int) $user['id'], (int) $game['id'], mb_substr($game['name'], 0, 200), $image, $status);
    flash('Game added to your library.');
    redirect('/library');
}

if ($path === '/library/update' && $method === 'POST') {
    $user = requireLogin();
    csrfCheck();

    $status = $_POST['status'] ?? '';
    if (!in_array($status, ['want_to_play', 'playing', 'completed'], true)) {
        http_response_code(400);
        exit('Invalid status.');
    }

    $ratingRaw = trim($_POST['rating'] ?? '');
    $rating = $ratingRaw === '' ? null : (int) $ratingRaw;
    if ($rating !== null && ($rating < 1 || $rating > 10)) {
        flash('Rating must be between 1 and 10.');
        redirect('/library');
    }

    $hours = (float) str_replace(',', '.', $_POST['hours_played'] ?? '0');

    updateLibraryEntry((int) $user['id'], (int) ($_POST['game_id'] ?? 0), $status, $rating, $hours);
    flash('Library entry updated.');
    redirect('/library');
}

if ($path === '/library/remove' && $method === 'POST') {
    $user = requireLogin();
    csrfCheck();
    removeFromLibrary((int) $user['id'], (int) ($_POST['game_id'] ?? 0));
    flash('Game removed from your library.');
    redirect('/library');
}

if ($path === '/profile/update' && $method === 'POST') {
    $user = requireLogin();
    csrfCheck();

    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $error = updateProfile((int) $user['id'], $name, $email);

    if ($error) {
        render('profile', ['profileError' => $error, 'form' => ['name' => $name, 'email' => $email]]);
        exit;
    }
    flash('Profile updated.');
    redirect('/profile');
}

if ($path === '/profile/password' && $method === 'POST') {
    $user = requireLogin();
    csrfCheck();

    $stmt = db()->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->execute([$user['id']]);
    $hash = $stmt->fetchColumn();

    $new = $_POST['new_password'] ?? '';
    if (!password_verify($_POST['current_password'] ?? '', $hash)) {
        flash('The current password is incorrect.');
    } elseif (strlen($new) < 8) {
        flash('The new password must be at least 8 characters.');
    } else {
        db()->prepare('UPDATE users SET password = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        flash('Password changed.');
    }
    redirect('/profile');
}

if ($path === '/profile/delete' && $method === 'POST') {
    $user = requireLogin();
    csrfCheck();

    $error = deleteOwnAccount((int) $user['id'], $_POST['password'] ?? '');
    if ($error) {
        flash($error);
        redirect('/profile');
    }
    logoutUser();
    redirect('/');
}


if ($path === '/admin/news/new') {
    handleNewsForm(null);
}

if (preg_match('#^/admin/news/(\d+)/edit$#', $path, $m)) {
    handleNewsForm((int) $m[1]);
}

if (preg_match('#^/admin/news/(\d+)/status$#', $path, $m) && $method === 'POST') {
    $user = requireRoles(['editor', 'admin']);
    csrfCheck();
    $news = newsById((int) $m[1], false);
    if (!$news || !canEditNews($user, $news)) {
        forbidden();
    }
    $status = ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft';
    setNewsStatus((int) $m[1], $status);
    flash($status === 'published' ? 'Article published.' : 'Article withdrawn from public view.');
    redirect('/admin/news');
}

if (preg_match('#^/admin/news/(\d+)/delete$#', $path, $m) && $method === 'POST') {
    $user = requireRoles(['editor', 'admin']);
    csrfCheck();
    $news = newsById((int) $m[1], false);
    if (!$news || !canEditNews($user, $news)) {
        forbidden();
    }
    deleteNews((int) $m[1]);
    flash('Article deleted.');
    redirect('/admin/news');
}

if (preg_match('#^/admin/news/(\d+)/remove-image$#', $path, $m) && $method === 'POST') {
    $user = requireRoles(['editor', 'admin']);
    csrfCheck();
    $news = newsById((int) $m[1], false);
    if (!$news || !canEditNews($user, $news)) {
        forbidden();
    }
    removeNewsImage((int) $m[1]);
    flash('Image removed.');
    redirect('/admin/news/' . (int) $m[1] . '/edit');
}


if ($path === '/admin/categories' && $method === 'POST') {
    requireRoles(['admin']);
    csrfCheck();
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($name === '' || mb_strlen($name) > 80) {
        flash('Category name is required (max 80 characters).');
    } elseif (mb_strlen($description) > 255) {
        flash('Description can have at most 255 characters.');
    } elseif (createCategory($name, $description)) {
        flash('Category created.');
    } else {
        flash('A category with this name already exists.');
    }
    redirect('/admin/categories');
}

if (preg_match('#^/admin/categories/(\d+)/edit$#', $path, $m)) {
    requireRoles(['admin']);
    $id       = (int) $m[1];
    $category = categoryById($id);
    if (!$category) {
        notFound();
    }

    $error = '';
    if ($method === 'POST') {
        csrfCheck();
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || mb_strlen($name) > 80) {
            $error = 'Category name is required (max 80 characters).';
        } elseif (mb_strlen($description) > 255) {
            $error = 'Description can have at most 255 characters.';
        } elseif (!updateCategory($id, $name, $description)) {
            $error = 'A category with this name already exists.';
        } else {
            flash('Category updated.');
            redirect('/admin/categories');
        }
        $category = ['id' => $id, 'name' => $name, 'description' => $description];
    }

    render('admin/category-edit', ['category' => $category, 'error' => $error]);
    exit;
}

if (preg_match('#^/admin/categories/(\d+)/delete$#', $path, $m) && $method === 'POST') {
    requireRoles(['admin']);
    csrfCheck();
    flash(deleteCategory((int) $m[1])
        ? 'Category deleted.'
        : 'This category still contains articles and cannot be deleted.');
    redirect('/admin/categories');
}

if ($path === '/admin/users/save' && $method === 'POST') {
    $admin = requireRoles(['admin']);
    csrfCheck();
    try {
        saveUsers((int) $admin['id'], (array) ($_POST['roles'] ?? []), (array) ($_POST['active'] ?? []));
        flash('Users saved.');
    } catch (Throwable $e) {
        error_log('[Admin] ' . $e->getMessage());
        flash('The changes could not be saved. Nothing was changed.');
    }
    redirect('/admin/users');
}


if ($path === '/') {
    render('home', ['featured' => publishedNews(1, 3)['items']]);
    exit;
}

if ($path === '/news') {
    render('news', [
        'categories' => allCategories(),
        'cat'        => (int) ($_GET['category'] ?? 0),
        'q'          => trim($_GET['q'] ?? ''),
    ]);
    exit;
}

if (preg_match('#^/news/(\d+)$#', $path, $m)) {
    $news = newsById((int) $m[1]);
    if (!$news) {
        notFound();
    }
    render('news-detail', ['news' => $news, 'image' => newsImage((int) $m[1])]);
    exit;
}

if (preg_match('#^/games/(\d+)$#', $path, $m)) {
    try {
        $res = rawgGame((int) $m[1]);
    } catch (RuntimeException $e) {
        http_response_code(502);
        render('error', ['message' => 'Game details are currently unavailable.']);
        exit;
    }
    $game  = $res['payload'];
    $user  = currentUser();
    $entry = $user ? libraryEntry((int) $user['id'], (int) $game['id']) : null;
    render('game', [
        'game'      => $game,
        'entry'     => $entry,
        'fetchedAt' => $res['fetched_at'],
        'stale'     => $res['stale'],
    ]);
    exit;
}

if ($path === '/library') {
    $user = requireLogin();
    render('library', ['library' => libraryGrouped((int) $user['id'])]);
    exit;
}

if ($path === '/profile') {
    $user = requireLogin();
    render('profile', [
        'profileError' => '',
        'form'         => ['name' => $user['name'], 'email' => $user['email']],
    ]);
    exit;
}

if ($path === '/about') {
    render('about');
    exit;
}

if ($path === '/login') {
    render('login', ['error' => '', 'email' => '']);
    exit;
}

if ($path === '/register') {
    render('register', ['errors' => [], 'name' => '', 'email' => '']);
    exit;
}

if ($path === '/admin/news') {
    $user = requireRoles(['editor', 'admin']);
    render('admin/news', ['items' => adminNewsList($user, trim($_GET['q'] ?? ''))]);
    exit;
}

if ($path === '/admin/categories') {
    requireRoles(['admin']);
    render('admin/categories', ['categories' => allCategories()]);
    exit;
}

if ($path === '/admin/users') {
    requireRoles(['admin']);
    render('admin/users', ['users' => allUsers()]);
    exit;
}

notFound();