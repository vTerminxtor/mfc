<?php
session_start();
require_once "connection.php"; // Database connection

// Initialize clicked countries and previous points session if not set
if (!isset($_SESSION['clicked_countries'])) {
    $_SESSION['clicked_countries'] = [];
}
if (!isset($_SESSION['previous_points'])) {
    $_SESSION['previous_points'] = [];
}

// Initialize the countries that received points for the gradient
if (!isset($_SESSION['countries_with_points'])) {
    $_SESSION['countries_with_points'] = [];
}

// Initialize session to store the last clicked country for gradient management
if (!isset($_SESSION['last_country'])) {
    $_SESSION['last_country'] = null;
}

// Handle Jury votes
if (isset($_POST['jury'])) {
    $_SESSION['clicked_countries'] = [];
    $_SESSION['countries_with_points'] = [];
    header('Location: jury.php');
    die();
}

// Handle "Reset" button
if (isset($_POST['reset'])) {
    // Reset all current points to 0
    $resetQuery = "UPDATE country SET current_points = 0";
    $conn->query($resetQuery);

    // Clear session variables for clicked countries and previous points
    unset($_SESSION['clicked_countries']);
    unset($_SESSION['previous_points']);
    unset($_SESSION['last_country']);
    $_SESSION['countries_with_points'] = [];

    // Redirect back to refresh the page
    header('Location: ' . $_SERVER['PHP_SELF']);
    die();
}

// Back Button Logic
if (isset($_POST['back'])) {
    // Check if there are clicked countries
    if (!empty($_SESSION['clicked_countries'])) {
        // Get the last clicked country
        $lastClickedCountry = array_pop($_SESSION['clicked_countries']);
        $previousPoints = array_pop($_SESSION['previous_points']);

        // Revert the points in the database for the last clicked country
        $revertPointsQuery = "
            UPDATE country 
            SET current_points = $previousPoints 
            WHERE country_name = '$lastClickedCountry'
        ";
        $conn->query($revertPointsQuery);

        // Reset the last clicked country's class to 'country-row'
        $_SESSION['last_country'] = null; // Store the last country to reset class later
        // Clear the countries with points except for the last clicked
        $countriesPoints = array_pop($_SESSION['countries_with_points']); // Clear the points history for the gradient effect
    }
    

}

// Handle Finish step button
if (isset($_POST['finish'])) {
    // Ensure that there is a last clicked country
    if ($_SESSION['last_country'] !== null) {
        // Move the last clicked country to the clicked countries list
        $_SESSION['clicked_countries'][] = $_SESSION['last_country'];
        
        // Remove the last country from session (so no country has the new-points-gradient class)
        $_SESSION['last_country'] = null;
    }

    // Redirect back to the same page to refresh the updated class
    header('Location: ' . $_SERVER['PHP_SELF']);
    die();
}




// Step 1: Query to count the number of public votes (appearances) for each country
$q = "
    SELECT 
        TRIM(SUBSTRING_INDEX(country, ' - ', 1)) as country_name, 
        COUNT(*) as vote_count 
    FROM wfsc_public_votes
    GROUP BY country_name
";
$result = $conn->query($q);

// Step 2: Loop through the result and update the `public_votes` column in the `countries` table
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $country = $row['country_name'];  // Extracted country name
        $voteCount = $row['vote_count'];  // Number of votes

        // Update the public_votes in the countries table
        $updateQuery = "
            UPDATE country 
            SET public_votes = $voteCount 
            WHERE country_name = '$country'
        ";
        $conn->query($updateQuery);
    }
}

// Step 1: Calculate the number of countries
$q = "SELECT COUNT(*) as total_countries FROM country";
$result = $conn->query($q);
$row = $result->fetch_assoc();
$number_of_countries = $row['total_countries'];

// Step 2: Calculate the total number of public votes (total rows in wfsc_public_votes)
$q = "SELECT COUNT(*) as total_votes FROM wfsc_public_votes";
$result = $conn->query($q);
$row = $result->fetch_assoc();
$total_public_votes = $row['total_votes'];

