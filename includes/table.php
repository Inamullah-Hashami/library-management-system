<?php
function table(array $headings, array $rows, bool $showActions=false): void
{
    ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <?php foreach ($headings as $heading): ?>
                        <th><?=e($heading)?></th>
                    <?php endforeach ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="<?=count($headings)?>" class="empty">No records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php foreach ($row as $value): ?>
                                <td>
                                    <?php if ($showActions && is_string($value) && str_starts_with($value, 'return:')): ?>
                                        <form method="post" onsubmit="return confirm('Mark this book as returned?')">
                                            <input type="hidden" name="csrf" value="<?=e(csrf())?>">
                                            <input type="hidden" name="action" value="return">
                                            <input type="hidden" name="return_page" value="returns">
                                            <input type="hidden" name="issue_id" value="<?=e(substr($value, 7))?>">
                                            <button class="small primary">Return book</button>
                                        </form>
                                    <?php elseif ($showActions && is_string($value) && str_starts_with($value, 'pay:')): ?>
                                        <form method="post">
                                            <input type="hidden" name="csrf" value="<?=e(csrf())?>">
                                            <input type="hidden" name="action" value="pay_fine">
                                            <input type="hidden" name="return_page" value="fines">
                                            <input type="hidden" name="id" value="<?=e(substr($value, 4))?>">
                                            <button class="small secondary">Mark paid</button>
                                        </form>
                                    <?php elseif ($showActions && is_string($value) && str_starts_with($value, 'toggleuser:')): ?>
                                        <form method="post" onsubmit="return confirm('Change this account status?')">
                                            <input type="hidden" name="csrf" value="<?=e(csrf())?>">
                                            <input type="hidden" name="action" value="toggle_user">
                                            <input type="hidden" name="return_page" value="users">
                                            <input type="hidden" name="id" value="<?=e(substr($value, 11))?>">
                                            <button class="small secondary">Toggle active</button>
                                        </form>
                                    <?php elseif ($showActions && is_string($value) && str_starts_with($value, 'viewbook:')): ?>
                                        <a class="text-link" href="?page=books&amp;view=<?=e(substr($value, 9))?>">Details</a>
                                    <?php elseif ($showActions && is_string($value) && str_starts_with($value, 'viewmember:')): ?>
                                        <a class="text-link" href="?page=members&amp;view=<?=e(substr($value, 11))?>">Details</a>
                                    <?php elseif ($showActions && is_string($value) && str_contains($value, '|')): ?>
                                        <?php foreach (explode('|', $value) as $item): ?>
                                            <?php [$operation, $id] = explode(':', $item, 2); ?>
                                            <?php $type = str_contains($operation, 'book') ? 'books' : (str_contains($operation, 'member') ? 'members' : 'categories'); ?>
                                            <?php if (str_starts_with($operation, 'edit')): ?>
                                                <a class="text-link" href="?page=<?=$type?>&amp;edit=<?=e($id)?>">Edit</a>
                                            <?php elseif (str_starts_with($operation, 'view')): ?>
                                                <a class="text-link" href="?page=<?=$type?>&amp;view=<?=e($id)?>">Details</a>
                                            <?php else: ?>
                                                <form class="inline-action" method="post" onsubmit="return confirm('Apply this action to the selected record?')">
                                                    <input type="hidden" name="csrf" value="<?=e(csrf())?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="return_page" value="<?=$type?>">
                                                    <input type="hidden" name="type" value="<?=$type === 'categories' ? 'category' : rtrim($type, 's')?>">
                                                    <input type="hidden" name="id" value="<?=e($id)?>">
                                                    <button class="small secondary"><?=str_starts_with($operation, 'deactivate') ? 'Deactivate' : 'Delete'?></button>
                                                </form>
                                            <?php endif ?>
                                        <?php endforeach ?>
                                    <?php else: ?>
                                        <?=e($value)?>
                                    <?php endif ?>
                                </td>
                            <?php endforeach ?>
                        </tr>
                    <?php endforeach ?>
                <?php endif ?>
            </tbody>
        </table>
    </div>
    <?php
}
