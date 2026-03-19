<?php
include("db.php");

// Auto add nic column if not exists
$cols = mysqli_query($conn, "SHOW COLUMNS FROM students LIKE 'nic'");
if(mysqli_num_rows($cols) == 0){
    mysqli_query($conn, "ALTER TABLE students ADD COLUMN nic VARCHAR(20) AFTER name");
}

$edit_data = null;
$message = "";

/* FETCH EDIT DATA */
if(isset($_GET['edit'])){
    $id = $_GET['edit'];
    $res = mysqli_query($conn, "SELECT * FROM students WHERE id=$id");
    $edit_data = mysqli_fetch_assoc($res);
}

/* DELETE */
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM students WHERE id=$id");
    echo "<script>window.location='?page=add_student'</script>";
    exit();
}

/* INSERT + UPDATE */
if($_SERVER["REQUEST_METHOD"] == "POST"){

    $name    = mysqli_real_escape_string($conn, $_POST['name']);
    $nic     = mysqli_real_escape_string($conn, $_POST['nic'] ?? '');
    $email   = mysqli_real_escape_string($conn, $_POST['email']);
    $course  = mysqli_real_escape_string($conn, $_POST['course']);
    $phone   = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $gender  = mysqli_real_escape_string($conn, $_POST['gender']);

    if(isset($_POST['update'])){
        $id = $_POST['id'];
        mysqli_query($conn,"UPDATE students SET
            name='$name', nic='$nic', email='$email', course='$course',
            phone='$phone', address='$address', gender='$gender'
            WHERE id=$id");
        echo "<script>window.location='?page=add_student'</script>";
        exit();
    } else {
        // Validations
        if(empty($nic)){
            $message = "NIC number is required!";
        } elseif(!preg_match('/^([0-9]{9}[VvXx]|[0-9]{12})$/', $nic)){
            $message = "Invalid NIC! Use old format (123456789V) or new format (200012345678)";
        } elseif(!preg_match('/^[0-9]{10}$/', $phone)){
            $message = "Phone number must be exactly 10 digits and numbers only";
        } else {
            $check = mysqli_query($conn,"SELECT * FROM students WHERE phone='$phone' AND address='$address'");
            if(mysqli_num_rows($check) > 0){
                $message = "Student already exists!";
            } else {
                mysqli_query($conn,"INSERT INTO students (name,nic,email,course,phone,address,gender)
                VALUES ('$name','$nic','$email','$course','$phone','$address','$gender')");
                $message = "Student Added Successfully";
            }
        }
    }
}

$result = mysqli_query($conn,"SELECT * FROM students");
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

.main-box {
    display: flex; flex-direction: column;
    align-items: flex-start; width: 100%;
    font-family: 'Poppins', Arial, sans-serif;
}

.form-box {
    background: white; padding: 32px 36px; width: 500px;
    border-radius: 12px; box-shadow: 0 4px 24px rgba(0,0,0,0.10);
    margin-bottom: 32px; border-top: 4px solid #2ecc71;
}

.form-box h2 { text-align:center; color:#2c3e50; font-size:18px; font-weight:700; margin-bottom:22px; }

.form-box label {
    display:block; font-size:11px; font-weight:700;
    text-transform:uppercase; letter-spacing:1px; color:#7f8c8d; margin-bottom:5px;
}

.form-box input[type="text"],
.form-box input[type="email"],
.form-box input[type="number"],
.form-box select {
    width:100%; padding:10px 14px; margin-bottom:14px;
    border:1.5px solid #e0e6ed; border-radius:8px;
    font-size:13px; font-family:'Poppins',Arial,sans-serif;
    color:#2c3e50; outline:none; background:#fff; appearance:auto;
    transition:border-color 0.2s, box-shadow 0.2s;
}

.form-box input[readonly] { background:#f8f9fa; color:#95a5a6; cursor:not-allowed; }

.form-box input:focus,
.form-box select:focus { border-color:#2ecc71; box-shadow:0 0 0 3px rgba(46,204,113,0.12); }

.form-box button {
    width:100%; padding:12px; background:#2ecc71; border:none;
    color:white; border-radius:8px; cursor:pointer; font-size:14px;
    font-weight:700; font-family:'Poppins',Arial,sans-serif;
    transition:background 0.2s, transform 0.15s; margin-top:4px;
}
.form-box button:hover { background:#27ae60; transform:translateY(-2px); }
.form-box button[name="update"] { background:#f39c12; }
.form-box button[name="update"]:hover { background:#e67e22; }

.msg {
    padding:12px 16px; margin-bottom:16px; border-radius:8px;
    text-align:center; font-size:13px; font-weight:600;
    border-left:4px solid #e74c3c; background:#fdedec; color:#922b21;
}
.msg.success { background:#eafaf1; color:#1e8449; border-color:#2ecc71; }

.nic-counter { font-size:11px; font-weight:600; margin-top:-10px; margin-bottom:10px; min-height:16px; }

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

.pill-male   { background:#ebf5fb; color:#2980b9; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; }
.pill-female { background:#fdf2f8; color:#8e44ad; padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; }

.edit-btn { background:#3498db; color:white; padding:6px 14px; text-decoration:none; border-radius:6px; margin-right:5px; font-size:12px; font-weight:600; display:inline-block; transition:background 0.2s; }
.edit-btn:hover { background:#2980b9; }
.delete-btn { background:#e74c3c; color:white; padding:6px 14px; text-decoration:none; border-radius:6px; font-size:12px; font-weight:600; display:inline-block; transition:background 0.2s; }
.delete-btn:hover { background:#c0392b; }
</style>

<div class="main-box">

    <!-- FORM -->
    <div class="form-box">
        <h2><?php echo $edit_data ? "✏️ Edit Student" : "👤 Add Student"; ?></h2>

        <?php if(!empty($message)){
            $msg_class = ($message == "Student Added Successfully") ? "msg success" : "msg";
        ?>
            <div class="<?php echo $msg_class; ?>"><?php echo $message; ?></div>
        <?php } ?>

        <form method="post">

            <?php if($edit_data){ ?>
                <label>ID</label>
                <input type="text" value="<?php echo $edit_data['id']; ?>" readonly>
                <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
            <?php } ?>

            <label>Name</label>
            <input type="text" name="name"
                   value="<?php echo $edit_data['name'] ?? ''; ?>"
                   placeholder="Student Name" required>

            <label>NIC Number</label>
            <input type="text" name="nic" id="nicInput"
                   value="<?php echo $edit_data['nic'] ?? ''; ?>"
                   placeholder="NIC Number (max 12 characters)" required
                   maxlength="12"
                   oninput="checkNIC(this)">
            <div class="nic-counter" id="nicMsg"></div>

            <label>Email</label>
            <input type="email" name="email"
                   value="<?php echo $edit_data['email'] ?? ''; ?>"
                   placeholder="Email" required>

            <label>Course</label>
            <select name="course" required>
                <option value="">Select a Course</option>
                <option value="ICT"          <?php echo ($edit_data['course'] ?? '') === 'ICT'          ? 'selected' : ''; ?>>ICT</option>
                <option value="Automobile"   <?php echo ($edit_data['course'] ?? '') === 'Automobile'   ? 'selected' : ''; ?>>Automobile</option>
                <option value="Construction" <?php echo ($edit_data['course'] ?? '') === 'Construction' ? 'selected' : ''; ?>>Construction</option>
                <option value="Mechanical"   <?php echo ($edit_data['course'] ?? '') === 'Mechanical'   ? 'selected' : ''; ?>>Mechanical</option>
            </select>

            <label>Phone</label>
            <input type="text" name="phone"
                   value="<?php echo $edit_data['phone'] ?? ''; ?>"
                   placeholder="Phone Number (10 digits)" required>

            <label>Address</label>
            <input type="text" name="address"
                   value="<?php echo $edit_data['address'] ?? ''; ?>"
                   placeholder="Address" required>

            <label>Gender</label>
            <select name="gender" required>
                <option value="">Select Gender</option>
                <option value="Male"   <?php if(($edit_data['gender'] ?? '') == "Male")   echo "selected"; ?>>Male</option>
                <option value="Female" <?php if(($edit_data['gender'] ?? '') == "Female") echo "selected"; ?>>Female</option>
            </select>

            <?php if($edit_data){ ?>
                <button type="submit" name="update">💾 Update Student</button>
            <?php } else { ?>
                <button type="submit">➕ Add Student</button>
            <?php } ?>

        </form>
    </div>

    <!-- TABLE -->
    <div class="table-box">
        <h3>🎓 All Students</h3>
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
                <th>Action</th>
            </tr>
            <?php while($row = mysqli_fetch_assoc($result)){
                $gender_class = $row['gender'] == 'Male' ? 'pill-male' : 'pill-female';
            ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['name']; ?></td>
                <td><?php echo !empty($row['nic']) ? $row['nic'] : '<span style="color:#bdc3c7;">—</span>'; ?></td>
                <td><?php echo $row['email']; ?></td>
                <td><?php echo $row['course']; ?></td>
                <td><?php echo $row['phone']; ?></td>
                <td><?php echo $row['address']; ?></td>
                <td><span class="<?php echo $gender_class; ?>"><?php echo $row['gender']; ?></span></td>
                <td>
                    <a class="edit-btn" href="?page=add_student&edit=<?php echo $row['id']; ?>">✏️ Edit</a>
                    <a class="delete-btn" href="?page=add_student&delete=<?php echo $row['id']; ?>"
                       onclick="return confirm('Delete this student?')">🗑️ Delete</a>
                </td>
            </tr>
            <?php } ?>
        </table>
    </div>

</div>

<script>
function checkNIC(input){
    var val = input.value.trim();
    var msg = document.getElementById('nicMsg');
    var oldNIC = /^[0-9]{9}[VvXx]$/.test(val);   // exactly 10 chars: 9 digits + V/X
    var newNIC = /^[0-9]{12}$/.test(val);           // exactly 12 digits

    if(val.length === 0){
        msg.innerHTML = '<span style="color:#e74c3c;">❌ NIC is required!</span>';
    } else if(oldNIC){
        msg.innerHTML = '<span style="color:#27ae60;">✅ Valid Old NIC</span>';
    } else if(newNIC){
        msg.innerHTML = '<span style="color:#27ae60;">✅ Valid New NIC</span>';
    } else {
        // Show specific hint
        var last = val.slice(-1).toUpperCase();
        if(/^[0-9]+$/.test(val)){
            if(val.length < 12){
                msg.innerHTML = '<span style="color:#e74c3c;">❌ New NIC needs exactly 12 digits (you have ' + val.length + ')</span>';
            } else {
                msg.innerHTML = '<span style="color:#e74c3c;">❌ Invalid! Max 12 digits for New NIC</span>';
                input.value = val.substring(0, 12);
            }
        } else if(last === 'V' || last === 'X'){
            var digits = val.slice(0, -1);
            if(digits.length !== 9){
                msg.innerHTML = '<span style="color:#e74c3c;">❌ Old NIC needs exactly 9 digits + V/X (you have ' + digits.length + ' digits)</span>';
            } else {
                msg.innerHTML = '<span style="color:#e74c3c;">❌ Invalid character in NIC!</span>';
            }
        } else {
            msg.innerHTML = '<span style="color:#e74c3c;">❌ Invalid NIC! Use 123456789V or 200012345678</span>';
        }
    }
}

// Validate on blur (when leaving field)
document.addEventListener('DOMContentLoaded', function(){
    var nicInput = document.getElementById('nicInput');
    if(nicInput){
        // Show required msg initially
        nicInput.addEventListener('blur', function(){
            checkNIC(this);
        });
        // If edit mode — check on load
        if(nicInput.value.length > 0) checkNIC(nicInput);
    }
});


</script>