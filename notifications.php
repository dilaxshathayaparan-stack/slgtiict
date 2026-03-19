<?php
// notifications.php
// student_dashboard.php include பண்ணும் — $conn, $user_id ready-ஆ இருக்கும்

$today = date("Y-m-d");

// ✅ FIX 1: status='issued' — DB-ல் இப்படித்தான் save ஆகுது
// ✅ FIX 2: books table JOIN பண்ணி book_name எடுக்கிறோம்
$query = mysqli_query($conn,"
    SELECT issued_books.return_date,
           books.book_name
    FROM issued_books
    JOIN books ON issued_books.book_id = books.id
    WHERE issued_books.student_id = '$user_id'
    AND issued_books.status = 'issued'
");

// Collect notifications
$notifications = [];

while($row = mysqli_fetch_assoc($query)){

    $book_name   = $row['book_name'];
    $return_date = $row['return_date'];

    // ✅ FIX 3: (int)floor — clean integer
    $days = (int)floor((strtotime($return_date) - strtotime($today)) / (60*60*24));

    if($days < 0){
        $late_days = abs($days);
        $fine      = $late_days * 100;
        $notifications[] = [
            'type'  => 'overdue',
            'icon'  => '❗',
            'title' => 'Book Overdue!',
            'book'  => $book_name,
            'sub'   => "Late by {$late_days} day(s) — Fine: Rs. {$fine}",
            'time'  => "Due was $return_date",
        ];
    } elseif($days == 0){
        $notifications[] = [
            'type'  => 'today',
            'icon'  => '⚠️',
            'title' => 'Due Today!',
            'book'  => $book_name,
            'sub'   => 'Last day to return — fine starts tomorrow (Rs. 100/day)',
            'time'  => "Due today",
        ];
    } elseif($days <= 3){
        $notifications[] = [
            'type'  => 'soon',
            'icon'  => '🔔',
            'title' => 'Return Soon',
            'book'  => $book_name,
            'sub'   => "Only {$days} day(s) left — return by $return_date",
            'time'  => "Due $return_date",
        ];
    } else {
        $notifications[] = [
            'type'  => 'good',
            'icon'  => '📚',
            'title' => 'Book Issued',
            'book'  => $book_name,
            'sub'   => "{$days} days remaining — return by $return_date",
            'time'  => "Due $return_date",
        ];
    }
}

$urgent = count(array_filter($notifications, fn($n) => in_array($n['type'], ['overdue','today'])));
?>

<style>
.notif-wrapper { max-width: 640px; }

.notif-title {
    display: flex; align-items: center; gap: 12px; margin-bottom: 20px;
}
.notif-title .nt-icon {
    width: 42px; height: 42px;
    background: linear-gradient(135deg, #00c896, #00e5b0);
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px;
    box-shadow: 0 4px 14px rgba(0,200,150,.3);
}
.notif-title h2 { font-size: 20px; font-weight: 800; color: #1a2332; }
.notif-title p  { font-size: 12px; color: #8898aa; margin-top: 1px; }
.notif-count {
    margin-left: auto; background: #fef2f2; color: #dc2626;
    font-size: 12px; font-weight: 700; padding: 4px 12px;
    border-radius: 20px; border: 1px solid #fca5a5;
}
.notif-count.clean { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }

.notif-card {
    background: white; border-radius: 14px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06); border: 1px solid #e8edf5;
    padding: 16px 20px; margin-bottom: 12px;
    display: flex; gap: 14px; align-items: flex-start;
    transition: transform .2s, box-shadow .2s;
    position: relative; overflow: hidden;
}
.notif-card:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,0.09); }
.notif-card::before {
    content: ''; position: absolute; left: 0; top: 0; bottom: 0;
    width: 4px; border-radius: 4px 0 0 4px;
}
.notif-card.overdue::before { background: #ef4444; }
.notif-card.today::before   { background: #f97316; }
.notif-card.soon::before    { background: #f59e0b; }
.notif-card.good::before    { background: #00c896; }

.notif-icon {
    width: 42px; height: 42px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; flex-shrink: 0;
}
.notif-card.overdue .notif-icon { background: #fef2f2; }
.notif-card.today   .notif-icon { background: #fff7ed; }
.notif-card.soon    .notif-icon { background: #fffbeb; }
.notif-card.good    .notif-icon { background: #ecfdf5; }

.notif-content { flex: 1; }
.notif-content .nc-title { font-size: 14px; font-weight: 800; margin-bottom: 4px; }
.notif-card.overdue .nc-title { color: #dc2626; }
.notif-card.today   .nc-title { color: #ea580c; }
.notif-card.soon    .nc-title { color: #d97706; }
.notif-card.good    .nc-title { color: #059669; }

.notif-content .nc-book { font-size: 13px; font-weight: 700; color: #1a2332; margin-bottom: 3px; }
.notif-content .nc-sub  { font-size: 12px; color: #94a3b8; font-weight: 500; }
.notif-card.overdue .nc-sub { color: #dc2626; font-weight: 600; }
.notif-card.today   .nc-sub { color: #ea580c; font-weight: 600; }

.notif-time { font-size: 10px; color: #cbd5e1; font-weight: 600; align-self: center; white-space: nowrap; }

.empty-notif {
    text-align: center; padding: 52px 20px; background: white;
    border-radius: 14px; border: 1px solid #e8edf5;
}
.empty-notif .en-icon { font-size: 52px; margin-bottom: 14px; }
.empty-notif h3 { font-size: 17px; font-weight: 800; color: #1a2332; margin-bottom: 6px; }
.empty-notif p  { font-size: 13px; color: #8898aa; }
</style>

<div class="notif-wrapper">

    <div class="notif-title">
        <div class="nt-icon">🔔</div>
        <div>
            <h2>Notifications</h2>
            <p>Your book alerts &amp; reminders</p>
        </div>
        <?php if($urgent > 0): ?>
            <div class="notif-count"><?php echo $urgent; ?> urgent</div>
        <?php elseif(count($notifications) > 0): ?>
            <div class="notif-count clean">All Good ✓</div>
        <?php endif; ?>
    </div>

    <?php if(count($notifications) > 0): ?>

        <?php foreach($notifications as $n): ?>
        <div class="notif-card <?php echo $n['type']; ?>">
            <div class="notif-icon"><?php echo $n['icon']; ?></div>
            <div class="notif-content">
                <div class="nc-title"><?php echo $n['title']; ?></div>
                <div class="nc-book">📖 <?php echo htmlspecialchars($n['book']); ?></div>
                <div class="nc-sub"><?php echo $n['sub']; ?></div>
            </div>
            <div class="notif-time"><?php echo $n['time']; ?></div>
        </div>
        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-notif">
            <div class="en-icon">🎉</div>
            <h3>No Notifications</h3>
            <p>You have no active borrowed books right now.</p>
        </div>

    <?php endif; ?>

</div>