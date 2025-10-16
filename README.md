## 사진 합성 베타 (PHP)

이 프로젝트는 3장 이상의 비슷한 사진을 업로드하면 GPT-4o가 피사체/배경을 선택하고, 간단한 크롭/합성으로 하나의 결과 이미지를 만드는 MVP 입니다.

### 요구사항
- PHP 8.1+
- GD 확장 (기본 포함 환경 권장)

### 설치 및 실행
1. 프로젝트를 PHP 빌트인 서버로 실행:
```bash
php -S localhost:8080 -t .
```
2. 브라우저에서 `http://localhost:8080/index.php` 접속.

### OpenAI API 키
- `config.php`에 키가 상수로 들어있습니다. 실제 배포에서는 환경변수 사용을 권장합니다.
- 모델은 `gpt-4o`를 사용합니다.

### 동작 개요
1. `index.php`에서 여러 이미지를 업로드.
2. `process.php`가 업로드 파일을 저장 후 Data URL로 변환.
3. `openai_client.php`에서 GPT-4o에 JSON 형식으로 bbox를 요청.
4. GD로 bbox를 기준으로 단순 합성하여 `results/`에 저장.

### 광고 연동
- `index.php`와 `process.php`에 광고 placeholder(`.ad-slot`)가 있습니다.
- 추후 Google Ads 스니펫을 해당 영역에 삽입하면 됩니다.

### 공유 호스팅 배포 팁
- 절대경로 대신 상대경로 사용으로 서브폴더에서도 동작합니다.
- Apache인 경우 `.htaccess`가 기본 진입을 `index.php`로 설정합니다.
- `uploads/`, `results/` 폴더는 웹루트 아래에 있어야 하며 PHP가 쓰기 권한을 가져야 합니다(퍼미션 755/775 권장).
- PHP에서 `curl`, `gd` 확장이 활성화되어야 OpenAI 호출 및 합성이 정상 동작합니다.


