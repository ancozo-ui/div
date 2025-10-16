<?php
$checks = [];

function addCheck(array &$checks, string $label, callable $fn) {
    try {
        $ok = $fn();
        $checks[] = [$label, $ok, $ok ? '' : ''];
    } catch (Throwable $e) {
        $checks[] = [$label, false, $e->getMessage()];
    }
}

addCheck($checks, 'config.php 존재', function() {
    return file_exists(__DIR__ . '/config.php');
});
addCheck($checks, 'openai_client.php 존재', function() {
    return file_exists(__DIR__ . '/openai_client.php');
});
addCheck($checks, 'uploads 폴더 쓰기 가능', function() {
    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $test = $dir . '/.write_test';
    $ok = @file_put_contents($test, 'ok') !== false;
    if ($ok) @unlink($test);
    return $ok;
});
addCheck($checks, 'results 폴더 쓰기 가능', function() {
    $dir = __DIR__ . '/results';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $test = $dir . '/.write_test';
    $ok = @file_put_contents($test, 'ok') !== false;
    if ($ok) @unlink($test);
    return $ok;
});
addCheck($checks, 'PHP curl 확장', function() { return extension_loaded('curl'); });
addCheck($checks, 'PHP gd 확장', function() { return extension_loaded('gd'); });

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>환경 점검</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header"><h1>환경 점검</h1></header>
    <main class="container">
        <section class="card">
            <h2>필수 항목</h2>
            <ul>
                <?php foreach ($checks as [$label, $ok, $msg]): ?>
                    <li style="color: <?= $ok ? '#22c55e' : '#ef4444' ?>;">
                        <?= htmlspecialchars($label) ?>: <?= $ok ? 'OK' : '문제 있음' ?>
                        <?php if (!$ok && $msg): ?> - <?= htmlspecialchars($msg) ?><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p><a href="index.php">돌아가기</a></p>
        </section>
    </main>
</body>
</html>




