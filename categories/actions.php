<?php
$name = trim($_POST['name'] ?? '');
if ($name === '') throw new RuntimeException('Category name is required.');
$id = (int)($_POST['id'] ?? 0);
$duplicate = db()->prepare('SELECT id FROM categories WHERE name=? AND id<>? LIMIT 1');
$duplicate->execute([$name, $id]);
if ($duplicate->fetchColumn()) throw new RuntimeException('That category name is already in use.');

if ($id) {
    $statement = db()->prepare('UPDATE categories SET name=?,description=? WHERE id=?');
    $statement->execute([$name, trim($_POST['description'] ?? ''), $id]);
} else {
    $statement = db()->prepare('INSERT INTO categories(name,description) VALUES(?,?)');
    $statement->execute([$name, trim($_POST['description'] ?? '')]);
}
flash('Category saved.');
