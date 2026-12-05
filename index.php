<?php

require __DIR__ . '/database.php';

$bookings = [];
$loadError = '';

try {
    // Load the fields shown in the table, with the newest bookings first.
    $result = $conn->query(
        'SELECT id, first_name, last_name, room_number, check_in, check_out, status
         FROM bookings ORDER BY id DESC'
    );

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
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <?php
                            $guestName = $booking['first_name'] . ' ' . $booking['last_name'];

                            // Format the dates for the page without changing them in MySQL.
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
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>