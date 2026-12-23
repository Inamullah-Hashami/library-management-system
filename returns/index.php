<?php
if ($page === 'returns') {
    $openQuery = trim($_GET['q_open'] ?? '');
    $historyQuery = trim($_GET['q_history'] ?? '');
    $openSearch = '%'.$openQuery.'%';
    $historySearch = '%'.$historyQuery.'%';

    $openTotal = (int)all(
        "SELECT COUNT(*) n FROM book_issues i JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id "
        ."WHERE i.status='issued' AND (b.title LIKE ? OR m.name LIKE ? OR m.member_code LIKE ?)",
        [$openSearch, $openSearch, $openSearch]
    )[0]['n'];
    $openWindow = page_window($openTotal, 'p_open');
    $outstanding = all(
        "SELECT i.id,b.title,m.name,i.issued_on,i.due_on FROM book_issues i "
        .'JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id '
        ."WHERE i.status='issued' AND (b.title LIKE ? OR m.name LIKE ? OR m.member_code LIKE ?) "
        .'ORDER BY i.due_on LIMIT '.$openWindow['size'].' OFFSET '.$openWindow['offset'],
        [$openSearch, $openSearch, $openSearch]
    );

    $historyTotal = (int)all(
        'SELECT COUNT(*) n FROM book_returns r JOIN book_issues i ON i.id=r.issue_id '
        .'JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id '
        .'WHERE b.title LIKE ? OR m.name LIKE ? OR m.member_code LIKE ?',
        [$historySearch, $historySearch, $historySearch]
    )[0]['n'];
    $historyWindow = page_window($historyTotal, 'p_history');
    $history = all(
        'SELECT b.title,m.name,r.returned_on,r.late_days,r.fine_amount '
        .'FROM book_returns r JOIN book_issues i ON i.id=r.issue_id '
        .'JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id '
        .'WHERE b.title LIKE ? OR m.name LIKE ? OR m.member_code LIKE ? '
        .'ORDER BY r.id DESC LIMIT '.$historyWindow['size'].' OFFSET '.$historyWindow['offset'],
        [$historySearch, $historySearch, $historySearch]
    );
    ?>
    <section class="panel">
        <div class="list-heading">
            <h2>Outstanding loans</h2>
            <form class="list-filter" method="get" data-ajax-search>
                <input type="hidden" name="page" value="returns">
                <input type="hidden" name="q_history" value="<?=e($historyQuery)?>">
                <label class="filter-search"><span>Search outstanding loans</span><input name="q_open" value="<?=e($openQuery)?>" placeholder="Book, member, or member ID"></label>
                <label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label>
            </form>
        </div>
        <?php if (!$outstanding): ?>
            <p class="muted">No outstanding loans match this search.</p>
        <?php else: ?>
            <?php table(
                ['Book', 'Member', 'Issued', 'Due', 'Action'],
                array_map(fn($row) => [
                    $row['title'], $row['name'], $row['issued_on'], $row['due_on'], 'return:'.$row['id'],
                ], $outstanding),
                true
            ) ?>
        <?php endif ?>
        <?php pager('returns', $openWindow['page'], $openTotal, '', ['q_open'=>$openQuery, 'q_history'=>$historyQuery], 'p_open') ?>
    </section>

    <section class="panel">
        <div class="list-heading">
            <h2>Return history</h2>
            <form class="list-filter" method="get" data-ajax-search>
                <input type="hidden" name="page" value="returns">
                <input type="hidden" name="q_open" value="<?=e($openQuery)?>">
                <label class="filter-search"><span>Search returns</span><input name="q_history" value="<?=e($historyQuery)?>" placeholder="Book, member, or member ID"></label>
                <label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label>
            </form>
        </div>
        <?php table(
            ['Book', 'Member', 'Returned', 'Late days', 'Fine'],
            $history
        ) ?>
        <?php pager('returns', $historyWindow['page'], $historyTotal, '', ['q_open'=>$openQuery, 'q_history'=>$historyQuery], 'p_history') ?>
    </section>
<?php } ?>
