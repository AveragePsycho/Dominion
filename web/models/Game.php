<?php
// Reads the games table. Node keeps it up to date, we just look.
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

    // Games still going. $search = bit of game/host name ('' for all),
    // $status = 'lobby', 'running' or '' for both.
    public function search($search, $status)
    {
        $sql = "SELECT * FROM games WHERE status != 'finished'";
        $params = [];

        if ($search !== '') {
            // LIKE with % on both sides, so "pit" finds "Paradox Pit". Still goes through a ?.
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
