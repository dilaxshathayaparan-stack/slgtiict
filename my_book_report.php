<?php
include "db.php";

$user_id = $_SESSION['user_id'];
$today   = date("Y-m-d");

$query = mysqli_query($conn,"
SELECT books.book_name,
issued_books.issue_date,
issued_books.return_date,
issued_books.fine,
issued_books.status
FROM issued_books
JOIN books ON issued_books.book_id = books.id
WHERE issued_books.student_id='$user_id'
ORDER BY issued_books.issue_date DESC
");
?>

<style>
.report-wrapper {
    width: 100%;
    font-family: 'Nunito', 'Poppins', Arial, sans-serif;
}

/* ── PAGE TITLE ── */
.report-title {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
}

.report-title .rt-icon {
    width: 42px; height: 42px;
    background: linear-gradient(135deg, #00c896, #00e5b0);
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
    box-shadow: 0 4px 14px rgba(0,200,150,.3);
}

.report-title h2 {
    font-size: 20px;
    font-weight: 800;
    color: #1a2332;
}

.report-title p {
    font-size: 12px;
    color: #8898aa;
    margin-top: 1px;
}

/* ── TABLE CARD ── */
.table-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.07);
    border: 1px solid #e8edf5;
    overflow: hidden;
}

/* ── TABLE ── */
table {
    width: 100%;
    border-collapse: collapse;
}

table th {
    background: #0f1923;
    color: rgba(255,255,255,.7);
    padding: 13px 18px;
    text-align: left;
    font-size: 10px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    font-weight: 700;
}

table th:first-child { border-radius: 0; }

table td {
    padding: 14px 18px;
    font-size: 13px;
    font-weight: 600;
    color: #1a2332;
    border-bottom: 1px solid #f0f4f8;
    text-align: left;
}

table tr:last-child td { border-bottom: none; }
table tr:hover td { background: #f8fffe; }

/* Book name column */
.book-name-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.book-thumb {
    width: 34px; height: 42px;
    border-radius: 5px;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
    background: linear-gradient(135deg, #1a2e3b, #0f1923);
}

.book-title { font-weight: 700; font-size: 13px; color: #1a2332; }

/* Fine */
.fine-zero   { color: #8898aa; font-weight: 600; }
.fine-amount { color: #ef4444; font-weight: 800; }

/* ── STATUS PILLS ── */
.pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 13px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .3px;
}

.pill-returned { background: #ecfdf5; color: #059669; }
.pill-issued   { background: #fffbeb; color: #d97706; }
.pill-overdue  { background: #fef2f2; color: #dc2626; }

/* ── EMPTY STATE ── */
.empty-state {
    text-align: center;
    padding: 56px 20px;
    color: #8898aa;
}

.empty-state .es-icon { font-size: 48px; margin-bottom: 12px; }
.empty-state h3 { font-size: 16px; font-weight: 700; color: #1a2332; margin-bottom: 6px; }
.empty-state p  { font-size: 13px; }
</style>

<div class="report-wrapper">

    <!-- TITLE -->
    <div class="report-title">
        <div class="rt-icon">📚</div>
        <div>
            <h2>My Book Report</h2>
            <p>All your borrowed books and their status</p>
        </div>
    </div>

    <!-- TABLE CARD -->
    <div class="table-card">

        <?php
        $rows = [];
        while($row = mysqli_fetch_assoc($query)) $rows[] = $row;

        if(count($rows) == 0):
        ?>
        <div class="empty-state">
            <div class="es-icon">📭</div>
            <h3>No Books Borrowed Yet</h3>
            <p>You haven't borrowed any books from the library.</p>
        </div>

        <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th>Book Name</th>
                    <th>Issue Date</th>
                    <th>Return Date</th>
                    <th>Fine</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($rows as $row):
                // status logic
                if($row['status'] == 'returned'){
                    $pill = "<span class='pill pill-returned'>🟢 Returned</span>";
                } elseif($row['status'] == 'issued' && $today > $row['return_date']){
                    $pill = "<span class='pill pill-overdue'>🔴 Overdue</span>";
                } else {
                    $pill = "<span class='pill pill-issued'>🟡 Not Returned</span>";
                }

                // fine logic
                $fine_html = ($row['fine'] > 0)
                    ? "<span class='fine-amount'>Rs.  {$row['fine']}</span>"
                    : "<span class='fine-zero'>—</span>";
            ?>
            <tr>
                <td>
                    <div class="book-name-cell">
                        <div class="book-thumb">📖</div>
                        <span class="book-title"><?php echo htmlspecialchars($row['book_name']); ?></span>
                    </div>
                </td>
                <td><?php echo $row['issue_date']; ?></td>
                <td><?php echo $row['return_date']; ?></td>
                <td><?php echo $fine_html; ?></td>
                <td><?php echo $pill; ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php endif; ?>

    </div>

</div>