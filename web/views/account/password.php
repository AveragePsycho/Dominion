<?php require '../views/header.php'; ?>

<h1>Change password</h1>

<form method="post" action="index.php?url=account/password" class="card form">
    <?= Csrf::field() ?>

    <label for="password">New password</label>
    <input id="password" name="password" type="password" required minlength="8">

    <label for="password_confirm">Confirm new password</label>
    <input id="password_confirm" name="password_confirm" type="password" required minlength="8">

    <button type="submit">Change password</button>
    <a href="index.php?url=account">Cancel</a>
</form>

<?php require '../views/footer.php'; ?>
