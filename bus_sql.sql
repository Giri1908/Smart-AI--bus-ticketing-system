-- DROP existing tables if they exist
DROP TABLE IF EXISTS wallet_transactions;
DROP TABLE IF EXISTS fare_predictions;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS stops;
DROP TABLE IF EXISTS routes;
DROP TABLE IF EXISTS users;

-- USERS TABLE (with login support)
CREATE TABLE users (
    unique_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE,
    email VARCHAR(100) UNIQUE,
    mobile VARCHAR(10) UNIQUE,
    wallet_balance DECIMAL(10,2) DEFAULT 0.00,
    password_hash VARCHAR(255),
    role ENUM('admin', 'traveler') DEFAULT 'traveler',
    CHECK (CHAR_LENGTH(mobile) = 10)
);
ALTER TABLE users AUTO_INCREMENT = 1000;


-- ROUTES TABLE
CREATE TABLE routes (
    route_id INT PRIMARY KEY AUTO_INCREMENT,
    source VARCHAR(100),
    destination VARCHAR(100),
    distance_km DECIMAL(5,2),
    route_name VARCHAR(100),
    total_stops INT
);

-- Insert 410FA route
INSERT INTO routes (route_id, source, destination, distance_km, route_name, total_stops)
VALUES (410, 'Banashankari Bus Station', 'Yeshwanthpura Ttmc', 18.50, '410FA - Banashankari to Yeshwanthpur', 28);

-- STOPS TABLE
CREATE TABLE stops (
    stop_id INT AUTO_INCREMENT PRIMARY KEY,
    route_id INT,
    stop_name VARCHAR(255),
    stop_order INT,
    km_from_start DECIMAL(5,2),
    FOREIGN KEY (route_id) REFERENCES routes(route_id)
);

-- Insert stops for 410FA
INSERT INTO stops (route_id, stop_name, stop_order) VALUES
(410, 'Banashankari Bus Station', 1),
(410, 'Yarab Nagara', 2),
(410, 'Kadirenahalli Cross', 3),
(410, 'Kadirenahalli Park', 4),
(410, 'Devegowda Petrol Bunk', 5),
(410, 'Kamakya Talkies', 6),
(410, 'Kathriguppe', 7),
(410, 'Janatha Bazar', 8),
(410, 'Jn of Hosakerehalli Cross', 9),
(410, 'Hosakerehalli Petrol Bunk', 10),
(410, 'Pes College', 11),
(410, 'Veerabhadranagar', 12),
(410, 'Jn of Nayandahalli', 13),
(410, 'Nayandahalli Railway Gate', 14),
(410, 'Nagarabhavi Circle', 15),
(410, 'Vinayakanagar 12th Cross', 16),
(410, 'Malagala', 17),
(410, 'Summanahalli', 18),
(410, 'Depot-31 Gate Sumanahalli', 19),
(410, 'Lourdhubhai Kalyana Mantapa', 20),
(410, 'Laggere', 21),
(410, 'Kanteerava Studio', 22),
(410, 'Reliance Petrol Bunk', 23),
(410, 'Goragunte Palya', 24),
(410, 'Mei Guragunte Palya', 25),
(410, 'Ypr Rmc', 26),
(410, 'Govardhan Talkies', 27),
(410, 'Yeshwanthpura Ttmc', 28);

