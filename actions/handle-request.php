<?php
require_once __DIR__.'/../auth/actions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

check_csrf();
$action = (string)($_POST['action'] ?? '');

if ($action === 'logout') {
    logout_user();
    if (is_ajax_request()) {
        ajax_response(true, 'Signed out.', 'index.php?page=login');
    }
    header('Location: index.php?page=login');
    exit;
}

$actionSucceeded = true;

try {
    if ($action === 'login') {
        login_user();
        if (is_ajax_request()) {
            ajax_response(true, 'Signed in.', 'index.php');
        }
        header('Location: index.php');
        exit;
    }

    require_login();

    $adminActions = ['setting', 'create_user', 'toggle_user'];
    if (in_array($action, $adminActions, true) && ($_SESSION['role'] ?? '') !== 'super_admin') {
        throw new RuntimeException('Only a super administrator can perform that action.');
    }
    if ($action === 'save_category' && ($_SESSION['role'] ?? '') === 'staff') {
        throw new RuntimeException('Your role cannot manage categories.');
    }
    if ($action === 'delete') {
        $deleteType = $_POST['type'] ?? '';
        if ($deleteType === 'category' && ($_SESSION['role'] ?? '') !== 'super_admin') {
            throw new RuntimeException('Only a super administrator can delete categories.');
        }
        if (in_array($deleteType, ['book', 'member'], true)
            && !in_array($_SESSION['role'] ?? '', ['super_admin', 'librarian'], true)) {
            throw new RuntimeException('Your role cannot manage this record.');
        }
    }
    if (in_array($action, ['issue', 'return', 'save_book', 'save_member', 'pay_fine'], true)
        && !in_array($_SESSION['role'] ?? '', ['super_admin', 'librarian'], true)) {
        throw new RuntimeException('Your role cannot perform that operation.');
    }

    $actionFiles = [
        'save_book' => __DIR__.'/../books/actions.php',
        'save_category' => __DIR__.'/../categories/actions.php',
        'save_member' => __DIR__.'/../members/actions.php',
        'issue' => __DIR__.'/../issues/actions.php',
        'return' => __DIR__.'/../returns/actions.php',
        'pay_fine' => __DIR__.'/../fines/actions.php',
        'setting' => __DIR__.'/../settings/actions.php',
        'delete' => __DIR__.'/delete-record.php',
        'create_user' => __DIR__.'/../users/actions.php',
        'toggle_user' => __DIR__.'/../users/actions.php',
        'mark_notification' => __DIR__.'/../notifications/actions.php',
        'update_profile' => __DIR__.'/../profile/actions.php',
        'password' => __DIR__.'/../profile/actions.php',
    ];

    if (!isset($actionFiles[$action])) {
        throw new RuntimeException('Unknown operation.');
    }

    require $actionFiles[$action];
    db()->prepare('INSERT INTO activity_logs(user_id,action,entity_type,details) VALUES(?,?,?,?)')
        ->execute([$_SESSION['uid'], $action, null, 'Completed successfully']);
} catch (Throwable $exception) {
    $actionSucceeded = false;
    try {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    } catch (Throwable $ignored) {
    }

    if ($exception instanceof PDOException) {
        $sqlState = (string)$exception->getCode();
        $details = strtolower($exception->getMessage());
        error_log(sprintf('Library action "%s" failed (SQLSTATE %s): %s', $action, $sqlState, $exception->getMessage()));

        if (str_contains($details, 'could not find driver')) {
            $message = 'PHP PDO MySQL is not loaded. Restart the PHP server after enabling pdo_mysql.';
        } elseif (str_contains($details, 'connection refused') || str_contains($details, '2002') || str_contains($details, '2003')) {
            $message = 'The database is not reachable. Start MariaDB/MySQL and check its configured port.';
        } elseif ($sqlState === '23000') {
            $message = 'This value is already in use or the record is still linked to another record.';
        } else {
            $message = 'The database rejected this operation. Check the PHP server log for the SQLSTATE and action.';
        }
    } else {
        $message = $exception->getMessage();
    }
    flash($message, 'error');
}

if (is_ajax_request()) {
    $notice = $_SESSION['flash'] ?? ['msg'=>'Operation completed.', 'kind'=>'success'];
    unset($_SESSION['flash']);
    $redirect = $actionSucceeded
        ? 'index.php?page='.urlencode($_POST['return_page'] ?? 'dashboard')
        : '';
    ajax_response($actionSucceeded, $notice['msg'], $redirect);
}

header('Location: index.php?page='.urlencode($_POST['return_page'] ?? 'dashboard'));
exit;
