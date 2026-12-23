<?php
if ($page === 'issues') {
    $books = all('SELECT id,title,available FROM books WHERE available>0 ORDER BY title');
    $members = all('SELECT id,name,member_code FROM members WHERE active=1 ORDER BY name');
    $query = trim($_GET['q'] ?? '');
    $status = $_GET['status'] ?? 'all';
    $search = '%'.$query.'%';
    $where = ['(b.title LIKE ? OR m.name LIKE ? OR m.member_code LIKE ?)'];
    $parameters = [$search, $search, $search];
    if (in_array($status, ['issued', 'returned'], true)) {
        $where[] = 'i.status=?';
        $parameters[] = $status;
    }
    $whereSql = implode(' AND ', $where);
    $total = (int)all(
        'SELECT COUNT(*) n FROM book_issues i JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id WHERE '.$whereSql,
        $parameters
    )[0]['n'];
    $window = page_window($total);
    $history = all(
        'SELECT b.title,m.name,i.issued_on,i.due_on,i.status FROM book_issues i '
        .'JOIN books b ON b.id=i.book_id JOIN members m ON m.id=i.member_id '
        .'WHERE '.$whereSql.' ORDER BY i.id DESC LIMIT '.$window['size'].' OFFSET '.$window['offset'],
        $parameters
    );
    ?>
    <section class="panel">
        <h2>Issue a book</h2>
        <?php if (!$books || !$members): ?>
            <p class="muted">Add an available book and an active member before issuing.</p>
        <?php else: ?>
            <form class="form-grid" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?=e(csrf())?>">
                <input type="hidden" name="action" value="issue">
                <input type="hidden" name="return_page" value="issues">
                <label>
                    Book
                    <select name="book_id">
                        <?php foreach ($books as $book): ?>
                            <option value="<?=$book['id']?>"><?=e($book['title'])?> · <?=$book['available']?> available</option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label>
                    Member
                    <select name="member_id">
                        <?php foreach ($members as $member): ?>
                            <option value="<?=$member['id']?>"><?=e($member['name'])?> · <?=e($member['member_code'])?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label>Due date<input type="date" name="due_date" min="<?=date('Y-m-d')?>" required></label>
                <button class="primary">Issue book</button>
            </form>
        <?php endif ?>
    </section>
    <section class="panel">
        <div class="list-heading"><h2>Issue history</h2><form class="list-filter" method="get" data-ajax-search><input type="hidden" name="page" value="issues"><label class="filter-search"><span>Search issues</span><input name="q" value="<?=e($query)?>" placeholder="Book, member, or member ID"></label><label><span>Status</span><select name="status"><option value="all" <?=$status === 'all' ? 'selected' : ''?>>All statuses</option><option value="issued" <?=$status === 'issued' ? 'selected' : ''?>>Issued</option><option value="returned" <?=$status === 'returned' ? 'selected' : ''?>>Returned</option></select></label><label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label><a class="filter-clear" href="?page=issues">Clear</a></form></div>
        <?php table(
            ['Book', 'Member', 'Issued', 'Due', 'Status'],
            $history
        ) ?>
        <?php pager('issues', $window['page'], $total, $query, ['status'=>$status]) ?>
    </section>
<?php } ?>