-- Update km_from_start for each stop
UPDATE stops SET km_from_start = 0.0 WHERE stop_name = 'Banashankari Bus Station';
UPDATE stops SET km_from_start = 0.8 WHERE stop_name = 'Yarab Nagara';
UPDATE stops SET km_from_start = 1.5 WHERE stop_name = 'Kadirenahalli Cross';
UPDATE stops SET km_from_start = 2.1 WHERE stop_name = 'Kadirenahalli Park';
UPDATE stops SET km_from_start = 2.7 WHERE stop_name = 'Devegowda Petrol Bunk';
UPDATE stops SET km_from_start = 3.3 WHERE stop_name = 'Kamakya Talkies';
UPDATE stops SET km_from_start = 3.9 WHERE stop_name = 'Kathriguppe';
UPDATE stops SET km_from_start = 4.5 WHERE stop_name = 'Janatha Bazar';
UPDATE stops SET km_from_start = 5.2 WHERE stop_name = 'Jn of Hosakerehalli Cross';
UPDATE stops SET km_from_start = 5.8 WHERE stop_name = 'Hosakerehalli Petrol Bunk';
UPDATE stops SET km_from_start = 6.5 WHERE stop_name = 'Pes College';
UPDATE stops SET km_from_start = 7.2 WHERE stop_name = 'Veerabhadranagar';
UPDATE stops SET km_from_start = 7.9 WHERE stop_name = 'Jn of Nayandahalli';
UPDATE stops SET km_from_start = 8.6 WHERE stop_name = 'Nayandahalli Railway Gate';
UPDATE stops SET km_from_start = 9.3 WHERE stop_name = 'Nagarabhavi Circle';
UPDATE stops SET km_from_start = 10.0 WHERE stop_name = 'Vinayakanagar 12th Cross';
UPDATE stops SET km_from_start = 10.7 WHERE stop_name = 'Malagala';
UPDATE stops SET km_from_start = 11.4 WHERE stop_name = 'Summanahalli';
UPDATE stops SET km_from_start = 12.1 WHERE stop_name = 'Depot-31 Gate Sumanahalli';
UPDATE stops SET km_from_start = 12.8 WHERE stop_name = 'Lourdhubhai Kalyana Mantapa';
UPDATE stops SET km_from_start = 13.5 WHERE stop_name = 'Laggere';
UPDATE stops SET km_from_start = 14.2 WHERE stop_name = 'Kanteerava Studio';
UPDATE stops SET km_from_start = 14.9 WHERE stop_name = 'Reliance Petrol Bunk';
UPDATE stops SET km_from_start = 15.6 WHERE stop_name = 'Goragunte Palya';
UPDATE stops SET km_from_start = 16.3 WHERE stop_name = 'Mei Guragunte Palya';
UPDATE stops SET km_from_start = 17.0 WHERE stop_name = 'Ypr Rmc';
UPDATE stops SET km_from_start = 17.7 WHERE stop_name = 'Govardhan Talkies';
UPDATE stops SET km_from_start = 18.5 WHERE stop_name = 'Yeshwanthpura Ttmc';

-- TICKETS TABLE (with group booking support)
CREATE TABLE tickets (
    ticket_id INT PRIMARY KEY AUTO_INCREMENT,
    unique_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    mobile VARCHAR(10) NOT NULL,
    wallet_snapshot DECIMAL(10,2) NOT NULL,
    route_id INT NOT NULL,
    source VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    fare DECIMAL(10,2) NOT NULL, -- total fare for all tickets
    ticket_count INT NOT NULL DEFAULT 1 CHECK (ticket_count BETWEEN 1 AND 10),
    qr_code TEXT NOT NULL,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('active', 'completed') DEFAULT 'active',
    FOREIGN KEY (unique_id) REFERENCES users(unique_id),
    FOREIGN KEY (route_id) REFERENCES routes(route_id)
);

-- FARE PREDICTIONS TABLE
CREATE TABLE fare_predictions (
    prediction_id INT PRIMARY KEY AUTO_INCREMENT,
    route_id INT,
    predicted_fare DECIMAL(10,2),
    model_used VARCHAR(50),
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (route_id) REFERENCES routes(route_id)
);

-- WALLET TRANSACTIONS TABLE
CREATE TABLE wallet_transactions (
    transaction_id INT PRIMARY KEY AUTO_INCREMENT,
    unique_id INT,
    amount DECIMAL(10,2),
    transaction_type ENUM('debit', 'credit'),
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (unique_id) REFERENCES users(unique_id)
);
-- REPORT: Active Ticket Summary per User
SELECT u.name, u.wallet_balance,
       t.source, t.destination, t.timestamp,
       SUM(t.ticket_count) AS ticket_count
FROM tickets t
JOIN users u ON t.unique_id = u.unique_id
WHERE t.status = 'active'
GROUP BY u.name, u.wallet_balance, t.source, t.destination, t.timestamp
ORDER BY t.timestamp DESC;