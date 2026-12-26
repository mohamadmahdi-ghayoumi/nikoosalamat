<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$config = require __DIR__ . '/config.php';
$dataDir = __DIR__ . '/app/data';
$uploadDir = __DIR__ . '/uploads';

if (!is_dir($dataDir)) {
    mkdir($dataDir, 0750, true);
}
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

function respond(mixed $payload = null, int $status = 200): never
{
    http_response_code($status);
    if ($status !== 204) {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

function fail(string $message, int $status = 400): never
{
    respond(['detail' => $message], $status);
}

function body(): array
{
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw ?: '{}', true);
    if (!is_array($payload)) {
        fail('بدنه درخواست معتبر نیست', 422);
    }
    return $payload;
}

function stringLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
}

function normalizeDigits(string $value): string
{
    return strtr($value, array_combine(
        preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
        str_split('01234567890123456789')
    ));
}

function normalizeMobile(string $value): string
{
    $value = preg_replace('/[\s\-()]/u', '', normalizeDigits($value));
    if (preg_match('/^(?:\+98|0098|98)9[0-9]{9}$/', $value)) return '0' . substr($value, -10);
    return preg_match('/^9[0-9]{9}$/', $value) ? '0' . $value : $value;
}

function normalizeSearch(string $value): string
{
    $value = strtr(normalizeDigits($value), ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', "\u{200C}" => ' ', 'ـ' => '']);
    $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $value);
    return strtolower(trim(preg_replace('/\s+/u', ' ', $value)));
}

function authToken(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
        return null;
    }
    return trim($matches[1]);
}

function verifyLegacyPassword(string $password, string $encoded): bool
{
    $parts = explode('$', $encoded);
    if (count($parts) !== 4 || $parts[0] !== 'pbkdf2_sha256') {
        return false;
    }
    [$algorithm, $iterations, $saltHex, $expectedHex] = $parts;
    if (!ctype_digit($iterations) || !ctype_xdigit($saltHex) || !ctype_xdigit($expectedHex)) {
        return false;
    }
    $digest = hash_pbkdf2('sha256', $password, hex2bin($saltHex), (int) $iterations, 0, true);
    return hash_equals(strtolower($expectedHex), bin2hex($digest));
}

function verifyStoredPassword(string $password, string $hash): bool
{
    return str_starts_with($hash, 'pbkdf2_sha256$')
        ? verifyLegacyPassword($password, $hash)
        : password_verify($password, $hash);
}

function requireAdmin(PDO $db): array
{
    $token = authToken();
    if (!$token) {
        fail('ابتدا وارد حساب ادمین شوید', 401);
    }
    $statement = $db->prepare(
        'SELECT admins.id, admins.email, admin_sessions.expires_at
         FROM admin_sessions JOIN admins ON admins.id = admin_sessions.admin_id
         WHERE admin_sessions.token_hash = ?'
    );
    $statement->execute([hash('sha256', $token)]);
    $admin = $statement->fetch();
    if (!$admin || strtotime($admin['expires_at']) <= time()) {
        fail('نشست شما معتبر نیست', 401);
    }
    return $admin;
}

function productRow(array $row): array
{
    $row['id'] = (int) $row['id'];
    $row['price'] = (int) $row['price'];
    $row['featured'] = (bool) $row['featured'];
    $row['catalog'] = json_decode($row['catalog'] ?? '{}', true) ?: new stdClass();
    return $row;
}

function contentRow(array $row): array
{
    $row['id'] = (int) $row['id'];
    $row['published'] = (bool) $row['published'];
    return $row;
}

function saveImage(?string $imageData, string $uploadDir): ?string
{
    if (!$imageData) {
        return null;
    }
    if (!preg_match('#^data:image/(jpeg|png|webp);base64,(.+)$#s', $imageData, $matches)) {
        fail('فرمت تصویر باید JPG، PNG یا WebP باشد', 422);
    }
    $binary = base64_decode($matches[2], true);
    if ($binary === false || strlen($binary) > 3 * 1024 * 1024) {
        fail('تصویر نامعتبر یا بزرگ‌تر از ۳ مگابایت است', 422);
    }
    $extension = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    if (file_put_contents($uploadDir . '/' . $filename, $binary, LOCK_EX) === false) {
        fail('ذخیره تصویر انجام نشد', 500);
    }
    return '/uploads/' . $filename;
}

function removeUploadedImage(?string $imageUrl, string $uploadDir): void
{
    if ($imageUrl && str_starts_with($imageUrl, '/uploads/')) {
        @unlink($uploadDir . '/' . basename($imageUrl));
    }
}

try {
    $db = new PDO('sqlite:' . $dataDir . '/sovara.db', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 5000');
} catch (Throwable $error) {
    fail('دیتابیس در دسترس نیست؛ افزونه PDO_SQLite هاست را فعال کنید', 503);
}

// Chat polling must not re-run unrelated catalog migrations or password hashing.
// Admin support routes still validate the normal, expiring database session.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
require_once __DIR__ . '/app/support.php';
require_once __DIR__ . '/app/faqs.php';
require_once __DIR__ . '/app/home-text.php';
require_once __DIR__ . '/app/site-config.php';
try {
    siteConfigRoutes($db, $path, $method, $uploadDir);
    homeTextRoutes($db, $path, $method);
    faqRoutes($db, $path, $method);
    supportRoutes($db, $config, $path, $method);
} catch (Throwable $error) {
    // Do not leak message contents, credentials or SQL on storage/network errors.
    fail('سرویس موقتاً در دسترس نیست؛ کمی بعد دوباره تلاش کنید', 503);
}

$productColumns = $db->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('catalog', $productColumns, true)) {
    try {
        $db->exec("ALTER TABLE products ADD COLUMN catalog TEXT NOT NULL DEFAULT '{}'");
    } catch (PDOException $error) {
        // Another request may have completed this one-time migration already.
        $productColumns = $db->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('catalog', $productColumns, true)) { throw $error; }
    }
}

