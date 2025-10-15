<?php
require_once 'connection.php';

if (isset($_POST['submit'])) {
    $dropQuery = "DROP TABLE IF EXISTS wfsc_jury_votes";
    if ($conn->query($dropQuery) === TRUE) {
        echo "Old table dropped successfully.<br>";

        // Create the `test` table again
        $createQuery = "
            CREATE TABLE wfsc_jury_votes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                source_country VARCHAR(255),
                target_country VARCHAR(255),
                sent_points INT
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
        $fileSize = $_FILES['csvFile']['size'];
        $fileType = $_FILES['csvFile']['type'];
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);

        // Only allow CSV files
        if ($fileExtension === 'csv') {
            // Open the uploaded file for processing
            if (($handle = fopen($fileTmpPath, "r")) !== false) {
                // Skip the header row if necessary
                fgetcsv($handle, 1000, ",");

                // Loop through each row in the CSV
                while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                    // Extract the source country (Column B in the CSV)
                    $sourceCountry = trim($data[1]);

                    // Map each column in the spreadsheet to corresponding points
                    $pointsData = [
                        ['country' => trim($data[2]), 'points' => 12], // Column C - 12 points
                        ['country' => trim($data[3]), 'points' => 10], // Column D - 10 points
                        ['country' => trim($data[4]), 'points' => 8],  // Column E - 8 points
                        ['country' => trim($data[5]), 'points' => 7],  // Column F - 7 points
                        ['country' => trim($data[6]), 'points' => 6],  // Column G - 6 points
                        ['country' => trim($data[7]), 'points' => 5],  // Column H - 5 points
                        ['country' => trim($data[8]), 'points' => 4],  // Column I - 4 points
                        ['country' => trim($data[9]), 'points' => 3],  // Column J - 3 points
                        ['country' => trim($data[10]), 'points' => 2], // Column K - 2 points
                        ['country' => trim($data[11]), 'points' => 1], // Column L - 1 point
                    ];

                    // Loop through the target countries and insert data into the points table
                    foreach ($pointsData as $point) {
                        $targetCountry = $point['country'];
                        $sentPoints = $point['points'];

                        // Prepare your insert query for `source` and `country` as strings
                        $insertQuery = "
                            INSERT INTO wfsc_jury_votes (source_country, target_country, sent_points) 
                            VALUES ('$sourceCountry', '$targetCountry', $sentPoints)
                        ";
                        
                        // Execute the query
                        if ($conn->query($insertQuery) === TRUE) {
                            echo "Inserted $sentPoints points from $sourceCountry to $targetCountry successfully.<br>";
                        } else {
                            echo "Error inserting data: " . $conn->error . "<br>";
                        }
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
