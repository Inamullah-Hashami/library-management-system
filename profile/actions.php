<?php
if ($action === 'update_profile') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Enter a name and valid email address.');
    }

    $current = db()->prepare('SELECT password_hash FROM users WHERE id=?');
    $current->execute([$_SESSION['uid']]);
    if (!password_verify((string)($_POST['current_password'] ?? ''), (string)$current->fetchColumn())) {
        throw new RuntimeException('Current password is incorrect.');
    }

    $duplicate = db()->prepare('SELECT id FROM users WHERE email=? AND id<>? LIMIT 1');
    $duplicate->execute([$email, $_SESSION['uid']]);
    if ($duplicate->fetchColumn()) {
        throw new RuntimeException('That email address already has an account.');
    }

    db()->prepare('UPDATE users SET name=?,email=? WHERE id=?')
        ->execute([$name, $email, $_SESSION['uid']]);
    $_SESSION['name'] = $name;
    flash('Profile updated.');
} else {
    $current = db()->prepare('SELECT password_hash FROM users WHERE id=?');
    $current->execute([$_SESSION['uid']]);
    if (!password_verify((string)($_POST['current'] ?? ''), (string)$current->fetchColumn())) {
        throw new RuntimeException('Current password is incorrect.');
    }

    $newPassword = (string)($_POST['new'] ?? '');
    if (strlen($newPassword) < 10) {
        throw new RuntimeException('Use at least 10 characters for the new password.');
    }
    db()->prepare('UPDATE users SET password_hash=? WHERE id=?')
        ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $_SESSION['uid']]);
    flash('Password changed.');
}
