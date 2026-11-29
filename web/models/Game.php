<?php
// The Game model: reads the games table, which the Node game server keeps up to date.
class Game
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function find($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM games WHERE game_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // Search games that are still going (in the lobby or running).
    //   $search: part of a game name or host name, or '' for all
    //   $status: 'lobby', 'running', or '' for both
    public function search($search, $status)
    {
        $sql = "SELECT * FROM games WHERE status != 'finished'";
        $params = [];

        if ($search !== '') {
            // LIKE matches a pattern instead of an exact value. The % signs mean
            // "anything can come before or after", so "pit" finds "Paradox Pit".
            // The pattern still goes in through a ? placeholder.
            $sql .= " AND (name LIKE ? OR host_name LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        if ($status === 'lobby' || $status === 'running') {
            $sql .= " AND status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
