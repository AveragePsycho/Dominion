<?php require '../views/header.php'; ?>

<h1>Edit profile</h1>

<form method="post" action="index.php?url=account/edit" class="card form">
    <?= Csrf::field() ?>

    <label for="username">Username</label>
    <input id="username" name="username" type="text" value="<?= e($user['username']) ?>" required minlength="3" maxlength="20">

    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="<?= e($user['email']) ?>" required>

    <label for="display_name">Display name</label>
    <input id="display_name" name="display_name" type="text" value="<?= e($user['display_name']) ?>" maxlength="50">

    <button type="submit">Save</button>
    <a href="index.php?url=account">Cancel</a>
</form>

<?php require '../views/footer.php'; ?>
