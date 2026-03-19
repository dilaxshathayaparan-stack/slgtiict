<?php
include "db.php";

// ஒரு முறை மட்டும் run பண்ணணும்!
// Browser-ல்: http://localhost/library/generate_copies.php

$books = mysqli_query($conn, "SELECT id, book_name, quantity FROM books");
$total = 0;

echo "<h2>📋 Book Copies Generator</h2>";
echo "<pre>";

while($book = mysqli_fetch_assoc($books)){
    $book_id  = $book['id'];
    $qty      = $book['quantity'];
    $name     = $book['book_name'];

    // Already existing copies check
    $existing = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c FROM book_copies WHERE book_id=$book_id"))['c'];

    if($existing > 0){
        echo "⏭️  SKIP — $name (already has $existing copies)\n";
        continue;
    }

    if($qty == 0){
        echo "⚠️  SKIP — $name (quantity = 0)\n";
        continue;
    }

    // Generate copies
    for($i = 1; $i <= $qty; $i++){
        $copy_id = $book_id . '.' . $i;
        mysqli_query($conn,
            "INSERT INTO book_copies (copy_id, book_id, copy_status)
             VALUES('$copy_id', $book_id, 'Good')");
        $total++;
    }

    echo "✅ $name — copies: $book_id.1 to $book_id.$qty\n";
}

echo "</pre>";
echo "<h3>✅ Total $total copies created!</h3>";
echo "<br><a href='admin_dashboard.php?page=add_book'>← Back to Add Book</a>";
?>