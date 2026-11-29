<?php require '../views/header.php'; ?>

<h1>Find a game</h1>

<?php // A GET form: the search ends up in the address bar, e.g. index.php?url=games&search=pit ?>
<form method="get" action="index.php" class="search">
    <input type="hidden" name="url" value="games">
    <input type="search" name="search" value="<?= e($search) ?>" placeholder="Game or host name" maxlength="60">

    <select name="status">
        <option value="">Any active</option>
        <option value="lobby" <?= $status === 'lobby' ? 'selected' : '' ?>>In lobby</option>
        <option value="running" <?= $status === 'running' ? 'selected' : '' ?>>Running</option>
    </select>

    <button type="submit">Search</button>
</form>

<p><?= count($games) ?> active game(s) found.
    <?php if (!Auth::check()): ?>
        You're browsing as a guest. <a href="index.php?url=login">Log in</a> to play under your name.
    <?php endif; ?>
</p>

<table class="table">
    <thead>
    <tr><th>Game</th><th>Host</th><th>Status</th><th>Players</th><th>Map</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($games as $g): ?>
        <tr>
            <td><?= e($g['name']) ?></td>
            <td><?= e($g['host_name']) ?></td>
            <td><span class="status status-<?= e($g['status']) ?>"><?= e($g['status']) ?></span></td>
            <td><?= e($g['current_players']) ?> / <?= e($g['max_players']) ?></td>
            <td><?= $g['map_cols'] ? e($g['map_cols'] . ' x ' . $g['map_rows']) : '' ?></td>
            <td>
                <?php if ($g['status'] === 'lobby' && $g['current_players'] < $g['max_players']): ?>
                    <form method="post" action="index.php?url=games/play" class="inline">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="game_id" value="<?= e($g['game_id']) ?>">
                        <button type="submit">Join</button>
                    </form>
                <?php elseif ($g['status'] === 'lobby'): ?>
                    <span class="muted">Full</span>
                <?php else: ?>
                    <span class="muted">In progress</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (count($games) === 0): ?>
        <tr><td colspan="6">No active games match your search.</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<form method="post" action="index.php?url=games/play" class="inline">
    <?= Csrf::field() ?>
    <button type="submit" class="secondary">Start a new game</button>
</form>

<?php require '../views/footer.php'; ?>
