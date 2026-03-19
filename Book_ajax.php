<?php
include "db.php";

$action = $_GET['action'] ?? $_POST['action'] ?? '';

/* GET DAMAGE INFO */
if($action == 'get_damage'){
    $copy_id = mysqli_real_escape_string($conn, $_GET['copy_id']);
    $data = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM book_damages WHERE copy_id='$copy_id'"));
    echo json_encode($data ?: (object)[]);
    exit();
}

/* SAVE DAMAGE */
if($action == 'save_damage'){
    $copy_id     = mysqli_real_escape_string($conn, $_POST['copy_id']);
    $pages       = mysqli_real_escape_string($conn, $_POST['page_numbers']);
    $note        = mysqli_real_escape_string($conn, $_POST['damage_note']);
    $status      = $_POST['damage_status'] == 'Repaired' ? 'Repaired' : 'Damaged';
    $repair_note = mysqli_real_escape_string($conn, $_POST['repair_note'] ?? '');
    $today       = date('Y-m-d');

    $copy_book_status = ($status == 'Repaired') ? 'Repaired' : 'Damaged';
    mysqli_query($conn, "UPDATE book_copies SET copy_status='$copy_book_status' WHERE copy_id='$copy_id'");

    $existing = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id FROM book_damages WHERE copy_id='$copy_id'"));

    if($existing){
        $repair_date = ($status == 'Repaired') ? "'$today'" : "NULL";
        mysqli_query($conn, "UPDATE book_damages SET
            page_numbers='$pages', damage_note='$note',
            copy_status='$status', repair_note='$repair_note',
            repaired_date=$repair_date
            WHERE copy_id='$copy_id'");
    } else {
        mysqli_query($conn, "INSERT INTO book_damages
            (copy_id, page_numbers, damage_note, copy_status, repair_note, reported_date)
            VALUES('$copy_id','$pages','$note','$status','$repair_note','$today')");
    }

    // Update books damaged count
    $book = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT book_id FROM book_copies WHERE copy_id='$copy_id'"));
    if($book){
        $bid = $book['book_id'];
        $dmg_count = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT COUNT(*) c FROM book_copies WHERE book_id=$bid AND copy_status='Damaged'"))['c'];
        mysqli_query($conn, "UPDATE books SET damaged=$dmg_count WHERE id=$bid");
    }

    echo json_encode(['success' => true]);
    exit();
}

/* MARK GOOD */
if($action == 'mark_good'){
    $copy_id = mysqli_real_escape_string($conn, $_POST['copy_id']);
    mysqli_query($conn, "UPDATE book_copies SET copy_status='Good' WHERE copy_id='$copy_id'");
    mysqli_query($conn, "DELETE FROM book_damages WHERE copy_id='$copy_id'");

    $book = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT book_id FROM book_copies WHERE copy_id='$copy_id'"));
    if($book){
        $bid = $book['book_id'];
        $dmg_count = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT COUNT(*) c FROM book_copies WHERE book_id=$bid AND copy_status='Damaged'"))['c'];
        mysqli_query($conn, "UPDATE books SET damaged=$dmg_count WHERE id=$bid");
    }
    echo json_encode(['success' => true]);
    exit();
}
?>