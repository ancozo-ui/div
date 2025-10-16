<?php
if (!file_exists(__DIR__ . '/config.php')) {
    http_response_code(500);
    $error = 'config.php 파일이 없습니다. 같은 폴더에 업로드 후 다시 시도하세요.';
    // 로그 기록
    @file_put_contents(__DIR__ . '/logs/app.log', '[' . date('c') . "] ERROR: config.php missing\n", FILE_APPEND);
} else {
    require_once __DIR__ . '/config.php';
    if (!file_exists(__DIR__ . '/openai_client.php')) {
        http_response_code(500);
        $error = 'openai_client.php 파일이 없습니다. 같은 폴더에 업로드 후 다시 시도하세요.';
        // 로그 기록
        @file_put_contents(__DIR__ . '/logs/app.log', '[' . date('c') . "] ERROR: openai_client.php missing\n", FILE_APPEND);
    } else {
        require_once __DIR__ . '/openai_client.php';
    }
}

function toDataUrl(string $filePath): string {
    $mime = mime_content_type($filePath) ?: 'image/jpeg';
    $data = base64_encode(file_get_contents($filePath));
    return 'data:' . $mime . ';base64,' . $data;
}

function saveUploads(array $files): array {
    $saved = [];
    foreach ($files['name'] as $i => $name) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) { continue; }
        $tmp = $files['tmp_name'][$i];
        // MIME/크기 검증
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmp) ?: '';
        finfo_close($finfo);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
        if (!isset($allowed[$mime])) { continue; }
        $size = filesize($tmp) ?: 0;
        if ($size <= 0 || $size > 32 * 1024 * 1024) { continue; } // 32MB 제한

        $ext = $allowed[$mime];
        $safe = uniqid('img_', true) . '.' . strtolower($ext);
        $dest = UPLOAD_DIR . DIRECTORY_SEPARATOR . $safe;
        if (!move_uploaded_file($tmp, $dest)) {
            // 일부 환경에서는 move가 실패할 수 있어 copy로 보조
            if (!copy($tmp, $dest)) { continue; }
        }
        $saved[] = $dest;
    }
    return $saved;
}

function loadImage(string $path) {
    $mime = mime_content_type($path) ?: '';
    if (strpos($mime, 'png') !== false) return imagecreatefrompng($path);
    if (strpos($mime, 'gif') !== false) return imagecreatefromgif($path);
    return imagecreatefromjpeg($path);
}

function cropToBbox($im, array $bbox) {
    $x = max(0, (int)round($bbox['x'] ?? 0));
    $y = max(0, (int)round($bbox['y'] ?? 0));
    $w = max(1, (int)round($bbox['width'] ?? imagesx($im)));
    $h = max(1, (int)round($bbox['height'] ?? imagesy($im)));
    $dst = imagecreatetruecolor($w, $h);
    imagealphablending($dst, true);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefill($dst, 0, 0, $transparent);
    imagecopy($dst, $im, 0, 0, $x, $y, $w, $h);
    return $dst;
}

function compositeCenter($bg, $subject) {
    $bgW = imagesx($bg); $bgH = imagesy($bg);
    $subW = imagesx($subject); $subH = imagesy($subject);

    // 배경 기준으로 피사체를 40% 폭으로 스케일
    $targetW = (int)round($bgW * 0.4);
    $scale = $targetW / max(1, $subW);
    $targetH = (int)round($subH * $scale);

    $scaled = imagecreatetruecolor($targetW, $targetH);
    imagealphablending($scaled, false);
    imagesavealpha($scaled, true);
    $transparent = imagecolorallocatealpha($scaled, 0, 0, 0, 127);
    imagefill($scaled, 0, 0, $transparent);
    imagecopyresampled($scaled, $subject, 0, 0, 0, 0, $targetW, $targetH, $subW, $subH);

    $dstX = (int)round(($bgW - $targetW) / 2);
    $dstY = (int)round($bgH - $targetH - ($bgH * 0.08)); // 하단에서 조금 위로

    // GD는 알파 블렌딩 copy가 까다로워서 간단히 merge 처리
    imagealphablending($bg, true);
    imagecopy($bg, $scaled, $dstX, $dstY, 0, 0, $targetW, $targetH);
    imagedestroy($scaled);
    return $bg;
}