$db->exec(
    'CREATE TABLE IF NOT EXISTS content_pages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        eyebrow TEXT NOT NULL,
        title TEXT NOT NULL,
        summary TEXT NOT NULL,
        body TEXT NOT NULL,
        image_url TEXT,
        published INTEGER NOT NULL DEFAULT 1,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )'
);
$db->exec(
    'CREATE TABLE IF NOT EXISTS articles (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL UNIQUE,
        title TEXT NOT NULL,
        excerpt TEXT NOT NULL,
        body TEXT NOT NULL,
        image_url TEXT,
        published INTEGER NOT NULL DEFAULT 1,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )'
);

$articleColumns = $db->query('PRAGMA table_info(articles)')->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('category', $articleColumns, true)) {
    try {
        $db->exec("ALTER TABLE articles ADD COLUMN category TEXT NOT NULL DEFAULT 'general'");
    } catch (PDOException $error) {
        $articleColumns = $db->query('PRAGMA table_info(articles)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('category', $articleColumns, true)) throw $error;
    }
}

function magazineCategory(mixed $category): string
{
    if (!is_string($category) || !in_array($category, ['general', 'hoof-trimming', 'diseases', 'scientific', 'sheep-goats', 'agriculture', 'horses', 'human'], true)) {
        fail('دسته‌بندی مجله معتبر نیست', 422);
    }
    return $category;
}

$seedPages = [
    ['foot-and-mouth', 'راهکارهای مراقبت', 'تب برفکی و مراقبت دهانی دام', 'اطلاعات محصولات و ارتباط با تیم مشاوره', "این بخش به معرفی محصولات مراقبت دهانی دام و اطلاعات مرتبط با تب برفکی اختصاص دارد. برای دریافت مشخصات محصول و بررسی تناسب آن با نیاز دامداری، با تیم نیکو سلامت در تماس باشید.\n\nتشخیص بیماری و برنامه درمان باید توسط دامپزشک انجام شود؛ اطلاعات این صفحه جایگزین معاینه و توصیه دامپزشک نیست."],
    ['digital-dermatitis', 'مراقبت از سُم', 'درماتیت انگشتی', 'آشنایی با راهکارهای مراقبت از ناحیه انگشتان دام', "در این بخش با محصولات و اطلاعات مرتبط با مراقبت از پوست ناحیه انگشتان و سُم دام آشنا می‌شوید. برای دریافت مشخصات و راهنمای انتخاب محصولات، با تیم نیکو سلامت تماس بگیرید.\n\nبررسی علت ضایعات و انتخاب روش درمان به ارزیابی دامپزشک نیاز دارد."],
    ['wounds-injuries', 'مراقبت از دام', 'زخم‌ها و آسیب‌ها', 'دریافت اطلاعات محصولات مراقبتی متناسب با نیاز دامداری', "برای آشنایی با مشخصات محصولات مراقبتی و کاربردهای درج‌شده روی برچسب آن‌ها، با تیم نیکو سلامت در ارتباط باشید.\n\nرسیدگی به زخم یا آسیب و انتخاب روش درمان باید با نظر دامپزشک انجام شود؛ از مصرف خودسرانه محصولات خارج از کاربرد تأییدشده آن‌ها خودداری کنید."],
    ['hoof-care', 'مراقبت تخصصی', 'مراقبت از سُم', 'راهکارهای پیشگیری و مراقبت برای حرکت سالم دام', 'در این صفحه می‌توانید معرفی محصولات، نکات مراقبتی و محتوای مرتبط با سلامت سُم را منتشر کنید.'],
    ['udder-health', 'سلامت گله', 'سلامت پستان', 'مراقبت روزانه و حمایت از سلامت پستان دام', 'این صفحه برای معرفی راهکارها، محصولات و مطالب آموزشی مرتبط با سلامت پستان در نظر گرفته شده است.'],
    ['farm-disinfection', 'بهداشت دامداری', 'ضدعفونی دامداری', 'بهداشت محیط، تجهیزات و جایگاه دام', 'در این بخش می‌توانید روش‌ها و محصولات مرتبط با ضدعفونی و مدیریت بهداشت جایگاه را معرفی کنید.'],
    ['animal-hygiene', 'مراقبت حرفه‌ای', 'بهداشت دام و اسب', 'محصولات و مطالب کاربردی برای مراقبت حرفه‌ای', 'این صفحه محل انتشار راهکارهای بهداشتی و مراقبتی ویژه دام و اسب است.'],
    ['fly-control', 'راهکارها', 'مقابله با مگس', 'اطلاعات راهکارهای مقابله با مگس', 'برای دریافت اطلاعات بیشتر درباره راهکارهای مقابله با مگس، با تیم نیکو سلامت در ارتباط باشید.'],
    ['green-fertilizers', 'راهکارها', 'کودهای سبز', 'اطلاعات راهکارهای کود سبز', 'برای دریافت اطلاعات بیشتر درباره راهکارهای کود سبز، با تیم نیکو سلامت در ارتباط باشید.'],
];
$seedStatement = $db->prepare(
    'INSERT OR IGNORE INTO content_pages (slug, eyebrow, title, summary, body, published) VALUES (?, ?, ?, ?, ?, 1)'
);
foreach ($seedPages as $seedPage) {
    $seedStatement->execute($seedPage);
}

$adminPasswordReady = ($config['admin_password'] ?? '') !== 'CHANGE_ME_BEFORE_UPLOAD'
    && strlen((string) $config['admin_password']) >= 10;

if ($adminPasswordReady) {
    $configuredUsername = strtolower(trim((string) $config['admin_username']));
    $configuredPassword = (string) $config['admin_password'];
    $currentAdmin = $db->query('SELECT * FROM admins ORDER BY id LIMIT 1')->fetch();
    if (!$currentAdmin) {
        $statement = $db->prepare('INSERT INTO admins (email, password_hash) VALUES (?, ?)');
        $statement->execute([$configuredUsername, password_hash($configuredPassword, PASSWORD_DEFAULT)]);
    } elseif ($currentAdmin['email'] !== $configuredUsername
        || !verifyStoredPassword($configuredPassword, $currentAdmin['password_hash'])) {
        $statement = $db->prepare('UPDATE admins SET email = ?, password_hash = ? WHERE id = ?');
        $statement->execute([
            $configuredUsername,
            password_hash($configuredPassword, PASSWORD_DEFAULT),
            $currentAdmin['id'],
        ]);
        $db->prepare('DELETE FROM admin_sessions WHERE admin_id = ?')->execute([$currentAdmin['id']]);
    }
}

// Apply this content refresh once, preserving future edits made from the admin panel.
$db->exec('CREATE TABLE IF NOT EXISTS app_meta (meta_key TEXT PRIMARY KEY, meta_value TEXT NOT NULL)');
$contentVersion = $db->query("SELECT meta_value FROM app_meta WHERE meta_key = 'content_version'")->fetchColumn();
if ($contentVersion !== 'nikoosalamat-2026-02') {
    $productUpdates = [
        ['هوف ژل فارمیکِر', 'مراقبت از سُم', 'tin', 'پرفروش', '/images/hoof-gel.jpg', 'arnica-hoof-oil'],
        ['پماد پستان فارمیکِر', 'سلامت پستان', 'jar', 'پیشنهادی', '/images/udder-ointment.jpg', 'mane-shine-spray'],
        ['محلول ویروگاردیا', 'ضدعفونی دامداری', 'bottle', null, '/images/virucardia-solution.jpg', 'herbal-shampoo'],
        ['اسپری سُم فارمیکِر', 'مراقبت از سُم', 'spray', null, '/images/hoof-spray.jpg', 'muscle-relief-balm'],
        ['محلول بهداشت جایگاه دام', 'بهداشت دامداری', 'bottle', null, '/images/barn-hygiene.jpg', 'daily-coat-brush'],
        ['پاک‌کننده سُم فارمیکِر', 'مراقبت از سُم', 'bottle', null, '/images/hoof-cleaner.jpg', 'hoof-cleaner'],
    ];
    $db->beginTransaction();
    $statement = $db->prepare(
        'UPDATE products SET name = ?, category = ?, shape = ?, badge = ?, image_url = ? WHERE slug = ?'
    );
    foreach ($productUpdates as $productUpdate) {
        $statement->execute($productUpdate);
    }
    $categoryUpdates = [
        ['مراقبت از سُم', 'پیشگیری و مراقبت برای حرکت سالم دام', 'hoof', 'gold', 1, 'coat-care'],
        ['سلامت پستان', 'مراقبت روزانه و حمایت از سلامت گله', 'heart', 'rose', 2, 'hoof-care'],
        ['ضدعفونی دامداری', 'بهداشت محیط، تجهیزات و جایگاه دام', 'shield', 'green', 3, 'protection'],
        ['بهداشت دام و اسب', 'محصولات کاربردی برای مراقبت حرفه‌ای', 'spray', 'blue', 4, 'grooming'],
    ];
    $statement = $db->prepare(
        'UPDATE categories SET name = ?, description = ?, icon = ?, color = ?, sort_order = ? WHERE slug = ?'
    );
    foreach ($categoryUpdates as $categoryUpdate) {
        $statement->execute($categoryUpdate);
    }
    $statement = $db->prepare(
        "INSERT OR REPLACE INTO app_meta (meta_key, meta_value) VALUES ('content_version', ?)"
    );
    $statement->execute(['nikoosalamat-2026-02']);
    $db->commit();
}

// Correct only brand spelling in existing content; keep admin edits and media intact.
if ($db->query("SELECT meta_value FROM app_meta WHERE meta_key = 'brand_spelling_v1'")->fetchColumn() !== 'done') {
    $db->beginTransaction();
    $brandFields = [
        'products' => ['name', 'catalog'],
        'categories' => ['name', 'description'],
        'content_pages' => ['eyebrow', 'title', 'summary', 'body'],
        'articles' => ['title', 'excerpt', 'body'],
    ];
    foreach ($brandFields as $table => $fields) {
        foreach ($fields as $field) {
            $statement = $db->prepare("UPDATE $table SET $field = replace($field, ?, ?) WHERE instr($field, ?) > 0");
            foreach (['فارمیکور', 'فارمیکو', 'فارمیوکر', 'فارمیکر'] as $oldSpelling) {
                $statement->execute([$oldSpelling, 'فارمیکِر', $oldSpelling]);
            }
        }
    }
    $db->exec("INSERT OR REPLACE INTO app_meta (meta_key, meta_value) VALUES ('brand_spelling_v1', 'done')");
    $db->commit();
}

// Only public, currently published URLs are included. Never include admin,
// search results, filters or draft content in the discovery feed.
if (in_array($method, ['GET', 'HEAD'], true) && $path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    $origin = 'https://nikoosalamat.ir';
    $urls = [];
    foreach (['/', '/products', '/mag/', '/solutions', '/about', '/contact'] as $url) { $urls[] = [$url, null]; }
    foreach ($db->query('SELECT id FROM products ORDER BY id')->fetchAll() as $row) { $urls[] = ['/products/' . (int) $row['id'], null]; }
    if ($db->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='site_config'")->fetchColumn()) {
        $sitePublished=json_decode((string)$db->query('SELECT published FROM site_config WHERE id=1')->fetchColumn(),true) ?: [];
        foreach (array_keys($sitePublished['pages'] ?? []) as $slug) $urls[]=['/site/'.rawurlencode((string)$slug),null];
    }
    foreach (['articles' => '/articles/', 'content_pages' => '/pages/'] as $table => $prefix) {
        foreach ($db->query("SELECT slug, updated_at FROM $table WHERE published = 1 ORDER BY id")->fetchAll() as $row) {
            $urls[] = [$prefix . rawurlencode($row['slug']), $row['updated_at']];
        }
    }
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as [$url, $updated]) {
        echo '<url><loc>' . htmlspecialchars($origin . $url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
        if ($updated && ($time = strtotime($updated . ' UTC')) !== false) { echo '<lastmod>' . gmdate('Y-m-d\TH:i:s\Z', $time) . '</lastmod>'; }
        echo '</url>';
    }
    echo '</urlset>';
    exit;
}

if ($method === 'GET' && $path === '/api/health') {
    respond(['status' => 'ok']);
}

if ($method === 'GET' && $path === '/api/categories') {
    $rows = $db->query('SELECT * FROM categories ORDER BY sort_order, id')->fetchAll();
    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['sort_order'] = (int) $row['sort_order'];
    }
    respond($rows);
}

