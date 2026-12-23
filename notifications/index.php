<?php
if ($page === 'notifications') {
    $query = trim($_GET['q'] ?? '');
    $kind = trim($_GET['kind'] ?? '');
    $readStatus = $_GET['read'] ?? 'all';
    $search = '%'.$query.'%';
    $where = ['(message LIKE ? OR kind LIKE ?)'];
    $parameters = [$search, $search];
    if ($kind !== '') {
        $where[] = 'kind=?';
        $parameters[] = $kind;
    }
    if ($readStatus === 'read') $where[] = 'read_at IS NOT NULL';
    if ($readStatus === 'unread') $where[] = 'read_at IS NULL';
    $whereSql = implode(' AND ', $where);
    $total = (int)all('SELECT COUNT(*) n FROM notifications WHERE '.$whereSql, $parameters)[0]['n'];
    $window = page_window($total);
    $kinds = all('SELECT DISTINCT kind FROM notifications ORDER BY kind');
    $notifications = all(
        'SELECT * FROM notifications WHERE '.$whereSql.' ORDER BY created_at DESC '
        .'LIMIT '.$window['size'].' OFFSET '.$window['offset'],
        $parameters
    );
    ?>
    <section class="panel">
        <div class="list-heading"><h2>Notifications</h2><form class="list-filter" method="get" data-ajax-search><input type="hidden" name="page" value="notifications"><label class="filter-search"><span>Search alerts</span><input name="q" value="<?=e($query)?>" placeholder="Message or alert type"></label><label><span>Type</span><select name="kind"><option value="">All types</option><?php foreach ($kinds as $item): ?><option value="<?=e($item['kind'])?>" <?=$kind === $item['kind'] ? 'selected' : ''?>><?=e($item['kind'])?></option><?php endforeach ?></select></label><label><span>Read state</span><select name="read"><option value="all" <?=$readStatus === 'all' ? 'selected' : ''?>>All alerts</option><option value="unread" <?=$readStatus === 'unread' ? 'selected' : ''?>>Unread</option><option value="read" <?=$readStatus === 'read' ? 'selected' : ''?>>Read</option></select></label><label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label><a class="filter-clear" href="?page=notifications">Clear</a></form></div>
        <?php if (!$notifications): ?>
            <p class="muted">No notifications have been generated.</p>
        <?php else: ?>
            <?php foreach ($notifications as $item): ?>
                <div class="notice">
                    <div>
                        <strong><?=e($item['kind'])?></strong>
                        <p><?=e($item['message'])?></p>
                        <small><?=e($item['created_at'])?> · <?=$item['read_at'] ? 'Read' : 'Unread'?></small>
                    </div>
                    <?php if (!$item['read_at']): ?>
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="csrf" value="<?=e(csrf())?>">
                            <input type="hidden" name="action" value="mark_notification">
                            <input type="hidden" name="return_page" value="notifications">
                            <input type="hidden" name="id" value="<?=$item['id']?>">
                            <button class="secondary">Mark read</button>
                        </form>
                    <?php endif ?>
                </div>
            <?php endforeach ?>
        <?php endif ?>
        <?php pager('notifications', $window['page'], $total, $query, ['kind'=>$kind, 'read'=>$readStatus]) ?>
    </section>
<?php } ?>
