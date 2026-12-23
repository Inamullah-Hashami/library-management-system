<?php
function login_user(): void
{
    $identifier = trim($_POST['identifier'] ?? $_POST['email'] ?? '');
    $statement = db()->prepare(
        'SELECT id,name,password_hash,role,active FROM users '
        .'WHERE email=? OR name=? ORDER BY (email=?) DESC LIMIT 1'
    );
    $statement->execute([$identifier, $identifier, $identifier]);
    $user = $statement->fetch();

    if (!$user || !$user['active'] || !password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
        throw new RuntimeException('Username or password is incorrect.');
    }

    session_regenerate_id(true);
    $_SESSION['uid'] = $user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}
