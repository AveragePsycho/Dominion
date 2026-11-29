<?php require '../views/header.php'; ?>

<h1>Edit member: <?= e($member['username']) ?></h1>

<form method="post" action="index.php?url=admin/members/edit" class="card form">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= e($member['user_id']) ?>">

    <label for="username">Username</label>
    <input id="username" name="username" type="text" value="<?= e($member['username']) ?>" required minlength="3" maxlength="20">

    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="<?= e($member['email']) ?>" required>

    <label for="display_name">Display name</label>
    <input id="display_name" name="display_name" type="text" value="<?= e($member['display_name']) ?>" maxlength="50">

    <?php if ($member['user_id'] == Auth::id()): ?>
        <p class="note">You can't change your own role.</p>
    <?php else: ?>
        <label for="role">Role</label>
        <select id="role" name="role">
            <?php foreach (['member', 'moderator', 'admin'] as $role): ?>
                <option value="<?= $role ?>" <?= $member['role'] === $role ? 'selected' : '' ?>><?= $role ?></option>
            <?php endforeach; ?>
        </select>
        <small>A new role applies the next time they log in.</small>
    <?php endif; ?>

    <button type="submit">Save changes</button>
    <a href="index.php?url=admin/members">Cancel</a>
</form>

<?php require '../views/footer.php'; ?>
