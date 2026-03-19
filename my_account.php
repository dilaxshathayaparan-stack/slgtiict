<?php

$user_id = $_SESSION['user_id'];

$query = mysqli_query($conn,"SELECT * FROM students WHERE id='$user_id'");
$row   = mysqli_fetch_assoc($query);

?>

<style>
.account-wrapper {
    max-width: 580px;
}

/* ── PROFILE HEADER CARD ── */
.profile-header {
    background: linear-gradient(135deg, #0f1923 0%, #1a2e3b 100%);
    border-radius: 16px;
    padding: 32px 36px;
    display: flex;
    align-items: center;
    gap: 24px;
    margin-bottom: 20px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.15);
    position: relative;
    overflow: hidden;
}

.profile-header::before {
    content: '';
    position: absolute;
    top: -40px; right: -40px;
    width: 150px; height: 150px;
    background: radial-gradient(circle, rgba(0,200,150,.2) 0%, transparent 70%);
    pointer-events: none;
}

.ph-avatar {
    width: 72px; height: 72px;
    background: linear-gradient(135deg, #00c896, #00e5b0);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 28px; font-weight: 900;
    color: white;
    flex-shrink: 0;
    box-shadow: 0 6px 20px rgba(0,200,150,.4);
}

.ph-info h3 {
    color: #fff;
    font-size: 20px;
    font-weight: 800;
    margin-bottom: 5px;
}

.ph-info .ph-course {
    display: inline-block;
    background: rgba(0,200,150,.2);
    color: #00c896;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .5px;
    border: 1px solid rgba(0,200,150,.3);
    margin-bottom: 4px;
}

.ph-info .ph-id {
    color: rgba(255,255,255,.4);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1px;
}

/* ── DETAILS CARD ── */
.account-box {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.07);
    border: 1px solid #e8edf5;
    overflow: hidden;
}

.account-box-header {
    padding: 16px 24px;
    border-bottom: 1px solid #f0f4f8;
    display: flex;
    align-items: center;
    gap: 10px;
}

.account-box-header h2 {
    font-size: 15px;
    font-weight: 800;
    color: #1a2332;
}

.account-box-header .abh-icon {
    width: 32px; height: 32px;
    background: #ecfdf5;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 15px;
}

/* ── INFO ROWS ── */
.info-rows {
    padding: 8px 0;
}

.info-row {
    display: flex;
    align-items: center;
    padding: 14px 24px;
    border-bottom: 1px solid #f8fafc;
    transition: background .15s;
}

.info-row:last-child { border-bottom: none; }

.info-row:hover { background: #f8fffe; }

.info-row .ir-icon {
    width: 36px; height: 36px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
    margin-right: 14px;
}

.label {
    display: inline-block;
    width: 90px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    color: #8898aa;
    flex-shrink: 0;
}

.ir-value {
    font-size: 14px;
    font-weight: 700;
    color: #1a2332;
    flex: 1;
}

/* icon bg colors */
.ic-id     { background: #eff6ff; }
.ic-name   { background: #ecfdf5; }
.ic-email  { background: #fdf2f8; }
.ic-course { background: #fffbeb; }
.ic-phone  { background: #ecfdf5; }
.ic-addr   { background: #f0f9ff; }
.ic-gender { background: #fdf4ff; }
</style>

<div class="account-wrapper">

    <!-- PROFILE HEADER -->
    <div class="profile-header">
        <div class="ph-avatar">
            <?php echo strtoupper(substr($row['name'] ?? 'S', 0, 1)); ?>
        </div>
        <div class="ph-info">
            <h3><?php echo htmlspecialchars($row['name']); ?></h3>
            <span class="ph-course"><?php echo htmlspecialchars($row['course']); ?></span>
            <div class="ph-id">ID #<?php echo $row['id']; ?></div>
        </div>
    </div>

    <!-- DETAILS CARD -->
    <div class="account-box">
        <div class="account-box-header">
            <div class="abh-icon">📋</div>
            <h2>Account Details</h2>
        </div>

        <div class="info-rows">

            <div class="info-row">
                <div class="ir-icon ic-id">🪪</div>
                <span class="label">ID</span>
                <span class="ir-value"><?php echo $row['id']; ?></span>
            </div>

            <div class="info-row">
                <div class="ir-icon ic-name">👤</div>
                <span class="label">Name</span>
                <span class="ir-value"><?php echo htmlspecialchars($row['name']); ?></span>
            </div>

            <div class="info-row">
                <div class="ir-icon ic-email">✉️</div>
                <span class="label">Email</span>
                <span class="ir-value"><?php echo htmlspecialchars($row['email']); ?></span>
            </div>

            <div class="info-row">
                <div class="ir-icon ic-course">🎓</div>
                <span class="label">Course</span>
                <span class="ir-value"><?php echo htmlspecialchars($row['course']); ?></span>
            </div>

            <div class="info-row">
                <div class="ir-icon ic-phone">📞</div>
                <span class="label">Phone</span>
                <span class="ir-value"><?php echo htmlspecialchars($row['phone']); ?></span>
            </div>

            <div class="info-row">
                <div class="ir-icon ic-addr">📍</div>
                <span class="label">Address</span>
                <span class="ir-value"><?php echo htmlspecialchars($row['address']); ?></span>
            </div>

            <div class="info-row">
                <div class="ir-icon ic-gender">⚧</div>
                <span class="label">Gender</span>
                <span class="ir-value"><?php echo htmlspecialchars($row['gender']); ?></span>
            </div>

        </div>
    </div>

</div>