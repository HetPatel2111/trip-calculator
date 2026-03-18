CREATE DATABASE trip_calculator;
USE trip_calculator;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL
);

CREATE TABLE trips (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    currency VARCHAR(10) NOT NULL,
    trip_code VARCHAR(10) UNIQUE NOT NULL,
    created_by INT,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE trip_participants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    trip_id INT,
    user_id INT,
    FOREIGN KEY (trip_id) REFERENCES trips(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    trip_id INT,
    amount DECIMAL(10,2) NOT NULL,
    summary VARCHAR(255) NOT NULL,
    created_by INT,
    FOREIGN KEY (trip_id) REFERENCES trips(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE transaction_splits (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id INT,
    user_id INT,
    amount DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);