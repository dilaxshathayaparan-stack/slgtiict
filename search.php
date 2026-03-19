<?php
include "db.php";

$search      = isset($_GET['q'])    ? trim($_GET['q'])    : '';
$search_type = isset($_GET['type']) ? $_GET['type']       : 'books';
?>

<style>
.search-wrap {
    width: 100%;
    font-family: 'Inter', sans-serif;
}

/* ── SEARCH BAR ── */
.search-top {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
    flex-wrap: wrap;
}

.search-box {
    display: flex;
    align-items: center;
    flex: 1;
    min-width: 260px;
    background: white;
    border: 1.5px solid #dde3ef;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    transition: border-color .2s, box-shadow .2s;
}

.search-box:focus-within {
    border-color: #1b3a6b;
    box-shadow: 0 0 0 3px rgba(27,58,107,0.1);
}

.search-box .sb-icon {
    padding: 0 14px;
    font-size: 16px;
    color: #94a3b8;
    flex-shrink: 0;
}

.search-box input {
    flex: 1;
    padding: 12px 0;
    border: none;
    outline: none;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    color: #1e293b;
    background: transparent;
}

.search-box input::placeholder { color: #94a3b8; }

.search-box button {
    padding: 10px 20px;
    background: #1b3a6b;
    color: white;
    border: none;
    font-size: 13px;
    font-weight: 700;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    transition: background .2s;
    margin: 4px; border-radius: 7px;
}

.search-box button:hover { background: #16305a; }

/* Type toggle */
.type-toggle {
    display: flex;
    background: white;
    border: 1.5px solid #dde3ef;
    border-radius: 10px;
    overflow: hidden;
}

.type-toggle a {
    padding: 11px 20px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    color: #64748b;
    transition: all .2s;
    display: flex; align-items: center; gap: 6px;
}

.type-toggle a.active {
    background: #1b3a6b;
    color: white;
}

.type-toggle a:hover:not(.active) {
    background: #f1f5f9;
    color: #1b3a6b;
}

/* ── RESULTS INFO ── */
.results-info {
    font-size: 12px;
    color: #94a3b8;
    font-weight: 600;
    margin-bottom: 14px;
}

.results-info span { color: #1b3a6b; font-weight: 800; }

/* ── TABLE CARD ── */
.table-card {
    background: white;
    border-radius: 13px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    border: 1px solid #dde3ef;
    overflow: hidden;
}

table { width: 100%; border-collapse: collapse; }

table th {
    padding: 11px 18px;
    text-align: left;
    font-size: 10px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: #64748b;
    background: #f8fafc;
    border-bottom: 2px solid #dde3ef;
    font-weight: 700;
}

table td {
    padding: 13px 18px;
    font-size: 13px;
    font-weight: 500;
    color: #1e293b;
    border-bottom: 1px solid #f1f5f9;
}

table tr:last-child td { border-bottom: none; }
table tr:hover td { background: #f8fafc; }

/* highlight match */
.hl { background: #fef9c3; color: #854d0e; border-radius: 3px; padding: 0 2px; font-weight: 700; }

/* Pills */
.pill { display:inline-block; padding:4px 11px; border-radius:20px; font-size:11px; font-weight:700; }
.pill-green  { background:#ecfdf5; color:#059669; }
.pill-orange { background:#fffbeb; color:#d97706; }
.pill-red    { background:#fef2f2; color:#dc2626; }
.pill-blue   { background:#eff6ff; color:#2563eb; }
.pill-purple { background:#fdf4ff; color:#9333ea; }

/* action btns */
.edit-btn {
    background: #1b3a6b; color: white; padding: 5px 13px;
    text-decoration: none; border-radius: 6px; font-size: 11px; font-weight: 600;
    margin-right: 5px; display: inline-block; transition: background .2s;
}
.edit-btn:hover { background: #16305a; }

.delete-btn {
    background: #e74c3c; color: white; padding: 5px 13px;
    text-decoration: none; border-radius: 6px; font-size: 11px; font-weight: 600;
    display: inline-block; transition: background .2s;
}
.delete-btn:hover { background: #c0392b; }

/* Empty state */
.empty-state {
    text-align: center; padding: 56px 20px; color: #94a3b8;
}
.empty-state .es-icon { font-size: 48px; margin-bottom: 12px; }
.empty-state h3 { font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
.empty-state p  { font-size: 13px; }

/* No query state */
.start-search {
    text-align: center; padding: 60px 20px;
    background: white; border-radius: 13px;
    border: 1px solid #dde3ef;
}
.start-search .ss-icon { font-size: 52px; margin-bottom: 14px; }
.start-search h3 { font-size: 17px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
.start-search p  { font-size: 13px; color: #94a3b8; }
</style>

<div class="search-wrap">

    <!-- SEARCH BAR + TOGGLE -->
    <div class="search-top">

        <form method="GET" action="admin_dashboard.php" style="display:flex;gap:12px;flex:1;flex-wrap:wrap;">
            <input type="hidden" name="page" value="search">
            <input type="hidden" name="type" value="<?php echo htmlspecialchars($search_type); ?>">

            <div class="search-box" style="flex:1;">
                <span class="sb-icon">🔍</span>
                <input type="text"
                       name="q"
                       value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="<?php echo $search_type == 'books' ? 'Search by book name, author, publication...' : 'Search by name, email, course, phone...'; ?>"
                       autofocus>
                <button type="submit">Search</button>
            </div>
        </form>

        <!-- TYPE TOGGLE -->
        <div class="type-toggle">
            <a href="admin_dashboard.php?page=search&type=books&q=<?php echo urlencode($search); ?>"
               class="<?php echo $search_type == 'books' ? 'active' : ''; ?>">
               📚 Books
            </a>
            <a href="admin_dashboard.php?page=search&type=students&q=<?php echo urlencode($search); ?>"
               class="<?php echo $search_type == 'students' ? 'active' : ''; ?>">
               🎓 Students
            </a>
        </div>

    </div>

    <?php if(empty($search)): ?>

    <!-- START STATE -->
    <div class="start-search">
        <div class="ss-icon">🔍</div>
        <h3>Search Books or Students</h3>
        <p>Type a name, author, course, email — results will appear here.</p>
    </div>

    <?php else:

    // ── HIGHLIGHT function ──
    function highlight($text, $q){
        if(empty($q)) return htmlspecialchars($text);
        return preg_replace('/(' . preg_quote($q, '/') . ')/i',
            '<span class="hl">$1</span>',
            htmlspecialchars($text));
    }

    if($search_type == 'books'):

        // ── BOOK SEARCH ──
        $q   = mysqli_real_escape_string($conn, $search);
        $res = mysqli_query($conn,"
            SELECT books.*,
                   COALESCE(SUM(CASE WHEN issued_books.status='issued' THEN 1 ELSE 0 END), 0) AS issued_count
            FROM books
            LEFT JOIN issued_books ON books.id = issued_books.book_id
            WHERE books.book_name LIKE '%$q%'
               OR books.author    LIKE '%$q%'
               OR books.publication LIKE '%$q%'
            GROUP BY books.id
            ORDER BY books.book_name ASC
        ");

        $count = mysqli_num_rows($res);
    ?>

    <div class="results-info">
        Found <span><?php echo $count; ?></span> book(s) matching "<span><?php echo htmlspecialchars($search); ?></span>"
    </div>

    <div class="table-card">
        <?php if($count > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Book Name</th>
                    <th>Author</th>
                    <th>Publication</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Issued</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php while($row = mysqli_fetch_assoc($res)):
                $stock_class = $row['quantity'] == 0 ? 'pill-red' : ($row['quantity'] <= 2 ? 'pill-orange' : 'pill-green');
            ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><strong><?php echo highlight($row['book_name'], $search); ?></strong></td>
                <td><?php echo highlight($row['author'], $search); ?></td>
                <td><?php echo highlight($row['publication'], $search); ?></td>
                <td>₹<?php echo $row['price']; ?></td>
                <td><span class="pill <?php echo $stock_class; ?>"><?php echo $row['quantity']; ?> left</span></td>
                <td><span class="pill pill-blue"><?php echo $row['issued_count']; ?></span></td>
                <td>
                    <a href="admin_dashboard.php?page=add_book&edit_id=<?php echo $row['id']; ?>" class="edit-btn">✏️ Edit</a>
                    <a href="admin_dashboard.php?page=add_book&delete_id=<?php echo $row['id']; ?>"
                       class="delete-btn"
                       onclick="return confirm('Delete this book?')">🗑️</a>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="es-icon">📚</div>
            <h3>No Books Found</h3>
            <p>"<?php echo htmlspecialchars($search); ?>" — எந்த book-உம் match ஆகல.</p>
        </div>
        <?php endif; ?>
    </div>

    <?php else:

        // ── STUDENT SEARCH ──
        $q   = mysqli_real_escape_string($conn, $search);
        $res = mysqli_query($conn,"
            SELECT students.*,
                   COALESCE(SUM(CASE WHEN issued_books.status='issued' THEN 1 ELSE 0 END), 0) AS active_books
            FROM students
            LEFT JOIN issued_books ON students.id = issued_books.student_id
            WHERE students.name    LIKE '%$q%'
               OR students.email   LIKE '%$q%'
               OR students.course  LIKE '%$q%'
               OR students.phone   LIKE '%$q%'
               OR students.address LIKE '%$q%'
            GROUP BY students.id
            ORDER BY students.name ASC
        ");

        $count = mysqli_num_rows($res);
    ?>

    <div class="results-info">
        Found <span><?php echo $count; ?></span> student(s) matching "<span><?php echo htmlspecialchars($search); ?></span>"
    </div>

    <div class="table-card">
        <?php if($count > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Course</th>
                    <th>Phone</th>
                    <th>Gender</th>
                    <th>Active Books</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php while($row = mysqli_fetch_assoc($res)):
                $gender_class = $row['gender'] == 'Male' ? 'pill-blue' : 'pill-purple';
            ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><strong><?php echo highlight($row['name'], $search); ?></strong></td>
                <td><?php echo highlight($row['email'], $search); ?></td>
                <td><span class="pill pill-orange"><?php echo highlight($row['course'], $search); ?></span></td>
                <td><?php echo highlight($row['phone'], $search); ?></td>
                <td><span class="pill <?php echo $gender_class; ?>"><?php echo $row['gender']; ?></span></td>
                <td>
                    <?php if($row['active_books'] > 0): ?>
                        <span class="pill pill-orange"><?php echo $row['active_books']; ?> book(s)</span>
                    <?php else: ?>
                        <span class="pill pill-green">None</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="admin_dashboard.php?page=add_student&edit_id=<?php echo $row['id']; ?>" class="edit-btn">✏️ Edit</a>
                    <a href="admin_dashboard.php?page=student_report&delete_id=<?php echo $row['id']; ?>"
                       class="delete-btn"
                       onclick="return confirm('Delete this student?')">🗑️</a>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="es-icon">🎓</div>
            <h3>No Students Found</h3>
            <p>"<?php echo htmlspecialchars($search); ?>" — எந்த student-உம் match ஆகல.</p>
        </div>
        <?php endif; ?>
    </div>

    <?php endif; endif; ?>

</div>