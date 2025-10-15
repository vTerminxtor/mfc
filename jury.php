<?php
session_start();
require_once "connection.php"; // Database connection

// Initialize clicked countries session if not set
if (!isset($_SESSION['clicked_countries'])) {
    $_SESSION['clicked_countries'] = [];
}

// Initialize the countries that received points for the gradient
if (!isset($_SESSION['countries_with_points'])) {
    $_SESSION['countries_with_points'] = [];
}

// Handle "Public" votes button
if (isset($_POST['public'])) {
    $_SESSION['clicked_countries'] = [];
    $_SESSION['countries_with_points'] = [];
    header('Location: public.php');
    die();
}

// Handle "Back" button
if (isset($_POST['back'])) {
    // Restore the points to the state just before the last vote
    if (isset($_SESSION['previous_points']) && !empty($_SESSION['clicked_countries'])) {
        $lastClickedCountry = array_pop($_SESSION['clicked_countries']); // Get the last clicked country

        // Restore points for the countries voted by the last clicked country
        if (isset($_SESSION['previous_points'][$lastClickedCountry])) {
            foreach ($_SESSION['previous_points'][$lastClickedCountry] as $countryName => $previousPoints) {
                // Restore each country's points to the previous value
                $restoreQuery = "UPDATE country 
                                 SET current_points = $previousPoints 
                                 WHERE country_name = '$countryName'";
                $conn->query($restoreQuery);
            }
            // Remove the stored previous points for the last clicked country
            unset($_SESSION['previous_points'][$lastClickedCountry]);
        }
    }

    // Redirect back to the same page to reflect the changes
    $_SESSION['countries_with_points'] = []; // Clear the points history for the gradient effect
    header('Location: ' . $_SERVER['PHP_SELF']);
    die();
}

// Handle "Reset" button
if (isset($_POST['reset'])) {
    // Reset all current points to 0
    $resetQuery = "UPDATE country SET current_points = 0";
    $conn->query($resetQuery);

    // Clear session variables for clicked countries, previous points, and countries with points
    unset($_SESSION['clicked_countries']);
    unset($_SESSION['previous_points']);
    $_SESSION['countries_with_points'] = [];

    // Redirect back to refresh the page
    header('Location: ' . $_SERVER['PHP_SELF']);
    die();
}

// Array to store points sent to each country by the clicked country
$countryNewPoints = [];

// Handle voting when a country is clicked
if (isset($_POST['source'])) {
    $selectedSource = $_POST['source'];
    if (!in_array($selectedSource, $_SESSION['clicked_countries'])) {
        $_SESSION['clicked_countries'][] = $selectedSource;

        if (!isset($_SESSION['previous_points'])) {
            $_SESSION['previous_points'] = [];
        }

        $q = "SELECT SUBSTRING_INDEX(target_country, ' - ', 1) AS target_country_clean, sent_points 
              FROM wfsc_jury_votes
              WHERE source_country = '$selectedSource'
              AND source_country != SUBSTRING_INDEX(target_country, ' - ', 1)
              ORDER BY sent_points DESC";
        $result = $conn->query($q);

        // Store current points before updating for the clicked country
        if ($result->num_rows > 0) {
            $_SESSION['previous_points'][$selectedSource] = []; // Initialize the array for the clicked country
            $_SESSION['countries_with_points'] = []; // Clear the previous list of countries that received points

            while ($row = $result->fetch_assoc()) {
                $receivingCountry = $row['target_country_clean'];
                $sentPoints = $row['sent_points'];

                // Store the current points before updating
                $currentPointsQuery = "SELECT current_points FROM country WHERE country_name = '$receivingCountry'";
                $currentPointsResult = $conn->query($currentPointsQuery);
                if ($currentPointsResult->num_rows > 0) {
                    $currentPointsRow = $currentPointsResult->fetch_assoc();
                    $_SESSION['previous_points'][$selectedSource][$receivingCountry] = $currentPointsRow['current_points'];
                }

                // Store the points each country received
                $countryNewPoints[$receivingCountry] = $sentPoints;

                // Add the country to the list of countries that received points for gradient effect
                $_SESSION['countries_with_points'][] = $receivingCountry;

                // Update the current points for the receiving country
                $updateQuery = "UPDATE country 
                                SET current_points = current_points + $sentPoints, country_points = current_points + $sentPoints
                                WHERE country_name = '$receivingCountry'";
                $conn->query($updateQuery);
            }
        }
    }
}

