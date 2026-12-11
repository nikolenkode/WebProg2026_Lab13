<?php
$db = new PDO("sqlite:" . __DIR__ . "/log.db");
foreach ($db->query("SELECT * FROM messages") as $r) {
    echo "{$r['id']} | {$r['user_id']} | {$r['username']} | {$r['msg_date']} | {$r['text']}\n";
}