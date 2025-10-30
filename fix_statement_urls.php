<?php
require_once 'config.php';

try {
    $stmt = $pdo->query("SELECT id, download_url FROM statements WHERE download_url IS NOT NULL AND download_url != ''");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $count = 0;
    foreach ($rows as $r) {
        $url = $r['download_url'];
        if ($url === '') continue;
        // If url already starts with /db/ or with http, skip
        if (strpos($url, '/db/') === 0 || strpos($url, 'http://') === 0 || strpos($url, 'https://') === 0) continue;
        // Otherwise prefix with /db/
        $new = '/db/' . ltrim($url, '/');
        $upd = $pdo->prepare('UPDATE statements SET download_url = ? WHERE id = ?');
        $upd->execute([$new, $r['id']]);
        $count++;
        echo "Updated statement {$r['id']} -> {$new}\n";
    }
    echo "Done. Updated {$count} rows.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