// Step 3: Calculate the public points for each country based on the formula
$q = "
    SELECT 
        TRIM(SUBSTRING_INDEX(country, ' - ', 1)) as country_name, 
        COUNT(*) as public_votes 
    FROM wfsc_public_votes
    GROUP BY country_name
";
$result = $conn->query($q);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $country = $row['country_name'];
        $public_votes = $row['public_votes'];

        // Calculate public points using the formula
        $public_points = $number_of_countries * 58 * $public_votes / $total_public_votes;
        

        //echo "$country: $public_points<br>";

        // Update the public_points in the countries table
        $updateQuery = "
            UPDATE country 
            SET public_points = $public_points 
            WHERE country_name = '$country'
        ";
        $conn->query($updateQuery);
    }
}

// Update the public_points in the countries table for countries with 0 public_points
$updateQuery = "
UPDATE country 
SET public_points = 1 
WHERE public_points = 0
";
$conn->query($updateQuery);


// Array to store points that clicked country gave to other countries
$countryNewPoints = [];

// Handle clicking on a new country (updating points)
if (isset($_POST['source'])) {
    $selectedCountry = $_POST['source'];

    // Store the clicked country in session
    if (!in_array($selectedCountry, $_SESSION['clicked_countries'])) {
        // If there's a last country and it's not the same as the selected one, manage the classes
        if ($_SESSION['last_country'] !== null && $_SESSION['last_country'] !== $selectedCountry) {
            $_SESSION['countries_with_points'][] = $_SESSION['last_country']; // Move the previous country to finished-voting
        }

        // Store the clicked country
        $_SESSION['clicked_countries'][] = $selectedCountry; // Add to session

        if (!isset($_SESSION['previous_points'])) {
            $_SESSION['previous_points'] = [];
        }

        // Fetch current and public points
        $q = "
            SELECT current_points, public_points 
            FROM country 
            WHERE country_name = '$selectedCountry'
        ";
        $result = $conn->query($q);

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $currentPoints = $row['current_points'];
            $publicPoints = $row['public_points'];

            // Store current points before updating (for "Back" functionality)
            $_SESSION['previous_points'][] = $currentPoints;

            // Calculate the new points
            $newCurrentPoints = $currentPoints + $publicPoints;
            $countryNewPoints[$selectedCountry] = $publicPoints;

            // Update the country with new points
            $updatePointsQuery = "
                UPDATE country 
                SET current_points = $newCurrentPoints
                WHERE country_name = '$selectedCountry'
            ";
            $conn->query($updatePointsQuery);

            // Set the new clicked country as last clicked
            $_SESSION['last_country'] = $selectedCountry;

            // Add the current country to the gradient list
            $_SESSION['countries_with_points'][] = $selectedCountry;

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
    <title>Public</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="leaderboard">
        <div class="column">

        <?php $classes = []; // Array to hold class names for each country ;
        //echo var_dump($_SESSION['clicked_countries']);
        //echo var_dump($_SESSION['last_country']);
        //echo var_dump($_SESSION['countries_with_points']);?>
        <?php 
            // Display the countries with their flags, points, and clickable names
            foreach ($leftColumn as $row) {
                $countryName = $row['country_name'];
                $countryFlag = $row['country_flag'];
                $currentPoints = $row['current_points'];
            
                // Check if the name should be disabled
                $disabledClass = in_array($countryName, $_SESSION['clicked_countries']) ? 'disabled' : '';
            
                // Default class assignment
                $class = 'country-row'; // Default class for unclicked countries
            
                // If there is a last clicked country, update the classes accordingly
                if ($_SESSION['last_country'] === $countryName) {
                    $class = 'new-points-gradient'; // Last clicked country
                } elseif (in_array($countryName, $_SESSION['clicked_countries'])) {
                    $class = 'finished-voting'; // Previously highlighted countries
                }
            
                // Store class in the array
                $classes[$countryName] = $class;
            
                // Determine if the country received points from the last click
                $newPoints = isset($countryNewPoints[$countryName]) ? $countryNewPoints[$countryName] : 1;
            
                // Show new points only if the country is the last clicked country
                $newPointsDisplay = ($_SESSION['last_country'] === $countryName) ? $newPoints : ''; 

            
                echo "<div class='{$class}' data-country='{$countryName}'>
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
                <p class="jury">PUBLIC POINTS</p>
            </div>
        </div>
        <div class="column">
            <?php
                foreach ($rightColumn as $row) {
                    $countryName = $row['country_name'];
                    $countryFlag = $row['country_flag'];
                    $currentPoints = $row['current_points'];
                
                    // Check if the name should be disabled
                    $disabledClass = in_array($countryName, $_SESSION['clicked_countries']) ? 'disabled' : '';
                
                    // Default class assignment
                    $class = 'country-row'; // Default class for unclicked countries
                
                    // If there is a last clicked country, update the classes accordingly
                    if ($_SESSION['last_country'] === $countryName) {
                        $class = 'new-points-gradient'; // Last clicked country
                    } elseif (in_array($countryName, $_SESSION['countries_with_points'])) {
                        $class = 'finished-voting'; // Previously highlighted countries
                    }
                
                    // Store class in the array
                    $classes[$countryName] = $class;
                
                    // Determine if the country received points from the last click
                    $newPoints = isset($countryNewPoints[$countryName]) ? $countryNewPoints[$countryName] : 0;
                
                    // Show new points only if the country is the last clicked country
                    $newPointsDisplay = ($_SESSION['last_country'] === $countryName) ? $newPoints : ''; 
                
                    echo "<div class='{$class}' data-country='{$countryName}'>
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
                <button class="button" id="finishStepButton">
                    <?php echo $countrySendingVotes ?: "Select a country"; ?>
                </button>
                <form method="post">
                    <button type="submit" name="back" class="Icons"><img src="images/Icons/keyboard_return.png" /></button>
                    <button type="submit" name="reset" class="Icons"><img src="images/Icons/Refresh ccw.png" /></button>
                    <button type="submit" name="jury" class="Icons"><img src="images/Icons/letter-j.png" /></button>
                </form>
            </div>
        </div>
    </div>
    

    <script>
        document.getElementById('finishStepButton').addEventListener('click', function() {
            // Get the button element
            var button = document.getElementById('finishStepButton');

            // Get the last clicked country
            var lastClickedCountry = "<?php echo $_SESSION['last_country']; ?>";

            if (lastClickedCountry) {
                // Select the corresponding country div by data attribute
                var countryDiv = document.querySelector('[data-country="' + lastClickedCountry + '"]');
                var newPointsDiv = countryDiv.querySelector('.new-points');

                if (countryDiv) {
                    // Smoothly transition the class from new-points-gradient to finished-voting
                    countryDiv.classList.remove('new-points-gradient');
                    countryDiv.classList.add('finished-voting');

                    // Smooth transition for the gradient
                    countryDiv.style.transition = 'background-color 0.5s ease-in-out';

                    // Add the after effect with opacity transition
                    var pseudoElement = window.getComputedStyle(countryDiv, ':after');
                    countryDiv.classList.add('finished-voting');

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

                // Hide the finishStepButton after it's clicked
                button.style.visibility = 'hidden';

                // Reset the last clicked country in the session
                <?php $_SESSION['last_country'] = null; ?>
            }
        });

        function capturePositions() {
            const countries = document.querySelectorAll('.country-row, .finished-voting, .new-points-gradient');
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
            form.addEventListener('submit', capturePositions);
        });

        document.addEventListener('DOMContentLoaded', function() {
            const previousPositions = JSON.parse(sessionStorage.getItem('countryPositions'));

            if (previousPositions) {
                const countries = document.querySelectorAll('.country-row, .finished-voting, .new-points-gradient');

                countries.forEach(country => {
                    const countryName = country.dataset.country;
                    const oldPosition = previousPositions[countryName];

                    if (oldPosition) {
                        const rect = country.getBoundingClientRect();
                        const deltaX = oldPosition.x - rect.left;
                        const deltaY = oldPosition.y - rect.top;

                        country.style.transform = `translate(${deltaX}px, ${deltaY}px)`;

                        country.getBoundingClientRect();

                        country.style.transition = 'transform 1s ease';
                        country.style.transform = '';
                    }
                });

                sessionStorage.removeItem('countryPositions');
            }
        });
    </script>



</body>
</html>
