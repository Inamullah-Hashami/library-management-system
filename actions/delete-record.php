<?php
$type = $_POST['type'] ?? '';
$id = (int)($_POST['id'] ?? 0);

if ($type === 'category') {
    $used = db()->prepare('SELECT COUNT(*) FROM books WHERE category_id=?');
    $used->execute([$id]);
    if ((int)$used->fetchColumn() > 0) {
        throw new RuntimeException('Cannot delete this category while books are assigned to it.');
    }
    $statement = db()->prepare('DELETE FROM categories WHERE id=?');
    $statement->execute([$id]);
} elseif ($type === 'book') {
    $used = db()->prepare('SELECT COUNT(*) FROM book_issues WHERE book_id=?');
    $used->execute([$id]);
    if ((int)$used->fetchColumn() > 0) {
        throw new RuntimeException('Cannot delete this book because it has loan history.');
    }
    $statement = db()->prepare('DELETE FROM books WHERE id=?');
    $statement->execute([$id]);
} elseif ($type === 'member') {
    $statement = db()->prepare('UPDATE members SET active=0 WHERE id=? AND active=1');
    $statement->execute([$id]);
} else {
    throw new RuntimeException('Unknown record type.');
}

if (!$statement->rowCount()) {
    throw new RuntimeException('The record was not found or has already been changed.');
}
flash($type === 'member' ? 'Member deactivated.' : 'Record deleted.');
