<?php
$hasConfig = file_exists(__DIR__ . '/config.php');
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>사진 합성 베타</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="robots" content="noindex">
</head>
<body>
    <header class="site-header">
        <h1 class="text-3xl md:text-4xl font-extrabold">사진 합성 베타</h1>
        <p class="subtitle text-slate-400">3장 이상의 비슷한 사진에서 피사체/배경을 골라 하나로 합성</p>
    </header>

    <main class="container max-w-3xl mx-auto p-4">
        <?php if (!$hasConfig): ?>
        <section class="card border-amber-400">
            <h2 class="text-xl font-semibold mb-2">설정이 필요합니다</h2>
            <p class="mb-2">현재 폴더에 <code>config.php</code>가 없어도 업로드 페이지는 보이지만, 실제 처리에는 키가 필요합니다.</p>
            <p>
                다음 파일들이 같은 폴더에 있어야 합니다: <code>config.php</code>, <code>openai_client.php</code>.
                문제가 계속되면 <a class="text-blue-400 underline" href="setup-check.php">환경 점검</a>을 실행하세요.
            </p>
        </section>
        <?php endif; ?>
        <section class="card">
            <h2 class="text-xl font-semibold mb-3">사진 업로드</h2>
            <form class="grid gap-3" action="process.php" method="post" enctype="multipart/form-data">
                <input class="px-3 py-3 rounded-lg border border-slate-700 bg-[#0b1220]" type="file" name="photos[]" accept="image/*" multiple required>
                <p class="hint">최소 3장 이상의 비슷한 구도로 촬영된 사진을 선택해주세요.</p>
                <button class="px-4 py-2 rounded-lg bg-blue-500 hover:bg-blue-400 text-slate-900 font-bold" type="submit">분석 및 합성하기</button>
            </form>
        </section>

        <section class="ad-slot" aria-label="ad-slot-top">
            <div class="ad-placeholder">광고 영역 (향후 Google Ads 연동)</div>
        </section>

        <section class="card info">
            <h3 class="text-lg font-semibold mb-2">어떻게 동작하나요?</h3>
            <ol class="list-decimal pl-5 space-y-1 text-slate-300">
                <li>업로드된 사진들을 GPT-4o가 분석합니다.</li>
                <li>피사체가 가장 잘 나온 사진과 배경이 가장 깔끔한 사진을 고릅니다.</li>
                <li>선택된 영역을 바탕으로 하나의 사진으로 합성합니다.</li>
            </ol>
        </section>
    </main>

    <footer class="site-footer">
        <small>© <?= date('Y') ?> 사진 합성 베타</small>
    </footer>
</body>
</html>


