<?php
include "db.php";

$action = $_GET['action'] ?? '';

// Get copies for book
if($action == 'get_copies'){
    header('Content-Type: application/json');
    $bid = (int)$_GET['book_id'];
    $copies = mysqli_query($conn,
        "SELECT bc.copy_id, bc.copy_status,
         (SELECT COUNT(*) FROM issued_books ib
          WHERE ib.copy_id = bc.copy_id AND ib.status='issued') AS issued
         FROM book_copies bc WHERE bc.book_id = $bid ORDER BY bc.copy_id");
    $arr = [];
    while($c = mysqli_fetch_assoc($copies)){
        $arr[] = ['copy_id'=>$c['copy_id'],'copy_status'=>$c['copy_status'],'issued'=>(bool)$c['issued']];
    }
    echo json_encode($arr);
    exit();
}

// Get student info
if($action == 'get_student_info'){
    header('Content-Type: application/json');
    $sid = (int)$_GET['student_id'];
    $count = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c FROM issued_books WHERE student_id=$sid AND status='issued'"))['c'];
    echo json_encode(['issued_count' => (int)$count]);
    exit();
}

// Get student by ID — name + issued count
if($action == 'get_student_by_id'){
    header('Content-Type: application/json');
    $sid = (int)$_GET['student_id'];
    $row = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id, name FROM students WHERE id=$sid"));
    if($row){
        $count = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT COUNT(*) c FROM issued_books
             WHERE student_id=$sid AND status='issued'"))['c'];
        echo json_encode(['found'=>true, 'name'=>$row['name'], 'issued_count'=>(int)$count]);
    } else {
        echo json_encode(['found'=>false]);
    }
    exit();
}

// Get book by ID — book name
if($action == 'get_book_by_id'){
    header('Content-Type: application/json');
    $bid = (int)$_GET['book_id'];
    $row = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id, book_name FROM books WHERE id=$bid"));
    if($row){
        echo json_encode(['found'=>true, 'name'=>$row['book_name']]);
    } else {
        echo json_encode(['found'=>false]);
    }
    exit();
}

// Check duplicate
if($action == 'check_dup'){
    header('Content-Type: application/json');
    $sid = (int)$_GET['student_id'];
    $bid = (int)$_GET['book_id'];
    $dup = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c FROM issued_books ib
         JOIN book_copies bc ON ib.copy_id = bc.copy_id
         WHERE ib.student_id=$sid AND bc.book_id=$bid AND ib.status='issued'"))['c'];
    echo json_encode(['duplicate' => (bool)$dup]);
    exit();
}
?>