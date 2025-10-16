<?php
header('Content-Type: text/plain; charset=utf-8');
echo "OpenAI 연결 진단\n";

$hasCurl = function_exists('curl_init');
echo "curl 확장: " . ($hasCurl ? 'OK' : 'MISSING') . "\n";
if (!$hasCurl) { exit(0); }

$ch = curl_init('https://api.openai.com/v1/models');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
$resp = curl_exec($ch);
if ($resp === false) {
    echo "cURL 오류: " . curl_error($ch) . "\n";
} else {
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    echo "HTTP 상태: $code\n";
    // 인증 없이 호출 시 401이 정상적으로 도달하면, 외부 네트워크/SSL은 통과한 것
    if ($code === 401) {
        echo "네트워크/SSL OK (인증 필요)\n";
    } else {
        echo "응답 일부: " . substr($resp, 0, 200) . "\n";
    }
}
curl_close($ch);



