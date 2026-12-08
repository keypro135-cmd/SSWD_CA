<?php

// This page deletes a booking
// First we ask to confirm, and only after the button we really delete it

// Connect our helper functions and the database
require __DIR__ . '/functions.php';
require __DIR__ . '/database.php';

// Check if the Delete button was already pressed
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

// Take the booking id, first from the URL and after submit from the hidden field
$rawId = $isPost ? ($_POST['id'] ?? '') : ($_GET['id'] ?? '');
$bookingId = getBookingId($rawId);

// Stop if the id is wrong
if ($bookingId === false) {
    showError(400, 'Invalid booking reference.');
}

try {
    // Find the booking first
    $booking = findBooking($conn, $bookingId);

    // Stop if there is no booking with this id
    if ($booking === null) {
        showError(404, 'Booking not found.');
    }

    // The button was pressed, so delete only the booking with this id
    if ($isPost) {
        $stmt = $conn->prepare('DELETE FROM bookings WHERE id = ?');
        $stmt->bind_param('i', $bookingId);
        $stmt->execute();

        // Go back to the list
        header('Location: index.php');
        exit;
    }
} catch (mysqli_sql_exception $error) {
    // Write the real error to the log and show the user a simple message
    error_log($error->getMessage());
    showError(500, 'The request could not be completed.');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delete Booking - Hotel Management</title>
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
            <h2>Delete Booking #<?php echo $bookingId; ?>?</h2>
            <p>This permanently removes the booking below.</p>

            <?php // Show which booking we are going to delete ?>
            <dl>
                <dt>Guest</dt>
                <dd><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></dd>
                <dt>Room</dt>
                <dd><?php echo $booking['room_number']; ?></dd>
                <dt>Check-in</dt>
                <dd><?php echo formatDate($booking['check_in']); ?></dd>
                <dt>Check-out</dt>
                <dd><?php echo formatDate($booking['check_out']); ?></dd>
                <dt>Status</dt>
                <dd><?php echo htmlspecialchars($booking['status']); ?></dd>
            </dl>

            <?php // We delete with POST, so just opening a link cannot delete anything ?>
            <form method="post" action="delete.php">
                <input type="hidden" name="id" value="<?php echo $bookingId; ?>">
                <div class="form-buttons">
                    <a class="button button-secondary" href="index.php">Cancel</a>
                    <button class="button button-danger" type="submit">Delete Booking</button>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
