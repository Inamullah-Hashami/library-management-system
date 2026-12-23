<?php
if ($page === 'members') {
    $query = trim($_GET['q'] ?? '');
    $typeFilter = trim($_GET['type'] ?? '');
    $search = "%$query%";
    $memberTypes = all('SELECT DISTINCT member_type FROM members WHERE active=1 ORDER BY member_type');
    $where = ['active=1', '(name LIKE ? OR email LIKE ? OR member_code LIKE ?)'];
    $parameters = [$search, $search, $search];
    if ($typeFilter !== '') {
        $where[] = 'member_type=?';
        $parameters[] = $typeFilter;
    }
    $whereSql = implode(' AND ', $where);
    $total = (int)all('SELECT COUNT(*) n FROM members WHERE '.$whereSql, $parameters)[0]['n'];
    $window = page_window($total);
    $members = all(
        'SELECT * FROM members WHERE '.$whereSql.' ORDER BY name LIMIT '.$window['size'].' OFFSET '.$window['offset'],
        $parameters
    );
    $edit = isset($_GET['edit'])
        ? (all('SELECT * FROM members WHERE id=?', [(int)$_GET['edit']])[0] ?? null)
        : null;
    $view = isset($_GET['view'])
        ? (all('SELECT * FROM members WHERE id=?', [(int)$_GET['view']])[0] ?? null)
        : null;
    if ($view) {
        $loanQuery = trim($_GET['q_loans'] ?? '');
        $loanSearch = '%'.$loanQuery.'%';
        $loanParameters = [(int)$view['id'], $loanSearch];
        $loanTotal = (int)all(
            'SELECT COUNT(*) n FROM book_issues i JOIN books b ON b.id=i.book_id '
            .'WHERE i.member_id=? AND b.title LIKE ?',
            $loanParameters
        )[0]['n'];
        $loanWindow = page_window($loanTotal, 'p_loans');
        $loans = all(
            'SELECT b.title,i.issued_on,i.due_on,i.returned_on,i.status FROM book_issues i '
            .'JOIN books b ON b.id=i.book_id WHERE i.member_id=? AND b.title LIKE ? '
            .'ORDER BY i.id DESC LIMIT '.$loanWindow['size'].' OFFSET '.$loanWindow['offset'],
            $loanParameters
        );
    }
    $fields = [
        'member_code'=>'Member ID', 'name'=>'Full name', 'email'=>'Email',
        'phone'=>'Phone', 'address'=>'Address', 'member_type'=>'Member type',
    ];
    ?>
    <div class="toolbar">
        <form method="get" class="list-filter" data-ajax-search>
            <input type="hidden" name="page" value="members">
            <label class="filter-search"><span>Search members</span><input name="q" placeholder="Name, member ID, or email" value="<?=e($query)?>"></label>
            <label><span>Member type</span><select name="type"><option value="">All types</option><?php foreach ($memberTypes as $memberType): ?><option value="<?=e($memberType['member_type'])?>" <?=$typeFilter === $memberType['member_type'] ? 'selected' : ''?>><?=e($memberType['member_type'])?></option><?php endforeach ?></select></label>
            <label><span>Rows</span><select name="per_page"><?php foreach ([10, 25, 50, 100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label>
            <a class="filter-clear" href="?page=members">Clear</a>
        </form>
    </div>

    <?php if ($view): ?>
        <section class="panel">
            <h2><?=e($view['name'])?></h2>
            <?php if ($view['profile_picture']): ?>
                <img class="member-avatar" src="<?=e($view['profile_picture'])?>" alt="Profile picture for <?=e($view['name'])?>">
            <?php endif ?>
            <p><?=e($view['member_code'])?> · <?=e($view['email'])?> · <?=e($view['phone'] ?? '')?></p>
            <p class="muted">
                <?=e($view['member_type'])?> · Registered <?=e($view['registered_on'])?> ·
                <?=$view['active'] ? 'Active' : 'Inactive'?>
            </p>
            <form class="table-search" method="get" data-ajax-search>
                <input type="hidden" name="page" value="members">
                <input type="hidden" name="view" value="<?=$view['id']?>">
                <input type="hidden" name="q" value="<?=e($query)?>">
                <label><span>Filter borrowing history</span><input name="q_loans" value="<?=e($loanQuery)?>" placeholder="Book title"></label>
                <label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label>
            </form>
            <?php table(
                ['Book', 'Issued', 'Due', 'Returned', 'Status'],
                $loans
            ) ?>
            <?php pager('members', $loanWindow['page'], $loanTotal, '', ['view'=>$view['id'], 'q'=>$query, 'q_loans'=>$loanQuery], 'p_loans') ?>
        </section>
    <?php endif ?>

    <section class="panel">
        <h2>Registered members</h2>
        <?php table(
            ['Member ID', 'Name', 'Email', 'Phone', 'Type', 'Joined', 'Actions'],
            array_map(fn($member) => [
                $member['member_code'], $member['name'], $member['email'], $member['phone'],
                $member['member_type'], $member['registered_on'],
                'viewmember:'.$member['id'].'|editmember:'.$member['id'].'|deactivatemember:'.$member['id'],
            ], $members),
            true
        ) ?>
        <?php pager('members', $window['page'], $total, $query, ['type'=>$typeFilter]) ?>
    </section>

    <section class="panel">
        <h2><?=$edit ? 'Edit member' : 'Register member'?></h2>
        <form class="form-grid" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=e(csrf())?>">
            <input type="hidden" name="action" value="save_member">
            <input type="hidden" name="id" value="<?=e($edit['id'] ?? '')?>">
            <input type="hidden" name="return_page" value="members">
            <?php foreach ($fields as $name => $label): ?>
                <label>
                    <?=e($label)?>
                    <input name="<?=e($name)?>" value="<?=e($edit[$name] ?? '')?>" <?=in_array($name, ['name', 'email'], true) ? 'required' : ''?>>
                </label>
            <?php endforeach ?>
            <label>Profile picture (JPG, PNG, WebP)<input type="file" name="profile_picture" accept="image/jpeg,image/png,image/webp"></label>
            <button class="primary">Save member</button>
        </form>
    </section>
<?php } ?>
