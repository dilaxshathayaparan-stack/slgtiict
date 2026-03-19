<?php 
include "db.php";
$message = "";
$msg_type = "";

if(isset($_POST['issue'])){

    $student = $_POST['student_id'];
    $book    = $_POST['book_id'];

    if(empty($student) || empty($book)){
        $message  = "First register student!";
        $msg_type = "error";
    } else {
        $check_issue = mysqli_query($conn,
            "SELECT * FROM issued_books 
             WHERE student_id='$student' 
             AND book_id='$book'
             AND status='issued'");

        if(mysqli_num_rows($check_issue) > 0){
            $message  = "This student already has this book!";
            $msg_type = "error";
        } else {
            $issue_date  = date("Y-m-d");
            $return_date = date('Y-m-d', strtotime('+7 days'));

            $sql = "INSERT INTO issued_books(student_id, book_id, issue_date, return_date, status)
                    VALUES('$student','$book','$issue_date','$return_date','issued')";
            mysqli_query($conn, $sql);
            mysqli_query($conn, "UPDATE books SET quantity = quantity - 1 WHERE id='$book'");

            $message  = "Book Issued Successfully!";
            $msg_type = "success";
        }
    }
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

.issue-wrap {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    width: 100%;
    padding-top: 20px;
    font-family: 'Poppins', Arial, sans-serif;
}

/* ── FORM BOX ── */
.form-box {
    background: white;
    padding: 36px 40px;
    width: 480px;
    border-radius: 14px;
    box-shadow: 0 6px 28px rgba(0,0,0,0.12);
    border-top: 4px solid #2ecc71;
}

.form-box h2 {
    text-align: center;
    color: #2c3e50;
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 24px;
}

/* ── MSG ── */
.msg {
    padding: 12px 16px;
    margin-bottom: 18px;
    border-radius: 8px;
    text-align: center;
    font-size: 13px;
    font-weight: 600;
    animation: fadeIn 0.3s ease;
}

.msg.success {
    background: #eafaf1;
    color: #1e8449;
    border-left: 4px solid #2ecc71;
}

.msg.error {
    background: #fdedec;
    color: #922b21;
    border-left: 4px solid #e74c3c;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* ── FORM GROUP ── */
.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #7f8c8d;
    margin-bottom: 7px;
}

.form-group input {
    width: 100%;
    padding: 11px 14px;
    border: 1.5px solid #e0e6ed;
    border-radius: 8px;
    font-size: 13px;
    font-family: 'Poppins', Arial, sans-serif;
    color: #2c3e50;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
    background: #fff;
}

.form-group input:focus {
    border-color: #2ecc71;
    box-shadow: 0 0 0 3px rgba(46,204,113,0.12);
}

.form-group input::placeholder {
    color: #bdc3c7;
}

/* ── SUBMIT BUTTON ── */
.form-box button {
    width: 100%;
    padding: 13px;
    background: #2ecc71;
    border: none;
    color: white;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 700;
    font-family: 'Poppins', Arial, sans-serif;
    letter-spacing: 0.5px;
    transition: background 0.2s, transform 0.15s;
    margin-top: 6px;
}

.form-box button:hover {
    background: #27ae60;
    transform: translateY(-2px);
}
</style>

<div class="issue-wrap">
    <div class="form-box">
        <h2>📤 Issue Book</h2>

        <?php if(!empty($message)){ ?>
        <div class="msg <?php echo $msg_type; ?>" id="msg">
            <?php echo $msg_type == 'success' ? '✅ ' : '⚠️ '; echo $message; ?>
        </div>
        <?php } ?>

        <form method="POST">

            <div class="form-group">
                <label>Select Student</label>
                <input list="students" id="studentInput" placeholder="Type student name" required>
                <input type="hidden" name="student_id" id="student_id">
                <datalist id="students">
                    <?php
                    $students = mysqli_query($conn,"SELECT * FROM students");
                    while($row = mysqli_fetch_assoc($students)){
                        echo "<option data-id='{$row['id']}' value='{$row['name']}'></option>";
                    }
                    ?>
                </datalist>
            </div>

            <div class="form-group">
                <label>Select Book</label>
                <input list="books" id="bookInput" placeholder="Type book name" required>
                <input type="hidden" name="book_id" id="book_id">
                <datalist id="books">
                    <?php
                    $books = mysqli_query($conn,"SELECT * FROM books WHERE quantity > 0");
                    while($row = mysqli_fetch_assoc($books)){
                        echo "<option data-id='{$row['id']}' 
                                value='{$row['book_name']} (Stock: {$row['quantity']})'></option>";
                    }
                    ?>
                </datalist>
            </div>

            <script>
            document.getElementById('studentInput').addEventListener('input', function(){
                let options = document.getElementById('students').options;
                let hidden  = document.getElementById('student_id');
                for(let i = 0; i < options.length; i++){
                    if(options[i].value === this.value){
                        hidden.value = options[i].dataset.id;
                        break;
                    }
                }
            });

            document.getElementById('bookInput').addEventListener('input', function(){
                let options = document.getElementById('books').options;
                let hidden  = document.getElementById('book_id');
                for(let i = 0; i < options.length; i++){
                    if(options[i].value === this.value){
                        hidden.value = options[i].dataset.id;
                        break;
                    }
                }
            });
            </script>

            <button type="submit" name="issue">📤 Issue Book</button>

        </form>
    </div>
</div>

<script>
setTimeout(function(){
    let msg = document.getElementById("msg");
    if(msg){
        msg.style.opacity = '0';
        msg.style.transition = 'opacity 0.5s';
        setTimeout(function(){ location.reload(); }, 500);
    }
}, 3000);
</script>