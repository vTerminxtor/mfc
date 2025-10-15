<?php
    session_start(); // Start the session to manage clicked countries
    require_once "connection.php";

    // Reset all current points to 0 at the beginning
    $resetQuery = "UPDATE country SET current_points = 0";
    $conn->query($resetQuery);

    // Clear the session for clicked countries
    if (isset($_SESSION['clicked_countries'])) {
        unset($_SESSION['clicked_countries']); // Reset clicked buttons
    }

    // Ensure that clicked_countries is always an array before using it
    if (!isset($_SESSION['clicked_countries'])) {
        $_SESSION['clicked_countries'] = []; // Initialize it as an empty array if not set
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
    <style>
        body {
            font-family: "Kallisto", sans-serif;
            margin: 0;
            padding: 0;
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background-color: #f4f4f4;
            background-image: url(images/bg.png);
            background-repeat: no-repeat;
            background-size: cover;
        }

        form {
            font-family: "Kallisto", sans-serif;
            display: flex;
            justify-content: space-around;
            align-items: center;
            width: 100%;
            max-width: 600px;
            background-color: #852367;
            padding: 20px;
            margin: 10px 0;
            border: #ec2a7e 2px solid;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        form label {
            font-family: "Kallisto", sans-serif;
            margin-right: 10px;
        }

        input[type="submit"], button {
            font-family: "Kallisto", sans-serif;
            padding: 10px 20px;
            background-color: #3ac0b7;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            opacity: 1;
        }

        input[type="submit"]:hover, button:hover {
            opacity: .9;
        }

        input[type="file"] {
            padding: 10px;
        }
    </style>
</head>
<body>
    <form method="post">
        <input type="submit" value="Jury Votes" name="jury">
        <input type="submit" value="Public Votes" name="public">
        <?php
        if (isset($_POST['jury'])) {
            header('Location: jury.php');
            die();
        } 
        if (isset($_POST['public'])) {
            header('Location: public.php');
            die();
        }
        
        ?>
    </form>

    <form action="jury_import.php" method="post" enctype="multipart/form-data">
        <label for="csvFile">Upload Jury CSV File:</label>
        <input type="file" name="csvFile" id="csvFile" accept=".csv" required>
        <br><br>
        <button type="submit" name="submit">Upload and Process Jury CSV</button>
    </form> <br><br>

    <form action="public_import.php" method="post" enctype="multipart/form-data">
        <label for="csvFile">Upload Public CSV File:</label>
        <input type="file" name="csvFile" id="csvFile" accept=".csv" required>
        <br><br>
        <button type="submit" name="submit">Upload and Process Public CSV</button>
    </form>
</body>
</html>
