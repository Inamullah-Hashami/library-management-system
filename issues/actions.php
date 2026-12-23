<?php
$bookId = (int)($_POST['book_id'] ?? 0);
$memberId = (int)($_POST['member_id'] ?? 0);
$dueDateValue = (string)($_POST['due_date'] ?? '');
$dueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDateValue);

if (!$dueDate || $dueDate->format('Y-m-d') !== $dueDateValue || $dueDateValue < date('Y-m-d')) {
    throw new RuntimeException('Enter a valid due date that is today or later.');
}

db()->beginTransaction();
$member = db()->prepare('SELECT id FROM members WHERE id=? AND active=1 FOR UPDATE');
$member->execute([$memberId]);
if (!$member->fetch()) {
    throw new RuntimeException('Choose an active member.');
}

$book = db()->prepare('UPDATE books SET available=available-1 WHERE id=? AND available>0');
$book->execute([$bookId]);
if (!$book->rowCount()) {
    throw new RuntimeException('No available copies for that book.');
}

$issue = db()->prepare(
    "INSERT INTO book_issues(book_id,member_id,issued_on,due_on,status) VALUES(?,?,CURDATE(),?,'issued')"
);
$issue->execute([$bookId, $memberId, $dueDateValue]);
db()->commit();
flash('Book issued.');
