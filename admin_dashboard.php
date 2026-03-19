<?php
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: login.php");
    exit();
}

$current_page = isset($_GET['page']) ? $_GET['page'] : '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Library Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin_dashboard.css">
</head>
<body>

<!-- ══ SIDEBAR ══ -->
<div class="sidebar">

    <div class="brand">
        <div class="brand-icon">📚</div>
        <div class="brand-text">
            <h2>Library MS</h2>
            <p>Management System</p>
        </div>
    </div>

    <nav class="nav">
        <a href="admin_dashboard.php" class="<?php if($current_page=='') echo 'active'; ?>">
            <span class="icon">🏠</span> Home
        </a>

        <div class="nav-section">Books</div>

        <a href="?page=add_book" class="<?php if($current_page=='add_book') echo 'active'; ?>">
            <span class="icon">➕</span> Add Book
        </a>
        <a href="?page=book_report" class="<?php if($current_page=='book_report') echo 'active'; ?>">
            <span class="icon">📋</span> Book Report
        </a>

        <div class="nav-section">Students</div>

        <a href="?page=add_student" class="<?php if($current_page=='add_student') echo 'active'; ?>">
            <span class="icon">👤</span> Add Student
        </a>
        <a href="?page=student_report" class="<?php if($current_page=='student_report') echo 'active'; ?>">
            <span class="icon">🎓</span> Student Report
        </a>

        <div class="nav-section">Issue</div>

        <a href="?page=issue_book" class="<?php if($current_page=='issue_book') echo 'active'; ?>">
            <span class="icon">📤</span> Issue Book
        </a>
        <a href="?page=issue_report" class="<?php if($current_page=='issue_report') echo 'active'; ?>">
            <span class="icon">📊</span> Issue Report
        </a>

        <div class="nav-section">Search</div>

        <a href="?page=search&type=books" class="<?php if($current_page=='search') echo 'active'; ?>">
            <span class="icon">🔍</span> Search
        </a>

        <div class="nav-section">Account</div>

        <a href="logout.php" class="logout">
            <span class="icon">🚪</span> Logout
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="admin-dot">A</div>
        <div class="admin-info">
            <p>Admin</p>
            <span>Super Admin</span>
        </div>
    </div>

</div>

<!-- ══ MAIN ══ -->
<div class="main">

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="topbar-left">
            <span class="page-title">
                <?php
                $titles = [
                    ''               => 'Dashboard',
                    'add_book'       => 'Add Book',
                    'book_report'    => 'Book Report',
                    'add_student'    => 'Add Student',
                    'student_report' => 'Student Report',
                    'issue_book'     => 'Issue Book',
                    'issue_report'   => 'Issue Report',
                    'search'         => 'Search',
                ];
                echo $titles[$current_page] ?? 'Dashboard';
                ?>
            </span>
            <span class="breadcrumb">/ Library Management System</span>
        </div>
        <div class="topbar-right">
            <div class="topbar-btn">🔔</div>
            <div class="topbar-btn">⚙️</div>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="content">

    <?php
    if(isset($_GET['page'])){

        if($_GET['page'] == "add_book")           include("add_book.php");
        elseif($_GET['page'] == "book_report")    include("book_report.php");
        elseif($_GET['page'] == "add_student")    include("add_student.php");
        elseif($_GET['page'] == "student_report") include("student_report.php");
        elseif($_GET['page'] == "issue_book")     include("issue_book.php");
        elseif($_GET['page'] == "issue_report")   include("issue_report.php");
        elseif($_GET['page'] == "search")         include("search.php");

    } else { ?>

        <!-- WELCOME -->
        <div class="welcome-section">
            <h1>Welcome back, <span>Admin</span> 👋</h1>
            <p>Library Management System — Here's your overview for today.</p>
        </div>

        <?php
        include_once "db.php";
        $today = date("Y-m-d");

        // Stats
        $total_books    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM books"))['c'];
        $total_students = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM students"))['c'];
        $total_issued   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM issued_books WHERE status='issued'"))['c'];
        $total_overdue  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM issued_books WHERE status='issued' AND return_date < '$today'"))['c'];
        $total_returned = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM issued_books WHERE status='returned'"))['c'];
        $total_fine     = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(fine),0) s FROM issued_books"))['s'];

        ?>

        <!-- STAT CARDS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <h3><?php echo $total_books; ?></h3>
                <p>Total Books</p>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🎓</div>
                <h3><?php echo $total_students; ?></h3>
                <p>Students</p>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📤</div>
                <h3><?php echo $total_issued; ?></h3>
                <p>Currently Issued</p>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏰</div>
                <h3><?php echo $total_overdue; ?></h3>
                <p>Overdue</p>
            </div>
        </div>



        <!-- SUMMARY CARD -->
        <div class="chart-card" style="margin-top:20px;">
            <div class="chart-header">
                <div>
                    <h3>📋 Summary</h3>
                    <p>Current status</p>
                </div>
            </div>
            <div class="summary-list">
                <div class="summary-item">
                    <div class="si-left">
                        <div class="si-dot" style="background:#2ecc71;"></div>
                        <span class="si-label">Returned</span>
                    </div>
                    <span class="si-count"><?php echo $total_returned; ?></span>
                </div>
                <div class="summary-item">
                    <div class="si-left">
                        <div class="si-dot" style="background:#f59e0b;"></div>
                        <span class="si-label">Not Returned</span>
                    </div>
                    <span class="si-count"><?php echo $total_issued; ?></span>
                </div>
                <div class="summary-item">
                    <div class="si-left">
                        <div class="si-dot" style="background:#ef4444;"></div>
                        <span class="si-label">Overdue</span>
                    </div>
                    <span class="si-count"><?php echo $total_overdue; ?></span>
                </div>
                <div class="summary-item">
                    <div class="si-left">
                        <div class="si-dot" style="background:#c8a84b;"></div>
                        <span class="si-label">Fine Collected</span>
                    </div>
                    <span class="si-count" style="color:#c8a84b;">Rs. <?php echo $total_fine; ?></span>
                </div>
            </div>
        </div>

    <?php } ?>

    </div>
</div>

</body>
</html>