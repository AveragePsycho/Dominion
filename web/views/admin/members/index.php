<?php require '../views/header.php'; ?>

<h1>Members</h1>

<table class="table">
    <thead>
    <tr><th>Username</th><th>Display name</th><th>Email</th><th>Role</th><th>Joined</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($members as $m): ?>
        <tr>
            <td><?= e($m['username']) ?></td>
            <td><?= e($m['display_name']) ?></td>
            <td><?= e($m['email']) ?></td>
            <td><span class="badge"><?= e($m['role']) ?></span></td>
            <td><?= e($m['created_at']) ?></td>
            <td class="row-actions">
                <?php if (Auth::can('members.edit')): ?>
                    <a href="index.php?url=admin/members/edit&id=<?= e($m['user_id']) ?>">Edit</a>
                <?php endif; ?>
                <?php if (Auth::can('members.delete') && $m['user_id'] != Auth::id()): ?>
                    <form method="post" action="index.php?url=admin/members/delete" class="inline"
                          onsubmit="return confirm('Delete this member permanently?');">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= e($m['user_id']) ?>">
                        <button type="submit" class="link danger">Delete</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php require '../views/footer.php'; ?>
