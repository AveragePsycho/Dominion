// MySQL bits for the game server. PHP owns accounts, this just:
//   - redeems PHP's one-time login tickets (game_tickets)
//   - keeps games / game_players current so the site can search live games
// Placeholders everywhere, no string-built SQL.
//
// DB is optional. No mysql2, DB_DISABLED=1, or a failed connect = guests only, nothing saved.
//
// Env vars (defaults match web/core/config.php):
//   DB_HOST=localhost DB_PORT=3306 DB_NAME=dominion DB_USER=root DB_PASSWORD=(empty)

let pool = null;
let enabled = false;

async function init() {
    if (process.env.DB_DISABLED === '1') {
        console.log('[db] Disabled by DB_DISABLED=1. Guests only, games are not listed on the site.');
        return false;
    }

    let mysql;
    try {
        mysql = require('mysql2/promise');
    } catch (err) {
        console.log('[db] mysql2 is not installed (run "npm install"). Guests only, games are not listed on the site.');
        return false;
    }

    try {
        pool = mysql.createPool({
            host: process.env.DB_HOST || 'localhost',
            port: Number(process.env.DB_PORT || 3306),
            database: process.env.DB_NAME || 'dominion',
            user: process.env.DB_USER || 'root',
            password: process.env.DB_PASSWORD ?? '',
            waitForConnections: true,
            connectionLimit: 5,
            charset: 'utf8mb4',
        });
        await pool.execute('SELECT 1');
        enabled = true;
        console.log('[db] Connected to MySQL.');

        // Leftover open games from the last run are dead.
        await pool.execute(
            "UPDATE games SET status = 'finished', current_players = 0, ended_at = NOW() WHERE status != 'finished'"
        );
    } catch (err) {
        console.log(`[db] Could not connect to MySQL (${err.code || err.message}). Guests only, games are not listed on the site.`);
        if (pool) pool.end().catch(() => {});
        pool = null;
        enabled = false;
    }
    return enabled;
}

function isEnabled() {
    return enabled;
}

// Log and eat DB errors, a hiccup shouldn't kill a match.
async function safe(label, fn, fallback = null) {
    if (!enabled) return fallback;
    try {
        return await fn();
    } catch (err) {
        console.error(`[db] ${label} failed:`, err.code || err.message);
        return fallback;
    }
}

/**
 * Redeem a ticket. UPDATE only hits matching, unused, unexpired rows, so it's once only.
 * @returns {Promise<{userId:number, username:string, displayName:string}|null>}
 */
function redeemTicket(token) {
    if (typeof token !== 'string' || !/^[0-9a-f]{64}$/.test(token)) return Promise.resolve(null);

    return safe('redeemTicket', async () => {
        // expires_at is PHP's time() (seconds), so same clock here.
        const now = Math.floor(Date.now() / 1000);
        const [result] = await pool.execute(
            'UPDATE game_tickets SET used = 1 WHERE token = ? AND used = 0 AND expires_at > ?',
            [token, now]
        );
        if (result.affectedRows !== 1) return null;

        const [tickets] = await pool.execute('SELECT user_id FROM game_tickets WHERE token = ?', [token]);
        if (!tickets.length) return null;

        const [users] = await pool.execute(
            'SELECT user_id, username, display_name FROM users WHERE user_id = ?',
            [tickets[0].user_id]
        );
        if (!users.length) return null;
        return { userId: users[0].user_id, username: users[0].username, displayName: users[0].display_name };
    });
}

/** @returns {Promise<number|null>} the new game_id */
function createGame({ name, hostUserId, hostName, maxPlayers }) {
    return safe('createGame', async () => {
        const [result] = await pool.execute(
            `INSERT INTO games (name, host_user_id, host_name, status, max_players, current_players)
             VALUES (?, ?, ?, 'lobby', ?, 0)`,
            [name.slice(0, 60), hostUserId ?? null, hostName.slice(0, 50), maxPlayers]
        );
        return result.insertId;
    });
}

// Start/end times per game, so updateGame can fill started_at/ended_at with a plain UPDATE.
const gameTimes = new Map();

// Push status, host, player count and map size.
function updateGame(dbId, { status, hostUserId, hostName, currentPlayers, cols, rows }) {
    const times = gameTimes.get(dbId) || { startedAt: null, endedAt: null };
    if (status === 'lobby') times.startedAt = null;                    // back in lobby = not started
    if (status === 'running' && !times.startedAt) times.startedAt = new Date();
    times.endedAt = status === 'finished' ? (times.endedAt || new Date()) : null;
    if (status === 'finished') gameTimes.delete(dbId); else gameTimes.set(dbId, times);

    return safe('updateGame', () => pool.execute(
        `UPDATE games SET status = ?, host_user_id = ?, host_name = ?, current_players = ?,
             map_cols = ?, map_rows = ?, started_at = ?, ended_at = ?
         WHERE game_id = ?`,
        [status, hostUserId ?? null, hostName.slice(0, 50), currentPlayers,
         cols ?? null, rows ?? null, times.startedAt, times.endedAt, dbId]
    ));
}

// Mark a registered player as in this match.
function addPlayer(dbId, userId) {
    return safe('addPlayer', async () => {
        // Rematch? Reset their row, otherwise add one.
        const [rows] = await pool.execute(
            'SELECT id FROM game_players WHERE game_id = ? AND user_id = ?',
            [dbId, userId]
        );
        if (rows.length) {
            await pool.execute("UPDATE game_players SET result = 'playing' WHERE id = ?", [rows[0].id]);
        } else {
            await pool.execute(
                "INSERT INTO game_players (game_id, user_id, result) VALUES (?, ?, 'playing')",
                [dbId, userId]
            );
        }
    });
}

/** result: 'won' | 'lost' | 'left' */
function setResult(dbId, userId, result) {
    return safe('setResult', () => pool.execute(
        'UPDATE game_players SET result = ? WHERE game_id = ? AND user_id = ?',
        [result, dbId, userId]
    ));
}

async function close() {
    if (pool) await pool.end();
    pool = null;
    enabled = false;
}

module.exports = { init, isEnabled, redeemTicket, createGame, updateGame, addPlayer, setResult, close };
