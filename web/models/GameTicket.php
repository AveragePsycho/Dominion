<?php
// Game tickets: how a logged-in player is handed over to the Node game server.
//
// The game server can't read our PHP session, so when you press Play we save a
// random one-time token here and put it in the link to the game. The game server
// looks the token up in this same table, checks it hasn't been used or expired,
// marks it used, and then knows which account you are.
class GameTicket
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function issue($userId, $gameId)
    {
        // 64 unpredictable hex characters (the same trick as the CSRF token).
        $token = bin2hex(random_bytes(32));

        // time() is the number of seconds since 1970, so this means "60 seconds from now".
        $expiresAt = time() + 60;

        $stmt = $this->db->prepare(
            "INSERT INTO game_tickets (token, user_id, game_id, expires_at) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$token, $userId, $gameId, $expiresAt]);

        // Tidy up: remove this user's old tickets that are used or expired.
        $stmt = $this->db->prepare(
            "DELETE FROM game_tickets WHERE user_id = ? AND (used = 1 OR expires_at < ?)"
        );
        $stmt->execute([$userId, time()]);

        return $token;
    }
}
