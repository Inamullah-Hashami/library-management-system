<?php
$issueId = (int)($_POST['issue_id'] ?? 0);
db()->beginTransaction();

$statement = db()->prepare("SELECT * FROM book_issues WHERE id=? AND status='issued' FOR UPDATE");
$statement->execute([$issueId]);
$issue = $statement->fetch();
if (!$issue) {
    throw new RuntimeException('Issue is already returned or unavailable.');
}

$today = date('Y-m-d');
$todayDate = DateTimeImmutable::createFromFormat('!Y-m-d', $today);
$dueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $issue['due_on']);
$lateDays = $todayDate > $dueDate ? $dueDate->diff($todayDate)->days : 0;
$rate = (float)(db()->query("SELECT value FROM settings WHERE name='fine_per_day'")->fetchColumn() ?: 1);
$fineAmount = $lateDays * $rate;

db()->prepare("UPDATE book_issues SET status='returned',returned_on=? WHERE id=?")
    ->execute([$today, $issueId]);
db()->prepare('UPDATE books SET available=available+1 WHERE id=?')->execute([$issue['book_id']]);
db()->prepare('INSERT INTO book_returns(issue_id,returned_on,late_days,fine_amount) VALUES(?,?,?,?)')
    ->execute([$issueId, $today, $lateDays, $fineAmount]);

if ($fineAmount > 0) {
    db()->prepare("INSERT INTO fines(issue_id,amount,status) VALUES(?,?,'unpaid')")
        ->execute([$issueId, $fineAmount]);
}

db()->commit();
flash($fineAmount > 0
    ? 'Returned. Fine accrued: $'.number_format($fineAmount, 2)
    : 'Book returned.');
