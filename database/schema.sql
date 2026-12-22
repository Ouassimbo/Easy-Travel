CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('traveller', 'admin') NOT NULL DEFAULT 'traveller',
    created_at DATETIME NOT NULL,
    UNIQUE KEY users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL,
    KEY attempts_email_ip (email, ip, attempted_at),
    KEY attempts_ip (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS flights (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    origin VARCHAR(80) NOT NULL,
    destination VARCHAR(80) NOT NULL,
    departs_at DATETIME NOT NULL,
    arrives_at DATETIME NOT NULL,
    price_cents INT UNSIGNED NOT NULL,
    seats_total SMALLINT UNSIGNED NOT NULL,
    seats_booked SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    KEY flights_search (origin, destination, departs_at),
    CONSTRAINT flights_times CHECK (arrives_at > departs_at),
    CONSTRAINT flights_capacity CHECK (seats_booked <= seats_total)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Card numbers are never stored: only the last four digits and the
-- reference returned by the payment gateway.
CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    reference CHAR(8) NOT NULL,
    idempotency_key CHAR(32) NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    flight_id INT UNSIGNED NOT NULL,
    passenger_name VARCHAR(80) NOT NULL,
    seats TINYINT UNSIGNED NOT NULL,
    total_cents INT UNSIGNED NOT NULL,
    status ENUM('confirmed', 'cancelled') NOT NULL DEFAULT 'confirmed',
    payment_reference VARCHAR(64) NOT NULL,
    card_last4 CHAR(4) NOT NULL,
    created_at DATETIME NOT NULL,
    cancelled_at DATETIME NULL,
    UNIQUE KEY bookings_reference (reference),
    UNIQUE KEY bookings_idempotency (user_id, idempotency_key),
    KEY bookings_flight (flight_id),
    CONSTRAINT bookings_user_fk FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT bookings_flight_fk FOREIGN KEY (flight_id) REFERENCES flights (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS trip_requests (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    destination VARCHAR(80) NOT NULL,
    guests TINYINT UNSIGNED NOT NULL,
    arrival_date DATE NOT NULL,
    leaving_date DATE NOT NULL,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
