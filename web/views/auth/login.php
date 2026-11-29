<?php require '../views/header.php'; ?>

<h1>Log in</h1>

<form method="post" action="index.php?url=login" class="card form">
    <?= Csrf::field() ?>

    <label for="username">Username</label>
    <input id="username" name="username" type="text" required autofocus>

    <label for="password">Password</label>
    <input id="password" name="password" type="password" required>

    <button type="submit">Log in</button>
</form>

<p>No account yet? <a href="index.php?url=register">Sign up</a>, or <a href="index.php?url=games">play as a guest</a>.</p>

<?php require '../views/footer.php'; ?>
