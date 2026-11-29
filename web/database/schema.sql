-- Dominion database
-- Load it in XAMPP's shell or phpMyAdmin:  mysql -u root < schema.sql
-- Then add the demo data:                  mysql -u root dominion < seed.sql
--
-- Only the SQL from the "SQL Fundamentals" lecture is used here:
-- CREATE DATABASE, USE, CREATE TABLE, INT, VARCHAR, PRIMARY KEY,
-- AUTO_INCREMENT, UNIQUE, NOT NULL and DEFAULT.

CREATE DATABASE IF NOT EXISTS dominion;
USE dominion;

-- Running this file again starts from empty tables.
-- (The first four names are tables from an older version of this project.)
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS game_tickets;
DROP TABLE IF EXISTS game_players;
DROP TABLE IF EXISTS games;
DROP TABLE IF EXISTS users;

-- One row per account. Written by the PHP site.
CREATE TABLE users (
    user_id       INT PRIMARY KEY AUTO_INCREMENT,
    username      VARCHAR(20)  UNIQUE NOT NULL,
    email         VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,              -- from password_hash(), never the real password
    display_name  VARCHAR(50)  NOT NULL DEFAULT '',
    role          VARCHAR(20)  NOT NULL DEFAULT 'member', -- member, moderator or admin
    created_at    DATETIME     DEFAULT CURRENT_TIMESTAMP  -- filled in automatically
);

-- One row per match. Written by the Node game server, searched by the PHP site.
CREATE TABLE games (
    game_id         INT PRIMARY KEY AUTO_INCREMENT,
    name            VARCHAR(60) NOT NULL,
    host_user_id    INT NULL,                         -- NULL when a guest is hosting
    host_name       VARCHAR(50) NOT NULL,             -- username or "Guest N"
    status          VARCHAR(20) NOT NULL DEFAULT 'lobby', -- lobby, running or finished
    max_players     INT NOT NULL DEFAULT 8,
    current_players INT NOT NULL DEFAULT 0,
    map_cols        INT NULL,
    map_rows        INT NULL,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    started_at      DATETIME NULL,
    ended_at        DATETIME NULL
);

-- Which registered players took part in which match. Written by the Node game server.
-- Guests are only counted in games.current_players.
CREATE TABLE game_players (
    id        INT PRIMARY KEY AUTO_INCREMENT,
    game_id   INT NOT NULL,
    user_id   INT NOT NULL,
    result    VARCHAR(20) NOT NULL DEFAULT 'playing', -- playing, won, lost or left
    joined_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Single-use tickets that carry a logged-in player from the PHP site to the game server.
-- PHP inserts a row when you press Play; Node marks it used when you connect.
CREATE TABLE game_tickets (
    token      VARCHAR(64) PRIMARY KEY,  -- 64 random hex characters
    user_id    INT NOT NULL,
    game_id    INT NULL,                 -- the game you asked to join, or NULL for a new one
    expires_at INT NOT NULL,             -- a time in seconds, from PHP's time() + 60
    used       INT NOT NULL DEFAULT 0    -- 0 = not used yet, 1 = used
);
