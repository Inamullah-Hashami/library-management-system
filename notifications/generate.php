<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}

function add_alert(PDO $pdo,string $kind,string $message):void {
    $s=$pdo->prepare('INSERT INTO notifications(kind,message) SELECT ?,? WHERE NOT EXISTS(SELECT 1 FROM notifications WHERE kind=? AND message=?)');
    $s->execute([$kind,$message,$kind,$message]);
}

try {
    $pdo=db();
    $alerts=[
      'Overdue'=>"SELECT CONCAT('Overdue: ',b.title,' is held by ',m.name,' (due ',i.due_on,').') message FROM book_issues i JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id WHERE i.status='issued' AND i.due_on<CURDATE()",
      'Due soon'=>"SELECT CONCAT('Due soon: ',b.title,' is held by ',m.name,' (due ',i.due_on,').') message FROM book_issues i JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id WHERE i.status='issued' AND i.due_on BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 3 DAY)",
      'Low stock'=>"SELECT CONCAT('Low stock: ',title,' has no copies available.') message FROM books WHERE quantity>0 AND available=0",
      'Unpaid fine'=>"SELECT CONCAT('Unpaid fine: $',FORMAT(f.amount,2),' for ',b.title,' borrowed by ',m.name,'.') message FROM fines f JOIN book_issues i ON i.id=f.issue_id JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id WHERE f.status='unpaid'",
      'New member'=>"SELECT CONCAT('New member: ',name,' (',member_code,') registered on ',registered_on,'.') message FROM members WHERE registered_on>=DATE_SUB(CURDATE(),INTERVAL 1 DAY)",
    ];
    foreach($alerts as $kind=>$sql){foreach($pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $message)add_alert($pdo,$kind,(string)$message);}
    fwrite(STDOUT,"Notification generation complete.\n");
} catch(Throwable $ex) {
    fwrite(STDERR,'Notification generation failed: '.$ex->getMessage()."\n");
    exit(1);
}
