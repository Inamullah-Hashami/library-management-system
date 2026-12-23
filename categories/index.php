<?php
if ($page === 'categories') {
    $query = trim($_GET['q'] ?? '');
    $search = '%'.$query.'%';
    $total = (int)all(
        'SELECT COUNT(*) n FROM categories WHERE name LIKE ? OR description LIKE ?',
        [$search, $search]
    )[0]['n'];
    $window = page_window($total);
    $rows = all(
        'SELECT c.id,c.name,c.description,COUNT(b.id) books '
        .'FROM categories c LEFT JOIN books b ON b.category_id=c.id '
        .'WHERE c.name LIKE ? OR c.description LIKE ? '
        .'GROUP BY c.id ORDER BY c.name LIMIT '.$window['size'].' OFFSET '.$window['offset'],
        [$search, $search]
    );
    $edit = isset($_GET['edit'])
        ? (all('SELECT * FROM categories WHERE id=?', [(int)$_GET['edit']])[0] ?? null)
        : null;
    ?>
    <section class="panel">
        <div class="list-heading"><h2>Book categories</h2><form class="list-filter" method="get" data-ajax-search><input type="hidden" name="page" value="categories"><label class="filter-search"><span>Search categories</span><input name="q" placeholder="Category or description" value="<?=e($query)?>"></label><label><span>Rows</span><select name="per_page"><?php foreach ([10, 25, 50, 100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label><a class="filter-clear" href="?page=categories">Clear</a></form></div>
        <?php table(
            ['Category', 'Description', 'Books', 'Actions'],
            array_map(fn($row) => [
                $row['name'], $row['description'], $row['books'],
                'editcategory:'.$row['id'].'|deletecategory:'.$row['id'],
            ], $rows),
            true
        ) ?>
        <?php pager('categories', $window['page'], $total, $query) ?>
        <form class="inline-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=e(csrf())?>">
            <input type="hidden" name="action" value="save_category">
            <input type="hidden" name="id" value="<?=e($edit['id'] ?? '')?>">
            <input type="hidden" name="return_page" value="categories">
            <input name="name" value="<?=e($edit['name'] ?? '')?>" placeholder="Category name" required>
            <input name="description" value="<?=e($edit['description'] ?? '')?>" placeholder="Description">
            <button class="primary">Save category</button>
        </form>
    </section>
<?php } ?>
