<?php
$rawRate = $_POST['fine_per_day'] ?? '';
if (!is_numeric($rawRate) || (float)$rawRate < 0) {
    throw new RuntimeException('Enter a valid non-negative fine rate.');
}
$rate = (float)$rawRate;
db()->prepare("INSERT INTO settings(name,value) VALUES('fine_per_day',?) ON DUPLICATE KEY UPDATE value=VALUES(value)")
    ->execute([(string)$rate]);
flash('Settings saved.');
