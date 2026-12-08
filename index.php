<?php

// This page shows the list of all bookings
// Connect to the database
require __DIR__ . '/database.php';

// Here we will keep the bookings and the error text
$bookings = [];
$loadError = '';

try {
    // Take the bookings from the database, newest first
    $result = $conn->query(
        'SELECT id, first_name, last_name, room_number, check_in, check_out, status
         FROM bookings ORDER BY id DESC'
    );

    // Put every row into the array
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
} catch (mysqli_sql_exception $exception) {
    http_response_code(500);
    $loadError = 'The bookings could not be loaded. Check that sql/createDBV1.sql was imported.';
}

// We have the data, so close the connection
$conn->close();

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

            <?php // Show an error, an empty message or the table ?>
            <?php if ($loadError !== ''): ?>
                <p role="alert"><?php echo htmlspecialchars($loadError); ?></p>
            <?php elseif (count($bookings) === 0): ?>
                <p>No bookings found.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Booking Ref</th>
                            <th>Guest</th>
                            <th>Room</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php // One row for each booking ?>
                        <?php foreach ($bookings as $booking): ?>
                            <?php
                            $guestName = $booking['first_name'] . ' ' . $booking['last_name'];

                            // Make the dates look nicer, in MySQL they stay the same
                            $arrival = new DateTime($booking['check_in']);
                            $departure = new DateTime($booking['check_out']);
                            ?>
                            <tr>
                                <td><?php echo (int) $booking['id']; ?></td>
                                <td><?php echo htmlspecialchars($guestName); ?></td>
                                <td><?php echo (int) $booking['room_number']; ?></td>
                                <td><?php echo $arrival->format('d M Y'); ?></td>
                                <td><?php echo $departure->format('d M Y'); ?></td>
                                <td><?php echo htmlspecialchars($booking['status']); ?></td>
                                <?php // Edit and Delete buttons send the booking id to their pages ?>
                                <td class="actions">
                                    <a class="button button-secondary"
                                       href="edit.php?id=<?php echo (int) $booking['id']; ?>">Edit</a>
                                    <a class="button button-danger"
                                       href="delete.php?id=<?php echo (int) $booking['id']; ?>">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>