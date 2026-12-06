<?php

// Use these lists in the form and when checking the submitted values.
$rooms = ['101', '102', '103', '201', '202', '204', '301', '305'];
$statuses = ['Confirmed', 'Checked in', 'Checked out', 'Cancelled'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read the six fields sent by the form.
    $firstName = isset($_POST['first_name']) && is_string($_POST['first_name'])
        ? trim($_POST['first_name']) : '';
    $lastName = isset($_POST['last_name']) && is_string($_POST['last_name'])
        ? trim($_POST['last_name']) : '';
    $roomNumber = isset($_POST['room_number']) && is_string($_POST['room_number'])
        ? $_POST['room_number'] : '';
    $status = isset($_POST['status']) && is_string($_POST['status'])
        ? $_POST['status'] : '';
    $checkIn = isset($_POST['check_in']) && is_string($_POST['check_in'])
        ? $_POST['check_in'] : '';
    $checkOut = isset($_POST['check_out']) && is_string($_POST['check_out'])
        ? $_POST['check_out'] : '';

    // MySQL allows up to 80 characters in each name field.
    if ($firstName === '') {
        $errors[] = 'First name is required.';
    } elseif (!mb_check_encoding($firstName, 'UTF-8') || mb_strlen($firstName, 'UTF-8') > 80) {
        $errors[] = 'Enter a valid first name of up to 80 characters.';
    }

    if ($lastName === '') {
        $errors[] = 'Last name is required.';
    } elseif (!mb_check_encoding($lastName, 'UTF-8') || mb_strlen($lastName, 'UTF-8') > 80) {
        $errors[] = 'Enter a valid last name of up to 80 characters.';
    }

    if (!in_array($roomNumber, $rooms, true)) {
        $errors[] = 'Please select a room from the list.';
    }

    if (!in_array($status, $statuses, true)) {
        $errors[] = 'Please select a status from the list.';
    }

    // Check the format before asking DateTime to read each date.
    $arrival = false;
    if (preg_match('/^[1-9]\d{3}-\d{2}-\d{2}\z/', $checkIn)) {
        $arrival = DateTime::createFromFormat('!Y-m-d', $checkIn);
    }

    $departure = false;
    if (preg_match('/^[1-9]\d{3}-\d{2}-\d{2}\z/', $checkOut)) {
        $departure = DateTime::createFromFormat('!Y-m-d', $checkOut);
    }

    // DateTime can roll an invalid date into the next month.
    // Compare each parsed date with the original input to catch that.
    if ($arrival === false || $arrival->format('Y-m-d') !== $checkIn) {
        $errors[] = 'Please enter a valid check-in date.';
        $arrival = false;
    }

    if ($departure === false || $departure->format('Y-m-d') !== $checkOut) {
        $errors[] = 'Please enter a valid check-out date.';
        $departure = false;
    }

    if ($arrival !== false && $departure !== false && $departure <= $arrival) {
        $errors[] = 'Check-out date must be later than check-in date.';
    }

    if (count($errors) === 0) {
        require __DIR__ . '/database.php';

        try {
            // The placeholders keep the form values separate from the SQL.
            $stmt = $conn->prepare(
                'INSERT INTO bookings (first_name, last_name, room_number, check_in, check_out, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $roomValue = (int) $roomNumber;
            $stmt->bind_param('ssisss', $firstName, $lastName, $roomValue, $checkIn, $checkOut, $status);
            $stmt->execute();
            $stmt->close();
            $conn->close();

            // Return to the list so refreshing the browser does not submit the form again.
            header('Location: index.php', true, 303);
            exit;
        } catch (mysqli_sql_exception $exception) {
            http_response_code(500);
            $errors[] = 'The booking could not be saved. Please try again.';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<link rel="stylesheet" href="style.css">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Booking - Hotel Management</title>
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

            <?php if (count($errors) > 0): ?>
                <ul role="alert">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="post" action="add.php">
                <div class="form-grid">
                    <div class="form-field">
                        <label for="first_name">First name</label>
                        <input type="text" id="first_name" name="first_name" maxlength="80" required>
                    </div>

                    <div class="form-field">
                        <label for="last_name">Last name</label>
                        <input type="text" id="last_name" name="last_name" maxlength="80" required>
                    </div>

                    <div class="form-field">
                        <label for="room_number">Room number</label>
                        <select id="room_number" name="room_number" required>
                            <option value="">Select room</option>
                            <?php foreach ($rooms as $room): ?>
                                <option value="<?php echo htmlspecialchars($room); ?>">
                                    <?php echo htmlspecialchars($room); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <?php foreach ($statuses as $option): ?>
                                <option value="<?php echo htmlspecialchars($option); ?>">
                                    <?php echo htmlspecialchars($option); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="check_in">Check-in date</label>
                        <input type="date" id="check_in" name="check_in" required>
                    </div>

                    <div class="form-field">
                        <label for="check_out">Check-out date</label>
                        <input type="date" id="check_out" name="check_out" required>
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