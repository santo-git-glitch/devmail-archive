<?php
$db = new SQLite3('/data/data/com.termux/files/home/official_stack/qemu_archive.db');
$msgStatus = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['mbox_file'])) {
    $tmp = $_FILES['mbox_file']['tmp_name'];
    if (is_uploaded_file($tmp)) {
        $handle = fopen($tmp, 'r');
        $current = null;
        $inBody = false;
        $count = 0;

        $stmt = $db->prepare("INSERT INTO emails (sender, subject, date_str, category, body) VALUES (:sender, :subject, :date_str, :category, :body)");

        while (($line = fgets($handle)) !== false) {
            if (strpos($line, 'From ') === 0) {
                if ($current !== null) {
                    $stmt->bindValue(':sender', $current['from'], SQLITE3_TEXT);
                    $stmt->bindValue(':subject', $current['subject'], SQLITE3_TEXT);
                    $stmt->bindValue(':date_str', $current['date'], SQLITE3_TEXT);
                    $stmt->bindValue(':category', $current['category'], SQLITE3_TEXT);
                    $stmt->bindValue(':body', substr($current['body'], 0, 10000), SQLITE3_TEXT);
                    $stmt->execute();
                    $count++;
                }
                $current = ['from' => 'Unknown', 'subject' => '(No Subject)', 'date' => '', 'category' => 'Imported', 'body' => ''];
                $inBody = false;
            } elseif ($current !== null) {
                if (!$inBody) {
                    if (trim($line) === '') {
                        $inBody = true;
                    } elseif (stripos($line, 'From:') === 0) {
                        $current['from'] = trim(substr($line, 5));
                    } elseif (stripos($line, 'Subject:') === 0) {
                        $current['subject'] = trim(substr($line, 8));
                        $s = strtolower($current['subject']);
                        if (strpos($s, 'riscv') !== false) $current['category'] = 'RISC-V';
                        elseif (strpos($s, 'arm') !== false || strpos($s, 'aarch64') !== false) $current['category'] = 'ARM64';
                        elseif (strpos($s, 'x86') !== false || strpos($s, 'i386') !== false) $current['category'] = 'x86_64';
                        elseif (strpos($s, '[patch') !== false) $current['category'] = 'Code Patch';
                    } elseif (stripos($line, 'Date:') === 0) {
                        $current['date'] = trim(substr($line, 5));
                    }
                } else {
                    if (strlen($current['body']) < 10000) {
                        $current['body'] .= $line;
                    }
                }
            }
        }
        fclose($handle);
        $msgStatus = "Successfully imported $count new emails into the archive.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Import Mbox Archive</title>
<style>
  body { font-family: system-ui, sans-serif; background: #0b1120; color: #e2e8f0; padding: 24px; }
  .box { max-width: 600px; margin: auto; background: #111827; padding: 24px; border-radius: 12px; border: 1px solid #1f2937; }
  input[type=file] { margin: 16px 0; display: block; color: #94a3b8; }
  button { padding: 10px 18px; border-radius: 8px; border: none; background: #2563eb; color: #fff; font-weight: bold; cursor: pointer; }
  a { color: #60a5fa; text-decoration: none; display: inline-block; margin-top: 16px; }
  .alert { background: #064e3b; color: #a7f3d0; padding: 12px; border-radius: 8px; margin-bottom: 16px; }
</style>
</head>
<body>
<div class="box">
  <h2>Import New .mbox Archive</h2>
  <?php if ($msgStatus): ?><div class="alert"><?= htmlspecialchars($msgStatus) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data">
    <label>Select an .mbox file to append to the SQLite database:</label>
    <input type="file" name="mbox_file" required>
    <button type="submit">Upload &amp; Index</button>
  </form>
  <a href="/">Back to Dashboard</a>
</div>
</body>
</html>
