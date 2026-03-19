<?php
include "db.php";

/* TOTAL STUDENTS */
$total_students = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) as total FROM students")
)['total'];

/* STUDENTS WHO CURRENTLY HAVE A BOOK */
$borrow_students = mysqli_fetch_assoc(
    mysqli_query($conn,"
        SELECT COUNT(DISTINCT student_id) as total
        FROM issued_books
        WHERE status='issued'
    ")
)['total'];

/* STUDENT + BORROW INFO */
$query = "
SELECT 
students.id,
students.name,
students.nic,
students.email,
students.course,
students.phone,
students.address,
students.gender,
COUNT(issued_books.id) AS borrow_count
FROM students
LEFT JOIN issued_books
ON students.id = issued_books.student_id
GROUP BY students.id
";

$result = mysqli_query($conn, $query);
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

.student-report-wrap { font-family:'Poppins',Arial,sans-serif; width:100%; }

.student-report-wrap h2 { color:#2c3e50; font-size:20px; font-weight:700; margin-bottom:20px; padding-bottom:12px; border-bottom:2px solid #f0f0f0; }

.report-box { display:flex; gap:18px; margin-bottom:26px; }

.report-card {
    background:white; border-radius:12px; padding:18px 28px;
    box-shadow:0 4px 16px rgba(0,0,0,0.08); display:flex;
    align-items:center; gap:14px; border-left:4px solid #2ecc71; min-width:200px;
}
.report-card:nth-child(2) { border-color:#3498db; }
.report-card .rc-icon { font-size:28px; }
.report-card .rc-info p { font-size:11px; color:#95a5a6; text-transform:uppercase; letter-spacing:1px; font-weight:600; margin-bottom:3px; }
.report-card .rc-info h3 { font-size:26px; font-weight:700; color:#2c3e50; }

.table-wrap { background:white; border-radius:12px; box-shadow:0 4px 20px rgba(0,0,0,0.09); overflow:hidden; border-top:4px solid #2c3e50; }

table { width:100%; border-collapse:collapse; }
table th { background:#2c3e50; color:white; padding:12px 14px; text-align:center; font-size:10px; letter-spacing:1.2px; text-transform:uppercase; font-weight:700; }
table td { padding:12px 14px; text-align:center; font-size:13px; font-weight:500; color:#2c3e50; border-bottom:1px solid #f0f0f0; }
table tr:last-child td { border-bottom:none; }
table tr:nth-child(even) td { background:#fafafa; }
table tr:hover td { background:#f0fdf8; }
table tr:nth-child(even):hover td { background:#f0fdf8; }

.pill-male   { background:#ebf5fb; color:#2980b9; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; }
.pill-female { background:#fdf2f8; color:#8e44ad; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; }

.pill-borrow { display:inline-block; padding:3px 12px; border-radius:20px; font-size:11px; font-weight:700; }
.pill-borrow.has  { background:#fef9e7; color:#f39c12; }
.pill-borrow.none { background:#eafaf1; color:#27ae60; }

.nic-badge { background:#f0fdf8; color:#1e8449; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; }

.delete-btn { background:#e74c3c; color:white; padding:6px 14px; text-decoration:none; border-radius:6px; font-size:12px; font-weight:600; display:inline-block; transition:background 0.2s; }
.delete-btn:hover { background:#c0392b; }
</style>

<div class="student-report-wrap">

    <h2>🎓 Student Report</h2>

    <?php if(isset($_GET["msg"])): ?>
        <?php if($_GET["msg"] == "cannot_delete"): ?>
        <div style="background:#fef2f2;border-left:4px solid #e74c3c;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:13px;font-weight:600;color:#991b1b;">
            ⚠️ Cannot delete! This student currently has issued book(s). Return the book first.
        </div>
        <?php elseif($_GET["msg"] == "deleted"): ?>
        <div style="background:#ecfdf5;border-left:4px solid #2ecc71;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:13px;font-weight:600;color:#065f46;">
            ✅ Student deleted successfully!
        </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- STAT CARDS -->
    <div class="report-box">
        <div class="report-card">
            <div class="rc-icon">👥</div>
            <div class="rc-info">
                <p>Total Students</p>
                <h3><?php echo $total_students; ?></h3>
            </div>
        </div>
        <div class="report-card">
            <div class="rc-icon">📚</div>
            <div class="rc-info">
                <p>Students With Book Now</p>
                <h3><?php echo $borrow_students; ?></h3>
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-wrap">
        <table>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>NIC</th>
                <th>Email</th>
                <th>Course</th>
                <th>Phone</th>
                <th>Address</th>
                <th>Gender</th>
                <th>Borrowed</th>
                <th>Action</th>
            </tr>

            <?php while($row = mysqli_fetch_assoc($result)){
                $gender_class = $row['gender'] == 'Male' ? 'pill-male' : 'pill-female';
                $borrow_class = $row['borrow_count'] > 0 ? 'pill-borrow has' : 'pill-borrow none';
            ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['name']; ?></td>
                <td>
                    <?php if(!empty($row['nic'])): ?>
                        <span class="nic-badge"><?php echo $row['nic']; ?></span>
                    <?php else: ?>
                        <span style="color:#bdc3c7;">—</span>
                    <?php endif; ?>
                </td>
                <td><?php echo $row['email']; ?></td>
                <td><?php echo $row['course']; ?></td>
                <td><?php echo $row['phone']; ?></td>
                <td><?php echo $row['address']; ?></td>
                <td><span class="<?php echo $gender_class; ?>"><?php echo $row['gender']; ?></span></td>
                <td><span class="<?php echo $borrow_class; ?>"><?php echo $row['borrow_count']; ?></span></td>
                <td>
                    <a class="delete-btn"
                       href="delete_student.php?id=<?php echo $row['id']; ?>"
                       onclick="return confirm('Delete this student?')">
                       🗑️ Delete
                    </a>
                </td>
            </tr>
            <?php } ?>
        </table>
    </div>

</div>