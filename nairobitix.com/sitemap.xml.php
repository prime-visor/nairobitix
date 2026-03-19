<?php
header("Content-Type: application/xml; charset=utf-8");
require_once 'includes/config.php';

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc><?php echo BASE_URL; ?></loc>
        <priority>1.0</priority>
    </url>
    <url>
        <loc><?php echo BASE_URL; ?>events</loc>
        <priority>0.9</priority>
    </url>
    <url>
        <loc><?php echo BASE_URL; ?>affiliate/</loc>
        <priority>0.7</priority>
    </url>
    <url>
        <loc><?php echo BASE_URL; ?>contact</loc>
        <priority>0.7</priority>
    </url>
    <url>
        <loc><?php echo BASE_URL; ?>privacy</loc>
        <priority>0.3</priority>
    </url>
    <url>
        <loc><?php echo BASE_URL; ?>terms</loc>
        <priority>0.3</priority>
    </url>
    <?php
    $stmt = $pdo->query("SELECT slug FROM events WHERE status = 'active'");
    while ($row = $stmt->fetch()) {
        echo '<url>';
        echo '<loc>' . BASE_URL . 'events/' . $row['slug'] . '</loc>';
        echo '<priority>0.8</priority>';
        echo '</url>';
    }
    ?>
</urlset>
