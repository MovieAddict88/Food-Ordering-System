<?php
require_once('../config/config.php');
require_once('../includes/database.php');

$sql = "SELECT * FROM products";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Food Ordering System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <h1>Food Ordering System</h1>
    </header>

    <main>
        <h2>Welcome to our Food Ordering System</h2>
        <p>Browse our menu and place your order online.</p>

        <div class="products">
            <?php
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    echo "<div class='product'>";
                    echo "<h3>" . $row['name'] . "</h3>";
                    echo "<p>" . $row['description'] . "</p>";
                    echo "<p>Price: $" . $row['price'] . "</p>";
                    echo "</div>";
                }
            } else {
                echo "No products found.";
            }
            ?>
        </div>
    </main>

    <footer>
        <p>&copy; 2023 Food Ordering System</p>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>
