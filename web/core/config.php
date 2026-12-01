<?php
// Settings for the whole site, kept out of the classes that use them

$host   = "localhost";
$dbname = "dominion";
$user   = "root";
$pass   = "";

// Where the Node game server is running. The Play buttons send players here.
// With "php -S" this is http://localhost:3000. When Apache passes the game
// through (web/apache-game-proxy.conf), set it to "/play" so the game opens
// on the same address as the site, including through a tunnel
$gameUrl = "http://localhost:3000";
