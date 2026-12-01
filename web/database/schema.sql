-- Dominion database
-- Load:       mysql -u root < schema.sql
-- Demo data:  mysql -u root dominion < seed.sql
-- Nothing past the SQL Fundamentals lecture in here.

CREATE DATABASE IF NOT EXISTS dominion;
USE dominion;

-- Rerunning wipes everything. First four are leftovers from an older version.
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS game_tickets;
DROP TABLE IF EXISTS game_players;
DROP TABLE IF EXISTS games;
DROP TABLE IF EXISTS users;

-- Accounts. PHP writes these.
CREATE TABLE users (
    user_id       INT PRIMARY KEY AUTO_INCREMENT,
    username      VARCHAR(20)  UNIQUE NOT NULL,
    email         VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,              -- password_hash() output, never the real thing
    display_name  VARCHAR(50)  NOT NULL DEFAULT '',
    role          VARCHAR(20)  NOT NULL DEFAULT 'member', -- member, moderator or admin
    created_at    DATETIME     DEFAULT CURRENT_TIMESTAMP  -- automatic
);

-- Matches. Node writes, PHP searches.
CREATE TABLE games (
    game_id         INT PRIMARY KEY AUTO_INCREMENT,
    name            VARCHAR(60) NOT NULL,
    host_user_id    INT NULL,                         -- NULL if a guest is hosting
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

-- Who (with an account) played in what. Node writes this.
-- Guests only show up in games.current_players.
CREATE TABLE game_players (
    id        INT PRIMARY KEY AUTO_INCREMENT,
    game_id   INT NOT NULL,
    user_id   INT NOT NULL,
    result    VARCHAR(20) NOT NULL DEFAULT 'playing', -- playing, won, lost or left
    joined_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- One-time tickets, PHP -> Node handoff. PHP adds one on Play, Node burns it on connect.
CREATE TABLE game_tickets (
    token      VARCHAR(64) PRIMARY KEY,  -- 64 random hex chars
    user_id    INT NOT NULL,
    game_id    INT NULL,                 -- game to join, NULL = new one
    expires_at INT NOT NULL,             -- time() + 60, in seconds
    used       INT NOT NULL DEFAULT 0    -- 0 = fresh, 1 = used
);
