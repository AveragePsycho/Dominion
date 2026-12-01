<?php
// Searching games and sending players to the Node game server. Open to guests too.
class GameController
{
    public function index()
    {
        $search = trim($_GET['search'] ?? '');
        $status = $_GET['status'] ?? '';

        $gameModel = new Game();
        $games = $gameModel->search($search, $status);

        $title = "Find a game";
        require '../views/games/index.php';
    }

    // Send the player to the game server.
    //   With a game_id: join that game.  Without one: host a new game.
    //   Logged-in members also get a one-time ticket so the game knows who they are.
    //   Guests get no ticket and play as "Guest N".
    public function play()
    {
        $gameId = $_POST['game_id'] ?? '';

        if ($gameId !== '') {
            $gameModel = new Game();
            $game = $gameModel->find($gameId);
            if (!$game || $game['status'] === 'finished') {
                $_SESSION['error'] = "That game has ended.";
                redirect('games');
            }
            // Use the id from the database row, not the raw form value.
            $gameId = $game['game_id'];
            $link = "game=$gameId";
        } else {
            $gameId = null;
            $link = "new=1";
        }

        if (Auth::check()) {
            $ticketModel = new GameTicket();
            $ticket = $ticketModel->issue(Auth::id(), $gameId);
            $link .= "&ticket=$ticket";
        }

        // Loads $gameUrl. (require, not require_once: Database.php has already loaded
        // config.php once, and require_once would skip it here, leaving $gameUrl unset.)
        require '../core/config.php';

        // rtrim: works whether or not the address in config.php ends with a "/".
        $gameUrl = rtrim($gameUrl, "/");
        header("Location: $gameUrl/?$link");
        exit;
    }
}
