<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/config/database.php';
session_name('library_session');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'httponly'=>true,
    'secure'=>!empty($_SERVER['HTTPS']),
    'samesite'=>'Lax',
]);
session_start();

set_error_handler(static function (
    int $severity,
    string $message,
    string $file,
    int $line
): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$basePath = ($scriptDirectory === '/' || $scriptDirectory === '.')
    ? ''
    : '/'.trim($scriptDirectory, '/');

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function check_csrf(): void
{
    $submitted = (string)($_POST['csrf'] ?? '');
    if (!hash_equals(csrf(), $submitted)) {
        http_response_code(419);
        if (is_ajax_request()) {
            ajax_response(false, 'Your session expired. Refresh the page and try again.');
        }
        exit('Invalid form token. Refresh and try again.');
    }
}

function signed_in(): bool
{
    return isset($_SESSION['uid']);
}

function require_login(): void
{
    if (!signed_in()) {
        header('Location: index.php?page=login');
        exit;
    }
}

function authorize_page(string $page): void
{
    $role = $_SESSION['role'] ?? '';
    $allowedPages = [
        'super_admin'=>['dashboard', 'books', 'categories', 'members', 'issues', 'returns', 'fines', 'reports', 'users', 'settings', 'profile', 'notifications', 'search'],
        'librarian'=>['dashboard', 'books', 'categories', 'members', 'issues', 'returns', 'fines', 'reports', 'profile', 'notifications', 'search'],
        'staff'=>['dashboard', 'books', 'members', 'issues', 'returns', 'profile', 'notifications', 'search'],
    ];

    if (!in_array($page, $allowedPages[$role] ?? [], true)) {
        http_response_code(403);
        exit('You do not have permission to view this page.');
    }
}

function flash(string $message, string $kind='success'): void
{
    $_SESSION['flash'] = ['msg'=>$message, 'kind'=>$kind];
}

function is_ajax_request(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function ajax_response(bool $ok, string $message, string $redirect=''): never
{
    if (!$ok && http_response_code() < 400) {
        http_response_code(422);
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        ['ok'=>$ok, 'message'=>$message, 'redirect'=>$redirect],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );
    exit;
}

function save_image(string $field, string $prefix): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 3 * 1024 * 1024) {
        throw new RuntimeException('Images must be smaller than 3 MB.');
    }

    $mime = mime_content_type($file['tmp_name']);
    $extensions = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Upload a JPG, PNG, or WebP image.');
    }

    $fileName = $prefix.'-'.bin2hex(random_bytes(16)).'.'.$extensions[$mime];
    $uploadDirectory = dirname(__DIR__).'/assets/uploads';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true)) {
        throw new RuntimeException('Upload directory is not writable.');
    }
    if (!move_uploaded_file($file['tmp_name'], $uploadDirectory.'/'.$fileName)) {
        throw new RuntimeException('Image upload failed.');
    }

    return 'assets/uploads/'.$fileName;
}

$page = $_GET['page'] ?? (signed_in() ? 'dashboard' : 'login');
