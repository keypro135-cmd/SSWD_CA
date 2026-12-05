<?php

// Open the database connection before loading bookings.
require __DIR__ . '/database.php';

$bookings = [];
$loadError = '';


try {
    // Show the most recently added bookings first.
    $result = $conn->query(
        'SELECT id, first_name, last_name, room_number
         FROM bookings ORDER BY id DESC'
    );

    // Keep each row in an array so the page can display it below.
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
} catch (mysqli_sql_exception $exception) {
    http_response_code(500);
    $loadError = 'The bookings could not be loaded. Check that sql/createDBV1.sql was imported.';
}

$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reservations - Hotel Management</title>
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
            <div class="panel-title">
                <h2>Reservations</h2>
            </div>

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
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <?php
                            // Join the two name fields for the Guest column.
                            $guestName = $booking['first_name'] . ' ' . $booking['last_name'];
                            ?>
                            <tr>
                                <td><?php echo (int) $booking['id']; ?></td>
                                <td><?php echo htmlspecialchars($guestName); ?></td>
                                <td><?php echo (int) $booking['room_number']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>