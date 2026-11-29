<?php require '../views/header.php'; ?>

<h1>Create an account</h1>

<form method="post" action="index.php?url=register" class="card form">
    <?= Csrf::field() ?>

    <label for="username">Username</label>
    <input id="username" name="username" type="text" required minlength="3" maxlength="20">

    <label for="email">Email</label>
    <input id="email" name="email" type="email" required>

    <label for="display_name">Display name <small>(optional)</small></label>
    <input id="display_name" name="display_name" type="text" maxlength="50">

    <label for="password">Password</label>
    <input id="password" name="password" type="password" required minlength="8">

    <label for="password_confirm">Confirm password</label>
    <input id="password_confirm" name="password_confirm" type="password" required minlength="8">

    <button type="submit">Create account</button>
</form>

<p>Already have an account? <a href="index.php?url=login">Log in</a>.</p>

<?php require '../views/footer.php'; ?>
