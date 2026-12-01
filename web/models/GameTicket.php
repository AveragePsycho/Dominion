<?php
// Game tickets, how members get handed to Node.
// Node can't read the PHP session, so Play saves a one-time token here and puts it in the link.
// Node looks it up, checks it's fresh and unused, burns it, and now knows who you are.
class GameTicket
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function issue($userId, $gameId)
    {
        // Same trick as the CSRF token.
        $token = bin2hex(random_bytes(32));

        // 60 seconds from now.
        $expiresAt = time() + 60;

        $stmt = $this->db->prepare(
            "INSERT INTO game_tickets (token, user_id, game_id, expires_at) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$token, $userId, $gameId, $expiresAt]);

        // Clear out this user's used/expired tickets.
        $stmt = $this->db->prepare(
            "DELETE FROM game_tickets WHERE user_id = ? AND (used = 1 OR expires_at < ?)"
        );
        $stmt->execute([$userId, time()]);

        return $token;
    }
}
