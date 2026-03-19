<?php
if(session_status() == PHP_SESSION_NONE) session_start();
include "db.php";
$message  = "";
$msg_type = "";

// Show session message once
if(isset($_SESSION['msg'])){
    $message  = $_SESSION['msg'];
    $msg_type = $_SESSION['msg_type'];
    unset($_SESSION['msg']);
    unset($_SESSION['msg_type']);
}

// AJAX — copies for selected book
if(isset($_GET['get_copies']) && isset($_GET['book_id'])){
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

// AJAX — student info
if(isset($_GET['get_student_info']) && isset($_GET['student_id'])){
    header('Content-Type: application/json');
    $sid = (int)$_GET['student_id'];
    $count = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c FROM issued_books WHERE student_id=$sid AND status='issued'"))['c'];
    echo json_encode(['issued_count' => (int)$count]);
    exit();
}

// AJAX — check duplicate
if(isset($_GET['check_dup'])){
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

if(isset($_POST['issue'])){
    $student = (int)$_POST['student_id'];
    $book    = (int)$_POST['book_id'];
    $copy_id = mysqli_real_escape_string($conn, $_POST['copy_id']);

    if(empty($student) || empty($book) || empty($copy_id)){
        $_SESSION['msg']      = "Please select Student, Book and Copy!";
        $_SESSION['msg_type'] = "error";
        echo "<script>window.location='admin_dashboard.php?page=issue_book'</script>";
        exit();
    } else {
        $dup = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT COUNT(*) c FROM issued_books ib
             JOIN book_copies bc ON ib.copy_id = bc.copy_id
             WHERE ib.student_id=$student AND bc.book_id=$book AND ib.status='issued'"))['c'];

        if($dup > 0){
            $_SESSION['msg']      = "This student already has this book!";
            $_SESSION['msg_type'] = "error";
            echo "<script>window.location='admin_dashboard.php?page=issue_book'</script>";
            exit();
        } else {
            $check = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT COUNT(*) c FROM issued_books WHERE copy_id='$copy_id' AND status='issued'"));
            if($check['c'] > 0){
                $_SESSION['msg']      = "Copy " . $copy_id . " is already issued!";
                $_SESSION['msg_type'] = "error";
                echo "<script>window.location='admin_dashboard.php?page=issue_book'</script>";
                exit();
            } else {
                $issue_date  = date("Y-m-d");
                $return_date = date('Y-m-d', strtotime('+7 days'));
                mysqli_query($conn,
                    "INSERT INTO issued_books(student_id, book_id, copy_id, issue_date, return_date, status)
                     VALUES('$student','$book','$copy_id','$issue_date','$return_date','issued')");
                $_SESSION['msg']      = "✅ Book Issued! Copy: $copy_id — Return by: $return_date";
                $_SESSION['msg_type'] = "success";
                echo "<script>window.location='admin_dashboard.php?page=issue_book'</script>";
                exit();
            }
        }
    }
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

.issue-wrap {
    display: flex; justify-content: center;
    align-items: flex-start; width: 100%;
    padding-top: 20px; font-family: 'Poppins', Arial, sans-serif;
}

.form-box {
    background: white; padding: 36px 40px; width: 520px;
    border-radius: 14px; box-shadow: 0 6px 28px rgba(0,0,0,0.12);
    border-top: 4px solid #2ecc71;
}

.form-box h2 { text-align:center; color:#2c3e50; font-size:20px; font-weight:700; margin-bottom:24px; }

.msg { padding:12px 16px; margin-bottom:18px; border-radius:8px; text-align:center; font-size:13px; font-weight:600; }
.msg.success { background:#eafaf1; color:#1e8449; border-left:4px solid #2ecc71; }
.msg.error   { background:#fdedec; color:#922b21; border-left:4px solid #e74c3c; }

.form-group { margin-bottom: 18px; }

.form-group label {
    display:block; font-size:11px; font-weight:700;
    text-transform:uppercase; letter-spacing:1px; color:#7f8c8d; margin-bottom:7px;
}

.form-group input,
.form-group select {
    width:100%; padding:11px 14px; border:1.5px solid #e0e6ed;
    border-radius:8px; font-size:13px; font-family:'Poppins',Arial,sans-serif;
    color:#2c3e50; outline:none; transition:border-color 0.2s; background:#fff;
}

.form-group input:focus,
.form-group select:focus { border-color:#2ecc71; box-shadow:0 0 0 3px rgba(46,204,113,0.12); }

.info-badge {
    display:none; border-radius:8px; padding:8px 14px;
    font-size:12px; font-weight:600; margin-top:6px;
}
.info-badge.green  { background:#f0fdf8; border:1.5px solid #2ecc71; color:#1e8449; }
.info-badge.blue   { background:#eff6ff; border:1.5px solid #3498db; color:#2563eb; }
.info-badge.red    { background:#fdedec; border:1.5px solid #e74c3c; color:#922b21; }

/* Copy pills */
.copies-wrap { margin-top:10px; }
.copies-section { margin-bottom:8px; }
.copies-section-label {
    font-size:10px; font-weight:700; text-transform:uppercase;
    letter-spacing:1px; margin-bottom:5px;
}
.copies-section-label.good     { color:#27ae60; }
.copies-section-label.damaged  { color:#e74c3c; }
.copies-section-label.repaired { color:#f39c12; }
.copies-section-label.issued   { color:#d68910; }

.copy-pill {
    display:inline-block; padding:5px 13px; border-radius:20px;
    font-size:12px; font-weight:700; margin:3px;
    border:2px solid transparent; transition:all 0.15s; user-select:none;
}
.copy-pill.available         { background:#eafaf1; color:#1e8449; cursor:pointer; }
.copy-pill.available:hover   { border-color:#2ecc71; }
.copy-pill.available.selected{ background:#1b3a6b; color:white; border-color:#1b3a6b; }
.copy-pill.repaired          { background:#fef9e7; color:#d68910; cursor:pointer; }
.copy-pill.repaired:hover    { border-color:#f39c12; }
.copy-pill.repaired.selected { background:#f39c12; color:white; }
.copy-pill.issued   { background:#fef9e7; color:#d68910; cursor:not-allowed; opacity:0.6; }
.copy-pill.damaged  { background:#fdedec; color:#922b21; cursor:not-allowed; opacity:0.6; }

.copy-status-msg { font-size:12px; font-weight:600; margin-top:8px; min-height:18px; }

.form-box button {
    width:100%; padding:13px; background:#2ecc71; border:none;
    color:white; border-radius:8px; cursor:pointer; font-size:14px;
    font-weight:700; font-family:'Poppins',Arial,sans-serif;
    transition:background 0.2s, transform 0.15s; margin-top:6px;
}
.form-box button:hover { background:#27ae60; transform:translateY(-2px); }
</style>

<div class="issue-wrap">
    <div class="form-box">
        <h2>📤 Issue Book</h2>

        <?php if(!empty($message)){ ?>
        <div class="msg <?php echo $msg_type; ?>" id="msg"><?php echo $message; ?></div>
        <?php } ?>

        <form method="POST">

            <!-- STUDENT -->
            <div class="form-group">
                <label>Student ID</label>
                <input type="number" id="studentIdInput"
                       placeholder="Enter Student ID" autocomplete="off"
                       oninput="onStudentIdChange(this.value)" min="1">
                <input type="hidden" name="student_id" id="student_id">
                <div class="info-badge green" id="studentInfo" style="display:none;"></div>
            </div>

            <!-- STUDENT NAME SEARCH -->
            <div class="form-group">
                <label>Or Search by Name</label>
                <input list="students" id="studentInput"
                       placeholder="Type student name" autocomplete="off">
                <datalist id="students">
                    <?php
                    $students = mysqli_query($conn,"SELECT * FROM students ORDER BY name");
                    while($row = mysqli_fetch_assoc($students)){
                        echo "<option data-id='{$row['id']}' value='{$row['name']}' data-label='ID: {$row['id']}'></option>";
                    }
                    ?>
                </datalist>
            </div>

            <!-- BOOK -->
            <div class="form-group">
                <label>Book ID</label>
                <input type="number" id="bookIdInput"
                       placeholder="Enter Book ID" autocomplete="off"
                       oninput="onBookIdChange(this.value)" min="1">
                <input type="hidden" name="book_id" id="book_id">
                <div class="info-badge blue" id="bookInfo" style="display:none;"></div>
                <div class="info-badge red"  id="dupWarning" style="display:none;">⚠️ This student already has this book!</div>
            </div>

            <!-- BOOK NAME SEARCH -->
            <div class="form-group">
                <label>Or Search by Book Name</label>
                <select id="bookSelect" onchange="onBookChange(this.value)">
                    <option value="">-- Select Book --</option>
                    <?php
                    $books = mysqli_query($conn,"SELECT b.*,
                        (SELECT COUNT(*) FROM book_copies bc
                         WHERE bc.book_id=b.id AND bc.copy_status IN ('Good','Repaired')
                         AND (SELECT COUNT(*) FROM issued_books ib WHERE ib.copy_id=bc.copy_id AND ib.status='issued')=0
                        ) AS avail FROM books b ORDER BY book_name");
                    while($b = mysqli_fetch_assoc($books)){
                        echo "<option value='{$b['id']}'>{$b['book_name']} (ID: {$b['id']} | Available: {$b['avail']})</option>";
                    }
                    ?>
                </select>
            </div>

            <!-- COPY SELECT -->
            <div class="form-group" id="copyGroup" style="display:none;">
                <label>Select Copy ID</label>
                <div class="copies-wrap" id="copiesWrap"></div>
                <input type="hidden" name="copy_id" id="copyId">
                <div class="copy-status-msg" id="copyStatus"></div>
            </div>

            <button type="submit" name="issue">📤 Issue Book</button>

        </form>
    </div>
</div>

<script>
var currentStudentId = '';
var currentBookId    = '';
var currentCopies    = [];

// Student ID input
function onStudentIdChange(val){
    val = parseInt(val);
    if(!val) {
        resetStudentInfo();
        return;
    }
    fetch('issue_ajax.php?action=get_student_by_id&student_id=' + val)
        .then(r => r.json())
        .then(d => {
            if(d.found){
                currentStudentId = val;
                document.getElementById('student_id').value = val;
                document.getElementById('studentInput').value = d.name;
                let el = document.getElementById('studentInfo');
                el.style.display = 'block';
                el.innerHTML = '👤 <strong>' + d.name + '</strong> — 📚 Issued: ' + d.issued_count;
                checkDuplicate();
            } else {
                resetStudentInfo();
                document.getElementById('studentInfo').style.display = 'block';
                document.getElementById('studentInfo').innerHTML = '<span style="color:#e74c3c;">❌ Student ID not found!</span>';
            }
        }).catch(()=>{});
}

function resetStudentInfo(){
    currentStudentId = '';
    document.getElementById('student_id').value = '';
    document.getElementById('studentInfo').style.display = 'none';
    document.getElementById('studentInput').value = '';
}

// Student name search
document.getElementById('studentInput').addEventListener('input', function(){
    let opts = document.getElementById('students').options;
    for(let i = 0; i < opts.length; i++){
        if(opts[i].value === this.value){
            currentStudentId = opts[i].dataset.id;
            document.getElementById('student_id').value = currentStudentId;
            document.getElementById('studentIdInput').value = currentStudentId;
            loadStudentInfo(currentStudentId);
            checkDuplicate();
            break;
        }
    }
});

function loadStudentInfo(sid){
    if(!sid) return;
    fetch('issue_ajax.php?action=get_student_info&student_id=' + sid)
        .then(r => r.json())
        .then(d => {
            let el = document.getElementById('studentInfo');
            el.style.display = 'block';
            el.innerHTML = '📚 Currently issued: <strong>' + d.issued_count + ' book(s)</strong>';
        }).catch(()=>{});
}

// Book ID input
function onBookIdChange(val){
    val = parseInt(val);
    if(!val){
        document.getElementById('book_id').value = '';
        document.getElementById('bookInfo').style.display = 'none';
        document.getElementById('copyGroup').style.display = 'none';
        return;
    }
    fetch('issue_ajax.php?action=get_book_by_id&book_id=' + val)
        .then(r => r.json())
        .then(d => {
            if(d.found){
                document.getElementById('book_id').value = val;
                // Sync dropdown
                document.getElementById('bookSelect').value = val;
                onBookChange(val);
            } else {
                document.getElementById('bookInfo').style.display = 'block';
                document.getElementById('bookInfo').innerHTML = '<span style="color:#e74c3c;">❌ Book ID not found!</span>';
                document.getElementById('copyGroup').style.display = 'none';
            }
        }).catch(()=>{});
}

function onBookChange(bookId){
    currentBookId = bookId;
    document.getElementById('book_id').value = bookId;
    if(document.getElementById('bookIdInput').value != bookId && bookId)
        document.getElementById('bookIdInput').value = bookId;
    document.getElementById('copyGroup').style.display = bookId ? 'block' : 'none';
    document.getElementById('copyId').value = '';
    document.getElementById('copyStatus').innerHTML = '';
    document.getElementById('copiesWrap').innerHTML = '';
    document.getElementById('bookInfo').style.display = 'none';

    if(!bookId) return;

    fetch('issue_ajax.php?action=get_copies&book_id=' + bookId)
        .then(r => r.json())
        .then(copies => {
            currentCopies = copies;

            let good     = copies.filter(c => !c.issued && c.copy_status === 'Good');
            let repaired = copies.filter(c => !c.issued && c.copy_status === 'Repaired');
            let issued   = copies.filter(c => c.issued);
            let damaged  = copies.filter(c => c.copy_status === 'Damaged' && !c.issued);

            // Book info
            let info = document.getElementById('bookInfo');
            info.style.display = 'block';
            info.innerHTML = '📋 Available: <strong>' + (good.length + repaired.length) + '</strong> copies';

            let html = '';

            if(good.length > 0){
                html += '<div class="copies-section"><div class="copies-section-label good">✅ Good (' + good.length + ')</div>';
                good.forEach(c => {
                    html += '<span class="copy-pill available" onclick="selectCopy(\'' + c.copy_id + '\', this)">' + c.copy_id + '</span>';
                });
                html += '</div>';
            }

            if(repaired.length > 0){
                html += '<div class="copies-section"><div class="copies-section-label repaired">🔧 Repaired (' + repaired.length + ')</div>';
                repaired.forEach(c => {
                    html += '<span class="copy-pill repaired" onclick="selectCopy(\'' + c.copy_id + '\', this)">' + c.copy_id + '</span>';
                });
                html += '</div>';
            }

            if(issued.length > 0){
                html += '<div class="copies-section"><div class="copies-section-label issued">🟡 Issued (' + issued.length + ')</div>';
                issued.forEach(c => {
                    html += '<span class="copy-pill issued">' + c.copy_id + '</span>';
                });
                html += '</div>';
            }

            if(damaged.length > 0){
                html += '<div class="copies-section"><div class="copies-section-label damaged">🔴 Damaged (' + damaged.length + ')</div>';
                damaged.forEach(c => {
                    html += '<span class="copy-pill damaged">' + c.copy_id + '</span>';
                });
                html += '</div>';
            }

            document.getElementById('copiesWrap').innerHTML = html;
        }).catch(()=>{});

    checkDuplicate();
}

function selectCopy(copyId, el){
    document.querySelectorAll('.copy-pill').forEach(e => e.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('copyId').value = copyId;
    document.getElementById('copyStatus').innerHTML = '<span style="color:#27ae60;">✅ Selected: <strong>' + copyId + '</strong></span>';
}

function checkDuplicate(){
    if(!currentStudentId || !currentBookId) return;
    fetch('issue_ajax.php?action=check_dup&student_id=' + currentStudentId + '&book_id=' + currentBookId)
        .then(r => r.json())
        .then(d => {
            document.getElementById('dupWarning').style.display = d.duplicate ? 'block' : 'none';
        }).catch(()=>{});
}

setTimeout(function(){
    let msg = document.getElementById("msg");
    if(msg){
        msg.style.opacity = '0';
        msg.style.transition = 'opacity 0.5s';
        setTimeout(function(){ location.reload(); }, 500);
    }
}, 3000);
</script>