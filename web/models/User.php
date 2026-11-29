<?php
// The User model: every SQL query about accounts lives here.
// It talks to MySQL and knows nothing about HTML (the "Model" role in MVC).
class User
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // Returns one row, or false when there is no such user.
    public function findById($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // The ? placeholder keeps what the user typed as data, never as SQL.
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

    // Every member, for the staff member list.
    public function all()
    {
        $stmt = $this->db->prepare("SELECT * FROM users ORDER BY username");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Create an account. The password is hashed here, so the real password
    // is never stored. Returns the new user_id.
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

    // Delete an account and everything that points at it.
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM game_tickets WHERE user_id = ?");
        $stmt->execute([$id]);

        $stmt = $this->db->prepare("DELETE FROM game_players WHERE user_id = ?");
        $stmt->execute([$id]);

        // Games this user hosted stay in the list, just without a linked account.
        $stmt = $this->db->prepare("UPDATE games SET host_user_id = NULL WHERE host_user_id = ?");
        $stmt->execute([$id]);

        $stmt = $this->db->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$id]);
    }
}
