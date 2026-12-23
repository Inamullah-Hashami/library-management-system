<?php
if ($page === 'users') {
    $query = trim($_GET['q'] ?? '');
    $role = $_GET['role'] ?? 'all';
    $status = $_GET['status'] ?? 'all';
    $search = '%'.$query.'%';
    $where = ['(name LIKE ? OR email LIKE ?)'];
    $parameters = [$search, $search];
    if (in_array($role, ['super_admin', 'librarian', 'staff'], true)) {
        $where[] = 'role=?';
        $parameters[] = $role;
    }
    if ($status === 'active' || $status === 'inactive') {
        $where[] = 'active=?';
        $parameters[] = $status === 'active' ? 1 : 0;
    }
    $whereSql = implode(' AND ', $where);
    $total = (int)all('SELECT COUNT(*) n FROM users WHERE '.$whereSql, $parameters)[0]['n'];
    $window = page_window($total);
    $users = all(
        'SELECT id,name,email,role,active FROM users WHERE '.$whereSql
        .' ORDER BY name LIMIT '.$window['size'].' OFFSET '.$window['offset'],
        $parameters
    );
    ?>
    <section class="panel">
        <div class="list-heading"><h2>Staff accounts</h2><form class="list-filter" method="get" data-ajax-search><input type="hidden" name="page" value="users"><label class="filter-search"><span>Search staff</span><input name="q" value="<?=e($query)?>" placeholder="Name or email"></label><label><span>Role</span><select name="role"><option value="all" <?=$role === 'all' ? 'selected' : ''?>>All roles</option><?php foreach (['super_admin'=>'Super admin','librarian'=>'Librarian','staff'=>'Staff'] as $value=>$label): ?><option value="<?=$value?>" <?=$role === $value ? 'selected' : ''?>><?=$label?></option><?php endforeach ?></select></label><label><span>Status</span><select name="status"><option value="all" <?=$status === 'all' ? 'selected' : ''?>>Any status</option><option value="active" <?=$status === 'active' ? 'selected' : ''?>>Active</option><option value="inactive" <?=$status === 'inactive' ? 'selected' : ''?>>Inactive</option></select></label><label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label><a class="filter-clear" href="?page=users">Clear</a></form></div>
        <?php table(
            ['Name', 'Email', 'Role', 'Active', 'Action'],
            array_map(fn($user) => [
                $user['name'], $user['email'], $user['role'],
                $user['active'] ? 'Yes' : 'No', 'toggleuser:'.$user['id'],
            ], $users),
            true
        ) ?>
        <?php pager('users', $window['page'], $total, $query, ['role'=>$role, 'status'=>$status]) ?>
        <h2>Add account</h2>
        <form class="form-grid" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=e(csrf())?>">
            <input type="hidden" name="action" value="create_user">
            <input type="hidden" name="return_page" value="users">
            <label>Name<input name="name" required></label>
            <label>Email<input name="email" type="email" required></label>
            <label>Temporary password<input name="password" type="password" minlength="10" required></label>
            <label>
                Role
                <select name="role">
                    <option value="librarian">Librarian</option>
                    <option value="staff">Staff</option>
                </select>
            </label>
            <button class="primary">Create account</button>
        </form>
    </section>
<?php } ?>
