<?php

// This page changes an existing booking
// First we show the form with the saved data, after submit we check it and update it

// Connect our helper functions and the database
require __DIR__ . '/functions.php';
require __DIR__ . '/database.php';

// Check if the form was already submitted
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

// Take the booking id, first from the URL and after submit from the hidden field
$rawId = $isPost ? ($_POST['id'] ?? '') : ($_GET['id'] ?? '');
$bookingId = getBookingId($rawId);

// Stop if the id is wrong
if ($bookingId === false) {
    showError(400, 'Invalid booking reference.');
}

// Load this booking from the database
try {
    $booking = findBooking($conn, $bookingId);
} catch (mysqli_sql_exception $error) {
    error_log($error->getMessage());
    showError(500, 'The booking could not be loaded.');
}

// Stop if there is no booking with this id
if ($booking === null) {
    showError(404, 'Booking not found.');
}

// Put the saved values into the form
$firstName = $booking['first_name'];
$lastName = $booking['last_name'];
$roomNumber = (string) $booking['room_number']; // as text, because ROOMS keeps text
$checkIn = $booking['check_in'];
$checkOut = $booking['check_out'];
$status = $booking['status'];
$errors = [];

// After Save we use the new values from the form
if ($isPost) {
    // Take the six fields from the form
    $firstName = cleanText($_POST['first_name'] ?? '');
    $lastName = cleanText($_POST['last_name'] ?? '');
    $roomNumber = cleanText($_POST['room_number'] ?? '');
    $checkIn = cleanText($_POST['check_in'] ?? '');
    $checkOut = cleanText($_POST['check_out'] ?? '');
    $status = cleanText($_POST['status'] ?? '');

    // Check all the fields
    $errors = validateBooking($firstName, $lastName, $roomNumber, $checkIn, $checkOut, $status);

    // Save only if there are no errors
    if (count($errors) === 0) {
        try {
            // Make sure the room is free, this booking itself does not count
            if (isRoomTaken($conn, $roomNumber, $checkIn, $checkOut, $status, $bookingId)) {
                $errors[] = 'This room is already booked for these dates. Choose another room or other dates.';
            } else {
                // Update only the booking with this id
                $stmt = $conn->prepare(
                    'UPDATE bookings SET first_name = ?, last_name = ?, room_number = ?,
                     check_in = ?, check_out = ?, status = ? WHERE id = ?'
                );
                // ssisssi means: the six fields and the id number at the end
                $stmt->bind_param('ssisssi', $firstName, $lastName, $roomNumber, $checkIn, $checkOut, $status, $bookingId);
                $stmt->execute();

                // Go back to the list
                header('Location: index.php');
                exit;
            }
        } catch (mysqli_sql_exception $error) {
            // Write the real error to the log and show the user a simple message
            error_log($error->getMessage());
            http_response_code(500);
            $errors[] = 'The changes could not be saved. Please try again.';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Booking - Hotel Management</title>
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
            <h2>Edit Booking #<?php echo $bookingId; ?></h2>

            <?php // Show the errors if something is wrong ?>
            <?php if (count($errors) > 0): ?>
                <div class="error-message" role="alert">
                    <p>Please correct the following:</p>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="edit.php">
                <?php // Hidden field, so after Save we know which booking to update ?>
                <input type="hidden" name="id" value="<?php echo $bookingId; ?>">

                <div class="form-grid">
                    <div class="form-field">
                        <label for="first_name">First name</label>
                        <input type="text" id="first_name" name="first_name" maxlength="80" required
                               value="<?php echo htmlspecialchars($firstName); ?>">
                    </div>

                    <div class="form-field">
                        <label for="last_name">Last name</label>
                        <input type="text" id="last_name" name="last_name" maxlength="80" required
                               value="<?php echo htmlspecialchars($lastName); ?>">
                    </div>

                    <div class="form-field">
                        <label for="room_number">Room number</label>
                        <select id="room_number" name="room_number" required>
                            <option value="">Select room</option>
                            <?php foreach (ROOMS as $room): ?>
                                <option value="<?php echo htmlspecialchars($room); ?>"
                                    <?php echo $roomNumber === $room ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($room); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <?php foreach (STATUSES as $option): ?>
                                <option value="<?php echo htmlspecialchars($option); ?>"
                                    <?php echo $status === $option ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($option); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="check_in">Check-in date</label>
                        <input type="date" id="check_in" name="check_in" required
                               value="<?php echo htmlspecialchars($checkIn); ?>">
                    </div>

                    <div class="form-field">
                        <label for="check_out">Check-out date</label>
                        <input type="date" id="check_out" name="check_out" required
                               value="<?php echo htmlspecialchars($checkOut); ?>">
                    </div>
                </div>

                <div class="form-buttons">
                    <a class="button button-secondary" href="index.php">Cancel</a>
                    <button class="button" type="submit">Save Booking</button>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
