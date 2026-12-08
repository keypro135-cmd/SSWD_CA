<?php

// Here we keep the lists and helper functions that the pages use

// Rooms and statuses for the dropdowns, we also check the form against them
const ROOMS = ['101', '102', '103', '201', '202', '204', '301', '305'];
const STATUSES = ['Confirmed', 'Checked in', 'Checked out', 'Cancelled'];

// Take a value from the form and cut the extra spaces
// If someone sends something that is not text, we return an empty string
function cleanText($value)
{
    if (!is_string($value)) {
        return '';
    }

    return trim($value);
}

// Check the name: not empty and no longer than 80 characters
// mb_ functions count letters, not bytes, so a name like "Éabha" is counted correctly
function isValidName($name)
{
    return $name !== ''
        && mb_check_encoding($name, 'UTF-8')
        && mb_strlen($name, 'UTF-8') <= 80;
}

// Check that the date really exists and looks like YYYY-MM-DD
function isValidDate($date)
{
    // A hidden zero character would crash createFromFormat(), so we reject it first
    if (str_contains($date, "\0")) {
        return false;
    }

    $value = DateTime::createFromFormat('Y-m-d', $date);

    // PHP turns 2026.02.30 into 2 March, so we compare it with what was typed
    // MySQL only works with years from 1000
    return $value !== false
        && $value->format('Y-m-d') === $date
        && $value->format('Y') >= 1000;
}

// Check every field of the booking and collect the error messages
// If the list is empty, the booking can be saved
function validateBooking($firstName, $lastName, $roomNumber, $checkIn, $checkOut, $status)
{
    $errors = [];

    if ($firstName === '') {
        $errors[] = 'First name is required.';
    } elseif (!isValidName($firstName)) {
        $errors[] = 'First name must be 80 characters or fewer.';
    }

    if ($lastName === '') {
        $errors[] = 'Last name is required.';
    } elseif (!isValidName($lastName)) {
        $errors[] = 'Last name must be 80 characters or fewer.';
    }

    // true means the value must match exactly
    if (!in_array($roomNumber, ROOMS, true)) {
        $errors[] = 'Please select a room from the list.';
    }

    if (!in_array($status, STATUSES, true)) {
        $errors[] = 'Please select a status from the list.';
    }

    if (!isValidDate($checkIn)) {
        $errors[] = 'Please enter a valid check-in date.';
    }

    if (!isValidDate($checkOut)) {
        $errors[] = 'Please enter a valid check-out date.';
    }

    // Check out must be after check in, dates in this format can be compared as text
    if (isValidDate($checkIn) && isValidDate($checkOut) && $checkOut <= $checkIn) {
        $errors[] = 'Check-out date must be later than check-in date.';
    }

    return $errors;
}

// Give back the booking id as a number, or false if the id is wrong
// We do not use (int) because it would turn "1abc" into 1
function getBookingId($value)
{
    $bookingId = filter_var($value, FILTER_VALIDATE_INT);

    // 2147483647 is the biggest number MySQL INT can keep
    if ($bookingId === false || $bookingId < 1 || $bookingId > 2147483647) {
        return false;
    }

    return $bookingId;
}

// Load one booking by id, we get null if it does not exist
function findBooking($conn, $bookingId)
{
    $stmt = $conn->prepare(
        'SELECT id, first_name, last_name, room_number, check_in, check_out, status
         FROM bookings WHERE id = ?'
    );
    $stmt->bind_param('i', $bookingId);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc();
}

// Check if the room is already booked for these dates
// $ignoreId is the booking we are editing, for a new booking it is 0
function isRoomTaken($conn, $roomNumber, $checkIn, $checkOut, $status, $ignoreId)
{
    // Cancelled and finished bookings do not take a room
    if ($status === 'Cancelled' || $status === 'Checked out') {
        return false;
    }

    // Two stays cross if each one starts before the other one ends
    // On the check out day another guest can already move in
    $stmt = $conn->prepare(
        "SELECT id FROM bookings
         WHERE room_number = ? AND id <> ?
           AND status IN ('Confirmed', 'Checked in')
           AND check_in < ? AND check_out > ?"
    );
    // The order matters: our check out goes with check_in, our check in goes with check_out
    $stmt->bind_param('iiss', $roomNumber, $ignoreId, $checkOut, $checkIn);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->num_rows > 0;
}

// Show the date in a nicer way, for example 10 Dec 2026
function formatDate($date)
{
    $value = new DateTime($date);

    return $value->format('d M Y');
}

// Show a simple error page with a link back, then stop the script
function showError($code, $message)
{
    http_response_code($code);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Error - Hotel Management</title>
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
            <p class="error-message" role="alert"><?php echo htmlspecialchars($message); ?></p>
            <a class="button button-secondary" href="index.php">Back to reservations</a>
        </section>
    </main>
</body>
</html>
    <?php
    exit;
}
