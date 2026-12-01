<?php
// Game search + handing players off to the Node server. Guests allowed.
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

    // Off to the game server. game_id = join, none = host.
    // Members get a one-time ticket so Node knows who they are, guests just play as "Guest N".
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
            // DB row's id, not whatever the form sent.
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

        // Loads $gameUrl. Has to be require, Database.php already loaded config once
        // so require_once would skip it and $gameUrl ends up unset.
        require '../core/config.php';

        // rtrim so a trailing "/" in config doesn't matter.
        $gameUrl = rtrim($gameUrl, "/");
        header("Location: $gameUrl/?$link");
        exit;
    }
}
