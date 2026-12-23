<?php
$titles = [
    'dashboard'=>'Overview',
    'books'=>'Book collection',
    'categories'=>'Categories',
    'members'=>'Members',
    'issues'=>'Book issues',
    'returns'=>'Returns',
    'fines'=>'Fines',
    'reports'=>'Reports',
    'users'=>'User management',
    'settings'=>'Settings',
    'profile'=>'My profile',
    'notifications'=>'Notifications',
    'search'=>'Library search',
];

if ($page !== 'login' && !isset($titles[$page])) {
    $page = 'dashboard';
}

function all(string $sql, array $parameters=[]): array
{
    $statement = db()->prepare($sql);
    $statement->execute($parameters);
    return $statement->fetchAll();
}

function page_window(int $total, string $pageParameter='p'): array
{
    $allowedSizes = [10, 25, 50, 100];
    $pageSize = (int)($_GET['per_page'] ?? 25);
    if (!in_array($pageSize, $allowedSizes, true)) {
        $pageSize = 25;
    }

    $pages = max(1, (int)ceil($total / $pageSize));
    $current = min($pages, max(1, (int)($_GET[$pageParameter] ?? 1)));

    return [
        'page'=>$current,
        'size'=>$pageSize,
        'offset'=>($current - 1) * $pageSize,
        'pages'=>$pages,
    ];
}

function pager(
    string $page,
    int $current,
    int $total,
    string $query='',
    array $filters=[],
    string $pageParameter='p'
): void {
    $pageSize = (int)($_GET['per_page'] ?? 25);
    if (!in_array($pageSize, [10, 25, 50, 100], true)) $pageSize = 25;
    $pages = max(1, (int)ceil($total / $pageSize));
    $base = array_merge(['page'=>$page, 'per_page'=>$pageSize], $filters);
    if ($query !== '') $base['q'] = $query;
    $first = $total === 0 ? 0 : (($current - 1) * $pageSize) + 1;
    $last = min($total, $current * $pageSize);
    ?>
    <nav class="pager" aria-label="Pagination">
        <span class="pager-summary">Showing <?=number_format($first)?>–<?=number_format($last)?> of <?=number_format($total)?></span>
        <?php if ($current > 1): $base[$pageParameter] = $current - 1; ?>
            <a href="?<?=e(http_build_query($base))?>" aria-label="Previous page">Previous</a>
        <?php endif ?>
        <span>Page <?=e($current)?> of <?=e($pages)?></span>
        <?php if ($current < $pages): $base[$pageParameter] = $current + 1; ?>
            <a href="?<?=e(http_build_query($base))?>" aria-label="Next page">Next</a>
        <?php endif ?>
    </nav>
    <?php
}

function notify_once(string $kind, string $message): void
{
    $statement = db()->prepare(
        'INSERT INTO notifications(kind,message) SELECT ?,? '
        .'WHERE NOT EXISTS(SELECT 1 FROM notifications WHERE kind=? AND message=?)'
    );
    $statement->execute([$kind, $message, $kind, $message]);
}

if ($page !== 'login') {
    $alerts = [
        'Overdue'=>[
            "SELECT CONCAT('Overdue: ',b.title,' is held by ',m.name,' (due ',i.due_on,').') message "
            .'FROM book_issues i JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id '
            ."WHERE i.status='issued' AND i.due_on<CURDATE()",
        ],
        'Due soon'=>[
            "SELECT CONCAT('Due soon: ',b.title,' is held by ',m.name,' (due ',i.due_on,').') message "
            .'FROM book_issues i JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id '
            ."WHERE i.status='issued' AND i.due_on BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 3 DAY)",
        ],
        'Low stock'=>[
            "SELECT CONCAT('Low stock: ',title,' has no copies available.') message "
            .'FROM books WHERE quantity>0 AND available=0',
        ],
        'Unpaid fine'=>[
            "SELECT CONCAT('Unpaid fine: $',FORMAT(f.amount,2),' for ',b.title,' borrowed by ',m.name,'.') message "
            .'FROM fines f JOIN book_issues i ON i.id=f.issue_id '
            .'JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id '
            ."WHERE f.status='unpaid'",
        ],
        'New member'=>[
            "SELECT CONCAT('New member: ',name,' (',member_code,') registered on ',registered_on,'.') message "
            .'FROM members WHERE registered_on>=DATE_SUB(CURDATE(),INTERVAL 1 DAY)',
        ],
    ];

    foreach ($alerts as $kind => [$sql]) {
        foreach (all($sql) as $alert) {
            notify_once($kind, $alert['message']);
        }
    }
}
