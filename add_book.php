<?php
ob_start();
include "db.php";

/* AUTO CREATE TABLE IF NOT EXISTS */
mysqli_query($conn,"
    CREATE TABLE IF NOT EXISTS book_damages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        copy_id VARCHAR(20),
        page_numbers VARCHAR(500),
        damage_note VARCHAR(500),
        copy_status ENUM('Damaged','Repaired') DEFAULT 'Damaged',
        repair_note VARCHAR(500) NULL,
        reported_date DATE DEFAULT (CURDATE()),
        repaired_date DATE NULL,
        FOREIGN KEY (copy_id)
        REFERENCES book_copies(copy_id)
        ON DELETE CASCADE
    )
");
mysqli_query($conn,"ALTER TABLE book_copies MODIFY copy_status ENUM('Good','Damaged','Repaired') DEFAULT 'Good'");

/* AJAX — Save damage info */
if(isset($_POST['save_damage'])){
    ob_clean();
    header('Content-Type: application/json');
    $copy_id     = mysqli_real_escape_string($conn, $_POST['copy_id']);
    $pages       = mysqli_real_escape_string($conn, $_POST['page_numbers']);
    $note        = mysqli_real_escape_string($conn, $_POST['damage_note']);
    $status      = $_POST['damage_status'] == 'Repaired' ? 'Repaired' : 'Damaged';
    $repair_note = mysqli_real_escape_string($conn, $_POST['repair_note'] ?? '');
    $today       = date('Y-m-d');

    // book_copies status update
    $copy_book_status = ($status == 'Repaired') ? 'Repaired' : 'Damaged';
    mysqli_query($conn, "UPDATE book_copies SET copy_status='$copy_book_status' WHERE copy_id='$copy_id'");

    // Check existing damage record
    $existing = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id FROM book_damages WHERE copy_id='$copy_id'"));

    if($existing){
        $repair_date = ($status == 'Repaired') ? "'$today'" : "NULL";
        mysqli_query($conn, "UPDATE book_damages SET
            page_numbers='$pages',
            damage_note='$note',
            copy_status='$status',
            repair_note='$repair_note',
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
            "SELECT COUNT(*) c FROM book_copies
             WHERE book_id=$bid AND copy_status='Damaged'"))['c'];
        mysqli_query($conn, "UPDATE books SET damaged=$dmg_count WHERE id=$bid");
    }

    echo json_encode(['success' => true]);
    exit();
}

/* AJAX — Mark Good (remove damage) */
if(isset($_POST['mark_good'])){
    ob_clean();
    header('Content-Type: application/json');
    $copy_id = mysqli_real_escape_string($conn, $_POST['copy_id']);
    mysqli_query($conn, "UPDATE book_copies SET copy_status='Good' WHERE copy_id='$copy_id'");
    mysqli_query($conn, "DELETE FROM book_damages WHERE copy_id='$copy_id'");

    $book = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT book_id FROM book_copies WHERE copy_id='$copy_id'"));
    if($book){
        $bid = $book['book_id'];
        $dmg_count = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT COUNT(*) c FROM book_copies
             WHERE book_id=$bid AND copy_status='Damaged'"))['c'];
        mysqli_query($conn, "UPDATE books SET damaged=$dmg_count WHERE id=$bid");
    }
    echo json_encode(['success' => true]);
    exit();
}

/* AJAX — Get damage info */
if(isset($_GET['get_damage'])){
    ob_clean();
    header('Content-Type: application/json');
    $copy_id = mysqli_real_escape_string($conn, $_GET['copy_id']);
    $data = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM book_damages WHERE copy_id='$copy_id'"));
    echo json_encode($data ?: (object)[]);
    exit();
}

/* FETCH EDIT DATA */
$edit_data = null;
if(isset($_GET['edit'])){
    $id = $_GET['edit'];
    $res = mysqli_query($conn, "SELECT * FROM books WHERE id=$id");
    $edit_data = mysqli_fetch_assoc($res);
}

/* DELETE */
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    $check = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c FROM issued_books WHERE book_id='$id' AND status='issued'"));
    if($check['c'] > 0){
        echo "<script>window.location='?page=add_book&msg=cannot_delete'</script>";
        exit();
    }
    mysqli_query($conn, "DELETE FROM books WHERE id=$id");
    echo "<script>window.location='?page=add_book&msg=deleted'</script>";
    exit();
}

