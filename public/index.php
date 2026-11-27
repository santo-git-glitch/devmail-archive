<?php
$db = new SQLite3('/data/data/com.termux/files/home/official_stack/qemu_archive.db');

if (isset($_GET['download_id'])) {
    $id = (int)$_GET['download_id'];
    $row = $db->querySingle("SELECT subject, sender, date_str, body FROM emails WHERE id = $id", true);
    if ($row) {
        $filename = "patch_" . $id . ".patch";
        header('Content-Type: text/x-patch; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo "From: " . $row['sender'] . "\n";
        echo "Date: " . $row['date_str'] . "\n";
        echo "Subject: " . $row['subject'] . "\n\n";
        echo $row['body'];
        exit;
    }
}

$q = trim($_GET['q'] ?? '');
$cat = trim($_GET['cat'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$stats = [];
$resStats = $db->query("SELECT category, COUNT(*) as cnt FROM emails GROUP BY category ORDER BY cnt DESC");
while ($row = $resStats->fetchArray(SQLITE3_ASSOC)) {
    $stats[] = $row;
}

$where = ["1=1"];
if ($q !== '') {
    $safeQ = SQLite3::escapeString($q);
    $where[] = "(subject LIKE '%$safeQ%' OR sender LIKE '%$safeQ%' OR body LIKE '%$safeQ%')";
}
if ($cat !== '') {
    $safeCat = SQLite3::escapeString($cat);
    $where[] = "category = '$safeCat'";
}
$whereSql = implode(" AND ", $where);

$total = $db->querySingle("SELECT COUNT(*) FROM emails WHERE $whereSql");
$results = $db->query("SELECT * FROM emails WHERE $whereSql ORDER BY id ASC LIMIT $limit OFFSET $offset");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DevMail Intelligence Dashboard</title>
<style>
  body { font-family: system-ui, sans-serif; background: #0b1120; color: #e2e8f0; margin: 0; padding: 16px; }
  .container { max-width: 960px; margin: auto; }
  .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #1e293b; padding-bottom: 12px; flex-wrap: wrap; gap: 8px; }
  .stats { display: flex; flex-wrap: wrap; gap: 8px; margin: 16px 0; }
  .badge { background: #1e293b; border: 1px solid #334155; padding: 6px 12px; border-radius: 20px; font-size: 0.85em; color: #93c5fd; text-decoration: none; }
  .badge.active { background: #2563eb; color: #fff; border-color: #3b82f6; }
  .search-bar { display: flex; gap: 8px; margin-bottom: 16px; }
  input { flex: 1; padding: 10px 14px; border-radius: 8px; border: 1px solid #334155; background: #1e293b; color: #fff; }
  button { padding: 10px 18px; border-radius: 8px; border: none; background: #3b82f6; color: #fff; font-weight: bold; cursor: pointer; }
  .card { background: #111827; border: 1px solid #1f2937; border-radius: 10px; padding: 14px; margin-bottom: 12px; }
  .tag { background: #1d4ed8; font-size: 0.75em; padding: 2px 8px; border-radius: 4px; margin-right: 8px; }
  .btn-dl { float: right; background: #059669; color: #fff; padding: 4px 10px; border-radius: 6px; font-size: 0.8em; text-decoration: none; }
  .meta { font-size: 0.85em; color: #9ca3af; margin: 6px 0; }
  pre { background: #030712; padding: 12px; border-radius: 6px; overflow-x: auto; font-size: 0.82em; color: #a7f3d0; white-space: pre-wrap; }
  .nav { margin: 16px 0; display: flex; gap: 16px; align-items: center; }
  .nav a, .api-link { color: #60a5fa; text-decoration: none; }
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h2>DevMail Archive Engine</h2>
    <div>
      <a href="/py-api/stats" target="_blank" class="api-link">[JSON Stats API]</a> |
      <span>Total: <strong><?= $total ?></strong></span>
    </div>
  </div>

  <div class="stats">
    <a href="?" class="badge <?= $cat === '' ? 'active' : '' ?>">All</a>
    <?php foreach ($stats as $st): ?>
      <a href="?cat=<?= urlencode($st['category']) ?>&q=<?= urlencode($q) ?>" class="badge <?= $cat === $st['category'] ? 'active' : '' ?>">
        <?= htmlspecialchars($st['category']) ?> (<?= $st['cnt'] ?>)
      </a>
    <?php endforeach; ?>
  </div>

  <form class="search-bar" method="get">
    <input type="hidden" name="cat" value="<?= htmlspecialchars($cat) ?>">
    <input type="text" name="q" placeholder="Search code, patch, author, or function..." value="<?= htmlspecialchars($q) ?>">
    <button type="submit">Search</button>
  </form>

  <div class="nav">
    <?php if ($page > 1): ?><a href="?cat=<?= urlencode($cat) ?>&q=<?= urlencode($q) ?>&page=<?= $page - 1 ?>">Previous Page</a><?php endif; ?>
    <span>Page <?= $page ?> / <?= max(1, ceil($total / $limit)) ?></span>
    <?php if ($page * $limit < $total): ?><a href="?cat=<?= urlencode($cat) ?>&q=<?= urlencode($q) ?>&page=<?= $page + 1 ?>">Next Page</a><?php endif; ?>
  </div>

  <?php while ($row = $results->fetchArray(SQLITE3_ASSOC)): ?>
    <div class="card">
      <a href="?download_id=<?= $row['id'] ?>" class="btn-dl">Download .patch</a>
      <div><span class="tag"><?= htmlspecialchars($row['category']) ?></span><strong><?= htmlspecialchars($row['subject']) ?></strong></div>
      <div class="meta">From: <?= htmlspecialchars($row['sender']) ?> | Date: <?= htmlspecialchars($row['date_str']) ?></div>
      <details>
        <summary style="cursor:pointer; color:#38bdf8; font-size:0.9em;">View Source Code &amp; Message Body</summary>
        <pre><?= htmlspecialchars($row['body']) ?></pre>
      </details>
    </div>
  <?php endwhile; ?>
</div>
</body>
</html>
