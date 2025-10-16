<?php
header('Content-Type: text/html; charset=utf-8');

$logFile = __DIR__ . '/logs/app.log';
$logs = '';

if (file_exists($logFile)) {
    $logs = file_get_contents($logFile);
    if (empty($logs)) {
        $logs = '로그 파일이 비어있습니다.';
    }
} else {
    $logs = '로그 파일이 아직 생성되지 않았습니다.';
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>에러 로그 보기</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="p-4">
    <main class="container max-w-4xl mx-auto">
        <section class="card">
            <h2 class="text-xl font-semibold mb-3">에러 로그</h2>
            <div class="bg-gray-900 p-4 rounded-lg overflow-auto">
                <pre class="text-sm text-gray-300 whitespace-pre-wrap"><?= htmlspecialchars($logs) ?></pre>
            </div>
            <p class="mt-4">
                <a class="btn secondary" href="index.php">홈으로</a>
                <a class="btn" href="view-logs.php">새로고침</a>
            </p>
        </section>
    </main>
</body>
</html>