if ($method === 'GET' && $path === '/api/search') {
    $query = $_GET['q'] ?? '';
    if (!is_string($query) || stringLength($query) > 120) fail('عبارت جست‌وجو باید حداکثر ۱۲۰ حرف باشد', 422);
    $query = trim($query);
    $normalized = normalizeSearch($query);
    if ($normalized === '') respond(['query' => $query, 'total' => 0, 'results' => []]);
    $candidates = [
        ['kind' => 'page', 'title' => 'درباره حال نیکو سلامت', 'excerpt' => 'معرفی شرکت، حوزه‌های فعالیت و همکاری با فارمیکِر', 'path' => '/about'],
        ['kind' => 'page', 'title' => 'ارتباط با ما', 'excerpt' => 'تماس با مدیر فروش، آدرس، فرم تماس و سؤالات متداول', 'path' => '/contact'],
        ['kind' => 'page', 'title' => 'راهکارهای مراقبت از سلامت دام', 'excerpt' => 'موضوعات مراقبت از سُم، سلامت پستان و بهداشت دام', 'path' => '/solutions'],
    ];
    foreach ($db->query('SELECT id, name, category FROM products ORDER BY id')->fetchAll() as $row) {
        $candidates[] = ['kind' => 'product', 'title' => $row['name'], 'excerpt' => $row['category'], 'path' => '/products/' . $row['id']];
    }
    foreach ([['article', 'articles', 'excerpt', 'articles'], ['page', 'content_pages', 'summary', 'pages']] as [$kind, $table, $excerpt, $prefix]) {
        foreach ($db->query("SELECT slug, title, $excerpt, body FROM $table WHERE published = 1 ORDER BY id")->fetchAll() as $row) {
            $candidates[] = ['kind' => $kind, 'title' => $row['title'], 'excerpt' => $row[$excerpt], 'path' => '/' . $prefix . '/' . $row['slug'], 'body' => $row['body']];
        }
    }
    $results = [];
    foreach ($candidates as $item) {
        $haystack = normalizeSearch($item['title'] . ' ' . $item['excerpt'] . ' ' . ($item['body'] ?? ''));
        foreach (explode(' ', $normalized) as $term) {
            if (!str_contains($haystack, $term)) continue 2;
        }
        unset($item['body']);
        $item['rank'] = str_contains(normalizeSearch($item['title']), $normalized) ? 0 : 1;
        preg_match('/^.{0,160}/us', trim(preg_replace('/\s+/u', ' ', $item['excerpt'])), $snippet);
        $item['excerpt'] = $snippet[0] ?? '';
        $results[] = $item;
    }
    usort($results, fn($a, $b) => $a['rank'] <=> $b['rank']);
    $total = count($results);
    $results = array_map(function ($item) { unset($item['rank']); return $item; }, array_slice($results, 0, 30));
    respond(['query' => $query, 'total' => $total, 'results' => $results]);
}