try {
    if (isset($error)) { throw new RuntimeException($error); }
    if (!isset($_FILES['photos'])) { throw new RuntimeException('파일이 업로드되지 않았습니다.'); }
    $paths = saveUploads($_FILES['photos']);
    if (count($paths) < 3) { throw new RuntimeException('최소 3장의 사진이 필요합니다.'); }

    // Data URL 변환
    $dataUrls = array_map('toDataUrl', $paths);

    // GPT-4o에게 선택 요청
    $selection = callOpenAIForImageSelection($dataUrls);

    $subIdx = (int)$selection['chosen_subject_index'];
    $bgIdx = (int)$selection['chosen_background_index'];
    if (!isset($paths[$subIdx], $paths[$bgIdx])) {
        throw new RuntimeException('OpenAI가 반환한 인덱스가 범위를 벗어났습니다.');
    }

    $subjectImg = loadImage($paths[$subIdx]);
    $backgroundImg = loadImage($paths[$bgIdx]);
    if (!$subjectImg || !$backgroundImg) { throw new RuntimeException('이미지 로딩 실패'); }

    // 단순 bbox 크롭으로 MVP 구현 (정교한 마스킹은 향후 개선)
    $subjectCrop = cropToBbox($subjectImg, $selection['subject_bbox']);
    $backgroundCrop = cropToBbox($backgroundImg, $selection['background_bbox']);

    // 배경을 기준으로 피사체 합성
    $composited = compositeCenter($backgroundCrop, $subjectCrop);

    // 결과 저장
    $outName = 'result_' . uniqid() . '.png';
    $outPath = RESULTS_DIR . DIRECTORY_SEPARATOR . $outName;
    imagesavealpha($composited, true);
    imagepng($composited, $outPath, 6);

    // 리소스 정리
    imagedestroy($subjectImg);
    imagedestroy($backgroundImg);
    imagedestroy($subjectCrop);
    // $backgroundCrop는 composited에 재사용되어 해제 생략 가능하지만 명시적으로 정리
    // imagedestroy($backgroundCrop); // composited가 참조 중일 수 있어 생략

} catch (Throwable $e) {
    http_response_code(500);
    $error = $e->getMessage();
    // 상세 로그 기록 (스택 트레이스 포함)
    $logEntry = '[' . date('c') . "] ERROR: " . $e->getMessage() . "\n";
    $logEntry .= "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
    $logEntry .= "Stack trace:\n" . $e->getTraceAsString() . "\n\n";
    @file_put_contents(__DIR__ . '/logs/app.log', $logEntry, FILE_APPEND);
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>처리 결과 - 사진 합성 베타</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="robots" content="noindex">
</head>
<body>
    <header class="site-header">
        <h1 class="text-3xl md:text-4xl font-extrabold">처리 결과</h1>
    </header>
    <main class="container max-w-3xl mx-auto p-4">
        <?php if (isset($error)): ?>
            <section class="card">
                <h2 class="text-xl font-semibold mb-2">오류가 발생했습니다</h2>
                <p class="mb-2"><?= htmlspecialchars($error) ?></p>
                <p><a class="text-blue-400 underline" href="index.php">돌아가기</a></p>
            </section>
        <?php else: ?>
            <section class="card">
                <h2 class="text-xl font-semibold mb-3">합성 이미지</h2>
                <img class="result-img mb-3" src="<?= 'results/' . htmlspecialchars($outName) ?>" alt="합성 결과">
                <p class="space-x-2">
                    <a class="btn secondary" href="<?= 'results/' . htmlspecialchars($outName) ?>" download>이미지 다운로드</a>
                    <a class="btn" href="index.php">다시 시도</a>
                </p>
            </section>
            <section class="ad-slot" aria-label="ad-slot-bottom">
                <div class="ad-placeholder">광고 영역 (향후 Google Ads 연동)</div>
            </section>
        <?php endif; ?>
    </main>
    <footer class="site-footer">
        <small>© <?= date('Y') ?> 사진 합성 베타</small>
    </footer>
</body>
</html>


