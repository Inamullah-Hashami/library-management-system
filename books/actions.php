<?php
$id = (int)($_POST['id'] ?? 0);
$rawQuantity = $_POST['quantity'] ?? '';
$rawYear = $_POST['publication_year'] ?? '';
$quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
$year = $rawYear === ''
    ? null
    : filter_var($rawYear, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1000, 'max_range'=>date('Y') + 1]]);

if ($quantity === false || ($rawYear !== '' && $year === false)) {
    throw new RuntimeException('Enter a whole-number quantity and a valid publication year.');
}

$isbn = trim($_POST['isbn'] ?? '') ?: null;
$title = trim($_POST['title'] ?? '');
$author = trim($_POST['author'] ?? '');
$publisher = trim($_POST['publisher'] ?? '');
$categoryId = (int)($_POST['category_id'] ?? 0);
$shelf = trim($_POST['shelf'] ?? '');
$description = trim($_POST['description'] ?? '');

if ($title === '' || $author === '') {
    throw new RuntimeException('Title and author are required.');
}

if ($isbn !== null) {
    $duplicate = db()->prepare('SELECT id FROM books WHERE isbn=? AND id<>? LIMIT 1');
    $duplicate->execute([$isbn, $id]);
    if ($duplicate->fetchColumn()) {
        throw new RuntimeException('That ISBN is already assigned to another book.');
    }
}

$cover = save_image('cover', 'book');
if ($id && $cover === null) {
    $existingCover = db()->prepare('SELECT cover_image FROM books WHERE id=?');
    $existingCover->execute([$id]);
    $cover = $existingCover->fetchColumn() ?: null;
}

if ($id) {
    $statement = db()->prepare(
        'UPDATE books SET isbn=?,title=?,author=?,publisher=?,publication_year=?,category_id=NULLIF(?,0),'
        .'available=available+(?-quantity),quantity=?,shelf=?,description=?,cover_image=? '
        .'WHERE id=? AND available+(?-quantity)>=0'
    );
    $statement->execute([
        $isbn, $title, $author, $publisher, $year, $categoryId,
        $quantity, $quantity, $shelf, $description, $cover, $id, $quantity,
    ]);

    if (!$statement->rowCount()) {
        $check = db()->prepare('SELECT id FROM books WHERE id=? AND available+(?-quantity)>=0');
        $check->execute([$id, $quantity]);
        if (!$check->fetchColumn()) {
            throw new RuntimeException('Book not found or quantity is below the number already on loan.');
        }
    }
} else {
    $statement = db()->prepare(
        'INSERT INTO books(isbn,title,author,publisher,publication_year,category_id,quantity,available,shelf,description,cover_image) '
        .'VALUES(?,?,?,?,?,NULLIF(?,0),?,?,?,?,?)'
    );
    $statement->execute([
        $isbn, $title, $author, $publisher, $year, $categoryId,
        $quantity, $quantity, $shelf, $description, $cover,
    ]);
}

flash('Book saved.');