if ($method === 'GET' && $path === '/api/products') {
    if (array_key_exists('featured', $_GET)) {
        $featured = filter_var($_GET['featured'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        $statement = $db->prepare('SELECT * FROM products WHERE featured = ? ORDER BY id');
        $statement->execute([$featured]);
        $rows = $statement->fetchAll();
    } else {
        $rows = $db->query('SELECT * FROM products ORDER BY id')->fetchAll();
    }
    respond(array_map('productRow', $rows));
}

if ($method === 'GET' && preg_match('#^/api/products/(\d+)$#', $path, $matches)) {
    $statement = $db->prepare('SELECT * FROM products WHERE id = ?');
    $statement->execute([(int) $matches[1]]);
    $product = $statement->fetch();
    if (!$product) {
        fail('محصول پیدا نشد', 404);
    }
    respond(productRow($product));
}

if ($method === 'GET' && preg_match('#^/api/pages/([a-z0-9-]+)$#', $path, $matches)) {
    $statement = $db->prepare('SELECT * FROM content_pages WHERE slug = ? AND published = 1');
    $statement->execute([$matches[1]]);
    $page = $statement->fetch();
    if (!$page) {
        fail('صفحه پیدا نشد', 404);
    }
    respond(contentRow($page));
}

if ($method === 'GET' && $path === '/api/articles') {
    $rows = $db->query('SELECT * FROM articles WHERE published = 1 ORDER BY created_at DESC, id DESC')->fetchAll();
    respond(array_map('contentRow', $rows));
}

if ($method === 'GET' && preg_match('#^/api/articles/([a-z0-9-]+)$#', $path, $matches)) {
    $statement = $db->prepare('SELECT * FROM articles WHERE slug = ? AND published = 1');
    $statement->execute([$matches[1]]);
    $article = $statement->fetch();
    if (!$article) {
        fail('مقاله پیدا نشد', 404);
    }
    respond(contentRow($article));
}

if ($method === 'GET' && $path === '/api/home') {
    $categories = $db->query('SELECT * FROM categories ORDER BY sort_order, id')->fetchAll();
    foreach ($categories as &$category) {
        $category['id'] = (int) $category['id'];
        $category['sort_order'] = (int) $category['sort_order'];
    }
    $products = array_map(
        'productRow',
        $db->query('SELECT * FROM products WHERE featured = 1 ORDER BY id LIMIT 4')->fetchAll()
    );
    respond([
        'hero' => [
            'eyebrow' => 'دانش دامپزشکی، مراقبت مطمئن',
            'title' => 'سلامت دام،',
            'highlighted_title' => 'سرمایه‌ی هر روز شماست.',
            'description' => 'نیکو سلامت؛ همراه دامداران، اسب‌داران و فعالان کشاورزی با محصولات تخصصی مراقبت، بهداشت و پیشگیری متناسب با نیازهای دامداری ایران.',
            'primary_action' => 'مشاهده محصولات',
            'secondary_action' => 'بیشتر درباره ما',
        ],
        'benefits' => [
            ['title' => 'تنوع محصول، تعهد به کیفیت', 'description' => 'محصولات تخصصی برای انواع نیازها', 'icon' => 'badge-check'],
            ['title' => 'از علم تا نوآوری سبز', 'description' => 'تلفیق دانش، تجربه و شیمی سبز', 'icon' => 'flask-conical'],
            ['title' => 'مشاوره تخصصی', 'description' => 'همراه شما برای انتخاب درست', 'icon' => 'sprout'],
            ['title' => 'ارسال به سراسر ایران', 'description' => 'تحویل سریع و مطمئن', 'icon' => 'truck'],
        ],
        'categories' => $categories,
        'featured_products' => $products,
        'story' => [
            'eyebrow' => 'درباره نیکو سلامت',
            'title' => 'سلامت پایدار دام، از انتخاب درست آغاز می‌شود',
            'description' => 'نیکو سلامت با تمرکز بر نیاز واقعی دامداری‌ها و مراکز پرورش اسب، محصولات تخصصی مراقبت از سُم، سلامت پستان، ضدعفونی و بهداشت جایگاه را با رویکردی علمی و مسئولانه عرضه می‌کند.',
        ],
    ]);
}

if ($method === 'POST' && $path === '/api/admin/login') {
    if (!$adminPasswordReady) {
        fail('رمز مدیریت هنوز در config.php تنظیم نشده است', 503);
    }
    $payload = body();
    $username = strtolower(trim((string) ($payload['username'] ?? '')));
    $password = (string) ($payload['password'] ?? '');
    $statement = $db->prepare('SELECT * FROM admins WHERE email = ?');
    $statement->execute([$username]);
    $admin = $statement->fetch();
    if (!$admin || !verifyStoredPassword($password, $admin['password_hash'])) {
        fail('نام کاربری یا رمز عبور نادرست است', 401);
    }
    $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $expires = gmdate('c', time() + ((int) ($config['session_hours'] ?? 8) * 3600));
    $db->prepare('DELETE FROM admin_sessions WHERE expires_at <= ?')->execute([gmdate('c')]);
    $db->prepare('INSERT INTO admin_sessions (token_hash, admin_id, expires_at) VALUES (?, ?, ?)')
        ->execute([hash('sha256', $token), $admin['id'], $expires]);
    respond(['token' => $token, 'username' => $admin['email'], 'expires_at' => $expires]);
}

if ($method === 'GET' && $path === '/api/admin/me') {
    $admin = requireAdmin($db);
    respond(['username' => $admin['email']]);
}

if ($method === 'POST' && $path === '/api/admin/logout') {
    $token = authToken();
    if ($token) {
        $db->prepare('DELETE FROM admin_sessions WHERE token_hash = ?')->execute([hash('sha256', $token)]);
    }
    respond(null, 204);
}

if (($method === 'POST' && $path === '/api/admin/products')
    || ($method === 'PUT' && preg_match('#^/api/admin/products/(\d+)$#', $path, $matches))) {
    requireAdmin($db);
    $current = null;
    $productId = null;
    if ($method === 'PUT') {
        $productId = (int) $matches[1];
        $statement = $db->prepare('SELECT * FROM products WHERE id = ?');
        $statement->execute([$productId]);
        $current = $statement->fetch();
        if (!$current) { fail('محصول پیدا نشد', 404); }
    }
    $payload = body();
    $slug = trim((string) ($payload['slug'] ?? ''));
    $name = trim((string) ($payload['name'] ?? ''));
    $category = trim((string) ($payload['category'] ?? ''));
    $price = filter_var($payload['price'] ?? null, FILTER_VALIDATE_INT);
    $tone = (string) ($payload['tone'] ?? 'olive');
    $shape = (string) ($payload['shape'] ?? 'bottle');
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
        || stringLength($name) < 2 || stringLength($name) > 120
        || strlen($slug) > 80 || stringLength($category) < 2 || stringLength($category) > 80
        || stringLength((string) ($payload['badge'] ?? '')) > 30
        || $price === false || $price < 0 || $price > 2000000000
        || !in_array($tone, ['amber', 'wine', 'olive', 'cream'], true)
        || !in_array($shape, ['tin', 'spray', 'bottle', 'jar'], true)) {
        fail('اطلاعات محصول معتبر نیست', 422);
    }

    $newImage = saveImage(isset($payload['image_data']) ? (string) $payload['image_data'] : null, $uploadDir);
    $imageUrl = $newImage ?: (!empty($payload['remove_image']) ? null : ($current['image_url'] ?? null));

    try {
        $values = [
            $slug,
            $name,
            $category,
            $price,
            $tone,
            $shape,
            trim((string) ($payload['badge'] ?? '')) ?: null,
            !empty($payload['featured']) ? 1 : 0,
            $imageUrl,
        ];
        if ($current) {
            $statement = $db->prepare(
                'UPDATE products SET slug = ?, name = ?, category = ?, price = ?, tone = ?,
                 shape = ?, badge = ?, featured = ?, image_url = ? WHERE id = ?'
            );
            $values[] = $productId;
        } else {
            $statement = $db->prepare(
                'INSERT INTO products (slug, name, category, price, tone, shape, badge, featured, image_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
        }
        $statement->execute($values);
        if (!$current) { $productId = (int) $db->lastInsertId(); }
    } catch (PDOException $error) {
        removeUploadedImage($newImage, $uploadDir);
        fail('این شناسه محصول قبلاً استفاده شده است', 409);
    }
    if ($current && $current['image_url'] !== $imageUrl) {
        removeUploadedImage($current['image_url'], $uploadDir);
    }
    $statement = $db->prepare('SELECT * FROM products WHERE id = ?');
    $statement->execute([$productId]);
    respond(productRow($statement->fetch()), $current ? 200 : 201);
}

if ($method === 'PUT' && preg_match('#^/api/admin/products/(\d+)/catalog$#', $path, $matches)) {
    requireAdmin($db);
    $statement = $db->prepare('SELECT * FROM products WHERE id = ?');
    $statement->execute([(int) $matches[1]]);
    $product = $statement->fetch();
    if (!$product) { fail('محصول پیدا نشد', 404); }
    $payload = body();
    $previous = json_decode($product['catalog'] ?? '{}', true) ?: [];
    $oldGallery = $previous['gallery'] ?? [];
    $gallery = $payload['gallery'] ?? [];
    $imageData = $payload['gallery_data'] ?? [];
    $features = $payload['features'] ?? [];
    if (!is_array($gallery) || !is_array($imageData) || !is_array($features)
        || !array_is_list($gallery) || !array_is_list($imageData) || !array_is_list($features)
        || count($gallery) + count($imageData) > 5 || count($features) > 20) {
        fail('حداکثر ۵ تصویر و ۲۰ ویژگی قابل ثبت است', 422);
    }
    foreach ($gallery as $url) {
        if (!is_string($url) || !in_array($url, $oldGallery, true)) { fail('تصویر گالری معتبر نیست', 422); }
    }
    foreach ($features as $feature) {
        if (!is_string($feature) || stringLength($feature) > 1000) { fail('ویژگی محصول معتبر نیست', 422); }
    }
    $catalog = ['gallery' => $gallery, 'features' => array_values($features)];
    foreach (['summary' => 350, 'description' => 15000, 'usage' => 10000, 'introduction_title' => 100, 'features_title' => 100, 'usage_title' => 100] as $key => $limit) {
        if (isset($payload[$key]) && !is_string($payload[$key])) { fail('اطلاعات محصول معتبر نیست', 422); }
        $fallback = in_array($key, ['introduction_title', 'features_title', 'usage_title'], true) ? ($previous[$key] ?? '') : '';
        $catalog[$key] = trim($payload[$key] ?? $fallback);
        if (stringLength($catalog[$key]) > $limit) { fail('متن محصول بیش از حد طولانی است', 422); }
    }
    $totalImageBytes = 0;
    foreach ($imageData as $data) {
        if (!is_string($data) || !preg_match('#^data:image/(jpeg|png|webp);base64,(.+)$#s', $data, $imageMatch)) { fail('تصویر معتبر نیست', 422); }
        $binary = base64_decode($imageMatch[2], true);
        if ($binary === false || strlen($binary) > 3 * 1024 * 1024) { fail('تصویر نامعتبر یا بزرگ‌تر از ۳ مگابایت است', 422); }
        $totalImageBytes += strlen($binary);
        if ($totalImageBytes > 5 * 1024 * 1024) { fail('حجم مجموع تصاویر جدید حداکثر ۵ مگابایت باشد', 422); }
    }
    foreach ($imageData as $data) {
        $catalog['gallery'][] = saveImage($data, $uploadDir);
    }
    $statement = $db->prepare('UPDATE products SET catalog = ? WHERE id = ?');
    $statement->execute([json_encode($catalog, JSON_UNESCAPED_UNICODE), $product['id']]);
    foreach ($oldGallery as $url) {
        if (!in_array($url, $catalog['gallery'], true)) { removeUploadedImage($url, $uploadDir); }
    }
    $product['catalog'] = json_encode($catalog, JSON_UNESCAPED_UNICODE);
    respond(productRow($product));
}

if ($method === 'GET' && $path === '/api/admin/pages') {
    requireAdmin($db);
    respond(array_map('contentRow', $db->query('SELECT * FROM content_pages ORDER BY id')->fetchAll()));
}

if ($method === 'PUT' && preg_match('#^/api/admin/pages/(\d+)$#', $path, $matches)) {
    requireAdmin($db);
    $pageId = (int) $matches[1];
    $statement = $db->prepare('SELECT * FROM content_pages WHERE id = ?');
    $statement->execute([$pageId]);
    $current = $statement->fetch();
    if (!$current) {
        fail('صفحه پیدا نشد', 404);
    }
    $payload = body();
    $eyebrow = trim((string) ($payload['eyebrow'] ?? ''));
    $title = trim((string) ($payload['title'] ?? ''));
    $summary = trim((string) ($payload['summary'] ?? ''));
    $pageBody = trim((string) ($payload['body'] ?? ''));
    if (stringLength($eyebrow) < 2 || stringLength($eyebrow) > 80
        || stringLength($title) < 2 || stringLength($title) > 160
        || stringLength($summary) < 2 || stringLength($summary) > 500
        || stringLength($pageBody) < 2 || stringLength($pageBody) > 30000) {
        fail('اطلاعات صفحه معتبر نیست', 422);
    }
    $newImage = saveImage(isset($payload['image_data']) ? (string) $payload['image_data'] : null, $uploadDir);
    $imageUrl = $newImage ?: (!empty($payload['remove_image']) ? null : $current['image_url']);
    $statement = $db->prepare(
        'UPDATE content_pages SET eyebrow = ?, title = ?, summary = ?, body = ?, image_url = ?, published = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
    );
    $statement->execute([$eyebrow, $title, $summary, $pageBody, $imageUrl, !empty($payload['published']) ? 1 : 0, $pageId]);
    if (($newImage || !empty($payload['remove_image'])) && $current['image_url'] !== $imageUrl) {
        removeUploadedImage($current['image_url'], $uploadDir);
    }
    $statement = $db->prepare('SELECT * FROM content_pages WHERE id = ?');
    $statement->execute([$pageId]);
    respond(contentRow($statement->fetch()));
}

if ($method === 'POST' && $path === '/api/admin/article-images') {
    requireAdmin($db);
    $payload = body();
    $data = (string) ($payload['image_data'] ?? '');
    if (!$data || strlen($data) > 4194400) { fail('تصویر معتبر تا ۳ مگابایت انتخاب کنید', 422); }
    respond(['url' => saveImage($data, $uploadDir)], 201);
}

if ($method === 'GET' && $path === '/api/admin/articles') {
    requireAdmin($db);
    respond(array_map('contentRow', $db->query('SELECT * FROM articles ORDER BY created_at DESC, id DESC')->fetchAll()));
}

if ($method === 'POST' && $path === '/api/admin/articles') {
    requireAdmin($db);
    $payload = body();
    $slug = trim((string) ($payload['slug'] ?? ''));
    $title = trim((string) ($payload['title'] ?? ''));
    $excerpt = trim((string) ($payload['excerpt'] ?? ''));
    $articleBody = trim((string) ($payload['body'] ?? ''));
    $articleCategory = magazineCategory($payload['category'] ?? 'general');
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
        || stringLength($title) < 2 || stringLength($title) > 180
        || stringLength($excerpt) < 2 || stringLength($excerpt) > 500
        || stringLength($articleBody) < 2 || stringLength($articleBody) > 30000) {
        fail('اطلاعات مقاله معتبر نیست', 422);
    }
    $imageUrl = saveImage(isset($payload['image_data']) ? (string) $payload['image_data'] : null, $uploadDir);
    try {
        $statement = $db->prepare('INSERT INTO articles (slug, title, excerpt, body, image_url, published, category) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $statement->execute([$slug, $title, $excerpt, $articleBody, $imageUrl, !empty($payload['published']) ? 1 : 0, $articleCategory]);
    } catch (PDOException $error) {
        removeUploadedImage($imageUrl, $uploadDir);
        fail('این شناسه مقاله قبلاً استفاده شده است', 409);
    }
    $statement = $db->prepare('SELECT * FROM articles WHERE id = ?');
    $statement->execute([(int) $db->lastInsertId()]);
    respond(contentRow($statement->fetch()), 201);
}

if ($method === 'PUT' && preg_match('#^/api/admin/articles/(\d+)$#', $path, $matches)) {
    requireAdmin($db);
    $articleId = (int) $matches[1];
    $statement = $db->prepare('SELECT * FROM articles WHERE id = ?');
    $statement->execute([$articleId]);
    $current = $statement->fetch();
    if (!$current) {
        fail('مقاله پیدا نشد', 404);
    }
    $payload = body();
    $slug = trim((string) ($payload['slug'] ?? ''));
    $title = trim((string) ($payload['title'] ?? ''));
    $excerpt = trim((string) ($payload['excerpt'] ?? ''));
    $articleBody = trim((string) ($payload['body'] ?? ''));
    $articleCategory = magazineCategory($payload['category'] ?? $current['category']);
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)
        || stringLength($title) < 2 || stringLength($title) > 180
        || stringLength($excerpt) < 2 || stringLength($excerpt) > 500
        || stringLength($articleBody) < 2 || stringLength($articleBody) > 30000) {
        fail('اطلاعات مقاله معتبر نیست', 422);
    }
    $newImage = saveImage(isset($payload['image_data']) ? (string) $payload['image_data'] : null, $uploadDir);
    $imageUrl = $newImage ?: (!empty($payload['remove_image']) ? null : $current['image_url']);
    try {
        $statement = $db->prepare(
            'UPDATE articles SET slug = ?, title = ?, excerpt = ?, body = ?, image_url = ?, published = ?, category = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $statement->execute([$slug, $title, $excerpt, $articleBody, $imageUrl, !empty($payload['published']) ? 1 : 0, $articleCategory, $articleId]);
    } catch (PDOException $error) {
        removeUploadedImage($newImage, $uploadDir);
        fail('این شناسه مقاله قبلاً استفاده شده است', 409);
    }
    if (($newImage || !empty($payload['remove_image'])) && $current['image_url'] !== $imageUrl) {
        removeUploadedImage($current['image_url'], $uploadDir);
    }
    $statement = $db->prepare('SELECT * FROM articles WHERE id = ?');
    $statement->execute([$articleId]);
    respond(contentRow($statement->fetch()));
}

if ($method === 'DELETE' && preg_match('#^/api/admin/articles/(\d+)$#', $path, $matches)) {
    requireAdmin($db);
    $statement = $db->prepare('SELECT image_url FROM articles WHERE id = ?');
    $statement->execute([(int) $matches[1]]);
    $article = $statement->fetch();
    if (!$article) {
        fail('مقاله پیدا نشد', 404);
    }
    $db->prepare('DELETE FROM articles WHERE id = ?')->execute([(int) $matches[1]]);
    removeUploadedImage($article['image_url'], $uploadDir);
    respond(null, 204);
}

if ($method === 'DELETE' && preg_match('#^/api/admin/products/(\d+)$#', $path, $matches)) {
    requireAdmin($db);
    $statement = $db->prepare('SELECT image_url, catalog FROM products WHERE id = ?');
    $statement->execute([(int) $matches[1]]);
    $product = $statement->fetch();
    if (!$product) {
        fail('محصول پیدا نشد', 404);
    }
    $db->prepare('DELETE FROM products WHERE id = ?')->execute([(int) $matches[1]]);
    removeUploadedImage($product['image_url'], $uploadDir);
    $catalog = json_decode($product['catalog'] ?? '{}', true) ?: [];
    foreach ($catalog['gallery'] ?? [] as $url) { removeUploadedImage($url, $uploadDir); }
    respond(null, 204);
}

if ($method === 'POST' && $path === '/api/newsletter') {
    $payload = body();
    $mobile = normalizeMobile((string) ($payload['mobile'] ?? ''));
    if (!preg_match('/^(?:\+98|0098|98|0)?9\d{9}$/', $mobile)) {
        fail('شماره موبایل معتبر نیست', 422);
    }
    $mobile = preg_replace('/^(?:\+98|0098|98)/', '0', $mobile);
    $statement = $db->prepare('SELECT id FROM newsletter_members WHERE mobile = ?');
    $statement->execute([$mobile]);
    if ($statement->fetch()) {
        respond(['message' => 'این شماره قبلاً عضو باشگاه شده است', 'created' => false], 201);
    }
    $db->prepare('INSERT INTO newsletter_members (mobile) VALUES (?)')->execute([$mobile]);
    respond(['message' => 'عضویت شما با موفقیت ثبت شد', 'created' => true], 201);
}

if ($method === 'POST' && $path === '/api/cart/quote') {
    $payload = body();
    $lines = [];
    $subtotal = 0;
    foreach (($payload['items'] ?? []) as $item) {
        $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($item['quantity'] ?? 1, FILTER_VALIDATE_INT);
        if (!$productId || !$quantity || $quantity < 1 || $quantity > 20) {
            fail('سبد خرید معتبر نیست', 422);
        }
        $statement = $db->prepare('SELECT id, name, price FROM products WHERE id = ?');
        $statement->execute([$productId]);
        $product = $statement->fetch();
        if (!$product) {
            fail("محصول {$productId} پیدا نشد", 404);
        }
        $lineTotal = (int) $product['price'] * $quantity;
        $subtotal += $lineTotal;
        $lines[] = [
            'product_id' => (int) $product['id'],
            'name' => $product['name'],
            'quantity' => $quantity,
            'unit_price' => (int) $product['price'],
            'line_total' => $lineTotal,
        ];
    }
    $shipping = ($subtotal === 0 || $subtotal >= 1500000) ? 0 : 85000;
    respond(['lines' => $lines, 'subtotal' => $subtotal, 'shipping' => $shipping, 'total' => $subtotal + $shipping]);
}

if ($method === 'POST' && $path === '/api/contact') {
    $payload = body();
    $name = trim((string) ($payload['name'] ?? ''));
    $mobile = normalizeMobile((string) ($payload['mobile'] ?? ''));
    $email = trim((string) ($payload['email'] ?? '')) ?: null;
    $message = trim((string) ($payload['message'] ?? ''));
    if (stringLength($name) < 2 || stringLength($name) > 80
        || !preg_match('/^(?:\+98|0098|98|0)?9\d{9}$/', $mobile)
        || ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL))
        || stringLength($message) < 10 || stringLength($message) > 2000) {
        fail('اطلاعات پیام معتبر نیست', 422);
    }
    $statement = $db->prepare(
        'INSERT INTO contact_messages (name, mobile, email, message) VALUES (?, ?, ?, ?)'
    );
    $statement->execute([$name, $mobile, $email, $message]);
    respond(['message' => 'پیام شما ثبت شد؛ به‌زودی با شما تماس می‌گیریم'], 201);
}

fail('مسیر موردنظر پیدا نشد', 404);
