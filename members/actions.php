<?php
$id = (int)($_POST['id'] ?? 0);
$code = trim($_POST['member_code'] ?? '');
if ($code === '') $code = 'M'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(6)));
$values = [
    $code,
    trim($_POST['name'] ?? ''),
    trim($_POST['email'] ?? ''),
    trim($_POST['phone'] ?? ''),
    trim($_POST['address'] ?? ''),
    trim($_POST['member_type'] ?? 'Student'),
];
if ($values[1] === '' || !filter_var($values[2], FILTER_VALIDATE_EMAIL)) {
    throw new RuntimeException('Enter a name and valid email.');
}

$duplicateCode = db()->prepare('SELECT id FROM members WHERE member_code=? AND id<>? LIMIT 1');
$duplicateCode->execute([$code, $id]);
if ($duplicateCode->fetchColumn()) throw new RuntimeException('That member ID is already in use.');
$duplicateEmail = db()->prepare('SELECT id FROM members WHERE email=? AND id<>? LIMIT 1');
$duplicateEmail->execute([$values[2], $id]);
if ($duplicateEmail->fetchColumn()) throw new RuntimeException('That email address is already registered.');

$photo = save_image('profile_picture', 'member');
if ($id && $photo) {
    $statement = db()->prepare('UPDATE members SET member_code=?,name=?,email=?,phone=?,address=?,member_type=?,profile_picture=? WHERE id=?');
    $statement->execute([...$values, $photo, $id]);
} elseif ($id) {
    $statement = db()->prepare('UPDATE members SET member_code=?,name=?,email=?,phone=?,address=?,member_type=? WHERE id=?');
    $statement->execute([...$values, $id]);
} else {
    $statement = db()->prepare('INSERT INTO members(member_code,name,email,phone,address,member_type,profile_picture) VALUES(?,?,?,?,?,?,?)');
    $statement->execute([...$values, $photo]);
}
flash('Member saved.');
