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
$gameUrl = "http://localhost:3000";
