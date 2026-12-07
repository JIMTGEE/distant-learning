<?php
require dirname(__DIR__) . '/src/bootstrap.php';
Auth::requireAdmin();
$title = 'Admin'; $active = 'admin';
require dirname(__DIR__) . '/templates/header.php';
$logs = Database::all('SELECT l.created_at,l.category,l.description,p.display_name FROM activity_logs l LEFT JOIN profiles p ON p.user_id=l.user_id ORDER BY l.id DESC LIMIT 50');
?>
<section class="page-head"><h1>Activity monitor</h1><p class="lede">The latest 50 events across the platform.</p>
<div class="table-wrap"><table><thead><tr><th>Time</th><th>Learner</th><th>Type</th><th>Event</th></tr></thead><tbody>
<?php foreach ($logs as $l): ?><tr><td><?= e($l['created_at']) ?></td><td><?= e($l['display_name'] ?? '—') ?></td><td><?= e($l['category']) ?></td><td><?= e($l['description']) ?></td></tr>
<?php endforeach; if (!$logs): ?><tr><td colspan="4">No activity yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require dirname(__DIR__) . '/templates/footer.php';
