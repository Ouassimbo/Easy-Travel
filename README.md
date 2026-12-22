# Easy Travel

Flight booking website in plain PHP and MySQL: search flights, book seats, pay with a test card and get a printable ticket. Agencies manage flights, bookings and trip requests from an admin area.

![Search results](docs/search.png)

> This is a demonstration project. Flights are fictional and payments are simulated.

## Features

- Search by city, date and number of travellers, sorted by time or price
- Accounts, booking, printable ticket and cancellation
- Admin area: sales figures, bookings, trip requests, and adding, editing or deleting flights
- Plain-text login and sign-up endpoints for an Android client (`api/login.php`, `api/register.php`)

## Run it

You need PHP 8.1 or later with `pdo_mysql` and `mbstring`, and MySQL 8 or MariaDB 10.4 or later. XAMPP provides all of this.

```bash
cp .env.example .env        # then set your database user and password
php bin/setup.php           # creates the database, tables and demo flights
php -S localhost:8000 -t public
```

Open <http://localhost:8000>. At checkout, use card `4242 4242 4242 4242` with any future date and any 3 digits. Card `4000 0000 0000 0002` is always declined.

To open the admin area, sign up on the website, then run:

```bash
php bin/make-admin.php you@example.com
```

## Tests

```bash
composer install
composer test
```

The tests use a separate database, `easy_travel_test`, which they empty on each run.

## How it works

| Folder | Content |
|---|---|
| `public/` | Pages, styles and images. The only folder the web server should expose |
| `src/` | Business rules: accounts, flights, bookings, payment |
| `templates/` | Shared page parts |
| `database/`, `bin/` | Schema and command-line tools |
| `tests/` | Unit and database tests |

Some decisions worth knowing:

- **No overselling.** Booking locks the flight row until the transaction ends. A test starts eight processes at once for three seats and expects exactly three bookings.
- **No double charge.** Each checkout form carries a unique key, so sending it twice returns the first booking.
- **Exact prices.** Amounts are stored as whole cents, never as floats.
- **No card data.** Only the last four digits are kept. The sandbox gateway refuses anything that is not a known test card.
- **Accounts.** Passwords are hashed with bcrypt, forms are protected against CSRF, and five failed logins block further tries from that address for 15 minutes.

## Known limits

- Payment runs inside the database transaction. That is fine for the sandbox, but a real provider needs a "pending" booking confirmed by a webhook.
- All times are shown in Morocco time instead of each airport's local time.
- No email is sent for bookings or password resets.

## License

The code is under the [MIT License](LICENSE). Photos and videos in `public/images/` are not covered by it and keep their own licenses.
