<?php
if ($page === 'search') {
    $term = trim($_GET['q'] ?? '');
    $like = '%'.$term.'%';
    $bookTotal = $term === '' ? 0 : (int)all(
        'SELECT COUNT(*) n FROM books b LEFT JOIN categories c ON c.id=b.category_id '
        .'WHERE b.title LIKE ? OR b.isbn LIKE ? OR b.author LIKE ? OR c.name LIKE ?',
        [$like, $like, $like, $like]
    )[0]['n'];
    $bookWindow = page_window($bookTotal, 'p_books');
    $books = $term === '' ? [] : all(
        'SELECT b.id,b.isbn,b.title,b.author,c.name category,b.available '
        .'FROM books b LEFT JOIN categories c ON c.id=b.category_id '
        .'WHERE b.title LIKE ? OR b.isbn LIKE ? OR b.author LIKE ? OR c.name LIKE ? '
        .'ORDER BY b.title LIMIT '.$bookWindow['size'].' OFFSET '.$bookWindow['offset'],
        [$like, $like, $like, $like]
    );
    $memberTotal = $term === '' ? 0 : (int)all(
        'SELECT COUNT(*) n FROM members WHERE name LIKE ? OR email LIKE ? OR member_code LIKE ?',
        [$like, $like, $like]
    )[0]['n'];
    $memberWindow = page_window($memberTotal, 'p_members');
    $members = $term === '' ? [] : all(
        'SELECT id,member_code,name,email,member_type FROM members '
        .'WHERE name LIKE ? OR email LIKE ? OR member_code LIKE ? ORDER BY name '
        .'LIMIT '.$memberWindow['size'].' OFFSET '.$memberWindow['offset'],
        [$like, $like, $like]
    );
    ?>
    <section class="panel">
        <h2>Search the collection</h2>
        <form class="toolbar" method="get" data-ajax-search>
            <input type="hidden" name="page" value="search">
            <input name="q" value="<?=e($term)?>" placeholder="Title, ISBN, author, category, member name or ID" required>
            <label><span>Rows</span><select name="per_page"><?php foreach ([10,25,50,100] as $size): ?><option value="<?=$size?>" <?=(int)($_GET['per_page'] ?? 25) === $size ? 'selected' : ''?>><?=$size?></option><?php endforeach ?></select></label>
        </form>
    </section>
    <?php if ($term !== ''): ?>
        <section class="panel">
            <h2>Books</h2>
            <?php table(
                ['ISBN', 'Title', 'Author', 'Category', 'Available', 'Details'],
                array_map(fn($book) => [
                    $book['isbn'], $book['title'], $book['author'], $book['category'] ?? '—',
                    $book['available'], 'viewbook:'.$book['id'],
                ], $books),
                true
            ) ?>
            <?php pager('search', $bookWindow['page'], $bookTotal, $term, [], 'p_books') ?>
        </section>
        <section class="panel">
            <h2>Members</h2>
            <?php table(
                ['Member ID', 'Name', 'Email', 'Type', 'Details'],
                array_map(fn($member) => [
                    $member['member_code'], $member['name'], $member['email'],
                    $member['member_type'], 'viewmember:'.$member['id'],
                ], $members),
                true
            ) ?>
            <?php pager('search', $memberWindow['page'], $memberTotal, $term, [], 'p_members') ?>
        </section>
    <?php endif ?>
<?php } ?>
