<?php
// Simple automated installation script for the food ordering system

if (file_exists('config/config.php')) {
    die("The application is already installed. To reinstall, please delete the 'config/config.php' file.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = $_POST['db_host'];
    $db_username = $_POST['db_username'];
    $db_password = $_POST['db_password'];
    $db_name = $_POST['db_name'];
    $db_file = 'database/database.sql';

    // Connect to the MySQL server
    $conn = new mysqli($db_host, $db_username, $db_password);

    // Check for connection errors
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Create the database
    $sql = "CREATE DATABASE IF NOT EXISTS $db_name";
    if ($conn->query($sql) === TRUE) {
        echo "Database created successfully.<br>";
    } else {
        die("Error creating database: " . $conn->error);
    }

    // Select the database
    $conn->select_db($db_name);

    // Read the SQL file
    $sql = file_get_contents($db_file);

    // Execute the SQL queries
    if ($conn->multi_query($sql)) {
        // Clear the results of the multi_query
        while ($conn->next_result()) {
            if ($res = $conn->store_result()) {
                $res->free();
            }
        }
        echo "Database tables created successfully.<br>";
    } else {
        die("Error creating tables: " . $conn->error);
    }

    // Create the configuration file
    $config_content = "<?php
// Database configuration
define('DB_HOST', '$db_host');
define('DB_USERNAME', '$db_username');
define('DB_PASSWORD', '$db_password');
define('DB_NAME', '$db_name');
?>";

    if (!file_exists('config')) {
        mkdir('config', 0777, true);
    }

    file_put_contents('config/config.php', $config_content);

    echo "Installation complete. Please delete the 'install.php' file for security reasons.";

    $conn->close();
} else {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Install Food Ordering System</title>
</head>
<body>
    <h2>Food Ordering System Installer</h2>
    <form action="install.php" method="post">
        <label for="db_host">Database Host:</label><br>
        <input type="text" id="db_host" name="db_host" value="localhost" required><br><br>

        <label for="db_username">Database Username:</label><br>
        <input type="text" id="db_username" name="db_username" value="root" required><br><br>

        <label for="db_password">Database Password:</label><br>
        <input type="password" id="db_password" name="db_password"><br><br>

        <label for="db_name">Database Name:</label><br>
        <input type="text" id="db_name" name="db_name" value="food_ordering_system" required><br><br>

        <input type="submit" value="Install">
    </form>
</body>
</html>
<?php
}
?>
