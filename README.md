# Hotel Booking Management System

A small local web application for recording and managing fictional hotel
bookings. Built with PHP, MySQL, HTML and CSS.

## Features

- View all bookings, newest first.
- Create and edit bookings.
- Delete a booking after confirmation.
- Search by guest name or room number.
- See the number of nights for each booking.
- Form validation on the server.
- A room cannot be booked twice for the same nights.

## Requirements

- PHP 8.0 or newer with the mysqli and mbstring extensions
- MySQL (or MariaDB, which comes with XAMPP)
- A web browser

## Setup on Windows

1. Install [XAMPP](https://www.apachefriends.org/) with PHP 8.0 or newer.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open http://localhost/phpmyadmin, choose **Import**, select
   `sql/createDBV1.sql` and run it.
4. Copy `config.example.php`, name the copy `config.php` and set the
   default XAMPP values:

   ```php
   $dbUser = 'root';
   $dbPassword = '';
   ```

5. Open Command Prompt in the project folder and start the PHP server:

   ```
   C:\xampp\php\php.exe -S localhost:8000
   ```

6. Open http://localhost:8000 in a browser.

## Setup on macOS

1. Install [Homebrew](https://brew.sh/), then install PHP and MySQL:

   ```
   brew install php mysql
   ```

2. Start MySQL:

   ```
   brew services start mysql
   ```

3. In Terminal, go to the project folder and create the database:

   ```
   mysql -u root < sql/createDBV1.sql
   ```

   If your MySQL user has a password, add `-p` after `root`.

4. Copy the example settings, then enter your MySQL user and password in
   `config.php` (a new Homebrew install uses `root` with an empty password):

   ```
   cp config.example.php config.php
   ```

5. Start the PHP server:

   ```
   php -S localhost:8000
   ```

6. Open http://localhost:8000 in a browser.

To stop the PHP server, press Ctrl+C.

## Files

| File | Purpose |
|---|---|
| `index.php` | List of bookings and search |
| `add.php` | New booking |
| `edit.php` | Edit a booking |
| `delete.php` | Delete a booking |
| `functions.php` | Shared validation and helper functions |
| `database.php` | MySQL connection |
| `config.example.php` | Example connection settings |
| `style.css` | Page styles |
| `sql/createDBV1.sql` | Database and table |

## Testing

Tested on macOS with PHP 8.5 and a local MySQL server:

- A valid booking is saved and shown in the list.
- Empty names, unknown rooms and impossible dates are rejected.
- Check-out must be later than check-in.
- A taken room cannot be booked again for the same dates.
- Editing changes only the selected booking.
- Wrong or missing booking numbers show an error.
- A booking is deleted only after confirmation.
- Search works by first name, last name, full name and room number.
- A stay from 31 December to 1 January counts as 1 night.

The project was also tested on Windows by other users of the repository.

## Limitations

- For local use only.
- No user accounts or login.
- The list of rooms is fixed in the code.
