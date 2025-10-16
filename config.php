<?php
// OpenAI API 설정 (환경변수만 사용)
$envKey = getenv('OPENAI_API_KEY');
if (!defined('OPENAI_API_KEY')) {
    define('OPENAI_API_KEY', $envKey ?: '');
}

// 파일 저장 경로 설정
if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'uploads');
}
if (!defined('RESULTS_DIR')) {
    define('RESULTS_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'results');
}
if (!defined('LOGS_DIR')) {
    define('LOGS_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'logs');
}

// 디렉토리 생성 보장
if (!is_dir(UPLOAD_DIR)) { @mkdir(UPLOAD_DIR, 0777, true); }
if (!is_dir(RESULTS_DIR)) { @mkdir(RESULTS_DIR, 0777, true); }
if (!is_dir(LOGS_DIR)) { @mkdir(LOGS_DIR, 0777, true); }

// 기본 타임존
date_default_timezone_set('Asia/Seoul');


