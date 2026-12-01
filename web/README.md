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
   Then open http://localhost:8000. With XAMPP's Apache, point the document root at `web/public` instead (do this for a class demo; see "Hosting a class demo" below).
4. Start the game: `npm install` once, then `node server.js` (port 3000).

### Demo accounts (seed data)

All use the password `Password123!`.

| Username | Role | Can do |
|---|---|---|
| admin | admin | view, edit and delete members |
| moderator | moderator | view the member list |
| player1 | member | play and manage their own account |

## Hosting a class demo (Windows + Cloudflare quick tunnels)

Use this when classmates play from other computers while the servers run on your PC. A Cloudflare quick tunnel gives a local port a public `https://...trycloudflare.com` address. It is free, needs no account, and has no monthly data cap (free ngrok stops after 1 GB a month, which one big match uses up in seconds). You need two tunnels: one for the PHP site and one for the game server.

### One-time setup

1. Install cloudflared. In PowerShell: `winget install --id Cloudflare.cloudflared`, then close and reopen PowerShell. Check it with `cloudflared --version`. (Without winget, download `cloudflared-windows-amd64.exe` from https://github.com/cloudflare/cloudflared/releases, rename it to `cloudflared.exe` and run it from that folder.)
2. Serve the PHP site with XAMPP's Apache, not `php -S`. The built-in server answers one request at a time, so a class logging in at once would queue up. In `C:\xampp\apache\conf\httpd.conf`, change both the `DocumentRoot` line and the `<Directory ...>` line under it to your `web/public` folder, with forward slashes, for example `C:/path/to/Dominion/web/public`. Restart Apache in the XAMPP Control Panel and check that http://localhost opens the site.
3. Run `npm install` once, so the load test below can use `socket.io-client`.

### On the day

1. In the XAMPP Control Panel, start **MySQL** and **Apache**. Set Windows to never sleep while plugged in (Settings > System > Power), because the tunnels stop if the PC sleeps.
2. PowerShell window 1, the game server: `node server.js`
3. PowerShell window 2, the site tunnel: `cloudflared tunnel --url http://localhost:80`. After a few seconds it prints a box with an address like `https://some-random-words.trycloudflare.com`. **This is the link you give the class.**
4. PowerShell window 3, the game tunnel: `cloudflared tunnel --url http://localhost:3000`. Copy the address it prints.
5. Open `web/core/config.php` and set `$gameUrl` to the game tunnel's address, for example `$gameUrl = "https://other-random-words.trycloudflare.com";`. Save. PHP reads this on every Play click, so nothing needs restarting.
6. Check it from a device that is **not** on your home network, such as your phone on mobile data. Open the site link, log in as `player1`, click Play, and check that the game opens on the game tunnel's address with your name in the lobby.
7. Optional: run the load test through the tunnel: `npm run test:load -- https://other-random-words.trycloudflare.com 30 5 20`. Each match should report about 4 or more ticks per second, and the Mbps figure should be well under your upload speed (run a speed test to find it). Then restart `node server.js` with Ctrl+C and the same command again, to clear the bot matches.

Keep all three windows open during the presentation. Each quick tunnel gets a **new address every time it starts**, so if you restart a tunnel, repeat step 5 (game tunnel) or hand out the new link (site tunnel). Afterwards, press Ctrl+C in each window and set `$gameUrl` back to `http://localhost:3000`.

If cloudflared prints an error about a config file, rename `%USERPROFILE%\.cloudflared\config.yml` for the demo; quick tunnels do not run while that file exists.

### Tips for the class

- **Several small matches, not one big one.** In a load test, one 30-player match ran at about 1.4 ticks per second, which is very slow. Six matches of 5 players ran at about 4 to 5 ticks per second. Have one person in each group click **Start a new game**, and the rest join that game from the games list.
- **Don't refresh the game page.** A play ticket works once, so a refresh turns a logged-in player into a guest. To get back in as yourself, go back to the site and click Play again.
- **Rehearse from a school computer.** Some school networks block tunnel addresses. Open both links on a school computer before the day. If they are blocked, phones on mobile data can still use the same links.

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
- `npm run test:load -- [url] [players] [players-per-match] [seconds]` connects bot players to a running game server and reports ticks per second for each match and the data the server sends (see "Hosting a class demo").
- `web/tests/smoke.sh` runs 42 checks on the PHP site against a freshly loaded database, with the game server stopped (it closes the sample games). It covers search, SQL injection text, cookie flags, signup checks, escaping, CSRF, account changes, login and logout, session ID regeneration, roles and permissions, and game tickets.

```
php -S 127.0.0.1:8000 -t web/public &
bash web/tests/smoke.sh
```

It needs bash, curl and the `mysql` client (Git Bash works on Windows). It changes data, so reload the database afterwards.
