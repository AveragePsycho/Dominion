<?php
// Every account query lives here. No HTML, just SQL.
class User
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // One row, or false if nobody.
    public function findById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // ? keeps it data, not SQL.
    public function findByUsername($username)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    public function findByEmail($email)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    // Everyone, for the staff list.
    public function all()
    {
        $stmt = $this->db->prepare("SELECT * FROM users ORDER BY username");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // New account. Password gets hashed here, never stored raw. Returns the new user_id.
    public function create($username, $email, $password, $displayName)
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare(
            "INSERT INTO users (username, email, password_hash, display_name, role)
             VALUES (?, ?, ?, ?, 'member')"
        );
        $stmt->execute([$username, $email, $hash, $displayName]);

        return $this->db->lastInsertId();
    }

    public function updateProfile($id, $username, $email, $displayName)
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET username = ?, email = ?, display_name = ? WHERE user_id = ?"
        );
        $stmt->execute([$username, $email, $displayName, $id]);
    }

    public function updateRole($id, $role)
    {
        $stmt = $this->db->prepare("UPDATE users SET role = ? WHERE user_id = ?");
        $stmt->execute([$role, $id]);
    }

    public function updatePassword($id, $password)
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $stmt->execute([$hash, $id]);
    }

    // Account and everything pointing at it, gone.
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM game_tickets WHERE user_id = ?");
        $stmt->execute([$id]);

        $stmt = $this->db->prepare("DELETE FROM game_players WHERE user_id = ?");
        $stmt->execute([$id]);

        // Their hosted games stay, just unlinked.
        $stmt = $this->db->prepare("UPDATE games SET host_user_id = NULL WHERE host_user_id = ?");
        $stmt->execute([$id]);

        $stmt = $this->db->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
    }
}
