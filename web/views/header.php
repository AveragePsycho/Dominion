<?php
// Shared top of every page (the include "header.php" idea from Lecture 6).
// Each view starts with: require '../views/header.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Dominion') ?> · Dominion</title>
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php">Dominion</a>
    <nav>
        <a href="index.php?url=games">Find a game</a>
        <?php if (Auth::check()): ?>
            <a href="index.php?url=dashboard">Dashboard</a>
            <a href="index.php?url=account">My account</a>
            <?php if (Auth::can('members.view')): ?>
                <a href="index.php?url=admin/members">Members</a>
            <?php endif; ?>
            <form method="post" action="index.php?url=logout" class="inline">
                <?= Csrf::field() ?>
                <button type="submit" class="link">Log out (<?= e(Auth::username()) ?>)</button>
            </form>
        <?php else: ?>
            <a href="index.php?url=login">Log in</a>
            <a href="index.php?url=register">Sign up</a>
        <?php endif; ?>
    </nav>
</header>

<main class="container">
    <?php // Messages saved by a controller before a redirect: show once, then unset. ?>
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="flash flash-error"><?= e($_SESSION['error']) ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['success'])): ?>
        <div class="flash flash-success"><?= e($_SESSION['success']) ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
