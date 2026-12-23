<?php
if ($page === 'books') {
    $query = trim($_GET['q'] ?? '');
    $categoryFilter = max(0, (int)($_GET['category_id'] ?? 0));
    $stockFilter = $_GET['stock'] ?? 'all';
    $search = "%$query%";
    $where = ['(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)'];
    $parameters = [$search, $search, $search];
    if ($categoryFilter > 0) {
        $where[] = 'b.category_id=?';
        $parameters[] = $categoryFilter;
    }
    if ($stockFilter === 'available') $where[] = 'b.available>0';
    if ($stockFilter === 'out') $where[] = 'b.available=0';
    $whereSql = implode(' AND ', $where);
    $total = (int)all('SELECT COUNT(*) n FROM books b WHERE '.$whereSql, $parameters)[0]['n'];
    $window = page_window($total);
    $books = all(
        'SELECT b.*,c.name category FROM books b LEFT JOIN categories c ON c.id=b.category_id '
        .'WHERE '.$whereSql.' ORDER BY b.title LIMIT '.$window['size'].' OFFSET '.$window['offset'],
        $parameters
    );
    $edit = isset($_GET['edit'])
        ? (all('SELECT * FROM books WHERE id=?', [(int)$_GET['edit']])[0] ?? null)
        : null;
    $view = isset($_GET['view'])
        ? (all(
            'SELECT b.*,c.name category FROM books b LEFT JOIN categories c ON c.id=b.category_id WHERE b.id=?',
            [(int)$_GET['view']]
        )[0] ?? null)
        : null;
    $categories = all('SELECT * FROM categories ORDER BY name');
    $fields = [
        'isbn'=>'ISBN', 'title'=>'Title', 'author'=>'Author', 'publisher'=>'Publisher',
        'publication_year'=>'Publication year', 'quantity'=>'Total copies', 'shelf'=>'Shelf / rack',
    ];
    ?>
    <div class="toolbar">
        <form method="get" class="list-filter" data-ajax-search>
            <input type="hidden" name="page" value="books">
            <label class="filter-search"><span>Search books</span><input name="q" placeholder="Title, author, or ISBN" value="<?=e($query)?>"></label>
            <label><span>Category</span><select name="category_id"><option value="0">All categories</option><?php foreach ($categories as $category): ?><option value="<?=$category['id']?>" <?=(int)$categoryFilter === (int)$category['id'] ? 'selected' : ''?>><?=e($category['name'])?></option><?php endforeach ?></select></label>
            <label><span>Stock</span><select name="stock"><option value="all" <?=$stockFilter === 'all' ? 'selected' : ''?>>All stock</option><option value="available" <?=$stockFilter === 'available' ? 'selected' : ''?>>Available</option><option value="out" <?=$stockFilter === 'out' ? 'selected' : ''?>>Out of stock</option></select></label>
            <label><span>Rows</span><select name="per_page"><?php foreach ([10, 25, 50, 100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label>
            <a class="filter-clear" href="?page=books">Clear</a>
        </form>
        <button class="primary" type="button" data-toggle-book-form aria-expanded="false">
            + Add new book
        </button>
    </div>

    <?php if ($view): ?>
        <section class="panel">
            <h2><?=e($view['title'])?></h2>
            <?php if ($view['cover_image']): ?>
                <img class="book-cover" src="<?=e($view['cover_image'])?>" alt="Cover for <?=e($view['title'])?>">
            <?php endif ?>
            <p><?=e($view['author'])?> · <?=e($view['category'] ?? 'Uncategorized')?> · <?=e($view['available'])?> of <?=e($view['quantity'])?> available</p>
            <p class="muted">
                ISBN <?=e($view['isbn'] ?? '—')?> · Publisher <?=e($view['publisher'] ?? '—')?> ·
                Year <?=e($view['publication_year'] ?? '—')?> · Shelf <?=e($view['shelf'] ?? '—')?>
            </p>
            <p><?=nl2br(e($view['description'] ?? ''))?></p>
        </section>
    <?php endif ?>

    <section class="panel">
        <?php table(
            ['ISBN', 'Title', 'Author', 'Category', 'Stock', 'Available', 'Actions'],
            array_map(fn($book) => [
                $book['isbn'], $book['title'], $book['author'], $book['category'] ?? '—',
                $book['quantity'], $book['available'],
                'viewbook:'.$book['id'].'|editbook:'.$book['id'].'|deletebook:'.$book['id'],
            ], $books),
            true
        ) ?>
        <?php pager('books', $window['page'], $total, $query, ['category_id'=>$categoryFilter, 'stock'=>$stockFilter]) ?>
    </section>

    <section class="panel book-form-panel" id="book-form" <?=$edit ? '' : 'hidden'?>>
        <h2><?=$edit ? 'Edit book' : 'Add book'?></h2>
        <form class="form-grid" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=e(csrf())?>">
            <input type="hidden" name="action" value="save_book">
            <input type="hidden" name="id" value="<?=e($edit['id'] ?? '')?>">
            <input type="hidden" name="return_page" value="books">
            <?php foreach ($fields as $name => $label): ?>
                <label>
                    <?=e($label)?>
                    <input name="<?=e($name)?>" value="<?=e($edit[$name] ?? '')?>" <?=in_array($name, ['title', 'author', 'quantity'], true) ? 'required' : ''?>>
                </label>
            <?php endforeach ?>
            <label>Cover image (JPG, PNG, WebP)<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
            <label>
                Category
                <select name="category_id">
                    <option value="0">Unassigned</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?=$category['id']?>" <?=((int)($edit['category_id'] ?? 0) === (int)$category['id']) ? 'selected' : ''?>>
                            <?=e($category['name'])?>
                        </option>
                    <?php endforeach ?>
                </select>
            </label>
            <label class="span-2">Description<textarea name="description"><?=e($edit['description'] ?? '')?></textarea></label>
            <button class="primary">Save book</button>
        </form>
    </section>
<?php } ?>
