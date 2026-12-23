<?php
if ($page === 'dashboard') {
    $stats = [
        ['Books', 'SELECT COUNT(*) FROM books', 'titles in collection'],
        ['Available copies', 'SELECT COALESCE(SUM(available),0) FROM books', 'ready to borrow'],
        ['Currently issued', "SELECT COUNT(*) FROM book_issues WHERE status='issued'", 'active loans'],
        ['Members', 'SELECT COUNT(*) FROM members WHERE active=1', 'registered members'],
        ['Overdue', "SELECT COUNT(*) FROM book_issues WHERE status='issued' AND due_on<CURDATE()", 'need follow-up'],
        ['Categories', 'SELECT COUNT(*) FROM categories', 'book subjects'],
        ['Unpaid fines', "SELECT COALESCE(SUM(amount),0) FROM fines WHERE status='unpaid'", 'outstanding balance'],
        ['Returned this month', 'SELECT COUNT(*) FROM book_returns WHERE YEAR(returned_on)=YEAR(CURDATE()) AND MONTH(returned_on)=MONTH(CURDATE())', 'this month'],
    ];
    $monthly = all(
        "SELECT DATE_FORMAT(issued_on,'%Y-%m') ym,DATE_FORMAT(issued_on,'%b') label,COUNT(*) total "
        .'FROM book_issues WHERE issued_on>=DATE_SUB(CURDATE(),INTERVAL 5 MONTH) '
        .'GROUP BY ym,label ORDER BY ym'
    );
    $maxIssues = max([1, ...array_map(fn($month) => (int)$month['total'], $monthly)]);
    $recentQuery = trim($_GET['q_recent'] ?? '');
    $recentSearch = '%'.$recentQuery.'%';
    $recentTotal = (int)all(
        'SELECT COUNT(*) n FROM book_issues i JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id '
        .'WHERE b.title LIKE ? OR m.name LIKE ?',
        [$recentSearch, $recentSearch]
    )[0]['n'];
    $recentWindow = page_window($recentTotal, 'p_recent');
    $recentIssues = all(
        'SELECT b.title,m.name,i.issued_on,i.due_on,i.status FROM book_issues i '
        .'JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id '
        .'WHERE b.title LIKE ? OR m.name LIKE ? ORDER BY i.id DESC '
        .'LIMIT '.$recentWindow['size'].' OFFSET '.$recentWindow['offset'],
        [$recentSearch, $recentSearch]
    );
    $memberQuery = trim($_GET['q_members'] ?? '');
    $memberSearch = '%'.$memberQuery.'%';
    $newMemberTotal = (int)all(
        'SELECT COUNT(*) n FROM members WHERE active=1 AND (name LIKE ? OR member_code LIKE ?)',
        [$memberSearch, $memberSearch]
    )[0]['n'];
    $newMemberWindow = page_window($newMemberTotal, 'p_new_members');
    $newMembers = all(
        'SELECT member_code,name,member_type,registered_on FROM members WHERE active=1 '
        .'AND (name LIKE ? OR member_code LIKE ?) ORDER BY id DESC '
        .'LIMIT '.$newMemberWindow['size'].' OFFSET '.$newMemberWindow['offset'],
        [$memberSearch, $memberSearch]
    );
    $activityQuery = trim($_GET['q_activity'] ?? '');
    $activitySearch = '%'.$activityQuery.'%';
    $activityTotal = (int)all(
        "SELECT COUNT(*) n FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id WHERE COALESCE(u.name,'System') LIKE ? OR a.action LIKE ?",
        [$activitySearch, $activitySearch]
    )[0]['n'];
    $activityWindow = page_window($activityTotal, 'p_activity');
    $activityRows = all(
        "SELECT COALESCE(u.name,'System'),a.action,a.created_at FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id "
        ."WHERE COALESCE(u.name,'System') LIKE ? OR a.action LIKE ? ORDER BY a.id DESC "
        .'LIMIT '.$activityWindow['size'].' OFFSET '.$activityWindow['offset'],
        [$activitySearch, $activitySearch]
    );
    ?>
    <div class="stats">
        <?php foreach ($stats as [$label, $query, $description]): ?>
            <?php $value = db()->query($query)->fetchColumn(); ?>
            <article class="stat">
                <span><?=e($label)?></span>
                <strong><?=str_contains($label, 'fines') ? '$'.number_format((float)$value, 2) : number_format((int)$value)?></strong>
                <small><?=e($description)?></small>
            </article>
        <?php endforeach ?>
    </div>
    <section class="panel">
        <h2>Monthly issue activity</h2>
        <div class="chart-bars">
            <?php foreach ($monthly as $month): ?>
                <div class="chart-col">
                    <strong><?=e($month['total'])?></strong>
                    <span style="height:<?=max(4, (int)round((int)$month['total'] / $maxIssues * 115))?>px"></span>
                    <small><?=e($month['label'])?></small>
                </div>
            <?php endforeach ?>
            <?php if (!$monthly): ?>
                <p class="muted">Issue records will appear here when books are borrowed.</p>
            <?php endif ?>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head">
            <div><h2>Recent issues</h2><p>Latest borrowing activity</p></div>
            <a class="text-link" href="?page=issues">View all →</a>
        </div>
        <form class="table-search" method="get" data-ajax-search><input type="hidden" name="page" value="dashboard"><input type="hidden" name="q_members" value="<?=e($memberQuery)?>"><input type="hidden" name="q_activity" value="<?=e($activityQuery)?>"><label><span>Filter issues</span><input name="q_recent" value="<?=e($recentQuery)?>" placeholder="Book or member"></label><label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label></form>
        <?php table(['Book', 'Member', 'Issued', 'Due', 'Status'], $recentIssues) ?>
        <?php pager('dashboard', $recentWindow['page'], $recentTotal, '', ['q_recent'=>$recentQuery, 'q_members'=>$memberQuery, 'q_activity'=>$activityQuery], 'p_recent') ?>
    </section>
    <section class="panel">
        <h2>New members</h2>
        <form class="table-search" method="get" data-ajax-search><input type="hidden" name="page" value="dashboard"><input type="hidden" name="q_recent" value="<?=e($recentQuery)?>"><input type="hidden" name="q_activity" value="<?=e($activityQuery)?>"><label><span>Filter members</span><input name="q_members" value="<?=e($memberQuery)?>" placeholder="Name or member ID"></label><label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label></form>
        <?php table(['Member ID', 'Name', 'Type', 'Registered'], $newMembers) ?>
        <?php pager('dashboard', $newMemberWindow['page'], $newMemberTotal, '', ['q_recent'=>$recentQuery, 'q_members'=>$memberQuery, 'q_activity'=>$activityQuery], 'p_new_members') ?>
    </section>
    <section class="panel">
        <h2>Recent activity</h2>
        <form class="table-search" method="get" data-ajax-search><input type="hidden" name="page" value="dashboard"><input type="hidden" name="q_recent" value="<?=e($recentQuery)?>"><input type="hidden" name="q_members" value="<?=e($memberQuery)?>"><label><span>Filter activity</span><input name="q_activity" value="<?=e($activityQuery)?>" placeholder="Staff or action"></label><label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label></form>
        <?php table(['Staff', 'Action', 'Time'], $activityRows) ?>
        <?php pager('dashboard', $activityWindow['page'], $activityTotal, '', ['q_recent'=>$recentQuery, 'q_members'=>$memberQuery, 'q_activity'=>$activityQuery], 'p_activity') ?>
    </section>
<?php } ?>
