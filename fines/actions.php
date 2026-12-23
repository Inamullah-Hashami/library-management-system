<?php
$fineId = (int)($_POST['id'] ?? 0);
$statement = db()->prepare("UPDATE fines SET status='paid',paid_on=CURDATE() WHERE id=? AND status='unpaid'");
$statement->execute([$fineId]);
if (!$statement->rowCount()) {
    throw new RuntimeException('The fine was not found or has already been paid.');
}
flash('Fine marked paid.');
