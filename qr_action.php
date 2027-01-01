<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$book_id = intval($_GET['book_id'] ?? 0);

if (!$book_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid book ID']);
    exit;
}

$book = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT b.*, c.category_name FROM books b
     LEFT JOIN categories c ON b.category_id = c.category_id
     WHERE b.book_id = $book_id"));

if (!$book) {
    echo json_encode(['success' => false, 'message' => 'Book not found']);
    exit;
}

echo json_encode([
    'success'         => true,
    'book_id'         => $book['book_id'],
    'title'           => $book['title'],
    'author'          => $book['author'] ?? 'Unknown',
    'isbn'            => $book['isbn'],
    'category'        => $book['category_name'] ?? 'General',
    'publisher'       => $book['publisher'],
    'year'            => $book['year'],
    'total_copies'    => $book['total_copies'],
    'available_copies'=> $book['available_copies'],
]);