/* INSERT + UPDATE */
if($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['save_damage']) && !isset($_POST['mark_good'])){
    $book_name   = mysqli_real_escape_string($conn, $_POST['book_name']);
    $author      = mysqli_real_escape_string($conn, $_POST['author']);
    $publication = mysqli_real_escape_string($conn, $_POST['publication']);
    $price       = (int)$_POST['price'];
    $quantity    = (int)$_POST['quantity'];

    if(isset($_POST['update'])){
        $id = (int)$_POST['id'];
        $dmg_count = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT COUNT(*) c FROM book_copies WHERE book_id=$id AND copy_status='Damaged'"))['c'];
        mysqli_query($conn,"UPDATE books SET
            book_name='$book_name', author='$author',
            publication='$publication', price='$price',
            quantity='$quantity', damaged='$dmg_count'
            WHERE id=$id");
        $existing = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT COUNT(*) c FROM book_copies WHERE book_id=$id"))['c'];
        if($existing < $quantity){
            for($i = $existing + 1; $i <= $quantity; $i++){
                $copy_id = $id . '.' . $i;
                mysqli_query($conn, "INSERT IGNORE INTO book_copies (copy_id, book_id, copy_status)
                    VALUES('$copy_id', $id, 'Good')");
            }
        }
    } else {
        mysqli_query($conn,"INSERT INTO books
            (book_name, author, publication, price, quantity, damaged)
            VALUES('$book_name','$author','$publication','$price','$quantity', 0)");
        $new_id = mysqli_insert_id($conn);
        for($i = 1; $i <= $quantity; $i++){
            $copy_id = $new_id . '.' . $i;
            mysqli_query($conn, "INSERT INTO book_copies (copy_id, book_id, copy_status)
                VALUES('$copy_id', $new_id, 'Good')");
        }
    }
    echo "<script>window.location='?page=add_book'</script>";
    exit();
}

$result = mysqli_query($conn, "SELECT * FROM books ORDER BY id DESC");
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

.main-box {
    display: flex; flex-direction: column;
    align-items: flex-start; width: 100%;
    font-family: 'Poppins', Arial, sans-serif;
}

.form-box {
    background: white; padding: 32px 36px;
    width: 500px; border-radius: 12px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.10);
    margin-bottom: 32px; border-top: 4px solid #2ecc71;
}

.form-box h2 { text-align:center; color:#2c3e50; font-size:18px; font-weight:700; margin-bottom:22px; }

.form-box label {
    display:block; font-size:11px; font-weight:700;
    text-transform:uppercase; letter-spacing:1px; color:#7f8c8d; margin-bottom:5px;
}

.form-box input[type="text"],
.form-box input[type="number"] {
    width:100%; padding:10px 14px; margin-bottom:14px;
    border:1.5px solid #e0e6ed; border-radius:8px;
    font-size:13px; font-family:'Poppins',Arial,sans-serif;
    color:#2c3e50; outline:none; background:#fff;
    transition:border-color 0.2s, box-shadow 0.2s;
}

.form-box input[readonly] { background:#f8f9fa; color:#95a5a6; cursor:not-allowed; }
.form-box input:focus { border-color:#2ecc71; box-shadow:0 0 0 3px rgba(46,204,113,0.12); }

.available-display {
    background:#f0fdf8; border:1.5px solid #2ecc71;
    border-radius:8px; padding:10px 14px; margin-bottom:14px;
    font-size:13px; font-weight:700; color:#1e8449; text-align:center;
}

.form-box button {
    width:100%; padding:12px; background:#2ecc71; border:none;
    color:white; border-radius:8px; cursor:pointer; font-size:14px;
    font-weight:700; font-family:'Poppins',Arial,sans-serif;
    transition:background 0.2s, transform 0.15s; margin-top:4px;
}
.form-box button:hover { background:#27ae60; transform:translateY(-2px); }
.form-box button[name="update"] { background:#f39c12; }
.form-box button[name="update"]:hover { background:#e67e22; }

/* TABLE */
.table-box {
    width:100%; background:white; padding:24px 28px;
    border-radius:12px; box-shadow:0 4px 24px rgba(0,0,0,0.10);
    border-top:4px solid #2c3e50;
}
.table-box h3 { color:#2c3e50; font-size:16px; font-weight:700; margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid #f0f0f0; }

table { width:100%; border-collapse:collapse; }
table th { background:#2c3e50; color:white; padding:12px 16px; text-align:center; font-size:11px; letter-spacing:1px; text-transform:uppercase; font-weight:700; }
table td { padding:12px 16px; text-align:center; font-size:13px; font-weight:500; color:#2c3e50; border-bottom:1px solid #f0f0f0; }
table tr:last-child td { border-bottom:none; }
table tr:hover td { background:#f0fdf8; }
table tr:nth-child(even) td { background:#fafafa; }
table tr:nth-child(even):hover td { background:#f0fdf8; }

.edit-btn { background:#3498db; color:white; padding:6px 14px; text-decoration:none; border-radius:6px; margin-right:5px; font-size:12px; font-weight:600; display:inline-block; transition:background 0.2s; }
.edit-btn:hover { background:#2980b9; }
.delete-btn { background:#e74c3c; color:white; padding:6px 14px; text-decoration:none; border-radius:6px; font-size:12px; font-weight:600; display:inline-block; transition:background 0.2s; }
.delete-btn:hover { background:#c0392b; }

.copies-toggle { background:#f8fafc; border:1px solid #e0e6ed; border-radius:8px; padding:4px 10px; font-size:11px; font-weight:600; color:#3498db; cursor:pointer; text-decoration:none; display:inline-block; margin-left:6px; }

/* COPIES ROW */
.copies-row td { background:#f8fafc !important; padding:12px 16px !important; text-align:left !important; }

.copies-section { margin-bottom:8px; }
.copies-section-title { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1px; margin-bottom:6px; }
.copies-section-title.good { color:#27ae60; }
.copies-section-title.damaged { color:#e74c3c; }
.copies-section-title.repaired { color:#f39c12; }

/* COPY PILLS */
.copy-pill {
    display:inline-block; padding:4px 11px; border-radius:12px;
    font-size:12px; font-weight:700; margin:3px; cursor:pointer;
    border:2px solid transparent; transition:all 0.15s;
    text-decoration:none;
}
.copy-pill.good     { background:#eafaf1; color:#1e8449; }
.copy-pill.good:hover { border-color:#2ecc71; }
.copy-pill.damaged  { background:#fdedec; color:#922b21; }
.copy-pill.damaged:hover { border-color:#e74c3c; }
.copy-pill.repaired { background:#fef9e7; color:#d68910; }
.copy-pill.repaired:hover { border-color:#f39c12; }

.pill { display:inline-block; padding:4px 10px; border-radius:20px; font-size:11px; font-weight:700; }
.pill-green  { background:#eafaf1; color:#1e8449; }
.pill-red    { background:#fdedec; color:#922b21; }
.pill-orange { background:#fef9e7; color:#d68910; }

.msg { background:#fdedec; color:#922b21; padding:12px 16px; margin-bottom:16px; border-radius:8px; text-align:center; font-size:13px; font-weight:600; border-left:4px solid #e74c3c; }

/* ── POPUP MODAL ── */
.modal-overlay {
    display:none; position:fixed; inset:0;
    background:rgba(0,0,0,0.5); z-index:999;
    align-items:center; justify-content:center;
}
.modal-overlay.show { display:flex; }

.modal-box {
    background:white; border-radius:14px; padding:28px 32px;
    width:440px; max-width:95%; box-shadow:0 20px 60px rgba(0,0,0,0.3);
    position:relative;
}

.modal-box h3 { font-size:16px; font-weight:700; color:#2c3e50; margin-bottom:20px; }

.modal-close {
    position:absolute; top:16px; right:16px;
    background:#f0f0f0; border:none; border-radius:50%;
    width:28px; height:28px; cursor:pointer; font-size:14px;
    display:flex; align-items:center; justify-content:center;
}
.modal-close:hover { background:#e0e0e0; }

.modal-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:#7f8c8d; margin-bottom:5px; display:block; }

.modal-input {
    width:100%; padding:9px 13px; border:1.5px solid #e0e6ed;
    border-radius:8px; font-size:13px; font-family:'Poppins',Arial,sans-serif;
    color:#2c3e50; outline:none; margin-bottom:14px;
    transition:border-color 0.2s;
}
.modal-input:focus { border-color:#3498db; }

/* Status toggle */
.status-toggle { display:flex; gap:10px; margin-bottom:14px; }

.status-btn {
    flex:1; padding:9px; border:2px solid #e0e6ed;
    border-radius:8px; background:white; font-size:13px;
    font-weight:700; cursor:pointer; text-align:center;
    transition:all 0.2s; font-family:'Poppins',Arial,sans-serif;
}
.status-btn.damaged.active  { border-color:#e74c3c; background:#fdedec; color:#922b21; }
.status-btn.repaired.active { border-color:#f39c12; background:#fef9e7; color:#d68910; }
.status-btn.good.active     { border-color:#2ecc71; background:#eafaf1; color:#1e8449; }

.repair-section { display:none; }
.repair-section.show { display:block; }

.modal-actions { display:flex; gap:10px; margin-top:6px; }

.btn-save {
    flex:1; padding:11px; background:#2c3e50; color:white;
    border:none; border-radius:8px; font-size:13px; font-weight:700;
    cursor:pointer; font-family:'Poppins',Arial,sans-serif;
    transition:background 0.2s;
}
.btn-save:hover { background:#1a252f; }

.btn-good {
    flex:1; padding:11px; background:#2ecc71; color:white;
    border:none; border-radius:8px; font-size:13px; font-weight:700;
    cursor:pointer; font-family:'Poppins',Arial,sans-serif;
    transition:background 0.2s;
}
.btn-good:hover { background:#27ae60; }
</style>

<!-- DAMAGE POPUP MODAL -->
<div class="modal-overlay" id="damageModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">✕</button>
        <h3>📋 Copy ID: <span id="modalCopyId"></span></h3>

        <label class="modal-label">Status</label>
        <div class="status-toggle">
            <button type="button" class="status-btn damaged active" id="btnDamaged"
                    onclick="setStatus('Damaged')">⚠️ Damaged</button>
            <button type="button" class="status-btn repaired" id="btnRepaired"
                    onclick="setStatus('Repaired')">🔧 Repaired</button>
        </div>

        <label class="modal-label">Damaged Pages</label>
        <input class="modal-input" type="text" id="modalPages"
               placeholder="ex: 23, 45, 67">

        <label class="modal-label">Damage Note</label>
        <input class="modal-input" type="text" id="modalNote"
               placeholder="ex: Cover torn, pages missing">

        <div class="repair-section" id="repairSection">
            <label class="modal-label">Repair Note</label>
            <input class="modal-input" type="text" id="modalRepairNote"
                   placeholder="ex: Photo copy replaced pages 23, 45">
        </div>

        <div class="modal-actions">
            <button class="btn-save" onclick="saveDamage()">💾 Save</button>
            <button class="btn-good" onclick="markGood()">✅ Mark as Good</button>
        </div>
    </div>
</div>

<div class="main-box">

    <!-- FORM -->
    <div class="form-box">
        <h2><?php echo $edit_data ? "✏️ Edit Book" : "➕ Add New Book"; ?></h2>

        <?php if(isset($_GET["msg"])): ?>
            <?php if($_GET["msg"] == "cannot_delete"): ?>
            <div class="msg">⚠️ Cannot delete! This book is currently issued.</div>
            <?php elseif($_GET["msg"] == "deleted"): ?>
            <div class="msg" style="background:#eafaf1;color:#1e8449;border-color:#2ecc71;">✅ Book deleted!</div>
            <?php endif; ?>
        <?php endif; ?>

        <form method="post">
            <?php if($edit_data){ ?>
                <label>ID</label>
                <input type="text" value="<?php echo $edit_data['id']; ?>" readonly>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php } ?>

            <label>Book Name</label>
            <input type="text" name="book_name"
                   value="<?php echo $edit_data['book_name'] ?? ''; ?>"
                   placeholder="Enter book name" required>

            <label>Author</label>
            <input type="text" name="author"
                   value="<?php echo $edit_data['author'] ?? ''; ?>"
                   placeholder="Enter author name" required>

            <label>Publication</label>
            <input type="text" name="publication"
                   value="<?php echo $edit_data['publication'] ?? ''; ?>"
                   placeholder="Enter publication" required>

            <label>Price (Rs.)</label>
            <input type="number" name="price"
                   value="<?php echo $edit_data['price'] ?? ''; ?>"
                   placeholder="Enter price" required>

            <label>Total Quantity</label>
            <input type="number" name="quantity" id="qty"
                   value="<?php echo $edit_data['quantity'] ?? ''; ?>"
                   placeholder="Enter quantity" required
                   oninput="calcAvailable()">

            <label>Available (Auto)</label>
            <div class="available-display" id="availDisplay">
                <?php
                if($edit_data){
                    $bid = $edit_data['id'];
                    $good_count = mysqli_fetch_assoc(mysqli_query($conn,
                        "SELECT COUNT(*) c FROM book_copies
                         WHERE book_id=$bid AND copy_status='Good'"))['c'];
                    echo $good_count . ' books available';
                } else {
                    echo '0 books available';
                }
                ?>
            </div>

            <?php if($edit_data){ ?>
                <button type="submit" name="update">💾 Update Book</button>
            <?php } else { ?>
                <button type="submit">➕ Add Book</button>
            <?php } ?>
        </form>
    </div>

    <!-- TABLE -->
    <div class="table-box">
        <h3>📚 All Books</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Book Name</th>
                <th>Author</th>
                <th>Publication</th>
                <th>Price</th>
                <th>Total</th>
                <th>Damaged</th>
                <th>Available</th>
                <th>Action</th>
            </tr>

            <?php while($row = mysqli_fetch_assoc($result)){
                $bid = $row['id'];

                // Count from book_copies
                $good_count     = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT COUNT(*) c FROM book_copies WHERE book_id=$bid AND copy_status='Good'"))['c'];
                $damaged_count  = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT COUNT(*) c FROM book_copies WHERE book_id=$bid AND copy_status='Damaged'"))['c'];
                $repaired_count = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT COUNT(*) c FROM book_copies WHERE book_id=$bid AND copy_status='Repaired'"))['c'];

                $good_copies     = mysqli_query($conn,
                    "SELECT * FROM book_copies WHERE book_id=$bid AND copy_status='Good' ORDER BY copy_id");
                $damaged_copies  = mysqli_query($conn,
                    "SELECT * FROM book_copies WHERE book_id=$bid AND copy_status='Damaged' ORDER BY copy_id");
                $repaired_copies = mysqli_query($conn,
                    "SELECT * FROM book_copies WHERE book_id=$bid AND copy_status='Repaired' ORDER BY copy_id");

                $available = $good_count + $repaired_count;
            ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td>
                    <?php echo $row['book_name']; ?>
                    <a class="copies-toggle" onclick="toggleCopies(<?php echo $bid; ?>)">
                        📋 Copies
                    </a>
                </td>
                <td><?php echo $row['author']; ?></td>
                <td><?php echo $row['publication']; ?></td>
                <td>Rs. <?php echo $row['price']; ?></td>
                <td><?php echo $row['quantity']; ?></td>
                <td>
                    <?php if($damaged_count > 0): ?>
                        <span class="pill pill-red">⚠️ <?php echo $damaged_count; ?></span>
                    <?php else: ?>
                        <span class="pill pill-green">✅ 0</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if($available <= 0): ?>
                        <span class="pill pill-red">0</span>
                    <?php elseif($available < $row['quantity']): ?>
                        <span class="pill pill-orange"><?php echo $available; ?></span>
                    <?php else: ?>
                        <span class="pill pill-green"><?php echo $available; ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <a class="edit-btn" href="?page=add_book&edit=<?php echo $bid; ?>">✏️ Edit</a>
                    <a class="delete-btn" href="?page=add_book&delete=<?php echo $bid; ?>"
                       onclick="return confirm('Delete this book?')">🗑️ Delete</a>
                </td>
            </tr>

            <!-- COPIES ROW -->
            <tr class="copies-row" id="copies-<?php echo $bid; ?>" style="display:none;">
                <td colspan="9">

                    <!-- GOOD COPIES -->
                    <?php if($good_count > 0): ?>
                    <div class="copies-section">
                        <div class="copies-section-title good">✅ Good (<?php echo $good_count; ?>)</div>
                        <?php while($c = mysqli_fetch_assoc($good_copies)): ?>
                            <span class="copy-pill good"
                                  onclick="openModal('<?php echo $c['copy_id']; ?>', 'good')">
                                <?php echo $c['copy_id']; ?> ✅
                            </span>
                        <?php endwhile; ?>
                    </div>
                    <?php endif; ?>

                    <!-- DAMAGED COPIES -->
                    <?php if($damaged_count > 0): ?>
                    <div class="copies-section">
                        <div class="copies-section-title damaged">⚠️ Damaged (<?php echo $damaged_count; ?>)</div>
                        <?php while($c = mysqli_fetch_assoc($damaged_copies)): ?>
                            <span class="copy-pill damaged"
                                  onclick="openModal('<?php echo $c['copy_id']; ?>', 'damaged')">
                                <?php echo $c['copy_id']; ?> ⚠️
                            </span>
                        <?php endwhile; ?>
                    </div>
                    <?php endif; ?>

                    <!-- REPAIRED COPIES -->
                    <?php if($repaired_count > 0): ?>
                    <div class="copies-section">
                        <div class="copies-section-title repaired">🔧 Repaired (<?php echo $repaired_count; ?>)</div>
                        <?php while($c = mysqli_fetch_assoc($repaired_copies)): ?>
                            <span class="copy-pill repaired"
                                  onclick="openModal('<?php echo $c['copy_id']; ?>', 'repaired')">
                                <?php echo $c['copy_id']; ?> 🔧
                            </span>
                        <?php endwhile; ?>
                    </div>
                    <?php endif; ?>

                </td>
            </tr>

            <?php } ?>
        </table>
    </div>

</div>

<script>
var currentCopyId = '';

function calcAvailable(){
    var qty = parseInt(document.getElementById('qty').value) || 0;
    document.getElementById('availDisplay').innerText = qty + ' books available';
}

function toggleCopies(id){
    var row = document.getElementById('copies-' + id);
    row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
}

function openModal(copyId, currentStatus){
    currentCopyId = copyId;
    document.getElementById('modalCopyId').innerText = copyId;

    // Clear fields first
    document.getElementById('modalPages').value = '';
    document.getElementById('modalNote').value = '';
    document.getElementById('modalRepairNote').value = '';

    // Default status based on current copy status
    if(currentStatus === 'good'){
        setStatus('Damaged');
    } else if(currentStatus === 'repaired'){
        setStatus('Repaired');
    } else {
        setStatus('Damaged');
    }

    // Load existing damage info — if damaged/repaired, show saved data
    fetch('book_ajax.php?action=get_damage&copy_id=' + copyId)
        .then(r => r.json())
        .then(data => {
            if(data && data.copy_id){
                // Existing record found — populate fields
                document.getElementById('modalPages').value = data.page_numbers || '';
                document.getElementById('modalNote').value = data.damage_note || '';
                document.getElementById('modalRepairNote').value = data.repair_note || '';
                setStatus(data.copy_status);
            } else {
                // No record — set default based on copy status
                if(currentStatus === 'damaged'){
                    setStatus('Damaged');
                } else if(currentStatus === 'repaired'){
                    setStatus('Repaired');
                } else {
                    setStatus('Damaged');
                }
            }
        })
        .catch(() => {
            // Fetch error — use default
        });

    document.getElementById('damageModal').classList.add('show');
}

function closeModal(){
    document.getElementById('damageModal').classList.remove('show');
}

function setStatus(status){
    document.getElementById('btnDamaged').classList.remove('active');
    document.getElementById('btnRepaired').classList.remove('active');
    document.getElementById('repairSection').classList.remove('show');

    if(status === 'Damaged'){
        document.getElementById('btnDamaged').classList.add('active');
    } else {
        document.getElementById('btnRepaired').classList.add('active');
        document.getElementById('repairSection').classList.add('show');
    }
}

function getStatus(){
    return document.getElementById('btnRepaired').classList.contains('active') ? 'Repaired' : 'Damaged';
}

function saveDamage(){
    var formData = new FormData();
    formData.append('action', 'save_damage');
    formData.append('copy_id', currentCopyId);
    formData.append('page_numbers', document.getElementById('modalPages').value);
    formData.append('damage_note', document.getElementById('modalNote').value);
    formData.append('damage_status', getStatus());
    formData.append('repair_note', document.getElementById('modalRepairNote').value);

    fetch('book_ajax.php', { method:'POST', body:formData })
        .then(r => r.json())
        .then(d => {
            if(d.success){ closeModal(); location.reload(); }
        });
}

function markGood(){
    if(!confirm('Mark ' + currentCopyId + ' as Good?')) return;

    var formData = new FormData();
    formData.append('action', 'mark_good');
    formData.append('copy_id', currentCopyId);

    fetch('book_ajax.php', { method:'POST', body:formData })
        .then(r => r.json())
        .then(d => {
            if(d.success){ closeModal(); location.reload(); }
        });
}

// Close modal on overlay click
document.getElementById('damageModal').addEventListener('click', function(e){
    if(e.target === this) closeModal();
});
</script>