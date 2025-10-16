<?php
header('Content-Type: text/html; charset=utf-8');

function statusBadge($ok){
    return $ok ? '<span style="color:#22c55e">OK</span>' : '<span style="color:#ef4444">FAIL</span>';
}

$results = [];

// PHP basics
$results['php_version'] = PHP_VERSION;
$results['extensions'] = [
  'curl' => extension_loaded('curl'),
  'gd'   => extension_loaded('gd'),
];

// Files existence
$base = __DIR__;
$exists = [
  'config.php' => file_exists($base . '/config.php'),
  'openai_client.php' => file_exists($base . '/openai_client.php'),
  'uploads dir' => is_dir($base . '/uploads'),
  'results dir' => is_dir($base . '/results'),
];

// Write tests
$write = [];
foreach (['uploads','results'] as $d){
  $dir = $base . '/' . $d;
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  $testFile = $dir . '/.perm_test_' . uniqid();
  $ok = @file_put_contents($testFile, 'ok') !== false;
  if ($ok) @unlink($testFile);
  $write[$d] = $ok;
}

// OpenAI reachability (no auth expected -> 401 is good)
$network = ['curl' => extension_loaded('curl'), 'http_code' => null, 'error' => null];
if ($network['curl']){
  $ch = curl_init('https://api.openai.com/v1/models');
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_TIMEOUT, 10);
  curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
  $resp = curl_exec($ch);
  if ($resp === false){
    $network['error'] = curl_error($ch);
  } else {
    $network['http_code'] = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  }
  curl_close($ch);
}

// Render
?>
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>진단 결과</title>
  <link rel="stylesheet" href="style.css">
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="p-4">
  <main class="container max-w-3xl mx-auto">
    <section class="card">
      <h2 class="text-xl font-semibold mb-3">서버 진단</h2>
      <ul class="space-y-1">
        <li>PHP 버전: <strong><?= htmlspecialchars($results['php_version']) ?></strong></li>
        <li>확장(curl): <?= statusBadge($results['extensions']['curl']) ?></li>
        <li>확장(gd): <?= statusBadge($results['extensions']['gd']) ?></li>
      </ul>
    </section>

    <section class="card">
      <h3 class="text-lg font-semibold mb-2">파일/폴더</h3>
      <ul class="space-y-1">
        <?php foreach ($exists as $k=>$v): ?>
          <li><?= htmlspecialchars($k) ?>: <?= statusBadge($v) ?></li>
        <?php endforeach; ?>
        <?php foreach ($write as $k=>$v): ?>
          <li><?= htmlspecialchars($k) ?> 쓰기: <?= statusBadge($v) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section class="card">
      <h3 class="text-lg font-semibold mb-2">OpenAI 네트워크</h3>
      <p>curl: <?= statusBadge($network['curl']) ?>
      <?php if ($network['http_code'] !== null): ?>
        · HTTP 상태: <strong><?= (int)$network['http_code'] ?></strong>
        <?php if ((int)$network['http_code'] === 401): ?>
          <span class="text-green-400">(네트워크/SSL OK)</span>
        <?php endif; ?>
      <?php endif; ?>
      <?php if ($network['error']): ?>
        <div class="mt-2 text-red-400">cURL 오류: <?= htmlspecialchars($network['error']) ?></div>
      <?php endif; ?></p>
    </section>

    <p class="mt-4"><a class="btn" href="index.php">홈으로</a></p>
  </main>
</body>
</html>




