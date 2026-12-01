-- Demo data. Every account's password is  Password123!
-- (the $2y$10$... blob is just password_hash('Password123!', PASSWORD_DEFAULT))

USE dominion;

INSERT INTO users (username, email, password_hash, display_name, role) VALUES
    ('admin',     'admin@example.com',     '$2y$10$1CG4E/DXLpsu1NRU3b0C8.hRNpXkugkMxqPXJl/LLTrO14fsCFdMa', 'Admin',      'admin'),
    ('moderator', 'moderator@example.com', '$2y$10$1CG4E/DXLpsu1NRU3b0C8.hRNpXkugkMxqPXJl/LLTrO14fsCFdMa', 'Moderator',  'moderator'),
    ('player1',   'player1@example.com',   '$2y$10$1CG4E/DXLpsu1NRU3b0C8.hRNpXkugkMxqPXJl/LLTrO14fsCFdMa', 'Player One', 'member');

-- Sample games so search isn't empty.
-- Node marks unfinished games finished on startup (it lost them on restart),
-- so these vanish once Node's running.
INSERT INTO games (name, host_user_id, host_name, status, max_players, current_players, map_cols, map_rows) VALUES
    ('Paradox Pit',        3,    'player1',   'lobby',    8, 3, 40, 30),
    ('Timeline Brawl',     1,    'admin',     'running',  4, 4, 30, 24),
    ('Guest Skirmish',     NULL, 'Guest 2',   'lobby',    6, 1, 30, 24),
    ('Anchor Wars',        2,    'moderator', 'running',  8, 6, 50, 40),
    ('Old Finished Match', 3,    'player1',   'finished', 4, 2, 30, 24);
