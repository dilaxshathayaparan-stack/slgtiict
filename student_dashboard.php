<?php
session_start();
include "db.php";

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student'){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch from students table (not users)
$query   = mysqli_query($conn,"SELECT * FROM students WHERE id='$user_id'");
$student = mysqli_fetch_assoc($query);

$page = $_GET['page'] ?? 'home';

$nav_items = [
    'home'          => ['icon' => '🏠', 'label' => 'Home'],
    'my_account'    => ['icon' => '👤', 'label' => 'My Account'],
    'book_report'   => ['icon' => '📚', 'label' => 'My Book Report'],
    'notifications' => ['icon' => '🔔', 'label' => 'Notifications'],
];

// ── Notification badge count (overdue + due soon) ──
$today    = date("Y-m-d");
$notif_q  = mysqli_query($conn,"
    SELECT COUNT(*) c FROM issued_books
    WHERE student_id='$user_id'
    AND status='issued'
    AND return_date <= DATE_ADD('$today', INTERVAL 3 DAY)
");
$notif_count = mysqli_fetch_assoc($notif_q)['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Student Dashboard — Library</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Playfair+Display:wght@700&display=swap" rel="stylesheet"/>
    <style>

    :root {
        --sidebar-bg:   #2f3e5b;
        --sidebar-w:    260px;
        --green:        #00c896;
        --green-dark:   #00a87e;
        --orange:       #f59e0b;
        --red:          #ef4444;
        --blue:         #3b82f6;
        --page-bg:      #f4f7fb;
        --card:         #ffffff;
        --text:         #1a2332;
        --muted:        #040c14;
        --border:       #e8edf5;
        --radius:       14px;
        --shadow:       0 4px 24px rgba(0,0,0,0.08);
    }

    * { margin:0; padding:0; box-sizing:border-box; }

    body {
        font-family: 'Nunito', sans-serif;
        background: var(--page-bg);
        color: var(--text);
        display: flex;
        height: 100vh;
        overflow: hidden;
    }

    /* ══ SIDEBAR ══ */
    .sidebar {
        width: var(--sidebar-w);
        background: var(--sidebar-bg);
        height: 100vh;
        display: flex;
        flex-direction: column;
        flex-shrink: 0;
        position: relative;
        overflow: hidden;
    }

    .sidebar::before {
        content: '';
        position: absolute;
        top: -80px; left: -80px;
        width: 220px; height: 220px;
        background: radial-gradient(circle, rgba(0,200,150,.18) 0%, transparent 70%);
        pointer-events: none;
    }

    .brand {
        padding: 26px 22px 20px;
        border-bottom: 1px solid rgba(255,255,255,.06);
        display: flex; align-items: center; gap: 12px;
    }

    .brand-logo {
        width: 40px; height: 40px;
        background: linear-gradient(135deg, var(--green), #00e5b0);
        border-radius: 11px;
        display: flex; align-items: center; justify-content: center;
        font-size: 19px;
        box-shadow: 0 4px 14px rgba(0,200,150,.35);
        flex-shrink: 0;
    }

    .brand h2 {
        font-family: 'Playfair Display', serif;
        color: #fff; font-size: 15px; line-height: 1.3;
    }

    .brand p {
        color: var(--muted); font-size: 10px;
        letter-spacing: 1.5px; text-transform: uppercase; margin-top: 2px;
    }

    .student-card {
        margin: 16px 14px;
        background: rgba(255,255,255,.05);
        border: 1px solid rgba(255,255,255,.07);
        border-radius: 12px;
        padding: 13px 15px;
        display: flex; align-items: center; gap: 11px;
    }

    .s-avatar {
        width: 40px; height: 40px;
        background: linear-gradient(135deg, var(--green), #00e5b0);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 16px; font-weight: 900; color: #fff; flex-shrink: 0;
    }

    .s-info .s-name { color: #fff; font-size: 13px; font-weight: 800; }
    .s-info .s-role { color: var(--muted); font-size: 10px; letter-spacing: 1px; text-transform: uppercase; }

    .nav { flex: 1; padding: 8px 12px; overflow-y: auto; }

    .nav-label {
        color: rgba(255,255,255,.2); font-size: 9px;
        letter-spacing: 2px; text-transform: uppercase;
        padding: 14px 10px 6px; font-weight: 700;
    }

    .sidebar a {
        display: flex; align-items: center; gap: 10px;
        padding: 11px 13px; margin: 2px 0; border-radius: 10px;
        color: rgba(255,255,255,.55); text-decoration: none;
        font-size: 13px; font-weight: 700; transition: all .2s;
        position: relative;
    }

    .sidebar a .nav-icon { font-size: 15px; width: 20px; text-align: center; }

    .sidebar a:hover { background: rgba(255,255,255,.07); color: #fff; }

    .sidebar a.active {
        background: linear-gradient(90deg, rgba(0,200,150,.2), rgba(0,200,150,.05));
        color: var(--green); border: 1px solid rgba(0,200,150,.2);
    }

    .sidebar a.active::before {
        content: ''; position: absolute; left: 0; top: 50%;
        transform: translateY(-50%); width: 3px; height: 55%;
        background: var(--green); border-radius: 0 3px 3px 0;
    }

    /* Notification badge on nav */
    .nav-badge {
        margin-left: auto;
        background: var(--red);
        color: white;
        font-size: 10px;
        font-weight: 800;
        padding: 2px 7px;
        border-radius: 20px;
        min-width: 20px;
        text-align: center;
    }

    .sidebar a.logout {
        color: rgba(255,255,255,.3);
        border: 1px solid rgba(255,255,255,.07);
        margin-top: 4px; margin-bottom: 14px;
    }

    .sidebar a.logout:hover {
        background: rgba(239,68,68,.15);
        border-color: rgba(239,68,68,.3);
        color: #ef4444;
    }

    /* ══ MAIN ══ */
    .main { flex: 1; display: flex; flex-direction: column; overflow: hidden; }

    .topbar {
        background: var(--card);
        border-bottom: 1px solid var(--border);
        height: 60px;
        display: flex; align-items: center; justify-content: space-between;
        padding: 0 30px; flex-shrink: 0;
    }

    .topbar-title h1 { font-family: 'Playfair Display', serif; font-size: 18px; color: var(--text); }
    .topbar-title p  { font-size: 11px; color: var(--muted); margin-top: 1px; }

    .topbar-right { display: flex; align-items: center; gap: 8px; }

    .t-btn {
        width: 36px; height: 36px;
        background: var(--page-bg); border: 1px solid var(--border);
        border-radius: 9px; display: flex; align-items: center; justify-content: center;
        cursor: pointer; color: var(--muted); font-size: 14px; transition: all .2s;
        text-decoration: none; position: relative;
    }

    .t-btn:hover { border-color: var(--green); color: var(--green); }

    .t-btn .tb-badge {
        position: absolute; top: -4px; right: -4px;
        background: var(--red); color: white;
        font-size: 9px; font-weight: 800;
        width: 16px; height: 16px;
        border-radius: 50%; display: flex; align-items: center; justify-content: center;
    }

    .content { flex: 1; overflow-y: auto; padding: 26px 30px; background: var(--page-bg); }

    /* ══ HOME PAGE ══ */
    .home-greeting {
        margin-bottom: 24px;
    }

    .home-greeting h2 {
        font-family: 'Playfair Display', serif;
        font-size: 24px; color: var(--text); margin-bottom: 4px;
    }

    .home-greeting h2 span { color: var(--green); }
    .home-greeting p { font-size: 13px; color: var(--muted); }

    /* Stat mini cards */
    .home-stats {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
        margin-bottom: 22px;
    }

    .home-stat {
        background: var(--card);
        border-radius: 13px;
        padding: 18px 20px;
        border: 1px solid var(--border);
        box-shadow: var(--shadow);
        display: flex; align-items: center; gap: 14px;
        transition: transform .2s;
    }

    .home-stat:hover { transform: translateY(-2px); }

    .hs-icon {
        width: 44px; height: 44px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 20px; flex-shrink: 0;
    }

    .hs-icon.blue   { background: #eff6ff; }
    .hs-icon.green  { background: #ecfdf5; }
    .hs-icon.red    { background: #fef2f2; }
    .hs-icon.orange { background: #fffbeb; }

    .hs-info h3 { font-size: 22px; font-weight: 900; color: var(--text); }
    .hs-info p  { font-size: 11px; color: var(--muted); font-weight: 700; text-transform: uppercase; letter-spacing: .5px; }

    /* Active books list */
    .home-card {
        background: var(--card);
        border-radius: var(--radius);
        border: 1px solid var(--border);
        box-shadow: var(--shadow);
        overflow: hidden;
        margin-bottom: 16px;
    }

    .hc-header {
        padding: 14px 20px;
        border-bottom: 1px solid var(--border);
        display: flex; align-items: center; justify-content: space-between;
    }

    .hc-header h3 { font-size: 14px; font-weight: 800; color: var(--text); }
    .hc-header a  { font-size: 12px; color: var(--green); text-decoration: none; font-weight: 700; }
    .hc-header a:hover { text-decoration: underline; }

    .book-row {
        display: flex; align-items: center; gap: 14px;
        padding: 13px 20px;
        border-bottom: 1px solid #f4f7fb;
        transition: background .15s;
    }

    .book-row:hover { background: #f8fffe; }
    .book-row:last-child { border-bottom: none; }

    .br-icon {
        width: 38px; height: 38px; border-radius: 10px;
        background: #1a2332; display: flex; align-items: center; justify-content: center;
        font-size: 17px; flex-shrink: 0;
    }

    .br-info { flex: 1; }
    .br-info .br-title { font-size: 13px; font-weight: 800; color: var(--text); }
    .br-info .br-date  { font-size: 11px; color: var(--muted); margin-top: 2px; }

    .br-pill {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 4px 12px; border-radius: 20px;
        font-size: 11px; font-weight: 800;
    }

    .br-pill.ok      { background: #ecfdf5; color: #059669; }
    .br-pill.soon    { background: #fffbeb; color: #d97706; }
    .br-pill.overdue { background: #fef2f2; color: #dc2626; }

    /* empty state */
    .empty-home {
        text-align: center; padding: 40px 20px;
        color: var(--muted); font-size: 13px;
    }
    .empty-home .eh-icon { font-size: 44px; margin-bottom: 10px; }
    .empty-home p { font-weight: 700; color: var(--text); margin-bottom: 4px; font-size: 15px; }

    /* ══ INCLUDED PAGES ══ */
    .alert {
        background: #fff8e7; padding: 14px 18px; margin-bottom: 18px;
        border-left: 4px solid var(--orange); border-radius: 10px;
        font-size: 13px; color: #92600a; font-weight: 600;
    }
    .alert.success { background: #ecfdf5; border-color: var(--green); color: #065f46; }
    .alert.danger  { background: #fef2f2; border-color: var(--red);   color: #991b1b; }

    .card { background: var(--card); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; margin-bottom: 20px; border: 1px solid var(--border); }
    .card-header { padding: 16px 22px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 10px; }
    .card-header h3 { font-size: 15px; font-weight: 800; color: var(--text); }
    .card-body { padding: 22px; }

    table { width: 100%; border-collapse: collapse; }
    table th { padding: 11px 16px; text-align: left; font-size: 10px; letter-spacing: 1.5px; text-transform: uppercase; color: var(--muted); background: #f8fafc; border-bottom: 2px solid var(--border); font-weight: 700; }
    table td { padding: 13px 16px; font-size: 13px; font-weight: 600; color: var(--text); border-bottom: 1px solid #f0f4f8; }
    table tr:last-child td { border-bottom: none; }
    table tr:hover td { background: #f0fdf8; }

    .pill { display:inline-block; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:700; }
    .pill-green  { background:#ecfdf5; color:#059669; }
    .pill-orange { background:#fffbeb; color:#d97706; }
    .pill-red    { background:#fef2f2; color:#dc2626; }
    .pill-blue   { background:#eff6ff; color:#2563eb; }

    .form-group { margin-bottom: 16px; }
    .form-group label { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); margin-bottom: 6px; }
    .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 14px; border: 1.5px solid var(--border); border-radius: 9px; font-size: 13px; font-family: 'Nunito', sans-serif; color: var(--text); outline: none; background: #fff; transition: border-color .2s, box-shadow .2s; }
    .form-group input:focus, .form-group select:focus { border-color: var(--green); box-shadow: 0 0 0 3px rgba(0,200,150,.12); }

    .btn { padding: 11px 26px; background: var(--green); color: #fff; border: none; border-radius: 9px; font-size: 13px; font-weight: 700; font-family: 'Nunito', sans-serif; cursor: pointer; transition: background .2s, transform .15s; }
    .btn:hover { background: var(--green-dark); transform: translateY(-2px); }

    @keyframes fadeUp { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } }
    .content > * { animation: fadeUp .3s ease both; }

    ::-webkit-scrollbar { width: 4px; }
    ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

    </style>
</head>
<body>

<!-- ══ SIDEBAR ══ -->
<div class="sidebar">

    <div class="brand">
        <div class="brand-logo">📚</div>
        <div>
            <h2>Library System</h2>
            <p>Student Portal</p>
        </div>
    </div>

    <div class="student-card">
        <div class="s-avatar">
            <?php echo strtoupper(substr($student['name'] ?? 'S', 0, 1)); ?>
        </div>
        <div class="s-info">
            <div class="s-name"><?php echo htmlspecialchars($student['name'] ?? 'Student'); ?></div>
            <div class="s-role">Student</div>
        </div>
    </div>

    <nav class="nav">
        <div class="nav-label">Menu</div>

        <?php foreach($nav_items as $key => $item){ ?>
        <a href="student_dashboard.php?page=<?php echo $key; ?>"
           class="<?php if($page == $key) echo 'active'; ?>">
            <span class="nav-icon"><?php echo $item['icon']; ?></span>
            <?php echo $item['label']; ?>
            <?php if($key == 'notifications' && $notif_count > 0): ?>
                <span class="nav-badge"><?php echo $notif_count; ?></span>
            <?php endif; ?>
        </a>
        <?php } ?>

        <div class="nav-label">Account</div>
        <a href="logout.php" class="logout">
            <span class="nav-icon">🚪</span> Logout
        </a>
    </nav>

</div>

<!-- ══ MAIN ══ -->
<div class="main">

    <div class="topbar">
        <div class="topbar-title">
            <h1><?php
                $titles = ['home'=>'Dashboard','my_account'=>'My Account','book_report'=>'My Book Report','notifications'=>'Notifications'];
                echo $titles[$page] ?? 'Dashboard';
            ?></h1>
            <p>Welcome back, <?php echo htmlspecialchars($student['name'] ?? 'Student'); ?> 👋</p>
        </div>
        <div class="topbar-right">
            <a href="student_dashboard.php?page=notifications" class="t-btn">
                🔔
                <?php if($notif_count > 0): ?>
                <span class="tb-badge"><?php echo $notif_count; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <div class="content">

    <?php if($page == 'home' || !isset($_GET['page'])): ?>

        <?php
        // ── Home page data ──
        $active_books  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM issued_books WHERE student_id='$user_id' AND status='issued'"))['c'];
        $returned_books= mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM issued_books WHERE student_id='$user_id' AND status='returned'"))['c'];
        $total_fine    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(fine),0) s FROM issued_books WHERE student_id='$user_id'"))['s'];

        // Hour-based greeting
        $hour = (int)date('H');
        $greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');

        // Active books list
        $books_res = mysqli_query($conn,"
            SELECT issued_books.return_date, books.book_name
            FROM issued_books
            JOIN books ON issued_books.book_id = books.id
            WHERE issued_books.student_id = '$user_id'
            AND issued_books.status = 'issued'
            ORDER BY issued_books.return_date ASC
        ");
        ?>

        <!-- GREETING -->
        <div class="home-greeting">
            <h2><?php echo $greeting; ?>, <span><?php echo htmlspecialchars($student['name'] ?? 'Student'); ?></span>! 👋</h2>
            <p>Here's your library activity overview — <?php echo date('l, d M Y'); ?></p>
        </div>

        <!-- STAT CARDS -->
        <div class="home-stats">
            <div class="home-stat">
                <div class="hs-icon blue">📖</div>
                <div class="hs-info">
                    <h3><?php echo $active_books; ?></h3>
                    <p>Active Books</p>
                </div>
            </div>
            <div class="home-stat">
                <div class="hs-icon green">✅</div>
                <div class="hs-info">
                    <h3><?php echo $returned_books; ?></h3>
                    <p>Returned</p>
                </div>
            </div>
            <div class="home-stat">
                <div class="hs-icon <?php echo $total_fine > 0 ? 'red' : 'green'; ?>">💰</div>
                <div class="hs-info">
                    <h3 style="color:<?php echo $total_fine > 0 ? '#dc2626' : 'inherit'; ?>">Rs. <?php echo $total_fine; ?></h3>
                    <p>Total Fine</p>
                </div>
            </div>
        </div>

        <?php if($notif_count > 0): ?>
        <!-- ALERT BANNER -->
        <div style="background:#fef2f2; border:1px solid #fca5a5; border-radius:12px; padding:14px 18px; margin-bottom:16px; display:flex; align-items:center; gap:12px;">
            <span style="font-size:20px;">⚠️</span>
            <div>
                <div style="font-size:13px; font-weight:800; color:#dc2626;">
                    <?php echo $notif_count; ?> book(s) need attention!
                </div>
                <div style="font-size:12px; color:#ef4444; margin-top:2px;">
                    You have overdue or due-soon books.
                    <a href="student_dashboard.php?page=notifications" style="color:#dc2626; font-weight:700;">View Notifications →</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ACTIVE BOOKS LIST -->
        <div class="home-card">
            <div class="hc-header">
                <h3>📚 Currently Borrowed Books</h3>
                <a href="student_dashboard.php?page=book_report">View All →</a>
            </div>

            <?php
            $has_books = false;
            while($brow = mysqli_fetch_assoc($books_res)):
                $has_books  = true;
                $days_left  = (int)floor((strtotime($brow['return_date']) - strtotime($today)) / 86400);

                if($days_left < 0){
                    $pill_class = 'overdue';
                    $pill_text  = '🔴 Overdue ' . abs($days_left) . 'd';
                } elseif($days_left <= 2){
                    $pill_class = 'soon';
                    $pill_text  = '🟡 Due in ' . $days_left . 'd';
                } else {
                    $pill_class = 'ok';
                    $pill_text  = '🟢 ' . $days_left . ' days left';
                }
            ?>
            <div class="book-row">
                <div class="br-icon">📖</div>
                <div class="br-info">
                    <div class="br-title"><?php echo htmlspecialchars($brow['book_name']); ?></div>
                    <div class="br-date">Due: <?php echo $brow['return_date']; ?></div>
                </div>
                <span class="br-pill <?php echo $pill_class; ?>"><?php echo $pill_text; ?></span>
            </div>
            <?php endwhile; ?>

            <?php if(!$has_books): ?>
            <div class="empty-home">
                <div class="eh-icon">📭</div>
                <p>No Active Books</p>
                You haven't borrowed any books currently.
            </div>
            <?php endif; ?>
        </div>

    <?php else:
        if($page == "my_account")    include "my_account.php";
        if($page == "book_report")   include "my_book_report.php";
        if($page == "notifications") include "notifications.php";
    endif; ?>

    </div>
</div>

</body>
</html>