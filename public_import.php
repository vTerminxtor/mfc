<?php
require_once 'connection.php';

if (isset($_POST['submit'])) {
    // Drop the `wfsc_public_votes` table if it exists, and recreate it
    $dropQuery = "DROP TABLE IF EXISTS wfsc_public_votes";
    if ($conn->query($dropQuery) === TRUE) {
        echo "Old table dropped successfully.<br>";

        // Create the `wfsc_public_votes` table again
        $createQuery = "
            CREATE TABLE wfsc_public_votes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                timestamp VARCHAR(100),
                country VARCHAR(255)
            )
        ";
        if ($conn->query($createQuery) === TRUE) {
            echo "New table created successfully.<br>";
        } else {
            echo "Error creating table: " . $conn->error . "<br>";
        }
    } else {
        echo "Error dropping table: " . $conn->error . "<br>";
    }

    // Check if a file was uploaded
    if (isset($_FILES['csvFile']) && $_FILES['csvFile']['error'] === 0) {
        $fileTmpPath = $_FILES['csvFile']['tmp_name']; // Temporary file path
        $fileName = $_FILES['csvFile']['name'];
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);

        // Only allow CSV files
        if ($fileExtension === 'csv') {
            // Open the uploaded file for processing
            if (($handle = fopen($fileTmpPath, "r")) !== false) {
                // Skip the header row if necessary
                fgetcsv($handle, 1000, ",");

                // Loop through each row in the CSV
                while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                    // Extract timestamp (Column A) and country (Column B)
                    $timestamp = trim($data[0]);
                    $country = trim($data[1]);

                    // Prepare your insert query for timestamp and country
                    $insertQuery = "
                        INSERT INTO wfsc_public_votes (timestamp, country) 
                        VALUES ('$timestamp', '$country')
                    ";
                    
                    // Execute the query
                    if ($conn->query($insertQuery) === TRUE) {
                        echo "Inserted vote from $country at $timestamp successfully.<br>";
                    } else {
                        echo "Error inserting data: " . $conn->error . "<br>";
                    }
                }

                // Close the file
                fclose($handle);

                echo "Data import finished.";
            } else {
                echo "Error opening the file.";
            }
        } else {
            echo "Please upload a valid CSV file.";
        }
    } else {
        echo "No file was uploaded, or there was an error uploading the file.";
    }
}
?>
