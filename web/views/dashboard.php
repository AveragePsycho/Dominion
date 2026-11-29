<?php require '../views/header.php'; ?>

<h1>Welcome, <?= e($user['display_name']) ?></h1>

<div class="card">
    <p>You are signed in as <strong><?= e($user['username']) ?></strong>
        with the role <span class="badge"><?= e(Auth::role()) ?></span>.</p>
    <?php if ($permissions): ?>
        <p>Your role can: <?= e(implode(', ', $permissions)) ?></p>
    <?php endif; ?>
</div>

<div class="actions">
    <form method="post" action="index.php?url=games/play" class="inline">
        <?= Csrf::field() ?>
        <button type="submit">Start or join a game</button>
    </form>
    <a class="button secondary" href="index.php?url=games">Find a game</a>
    <a class="button secondary" href="index.php?url=account">My account</a>
    <?php if (Auth::can('members.view')): ?>
        <a class="button secondary" href="index.php?url=admin/members">Manage members</a>
    <?php endif; ?>
</div>

<?php require '../views/footer.php'; ?>
