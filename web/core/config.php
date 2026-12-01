<?php
// Settings for the whole site, kept out of the classes that use them
// (the "Config file" upgrade from the MVC Login lecture).
//
// These match a fresh XAMPP install: MySQL user "root" with no password.

$host   = "localhost";
$dbname = "dominion";
$user   = "root";
$pass   = "";

// Where the Node game server is running. The Play buttons send players here.
// On your own computer this is http://localhost:3000. When classmates play
// through a Cloudflare quick tunnel, paste the game tunnel's address here
// instead, for example "https://example-words-here.trycloudflare.com"
// (see "Hosting a class demo" in web/README.md).
$gameUrl = "http://localhost:3000";
