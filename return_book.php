<?php
session_start();
include "db.php";

if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin'){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: admin_dashboard.php?page=issue_report");
    exit();
}

$id    = $_GET['id'];
$today = date("Y-m-d");

// ── Fetch issue record ──
$res = mysqli_query($conn, "
    SELECT issued_books.*,
           students.name AS student_name,
           books.book_name,
           books.id AS book_id
    FROM issued_books
    JOIN students ON issued_books.student_id = students.id
    JOIN books    ON issued_books.book_id    = books.id
    WHERE issued_books.id = '$id'
");

$record = mysqli_fetch_assoc($res);

if(!$record){
    header("Location: admin_dashboard.php?page=issue_report");
    exit();
}

// ── Late fine calculate (Rs. 100/day) ──
$return_date  = $record['return_date'];
$fine_per_day = 100;
$lateDays     = 0;
$lateFine     = 0;

if($today > $return_date){
    $lateDays = floor((strtotime($today) - strtotime($return_date)) / 86400);
    $lateFine = $lateDays * $fine_per_day;
}

// ── Process return ──
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['return'])){

    $damageSheets = isset($_POST['damage']) ? intval($_POST['damage']) : 0;
    $damageFine   = $damageSheets * 50;
    $totalFine    = $lateFine + $damageFine;

    mysqli_query($conn, "UPDATE issued_books SET
        status      = 'returned',
        fine        = '$totalFine',
        return_date = '$today'
        WHERE id    = '$id'");

    mysqli_query($conn, "UPDATE books SET
        quantity = quantity + 1
        WHERE id = '{$record['book_id']}'");

    header("Location: admin_dashboard.php?page=issue_report");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Return Book</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <style>

        * { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #eef2f7;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px;
        }

        .return-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.12);
            width: 100%;
            max-width: 520px;
            overflow: hidden;
            border: 1px solid #dde3ef;
        }

        /* ── HEADER ── */
        .rc-header {
            background: #1b3a6b;
            padding: 22px 28px;
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .rc-icon {
            width: 46px; height: 46px;
            background: rgba(255,255,255,0.13);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        .rc-header h2 {
            font-family: 'Merriweather', serif;
            color: white;
            font-size: 18px;
        }

        .rc-header p {
            color: rgba(255,255,255,0.5);
            font-size: 11px;
            margin-top: 2px;
        }

        /* ── BODY ── */
        .rc-body { padding: 26px 28px; }

        /* Info grid */
        .info-grid {
            background: #f8fafc;
            border: 1px solid #dde3ef;
            border-radius: 10px;
            padding: 4px 18px;
            margin-bottom: 20px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eef2f7;
        }

        .info-row:last-child { border-bottom: none; }

        .info-row .lbl {
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .8px;
        }

        .info-row .val {
            color: #1e293b;
            font-weight: 700;
            font-size: 13px;
        }

        .badge-overdue {
            background: #fef2f2; color: #dc2626;
            padding: 3px 11px; border-radius: 20px;
            font-size: 11px; font-weight: 700;
            border: 1px solid #fca5a5;
        }

        .badge-ok {
            background: #ecfdf5; color: #059669;
            padding: 3px 11px; border-radius: 20px;
            font-size: 11px; font-weight: 700;
            border: 1px solid #a7f3d0;
        }

        /* ── FINE BOXES ── */
        .fine-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px;
            margin-bottom: 20px;
        }

        .fine-box {
            border-radius: 10px;
            padding: 13px 14px;
            border: 1px solid #dde3ef;
        }

        .fine-box.late {
            background: <?php echo $lateFine > 0 ? '#fef2f2' : '#f8fafc'; ?>;
            border-color: <?php echo $lateFine > 0 ? '#fca5a5' : '#dde3ef'; ?>;
        }
        .fine-box.dmg   { background: #fffbeb; border-color: #fde68a; }
        .fine-box.total { background: #1b3a6b; border-color: #1b3a6b; }

        .fine-box .fb-label {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }

        .fine-box.late  .fb-label { color: <?php echo $lateFine > 0 ? '#dc2626' : '#94a3b8'; ?>; }
        .fine-box.dmg   .fb-label { color: #d97706; }
        .fine-box.total .fb-label { color: rgba(255,255,255,0.55); }

        .fine-box .fb-amount {
            font-size: 20px;
            font-weight: 800;
        }

        .fine-box.late  .fb-amount { color: <?php echo $lateFine > 0 ? '#dc2626' : '#94a3b8'; ?>; }
        .fine-box.dmg   .fb-amount { color: #d97706; }
        .fine-box.total .fb-amount { color: #fff; }

        .fine-box .fb-note {
            font-size: 9.5px;
            margin-top: 3px;
        }

        .fine-box.late  .fb-note { color: #94a3b8; }
        .fine-box.dmg   .fb-note { color: #a16207; }
        .fine-box.total .fb-note { color: rgba(255,255,255,0.45); }

        /* ── DAMAGE INPUT ── */
        .field-wrap { margin-bottom: 20px; }

        .field-wrap label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            margin-bottom: 7px;
        }

        .field-wrap input[type="number"] {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #dde3ef;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            color: #1e293b;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
            background: white;
        }

        .field-wrap input[type="number"]:focus {
            border-color: #1b3a6b;
            box-shadow: 0 0 0 3px rgba(27,58,107,0.1);
        }

        .field-wrap .hint {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 5px;
        }

        /* ── BUTTONS ── */
        .btn-row { display: flex; gap: 12px; }

        button[name="return"] {
            flex: 1;
            padding: 13px;
            background: #2ecc71;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: background .2s, transform .15s;
        }

        button[name="return"]:hover {
            background: #27ae60;
            transform: translateY(-2px);
        }

        .btn-cancel {
            padding: 13px 22px;
            background: #f1f5f9;
            color: #64748b;
            border: 1px solid #dde3ef;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            text-decoration: none;
            display: flex; align-items: center; justify-content: center;
            transition: all .2s;
        }

        .btn-cancel:hover { background: #e2e8f0; color: #1e293b; }

    </style>
</head>
<body>

<div class="return-card">

    <!-- HEADER -->
    <div class="rc-header">
        <div class="rc-icon">↩️</div>
        <div>
            <h2>Return Book</h2>
            <p>Confirm return &amp; calculate fine</p>
        </div>
    </div>

    <div class="rc-body">

        <!-- INFO -->
        <div class="info-grid">
            <div class="info-row">
                <span class="lbl">Student</span>
                <span class="val">👤 <?php echo htmlspecialchars($record['student_name']); ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Book</span>
                <span class="val">📚 <?php echo htmlspecialchars($record['book_name']); ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Issue Date</span>
                <span class="val"><?php echo $record['issue_date']; ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Due Date</span>
                <span class="val"><?php echo $record['return_date']; ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Today</span>
                <span class="val"><?php echo $today; ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Status</span>
                <span class="val">
                    <?php if($lateDays > 0): ?>
                        <span class="badge-overdue">🔴 <?php echo $lateDays; ?> days overdue</span>
                    <?php else: ?>
                        <span class="badge-ok">🟢 On Time</span>
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <!-- FINE 3 BOXES -->
        <div class="fine-row">
            <div class="fine-box late">
                <div class="fb-label">⏰ Late Fine</div>
                <div class="fb-amount">Rs. <?php echo $lateFine; ?></div>
                <div class="fb-note">
                    <?php echo $lateDays > 0 ? "Rs. {$fine_per_day} × {$lateDays}d" : "No late fine"; ?>
                </div>
            </div>
            <div class="fine-box dmg">
                <div class="fb-label">📄 Damage Fine</div>
                <div class="fb-amount" id="dmg-preview">Rs. 0</div>
                <div class="fb-note">Rs. 50 per sheet</div>
            </div>
            <div class="fine-box total">
                <div class="fb-label">💰 Total Fine</div>
                <div class="fb-amount" id="total-preview">Rs. <?php echo $lateFine; ?></div>
                <div class="fb-note">Late + Damage</div>
            </div>
        </div>

        <!-- FORM -->
        <form method="POST">
            <div class="field-wrap">
                <label>📄 Damaged Sheets</label>
                <input type="number"
                       name="damage"
                       id="damage-input"
                       value="0"
                       min="0"
                       oninput="updateFine(this.value)">
                <div class="hint">Number of torn / damaged pages — Rs. 50 each</div>
            </div>

            <div class="btn-row">
                <a href="admin_dashboard.php?page=issue_report" class="btn-cancel">✕ Cancel</a>
                <button name="return">✅ Confirm Return</button>
            </div>
        </form>

    </div>
</div>

<script>
    const lateFine = <?php echo $lateFine; ?>;

    function updateFine(sheets){
        const dmg     = parseInt(sheets) || 0;
        const dmgFine = dmg * 50;
        const total   = lateFine + dmgFine;
        document.getElementById('dmg-preview').textContent   = 'Rs. ' + dmgFine;
        document.getElementById('total-preview').textContent = 'Rs. ' + total;
    }
</script>

</body>
</html>