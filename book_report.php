<?php
include "db.php";

$query = "
SELECT 
books.book_name,
books.price,
books.quantity,

COUNT(issued_books.id) AS borrow_count,

(books.quantity - COUNT(issued_books.id)) AS available

FROM books

LEFT JOIN issued_books 
ON books.id = issued_books.book_id 
AND issued_books.status='Not Returned'

GROUP BY books.id
";

$result = mysqli_query($conn, $query);
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap');

.main-box {
    display: flex;
    justify-content: center;
    margin-top: 40px;
    font-family: 'Poppins', Arial, sans-serif;
}

/* ── TABLE BOX ── */
.table-box {
    width: 85%;
    background: white;
    padding: 32px 36px;
    border-radius: 14px;
    box-shadow: 0 6px 28px rgba(0,0,0,0.13);
    border-top: 4px solid #2c3e50;
}

.table-box h2 {
    text-align: center;
    color: #2c3e50;
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 24px;
    padding-bottom: 14px;
    border-bottom: 2px solid #f0f0f0;
    letter-spacing: 0.5px;
}

/* ── TABLE ── */
table {
    width: 100%;
    border-collapse: collapse;
}

table th {
    background: #2c3e50;
    color: white;
    padding: 13px 16px;
    text-align: center;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.2px;
    text-transform: uppercase;
}

table th:first-child { border-radius: 8px 0 0 0; }
table th:last-child  { border-radius: 0 8px 0 0; }

table td {
    padding: 13px 16px;
    text-align: center;
    font-size: 13px;
    font-weight: 500;
    color: #2c3e50;
    border-bottom: 1px solid #f0f0f0;
}

table tr:last-child td { border-bottom: none; }

table tr:nth-child(even) td { background: #fafafa; }

table tr:hover td { background: #f0fdf8; }

/* ── STATUS PILLS ── */
.pill {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 20px;
}

.pill-available { background: #eafaf1; color: #104124; }
.pill-borrowed  { background: #fef9e7; color: #f39c12; }
.pill-zero      { background: #fdedec; color: #e74c3c; }
</style>

<div class="main-box">
    <div class="table-box">

        <h2>📋 Book Report</h2>

        <table>
            <tr>
                <th>Book Name</th>
                <th>Price</th>
                <th>Total Books</th>
                <th>Available</th>
                <th>Borrowed</th>
            </tr>

            <?php while($row = mysqli_fetch_assoc($result)){ 
                $available = $row['available'];
                $borrowed  = $row['borrow_count'];

                // pill color logic
                if($available <= 0){
                    $avail_class = 'pill pill-zero';
                } else {
                    $avail_class = 'pill pill-available';
                }

                $borrow_class = $borrowed > 0 ? 'pill pill-borrowed' : 'pill pill-available';
            ?>
            <tr>
                <td><?php echo $row['book_name']; ?></td>
                <td>₹<?php echo $row['price']; ?></td>
                <td><?php echo $row['quantity']; ?></td>
                <td><span class="<?php echo $avail_class; ?>"><?php echo $available; ?></span></td>
                <td><span class="<?php echo $borrow_class; ?>"><?php echo $borrowed; ?></span></td>
            </tr>
            <?php } ?>
        </table>

    </div>
</div>