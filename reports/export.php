<?php
if ($page === 'export') {
    require_login();
    if (!in_array($_SESSION['role'] ?? '', ['super_admin', 'librarian'], true)) {
        http_response_code(403);
        exit('Forbidden');
    }

    $exports = [
        'books'=>[
            'headers'=>['ISBN', 'Title', 'Author', 'Publisher', 'Year', 'Quantity', 'Available', 'Shelf'],
            'sql'=>'SELECT isbn,title,author,publisher,publication_year,quantity,available,shelf FROM books ORDER BY title',
        ],
        'members'=>[
            'headers'=>['Member ID', 'Name', 'Email', 'Phone', 'Type', 'Registered'],
            'sql'=>'SELECT member_code,name,email,phone,member_type,registered_on FROM members ORDER BY name',
        ],
        'issues'=>[
            'headers'=>['Book', 'Member', 'Issued', 'Due', 'Returned', 'Status'],
            'sql'=>'SELECT b.title,m.name,i.issued_on,i.due_on,i.returned_on,i.status '
                .'FROM book_issues i JOIN books b ON b.id=i.book_id '
                .'JOIN members m ON m.id=i.member_id ORDER BY i.id DESC',
        ],
        'fines'=>[
            'headers'=>['Book', 'Member', 'Amount', 'Status', 'Paid on'],
            'sql'=>'SELECT b.title,m.name,f.amount,f.status,f.paid_on FROM fines f '
                .'JOIN book_issues i ON i.id=f.issue_id JOIN books b ON b.id=i.book_id '
                .'JOIN members m ON m.id=i.member_id ORDER BY f.id DESC',
        ],
    ];

    $kind = $_GET['kind'] ?? '';
    if (!isset($exports[$kind])) {
        http_response_code(400);
        exit('Unknown report type.');
    }

    $sql = $exports[$kind]['sql'];
    $from = (string)($_GET['from'] ?? '');
    $to = (string)($_GET['to'] ?? '');
    $fromDate = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
    $toDate = DateTimeImmutable::createFromFormat('!Y-m-d', $to);
    $hasValidRange = $fromDate && $toDate
        && $fromDate->format('Y-m-d') === $from
        && $toDate->format('Y-m-d') === $to
        && $from <= $to;

    if ($kind === 'issues' && $hasValidRange) {
        $sql = str_replace(
            ' ORDER BY i.id DESC',
            ' WHERE i.issued_on BETWEEN ? AND ? ORDER BY i.id DESC',
            $sql
        );
        $statement = db()->prepare($sql);
        $statement->execute([$from, $to]);
        $rows = $statement->fetchAll(PDO::FETCH_NUM);
    } else {
        $rows = db()->query($sql)->fetchAll(PDO::FETCH_NUM);
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="library-'.$kind.'-'.date('Y-m-d').'.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, $exports[$kind]['headers']);
    foreach ($rows as $row) {
        foreach ($row as &$cell) {
            if (is_string($cell) && preg_match('/^[=+@\-\t\r]/', $cell)) {
                $cell = "'".$cell;
            }
        }
        unset($cell);
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}
