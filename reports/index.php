<?php
if ($page === 'reports') {
    $from = (string)($_GET['from'] ?? date('Y-m-01'));
    $to = (string)($_GET['to'] ?? date('Y-m-d'));
    $fromDate = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
    $toDate = DateTimeImmutable::createFromFormat('!Y-m-d', $to);

    if (!$fromDate || !$toDate || $fromDate->format('Y-m-d') !== $from
        || $toDate->format('Y-m-d') !== $to || $from > $to) {
        $from = date('Y-m-01');
        $to = date('Y-m-d');
    }

    $range = all(
        'SELECT COUNT(*) issued,SUM(status=\'returned\') returned '
        .'FROM book_issues WHERE issued_on BETWEEN ? AND ?',
        [$from, $to]
    )[0];
    $overdueCount = (int)db()->query("SELECT COUNT(*) FROM book_issues WHERE status='issued' AND due_on<CURDATE()")
        ->fetchColumn();
    $paidTotal = (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM fines WHERE status='paid'")->fetchColumn();
    $unpaidTotal = (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM fines WHERE status='unpaid'")->fetchColumn();
    $exportTypes = ['books'=>'Books', 'members'=>'Members', 'issues'=>'Issues', 'fines'=>'Fines'];
    $activityQuery = trim($_GET['q_activity'] ?? '');
    $activitySearch = '%'.$activityQuery.'%';
    $activityFilter = '(b.title LIKE ? OR m.name LIKE ?) AND i.issued_on BETWEEN ? AND ?';
    $activityParameters = [$activitySearch, $activitySearch, $from, $to];
    $activityTotal = (int)all(
        'SELECT COUNT(*) n FROM book_issues i JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id WHERE '.$activityFilter,
        $activityParameters
    )[0]['n'];
    $activityWindow = page_window($activityTotal, 'p_activity');
    $activityRows = all(
        'SELECT b.title,m.name,i.issued_on,i.due_on,i.returned_on,i.status FROM book_issues i '
        .'JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id WHERE '.$activityFilter
        .' ORDER BY i.issued_on DESC LIMIT '.$activityWindow['size'].' OFFSET '.$activityWindow['offset'],
        $activityParameters
    );
    $overdueQuery = trim($_GET['q_overdue'] ?? '');
    $overdueSearch = '%'.$overdueQuery.'%';
    $overdueFilter = "i.status='issued' AND i.due_on<CURDATE() AND (b.title LIKE ? OR m.name LIKE ?)";
    $overdueParameters = [$overdueSearch, $overdueSearch];
    $overdueTotal = (int)all(
        'SELECT COUNT(*) n FROM book_issues i JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id WHERE '.$overdueFilter,
        $overdueParameters
    )[0]['n'];
    $overdueWindow = page_window($overdueTotal, 'p_overdue');
    $overdueRows = all(
        'SELECT b.title,m.name,i.due_on,DATEDIFF(CURDATE(),i.due_on) late_days FROM book_issues i '
        .'JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id WHERE '.$overdueFilter
        .' ORDER BY i.due_on LIMIT '.$overdueWindow['size'].' OFFSET '.$overdueWindow['offset'],
        $overdueParameters
    );
    ?>
    <div class="toolbar">
        <span class="muted">Live totals from the library database</span>
        <button class="secondary" type="button" onclick="window.print()">Print report</button>
    </div>
    <section class="panel">
        <h2>Report date range</h2>
        <form class="inline-form" method="get">
            <input type="hidden" name="page" value="reports">
            <label>From<input type="date" name="from" value="<?=e($from)?>"></label>
            <label>To<input type="date" name="to" value="<?=e($to)?>"></label>
            <button class="primary">Apply dates</button>
        </form>
        <div class="stats">
            <article class="stat"><span>Issues in range</span><strong><?=number_format((int)$range['issued'])?></strong></article>
            <article class="stat"><span>Returns in range</span><strong><?=number_format((int)$range['returned'])?></strong></article>
        </div>
    </section>
    <div class="stats">
        <article class="stat"><span>Overdue loans</span><strong><?=$overdueCount?></strong><small>currently past due</small></article>
        <article class="stat"><span>Paid fines</span><strong>$<?=number_format($paidTotal, 2)?></strong><small>collected</small></article>
        <article class="stat"><span>Unpaid fines</span><strong>$<?=number_format($unpaidTotal, 2)?></strong><small>outstanding</small></article>
    </div>
    <section class="panel">
        <div class="panel-head"><h2>Export reports</h2></div>
        <div class="export-links">
            <?php foreach ($exportTypes as $kind => $label): ?>
                <a class="secondary" href="?page=export&amp;kind=<?=$kind?>&amp;from=<?=e($from)?>&amp;to=<?=e($to)?>">
                    Download <?=e($label)?> CSV
                </a>
            <?php endforeach ?>
        </div>
    </section>
    <section class="panel">
        <div class="list-heading"><h2>Issue activity in selected range</h2><form class="list-filter" method="get" data-ajax-search><input type="hidden" name="page" value="reports"><input type="hidden" name="from" value="<?=e($from)?>"><input type="hidden" name="to" value="<?=e($to)?>"><input type="hidden" name="q_overdue" value="<?=e($overdueQuery)?>"><label class="filter-search"><span>Search activity</span><input name="q_activity" value="<?=e($activityQuery)?>" placeholder="Book or member"></label><label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label></form></div>
        <?php table(
            ['Book', 'Member', 'Issued', 'Due', 'Returned', 'Status'],
            $activityRows
        ) ?>
        <?php pager('reports', $activityWindow['page'], $activityTotal, '', ['from'=>$from, 'to'=>$to, 'q_activity'=>$activityQuery, 'q_overdue'=>$overdueQuery], 'p_activity') ?>
    </section>
    <section class="panel">
        <div class="list-heading"><h2>Overdue loans</h2><form class="list-filter" method="get" data-ajax-search><input type="hidden" name="page" value="reports"><input type="hidden" name="from" value="<?=e($from)?>"><input type="hidden" name="to" value="<?=e($to)?>"><input type="hidden" name="q_activity" value="<?=e($activityQuery)?>"><label class="filter-search"><span>Search overdue</span><input name="q_overdue" value="<?=e($overdueQuery)?>" placeholder="Book or member"></label><label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label></form></div>
        <?php table(
            ['Book', 'Member', 'Due date', 'Late days'],
            $overdueRows
        ) ?>
        <?php pager('reports', $overdueWindow['page'], $overdueTotal, '', ['from'=>$from, 'to'=>$to, 'q_activity'=>$activityQuery, 'q_overdue'=>$overdueQuery], 'p_overdue') ?>
    </section>
<?php } ?>
