<?php
require_once __DIR__ . '/config.php';

function callOpenAIForImageSelection(array $dataUrls): array {
    // 메시지 구성: JSON만 반환하도록 강제
    $system = [
        'role' => 'system',
        'content' => 'You are a vision assistant. Given 3 or more similar photos, pick: (a) best subject region (sharp face/body, minimal motion blur) and (b) best background region (clean composition, fewer obstructions). Return STRICT JSON only.'
    ];

    $userContent = [];
    $userContent[] = [ 'type' => 'text', 'text' => "Return ONLY compact JSON with this schema: {\n  \"chosen_subject_index\": number,\n  \"subject_bbox\": {\"x\": number, \"y\": number, \"width\": number, \"height\": number},\n  \"chosen_background_index\": number,\n  \"background_bbox\": {\"x\": number, \"y\": number, \"width\": number, \"height\": number}\n}\n- Index is 0-based over provided images.\n- BBoxes are in pixel coordinates of the original image.\n- If unsure, approximate a tight rectangle around the subject and a wide rectangle for background." ];

    foreach ($dataUrls as $i => $url) {
        $userContent[] = [
            'type' => 'input_image',
            'image_url' => [ 'url' => $url ]
        ];
    }

    $payload = [
        'model' => 'gpt-4o',
        'messages' => [ $system, [ 'role' => 'user', 'content' => $userContent ] ],
        'temperature' => 0.2,
        'response_format' => [ 'type' => 'json_object' ]
    ];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . OPENAI_API_KEY
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('OpenAI 요청 실패: ' . $err);
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code < 200 || $code >= 300) {
        throw new RuntimeException('OpenAI 응답 오류 (HTTP ' . $code . '): ' . $raw);
    }
    $json = json_decode($raw, true);
    $text = $json['choices'][0]['message']['content'] ?? '';
    $parsed = json_decode($text, true);
    if (!is_array($parsed)) {
        throw new RuntimeException('OpenAI JSON 파싱 실패: ' . $text);
    }
    // 간단한 유효성 검사
    foreach (['chosen_subject_index','subject_bbox','chosen_background_index','background_bbox'] as $key) {
        if (!array_key_exists($key, $parsed)) {
            throw new RuntimeException('OpenAI JSON 필드 누락: ' . $key);
        }
    }
    return $parsed;
}


