<?php
if ($page === 'settings') {
    $fee = (float)(db()->query("SELECT value FROM settings WHERE name='fine_per_day'")->fetchColumn() ?: 1);
    ?>
    <section class="panel">
        <h2>Library settings</h2>
        <form class="form-grid" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?=e(csrf())?>">
            <input type="hidden" name="action" value="setting">
            <input type="hidden" name="return_page" value="settings">
            <label>
                Fine per late day
                <input name="fine_per_day" type="number" step="0.01" min="0" value="<?=e($fee)?>">
            </label>
            <button class="primary">Save settings</button>
        </form>
    </section>
<?php } ?>
