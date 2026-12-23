<?php
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = (string)($_POST['password'] ?? '');
$role = $_POST['role'] ?? 'staff';
if ($action === 'create_user') {
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10 || !in_array($role, ['librarian', 'staff'], true)) {
        throw new RuntimeException('Enter a name, valid email, 10+ character password, and supported role.');
    }
    $duplicate = db()->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
    $duplicate->execute([$email]);
    if ($duplicate->fetchColumn()) throw new RuntimeException('That email address already has an account.');
    db()->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)')
        ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
    flash('Staff account created.');
} else {
    $id = (int)($_POST['id'] ?? 0);
    if ($id === (int)$_SESSION['uid']) throw new RuntimeException('You cannot deactivate your own account.');
    db()->prepare('UPDATE users SET active=1-active WHERE id=?')->execute([$id]);
    flash('Account status updated.');
}
