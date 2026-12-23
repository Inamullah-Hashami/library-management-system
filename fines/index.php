<?php
if ($page === 'fines') {
    $query = trim($_GET['q'] ?? '');
    $status = $_GET['status'] ?? 'all';
    $search = '%'.$query.'%';
    $where = ['(b.title LIKE ? OR m.name LIKE ?)'];
    $parameters = [$search, $search];
    if (in_array($status, ['paid', 'unpaid'], true)) {
        $where[] = 'f.status=?';
        $parameters[] = $status;
    }
    $whereSql = implode(' AND ', $where);
    $total = (int)all(
        'SELECT COUNT(*) n FROM fines f JOIN book_issues i ON i.id=f.issue_id '
        .'JOIN members m ON m.id=i.member_id JOIN books b ON b.id=i.book_id WHERE '.$whereSql,
        $parameters
    )[0]['n'];
    $window = page_window($total);
    $rows = all(
        'SELECT f.*,m.name,b.title FROM fines f '
        .'JOIN book_issues i ON i.id=f.issue_id '
        .'JOIN members m ON m.id=i.member_id JOIN books b ON b.id=i.book_id '
        .'WHERE '.$whereSql.' ORDER BY f.id DESC LIMIT '.$window['size'].' OFFSET '.$window['offset'],
        $parameters
    );
    ?>
    <section class="panel">
        <div class="list-heading"><h2>Fine ledger</h2><form class="list-filter" method="get" data-ajax-search><input type="hidden" name="page" value="fines"><label class="filter-search"><span>Search fines</span><input name="q" value="<?=e($query)?>" placeholder="Book or member"></label><label><span>Status</span><select name="status"><option value="all" <?=$status === 'all' ? 'selected' : ''?>>All payments</option><option value="unpaid" <?=$status === 'unpaid' ? 'selected' : ''?>>Unpaid</option><option value="paid" <?=$status === 'paid' ? 'selected' : ''?>>Paid</option></select></label><label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label><a class="filter-clear" href="?page=fines">Clear</a></form></div>
        <?php table(
            ['Book', 'Member', 'Amount', 'Status', 'Payment', 'Action'],
            array_map(fn($row) => [
                $row['title'],
                $row['name'],
                '$'.number_format($row['amount'], 2),
                $row['status'],
                $row['paid_on'] ?? '—',
                $row['status'] === 'unpaid' ? 'pay:'.$row['id'] : '—',
            ], $rows),
            true
        ) ?>
        <?php pager('fines', $window['page'], $total, $query, ['status'=>$status]) ?>
    </section>
<?php } ?>
