<?php

// This page creates a new booking
// First we show an empty form, after submit we check it and save it

// Connect our helper functions and the database
require __DIR__ . '/functions.php';
require __DIR__ . '/database.php';

// Empty values for the form when the page opens
$firstName = '';
$lastName = '';
$roomNumber = '';
$checkIn = '';
$checkOut = '';
$status = 'Confirmed';
$errors = [];

// This part works only after the Save button was pressed
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
            // First make sure the room is free for these dates
            if (isRoomTaken($conn, $roomNumber, $checkIn, $checkOut, $status, 0)) {
                $errors[] = 'This room is already booked for these dates. Choose another room or other dates.';
            } else {
                // Add the booking, the ? marks protect us from SQL injection
                $stmt = $conn->prepare(
                    'INSERT INTO bookings (first_name, last_name, room_number, check_in, check_out, status)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                // ssisss means: text, text, number, text, text, text
                $stmt->bind_param('ssisss', $firstName, $lastName, $roomNumber, $checkIn, $checkOut, $status);
                $stmt->execute();

                // Go back to the list, so a page refresh does not save the booking twice
                header('Location: index.php');
                exit;
            }
        } catch (mysqli_sql_exception $error) {
            // Write the real error to the log and show the user a simple message
            error_log($error->getMessage());
            http_response_code(500);
            $errors[] = 'The booking could not be saved. Please try again.';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Booking - Hotel Management</title>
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
            <h2>New Booking</h2>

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

            <?php // The booking form, we send it with POST and keep the typed values after an error ?>
            <form method="post" action="add.php">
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
