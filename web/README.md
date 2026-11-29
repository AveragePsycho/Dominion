# Dominion web (PHP)

The PHP side of Dominion: accounts, sessions, roles and game search. The real-time game itself stays in the Node server at the repo root, and both share one MySQL database.

The code follows the course's demo MVC files ("TRU Gaming Club") and the COMP 3540 lectures: the same folder layout, front controller, Router, `Database` singleton and `AuthController`, plus the upgrades the MVC Login lecture lists (show the error message, escape output, CSRF tokens, use `Auth` and `Session`, a config file, role checks).

## Setup

Requirements: PHP 8 with `pdo_mysql`, and MySQL or MariaDB. XAMPP has all of these.

1. Create the database and tables, then add the demo data (XAMPP's `root` user has no password):
   ```
   mysql -u root < web/database/schema.sql
   mysql -u root dominion < web/database/seed.sql
   ```
   On Windows with XAMPP: `cmd /c "C:\xampp\mysql\bin\mysql.exe -u root < web\database\schema.sql"` and the same for `seed.sql` with `dominion` before the `<`.
   Running `schema.sql` again empties every table and starts fresh.
2. If your MySQL login is not `root` with no password, change it in `web/core/config.php`.
3. Run the site:
   ```
   php -S localhost:8000 -t web/public
   ```
   Then open http://localhost:8000. With XAMPP's Apache, point the document root at `web/public` instead.
4. Start the game: `npm install` once, then `node server.js` (port 3000).

### Demo accounts (seed data)

All use the password `Password123!`.

| Username | Role | Can do |
|---|---|---|
| admin | admin | view, edit and delete members |
| moderator | moderator | view the member list |
| player1 | member | play and manage their own account |

## Layout

Same folders as the lecture's "Project folder structure" slide:

```
web/
  public/index.php     front controller: every request comes in here (index.php?url=...)
  public/css/app.css   styles (Bootstrap comes later)
  core/                Router, Database, Session, Auth, Csrf, helpers, config.php
  models/              User, Game, GameTicket: all the SQL lives here
  controllers/         Auth, Dashboard, Account, AdminMember, Game
  views/               the HTML pages; header.php and footer.php are shared
  database/            schema.sql (tables) and seed.sql (demo data)
  tests/smoke.sh       end-to-end test with curl
```

## How each requirement is covered

- **SQL database:** `database/schema.sql`. Four tables: `users`, `games`, `game_players`, `game_tickets`.
- **Prepared statements:** every query in `models/` uses `prepare()` and `execute()` with `?` placeholders.
- **Cookie sessions:** `core/Session.php` sets the cookie to HttpOnly and SameSite=Lax, then calls `session_start()`. Login saves `user_id`, `username` and `role` in `$_SESSION` after `session_regenerate_id(true)`. Logout empties `$_SESSION` and calls `session_destroy()`.
- **Signup, login and Member CRUD:** sign up and log in (`AuthController`); view, edit, change password and delete your own account (`AccountController`); staff list, edit and delete members (`AdminMemberController`).
- **Password hashing:** `password_hash()` when an account is created or a password changes, `password_verify()` at login, and one message for any failed login.
- **Roles and permissions:** each user has a `role`. `Auth::$permissions` lists what each role may do, and pages check it with `require_permission('members.edit')` or `Auth::can(...)`. A changed role applies at that member's next login.
- **Search over active games:** `index.php?url=games` searches by game or host name and filters by lobby or running. Guests can use it too.
- **Security upgrades from the lecture:** a CSRF token on every POST form (checked in `Router`), `htmlspecialchars` on all output through `e()`, and logout as a POST.

## Game server (Node) and how it connects

The game server at the repo root runs any number of matches at once, each in its own Socket.IO room, and uses the same MySQL database.

- **Joining from the site:** Join sends a player to `http://localhost:3000/?game=<id>`, and "Start a new game" to `?new=1`. Logged-in players also get `&ticket=<token>`: 64 random characters saved in `game_tickets`, valid for 60 seconds. The browser passes these to the game server when it connects, and removes the ticket from the address bar.
- **Who is playing:** the game server runs `UPDATE game_tickets SET used = 1 WHERE token = ? AND used = 0 AND expires_at > ?`. Only one request can change that row, so each ticket works once. No ticket (or a used one) means a guest, shown as "Guest N".
- **Live search:** the game server adds a `games` row for each match and keeps its status, host, player count and map size current. Registered players get a `game_players` row with their result (playing, won, lost or left). When everyone leaves, the match is marked finished and drops out of search. When the server starts, games left open by a previous run are closed.
- **Without a database** (MySQL not running, or `DB_DISABLED=1`), the game still works with guests only.

The game server logs in as `root` with no password by default. To change that, set environment variables before starting it, for example in PowerShell: `$env:DB_PASSWORD="your-password"; node server.js`. The others are `DB_HOST`, `DB_PORT`, `DB_NAME` and `DB_USER`.

## Testing

- `npm test` runs the game's Jest tests (55).
- `npm run test:integration` runs 20 end-to-end checks with real socket clients against the running game server, PHP site and MySQL. Start from a freshly loaded database.
- `web/tests/smoke.sh` runs 42 checks on the PHP site against a freshly loaded database, with the game server stopped (it closes the sample games). It covers search, SQL injection text, cookie flags, signup checks, escaping, CSRF, account changes, login and logout, session ID regeneration, roles and permissions, and game tickets.

```
php -S 127.0.0.1:8000 -t web/public &
bash web/tests/smoke.sh
```

It needs bash, curl and the `mysql` client (Git Bash works on Windows). It changes data, so reload the database afterwards.
