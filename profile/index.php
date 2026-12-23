<?php
if ($page === 'profile') {
    $user = all('SELECT name,email FROM users WHERE id=?', [$_SESSION['uid']])[0];
    ?>
    <section class="panel">
        <h2>Profile details</h2>
        <form class="form-grid" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=e(csrf())?>">
            <input type="hidden" name="action" value="update_profile">
            <input type="hidden" name="return_page" value="profile">
            <label>Full name<input name="name" value="<?=e($user['name'])?>" required></label>
            <label>Email<input type="email" name="email" value="<?=e($user['email'])?>" required></label>
            <label>Current password<input type="password" name="current_password" required></label>
            <button class="primary">Save profile</button>
        </form>
    </section>
    <section class="panel">
        <h2>Change password</h2>
        <form class="form-grid" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=e(csrf())?>">
            <input type="hidden" name="action" value="password">
            <input type="hidden" name="return_page" value="profile">
            <label>Current password<input type="password" name="current" required></label>
            <label>New password<input type="password" name="new" minlength="10" required></label>
            <button class="primary">Update password</button>
        </form>
    </section>
<?php } ?>
