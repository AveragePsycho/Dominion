<?php require '../views/header.php'; ?>

<h1>Delete account</h1>

<form method="post" action="index.php?url=account/delete" class="card form">
    <?= Csrf::field() ?>
    <p>This permanently deletes your account and your game history. It cannot be undone.</p>

    <button type="submit" class="danger">Yes, delete my account</button>
    <a href="index.php?url=account">Cancel</a>
</form>

<?php require '../views/footer.php'; ?>
