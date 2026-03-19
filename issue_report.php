<?php
include "db.php";
$filter  = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search  = isset($_GET['student']) ? mysqli_real_escape_string($conn, trim($_GET['student'])) : '';
$today   = date("Y-m-d");

$conditions = [];
if($filter == "returned"){
    $conditions[] = "issued_books.status='returned'";
} elseif($filter == "issued"){
    $conditions[] = "issued_books.status='issued' AND issued_books.return_date >= '$today'";
} elseif($filter == "overdue"){
    $conditions[] = "issued_books.status='issued' AND issued_books.return_date < '$today'";
}
if(!empty($search)){
    $conditions[] = "students.name LIKE '%$search%'";
}
$where = count($conditions) > 0 ? 'WHERE ' . implode(' AND ', $conditions) : '';

$sql = "SELECT issued_books.id,
students.name,
books.book_name,
issued_books.copy_id,
issued_books.issue_date,
issued_books.return_date,
issued_books.status,
issued_books.fine
FROM issued_books
JOIN students ON issued_books.student_id = students.id
JOIN books    ON issued_books.book_id    = books.id
$where
ORDER BY issued_books.id DESC";

$result = mysqli_query($conn, $sql);

// DELETE selected records
if(isset($_POST['delete_selected']) && !empty($_POST['selected_ids_str'])){
    $ids_raw = explode(',', $_POST['selected_ids_str']);
    $ids = array_map('intval', $ids_raw);
    $ids = array_filter($ids);
    if(!empty($ids)){
        $ids_str = implode(',', $ids);
        mysqli_query($conn, "DELETE FROM issued_books WHERE id IN ($ids_str)");
    }
    echo "<script>window.location='admin_dashboard.php?page=issue_report&filter=$filter'</script>";
    exit();
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

.issue-report-wrap { width:100%; font-family:'Poppins',Arial,sans-serif; }

.filter-bar { display:flex; gap:10px; margin-bottom:22px; flex-wrap:wrap; }

.filter-bar a {
    padding:9px 18px; border-radius:8px; text-decoration:none;
    font-size:12.5px; font-weight:700; font-family:'Poppins',Arial,sans-serif;
    transition:all 0.2s; border:2px solid transparent;
}

.f-all     { background:#ebf5fb; color:#2980b9; border-color:#aed6f1; }
.f-all:hover, .f-all.active { background:#3498db; color:white; border-color:#3498db; }
.f-returned { background:#eafaf1; color:#1e8449; border-color:#a9dfbf; }
.f-returned:hover, .f-returned.active { background:#2ecc71; color:white; border-color:#2ecc71; }
.f-issued  { background:#fef9e7; color:#b7770d; border-color:#f9e79f; }
.f-issued:hover, .f-issued.active { background:#f39c12; color:white; border-color:#f39c12; }
.f-overdue { background:#fdedec; color:#922b21; border-color:#f5b7b1; }
.f-overdue:hover, .f-overdue.active { background:#e74c3c; color:white; border-color:#e74c3c; }

.table-box {
    width:100%; background:white; padding:24px 28px;
    border-radius:14px; box-shadow:0 4px 22px rgba(0,0,0,0.10);
    border-top:4px solid #2c3e50;
}

.table-box h2 { color:#2c3e50; font-size:18px; font-weight:700; margin-bottom:18px; padding-bottom:12px; border-bottom:2px solid #f0f0f0; }

table { width:100%; border-collapse:collapse; }

table th {
    background:#2c3e50; color:white; padding:12px 14px;
    text-align:center; font-size:10px; letter-spacing:1.2px;
    text-transform:uppercase; font-weight:700;
}

table td {
    padding:12px 14px; text-align:center; font-size:13px;
    font-weight:500; color:#2c3e50; border-bottom:1px solid #f0f0f0;
}

table tr:last-child td { border-bottom:none; }
table tr:nth-child(even) td { background:#fafafa; }
table tr:hover td { background:#f7fffe; }
table tr:nth-child(even):hover td { background:#f0fdf8; }

.pill { display:inline-block; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:700; }
.pill-overdue  { background:#fdedec; color:#e74c3c; }
.pill-issued   { background:#fef9e7; color:#f39c12; }
.pill-returned { background:#eafaf1; color:#27ae60; }

.fine-amount { color:#e74c3c; font-weight:700; }

.copy-badge {
    background:#eff6ff; color:#2563eb;
    padding:3px 9px; border-radius:12px;
    font-size:11px; font-weight:700;
    display:inline-block;
}

.return-btn {
    background:#2ecc71; color:white; padding:6px 14px;
    text-decoration:none; border-radius:6px; font-size:12px;
    font-weight:600; font-family:'Poppins',Arial,sans-serif;
    transition:background 0.2s, transform 0.15s; display:inline-block;
}
.return-btn:hover { background:#27ae60; transform:translateY(-1px); }

/* Search */
.search-bar { display:flex; align-items:center; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
.search-input-wrap {
    display:flex; align-items:center; background:white;
    border:1.5px solid #dde3ef; border-radius:9px; overflow:hidden;
    flex:1; min-width:220px; transition:border-color .2s;
}
.search-input-wrap:focus-within { border-color:#2c3e50; }
.search-input-wrap span { padding:0 12px; font-size:15px; color:#94a3b8; }
.search-input-wrap input {
    flex:1; padding:10px 0; border:none; outline:none;
    font-size:13px; font-family:Poppins,Arial,sans-serif;
    color:#2c3e50; background:transparent;
}
.search-input-wrap input::placeholder { color:#b0bec5; }
.search-btn {
    padding:10px 18px; background:#2c3e50; color:white; border:none;
    font-size:12px; font-weight:700; font-family:Poppins,Arial,sans-serif;
    cursor:pointer; transition:background .2s; margin:4px; border-radius:6px;
}
.search-btn:hover { background:#1a252f; }
.clear-btn {
    padding:10px 14px; background:#f1f5f9; color:#64748b;
    border:1.5px solid #dde3ef; border-radius:9px; font-size:12px;
    font-weight:700; text-decoration:none; font-family:Poppins,Arial,sans-serif;
    transition:all .2s; white-space:nowrap;
}
.clear-btn:hover { background:#e2e8f0; color:#2c3e50; }
.student-link { color:#2c3e50; font-weight:700; text-decoration:none; border-bottom:1.5px dashed #94a3b8; transition:color .2s; }
.student-link:hover { color:#3498db; border-color:#3498db; }
.student-badge { display:inline-flex; align-items:center; gap:6px; background:#ebf5fb; color:#2980b9; border:1px solid #aed6f1; border-radius:20px; padding:5px 12px; font-size:12px; font-weight:700; }
.student-badge a { color:#e74c3c; text-decoration:none; font-size:14px; font-weight:900; }
.hl { background:#fef9c3; color:#854d0e; border-radius:3px; padding:0 2px; font-weight:700; }

</style>

<div class="issue-report-wrap">

    <!-- FILTER BAR -->
    <div class="filter-bar">
        <a href="admin_dashboard.php?page=issue_report&filter=all&student=<?php echo urlencode($search); ?>"
           class="f-all <?php echo $filter=='all' ? 'active' : ''; ?>">🔵 All</a>
        <a href="admin_dashboard.php?page=issue_report&filter=returned&student=<?php echo urlencode($search); ?>"
           class="f-returned <?php echo $filter=='returned' ? 'active' : ''; ?>">🟢 Returned</a>
        <a href="admin_dashboard.php?page=issue_report&filter=issued&student=<?php echo urlencode($search); ?>"
           class="f-issued <?php echo $filter=='issued' ? 'active' : ''; ?>">🟡 Not Returned</a>
        <a href="admin_dashboard.php?page=issue_report&filter=overdue&student=<?php echo urlencode($search); ?>"
           class="f-overdue <?php echo $filter=='overdue' ? 'active' : ''; ?>">🔴 Overdue</a>
    </div>

    <!-- SEARCH BAR -->
    <div class="search-bar">
        <form method="GET" action="admin_dashboard.php" style="display:flex;gap:10px;flex:1;flex-wrap:wrap;">
            <input type="hidden" name="page" value="issue_report">
            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
            <div class="search-input-wrap">
                <span>🔍</span>
                <input type="text" name="student"
                       value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="Search student name...">
            </div>
            <button type="submit" class="search-btn">Search</button>
        </form>
        <?php if(!empty($search)): ?>
        <div class="student-badge">
            👤 <?php echo htmlspecialchars($search); ?>
            <a href="admin_dashboard.php?page=issue_report&filter=<?php echo $filter; ?>">✕</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- DELETE BAR -->
    <div id="deleteBar" style="display:none;margin-bottom:12px;align-items:center;gap:12px;
         background:#fdedec;border:1.5px solid #e74c3c;border-radius:10px;padding:12px 18px;">
        <span id="selectedCount" style="font-size:13px;font-weight:700;color:#922b21;">0 selected</span>
        <button type="submit" form="deleteForm"
                style="background:#e74c3c;color:white;border:none;padding:9px 20px;
                border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;font-family:Poppins,Arial,sans-serif;">
            🗑️ Delete Selected
        </button>
        <button type="button" onclick="clearSelection()"
                style="background:#f1f5f9;color:#64748b;border:1.5px solid #dde3ef;padding:9px 16px;
                border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;font-family:Poppins,Arial,sans-serif;">
            ✕ Clear
        </button>
    </div>

    <!-- TABLE -->
    <div class="table-box">
        <h2>📊 Issue Report</h2>
        <table>
            <form method="POST" id="deleteForm">
            <input type="hidden" name="delete_selected" value="1">
            <input type="hidden" name="selected_ids_str" id="selectedIdsInput" value="">
            <tr>
                <th>Student</th>
                <th>Book</th>
                <th>Copy ID</th>
                <th>Issue Date</th>
                <th>Return Date</th>
                <th>Status</th>
                <th>Fine</th>
                <th>Action</th>
            </tr>

            <?php while($row = mysqli_fetch_assoc($result)){
                $today = date("Y-m-d");

                if($row['status'] == 'issued' && $today > $row['return_date']){
                    $status_html = "<span class='pill pill-overdue'>🔴 Overdue</span>";
                } elseif($row['status'] == 'issued'){
                    $status_html = "<span class='pill pill-issued'>🟡 Not Returned</span>";
                } else {
                    $status_html = "<span class='pill pill-returned'>🟢 Returned</span>";
                }

                $fine_html = $row['fine'] > 0
                    ? "<span class='fine-amount'>Rs. ".$row['fine']."</span>"
                    : "<span style='color:#bdc3c7;'>—</span>";

                $copy_html = !empty($row['copy_id'])
                    ? "<span class='copy-badge'>{$row['copy_id']}</span>"
                    : "<span style='color:#bdc3c7;'>—</span>";
            ?>
            <tr onclick="toggleRow(this, <?= $row['id'] ?>)" style="cursor:pointer;" id="row-<?= $row['id'] ?>">
                <td>
                    <a href="admin_dashboard.php?page=issue_report&filter=<?php echo $filter; ?>&student=<?= urlencode($row['name']) ?>"
                       class="student-link" onclick="event.stopPropagation()">
                        <?php
                        if(!empty($search)){
                            echo preg_replace(
                                '/('.preg_quote(htmlspecialchars($search),'/').')/i',
                                '<span class="hl">$1</span>',
                                htmlspecialchars($row['name'])
                            );
                        } else {
                            echo htmlspecialchars($row['name']);
                        }
                        ?>
                    </a>
                </td>
                <td><?= $row['book_name'] ?></td>
                <td><?= $copy_html ?></td>
                <td><?= $row['issue_date'] ?></td>
                <td><?= $row['return_date'] ?></td>
                <td><?= $status_html ?></td>
                <td><?= $fine_html ?></td>
                <td onclick="event.stopPropagation()">
                    <?php if($row['status'] == 'issued'){ ?>
                    <a class="return-btn" href="return_book.php?id=<?= $row['id'] ?>">↩️ Return</a>
                    <?php } else { ?>
                    <span style="color:#bdc3c7; font-size:12px;">Done</span>
                    <?php } ?>
                </td>
            </tr>
            <?php } ?>
        </table>
    </div>

    </form>

</div>

<script>
var selectedIds = new Set();

function toggleRow(tr, id){
    if(selectedIds.has(id)){
        selectedIds.delete(id);
        tr.style.background = '';
        tr.style.boxShadow = '';
    } else {
        selectedIds.add(id);
        tr.style.background = '#fef2f2';
        tr.style.boxShadow = 'inset 3px 0 0 #a72d1f';
    }
    updateDeleteBar();
}

function updateDeleteBar(){
    var bar   = document.getElementById('deleteBar');
    var count = document.getElementById('selectedCount');
    var input = document.getElementById('selectedIdsInput');

    if(selectedIds.size > 0){
        bar.style.display = 'flex';
        count.innerText = selectedIds.size + ' record(s) selected';
        input.value = Array.from(selectedIds).join(',');
    } else {
        bar.style.display = 'none';
        input.value = '';
    }
}

function clearSelection(){
    selectedIds.forEach(id => {
        var tr = document.getElementById('row-' + id);
        if(tr){
            tr.style.background = '';
            tr.style.boxShadow = '';
        }
    });
    selectedIds.clear();
    updateDeleteBar();
}
</script>