// Query to retrieve all countries, flags, and points
$query = "SELECT country_name, country_flag, current_points FROM country ORDER BY current_points DESC, country_name";
$result = $conn->query($query);

// Separate countries into two columns
$countries = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $countries[] = $row;
    }
}

$midPoint = ceil(count($countries) / 2);
$leftColumn = array_slice($countries, 0, $midPoint);
$rightColumn = array_slice($countries, $midPoint);

// Get the name of the country sending votes (the last clicked country)
$countrySendingVotes = end($_SESSION['clicked_countries']);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jury</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="leaderboard">
        <div class="column">
            

            <?php
            // Display the countries with their flags, points, and clickable names
            foreach ($leftColumn as $row) {
                $countryName = $row['country_name'];
                $countryFlag = $row['country_flag'];
                $currentPoints = $row['current_points'];

                // Check if the name should be disabled
                $disabledClass = in_array($countryName, $_SESSION['clicked_countries']) ? 'disabled' : '';

                // Determine if the country received points from the last click
                $newPoints = isset($countryNewPoints[$countryName]) ? $countryNewPoints[$countryName] : 0;

                // Check if this country should get the twelve-points class if it received 12 points
                if ($newPoints == 12) {
                    $class = 'twelve-points';
                } else {
                    // Check if this country should have the gradient based on session data
                    $class = in_array($countryName, $_SESSION['countries_with_points']) ? 'new-points-gradient' : 'country-row';
                }

                // Create the new points display logic
                $newPointsDisplay = $newPoints > 0 ? $newPoints : ''; // Only show new points if greater than 0

                echo "<div class='{$class} main' data-country='{$countryName}'>
                        <div class='country'>
                            <img src='images/{$countryName}.png' alt='{$countryName} Flag'>
                            <form method='post' class='vote-form'>
                                <button type='submit' name='source' value='{$countryName}' class='country-name {$disabledClass}'>
                                    {$countryName}
                                </button>
                            </form>
                        </div>
                        <div class='new-points'>{$newPointsDisplay}</div>
                        <div class='points'>{$currentPoints}</div>
                    </div>";
            }

            ?>
            <div class="button-shelf">
                <p class="jury">JURY POINTS</p>
            </div>
        </div>

        <div class="column">
            

            <?php
                // Display the countries with their flags, points, and clickable names
                foreach ($rightColumn as $row) {
                    $countryName = $row['country_name'];
                    $countryFlag = $row['country_flag'];
                    $currentPoints = $row['current_points'];

                    // Check if the name should be disabled
                    $disabledClass = in_array($countryName, $_SESSION['clicked_countries']) ? 'disabled' : '';

                    // Determine if the country received points from the last click
                    $newPoints = isset($countryNewPoints[$countryName]) ? $countryNewPoints[$countryName] : 0;

                    // Check if this country should get the twelve-points class if it received 12 points
                    if ($newPoints == 12) {
                        $class = 'twelve-points';
                    } else {
                        // Check if this country should have the gradient based on session data
                        $class = in_array($countryName, $_SESSION['countries_with_points']) ? 'new-points-gradient' : 'country-row';
                    }

                    // Create the new points display logic
                    $newPointsDisplay = $newPoints > 0 ? $newPoints : ''; // Only show new points if greater than 0

                    echo "<div class='{$class} main' data-country='{$countryName}'>
                            <div class='country'>
                                <img src='images/{$countryName}.png' alt='{$countryName} Flag'>
                                <form method='post' class='vote-form'>
                                    <button type='submit' name='source' value='{$countryName}' class='country-name {$disabledClass}'>
                                        {$countryName}
                                    </button>
                                </form>
                            </div>
                            <div class='new-points'>{$newPointsDisplay}</div>
                            <div class='points'>{$currentPoints}</div>
                        </div>";
                }

            ?>
            <div class="button-shelf">
                <button class="button" id="updateClassesButton">
                    <?php echo $countrySendingVotes ?: "Select a country"; ?>
                </button>
                <!-- Form for "Back", "Reset", and "Public" buttons -->
                <form method="post">
                    <button type="submit" name="back" class="Icons"><img src="images/Icons/keyboard_return.png" /></button>
                    <button type="submit" name="reset" class="Icons"><img src="images/Icons/Refresh ccw.png" /></button>
                    <button type="submit" name="public" class="Icons"><img src="images/Icons/letter-p.png" /></button>
                </form>
            </div>
        </div>
    </div>
    

    <script>
        document.getElementById('updateClassesButton').addEventListener('click', function() {
            // Get the button element
            var button = document.getElementById('updateClassesButton');

            // Get all elements with 'new-points-gradient' or 'twelve-points' class
            var pointsElements = document.querySelectorAll('.new-points-gradient, .twelve-points');
            
            // Loop through all the selected elements and change their class to 'country-row'
            pointsElements.forEach(function(element) {
                if (element) {
                    // Remove 'new-points-gradient' and 'twelve-points', add 'country-row'
                    element.classList.remove('new-points-gradient', 'twelve-points');
                    element.classList.add('country-row');

                    // Smooth transition for the gradient
                    element.style.transition = 'background-color 0.5s ease-in-out';

                    // Add the after effect with opacity transition
                    var pseudoElement = window.getComputedStyle(element, ':after');
                    element.classList.add('country-row');
                    
                    // Find the child element with the 'new-points' class and hide it smoothly
                    var newPointsDiv = element.querySelector('.new-points');
                    // Fade out the new-points div
                    if (newPointsDiv) {
                        newPointsDiv.style.opacity = 0;
                        newPointsDiv.style.transition = 'opacity 0.5s ease-in-out';

                        // Remove the new-points div after the transition ends
                        newPointsDiv.addEventListener('transitionend', function() {
                            newPointsDiv.style.display = 'none';
                        });
                    }
                }
            });

            // Hide the updateClassesButton after it's clicked
            button.style.visibility = 'hidden';
        });

        function capturePositions() {
            const countries = document.querySelectorAll('.main');
            const positions = {};

            countries.forEach(country => {
                const rect = country.getBoundingClientRect();
                positions[country.dataset.country] = {
                    x: rect.left,
                    y: rect.top
                };
            });

            sessionStorage.setItem('countryPositions', JSON.stringify(positions));
        }

        document.querySelectorAll('.vote-form').forEach(form => {
            form.addEventListener('submit', () => {
                capturePositions();
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            const previousPositions = JSON.parse(sessionStorage.getItem('countryPositions'));

            if (previousPositions) {
                const countries = document.querySelectorAll('.main');

                countries.forEach(country => {
                    const countryName = country.dataset.country;
                    const oldPosition = previousPositions[countryName];

                    if (oldPosition) {
                        const rect = country.getBoundingClientRect();
                        const deltaX = oldPosition.x - rect.left;
                        const deltaY = oldPosition.y - rect.top;

                        country.style.transform = `translate(${deltaX}px, ${deltaY}px)`;
                        console.log(`Animating ${countryName}: deltaX=${deltaX}, deltaY=${deltaY}`);

                        let ht = window.getComputedStyle(country, null).getPropertyValue("transform");
                        console.log(ht);

                        //country.getBoundingClientRect();

                        country.style.transition = 'transform 1s ease';
                        country.style.transform = ''; 

                        ht = window.getComputedStyle(country, null).getPropertyValue("transform");
                        console.log(ht);
                    }
                });

                sessionStorage.removeItem('countryPositions');
            }
        });


    </script>


</body>

</html>

