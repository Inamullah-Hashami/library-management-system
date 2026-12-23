<?php
$statement = db()->prepare('UPDATE notifications SET read_at=NOW() WHERE id=? AND read_at IS NULL');
$statement->execute([(int)($_POST['id'] ?? 0)]);
if (!$statement->rowCount()) {
    throw new RuntimeException('That notification was already read or no longer exists.');
}
flash('Notification marked as read.');
