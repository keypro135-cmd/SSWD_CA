<?php

// This page shows the list of bookings and the search

// Connect our helper functions and the database
require __DIR__ . '/functions.php';
require __DIR__ . '/database.php';

// Take the search text from the URL, for example index.php?search=John
$search = cleanText($_GET['search'] ?? '');
// Here we will keep the bookings
$bookings = [];

// Get the bookings from the database
try {
    if ($search === '') {
        // Nothing was searched, so show all bookings, newest first
        $result = $conn->query(
            'SELECT id, first_name, last_name, room_number, check_in, check_out, status
             FROM bookings ORDER BY id DESC'
        );
    } else {
        // % means any text, so we search for the words anywhere in the name
        // addcslashes() makes % and _ typed by the user work as normal characters
        $pattern = '%' . addcslashes($search, '\\%_') . '%';

        // Search by room only if the text is a number, there is no room 0
        $roomSearch = 0;
        if (ctype_digit($search) && strlen($search) <= 9) {
            $roomSearch = (int) $search;
        }

        // Look in the first name, last name, full name and room number
        $stmt = $conn->prepare(
            "SELECT id, first_name, last_name, room_number, check_in, check_out, status
             FROM bookings
             WHERE first_name LIKE ?
                OR last_name LIKE ?
                OR CONCAT(first_name, ' ', last_name) LIKE ?
                OR room_number = ?
             ORDER BY id DESC"
        );
        // sssi means: three texts and one number
        $stmt->bind_param('sssi', $pattern, $pattern, $pattern, $roomSearch);
        $stmt->execute();
        $result = $stmt->get_result();
    }

    // Put every row into the array
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
} catch (mysqli_sql_exception $error) {
    // Write the real error to the log and show the user a simple message
    error_log($error->getMessage());
    showError(500, 'The bookings could not be loaded. Check that sql/createDBV1.sql was imported.');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reservations - Hotel Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="page-header">
        <div class="container">
            <h1>Hotel Management</h1>
            <p>Reservation Management System</p>
        </div>
    </header>

    <main class="container">
        <section class="panel">
            <?php // Title and the button that opens the new booking form ?>
            <div class="panel-title">
                <h2>Reservations</h2>
                <a class="button" href="add.php">+ New Booking</a>
            </div>

            <?php // Search form, it uses GET because it only reads data ?>
            <form class="search-form" method="get" action="index.php">
                <label for="search">Search guest or room</label>
                <input type="text" id="search" name="search" maxlength="161"
                       value="<?php echo htmlspecialchars($search); ?>">
                <button class="button" type="submit">Search</button>
                <a class="button button-secondary" href="index.php">Clear</a>
            </form>

            <?php // Show a message if nothing was found, if not show the table ?>
            <?php if (count($bookings) === 0): ?>
                <p>No bookings found.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Booking Ref</th>
                                <th>Guest</th>
                                <th>Room</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Nights</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php // One row for each booking ?>
                            <?php foreach ($bookings as $booking): ?>
                                <?php
                                $guestName = $booking['first_name'] . ' ' . $booking['last_name'];

                                // Count the nights from the two dates, we do not save them in the database
                                $arrival = new DateTime($booking['check_in']);
                                $departure = new DateTime($booking['check_out']);
                                $difference = $arrival->diff($departure);
                                $numberOfNights = $difference->days;
                                ?>
                                <tr>
                                    <td><?php echo $booking['id']; ?></td>
                                    <?php // htmlspecialchars() shows the typed text as plain text, not as HTML ?>
                                    <td class="guest-name"><?php echo htmlspecialchars($guestName); ?></td>
                                    <td><?php echo $booking['room_number']; ?></td>
                                    <td><?php echo formatDate($booking['check_in']); ?></td>
                                    <td><?php echo formatDate($booking['check_out']); ?></td>
                                    <td><?php echo $numberOfNights; ?></td>
                                    <td><span class="status"><?php echo htmlspecialchars($booking['status']); ?></span></td>
                                    <?php // Edit and Delete buttons send the booking id to their pages ?>
                                    <td class="actions">
                                        <a class="button button-secondary"
                                           href="edit.php?id=<?php echo $booking['id']; ?>">Edit</a>
                                        <a class="button button-danger"
                                           href="delete.php?id=<?php echo $booking['id']; ?>">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
