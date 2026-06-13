<?php
session_start();
include 'db.php';

$mode = $_GET['mode'] ?? $_POST['mode'] ?? 'single';

// [1] 페이즈 1: 세트 종료 후 첫 진입 (GET) -> 현재 세트 픽을 피어리스 리스트에 즉시 안전하게 잠금
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_SESSION['blue_picks']) && is_array($_SESSION['blue_picks']) && count($_SESSION['blue_picks']) === 5) {
        foreach ($_SESSION['blue_picks'] as $p) { $_SESSION['fearless_list'][] = trim($p); }
        foreach ($_SESSION['red_picks'] as $p) { $_SESSION['fearless_list'][] = trim($p); }
        $_SESSION['fearless_list'] = array_unique($_SESSION['fearless_list']);
    }
    
    // 다음 진행할 세트 번호 계산
    $next_set = ($_SESSION['set_num'] ?? 1) + 1;
?>
    <!DOCTYPE html>
    <html lang="ko">
    <head>
        <meta charset="UTF-8">
        <title>LCK 세트 진형 및 선택권 설정</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.css" />
        <style>
            body { background: #010a13; color: white; font-family: 'Pretendard', sans-serif; margin: 0; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
            .setup-box { background: rgba(0,0,0,0.85); border: 2px solid #c89b3c; border-radius: 8px; padding: 40px; width: 480px; box-shadow: 0 0 30px rgba(200,155,60,0.2); text-align: center; }
            h1 { color: #c89b3c; font-size: 24px; margin-bottom: 5px; letter-spacing: 1px; }
            .set-indicator { font-size: 14px; color: #888; margin-bottom: 30px; font-weight: bold; }
            .section-title { font-size: 13px; color: #a09b8c; text-align: left; font-weight: bold; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.5px; }
            .radio-group { display: flex; gap: 12px; margin-bottom: 25px; }
            .radio-label { flex: 1; border: 1px solid #444; background: #12181d; padding: 14px; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: bold; transition: 0.15s; color: #888; }
            .radio-group input[type="radio"] { display: none; }
            
            /* 블루/레드 테마 선택 시 하이라이트 */
            .radio-group input[value="BLUE"]:checked + .radio-label { border-color: #1a78ae; background: rgba(26,120,174,0.15); color: #1a78ae; box-shadow: 0 0 10px rgba(26,120,174,0.3); }
            .radio-group input[value="RED"]:checked + .radio-label { border-color: #c83c3c; background: rgba(200,60,60,0.15); color: #c83c3c; box-shadow: 0 0 10px rgba(200,60,60,0.3); }
            
            /* 퍼스트/세컨드 픽 선택 시 하이라이트 */
            .radio-group input[value="FIRST"]:checked + .radio-label { border-color: #c89b3c; background: rgba(200,155,60,0.15); color: #c89b3c; box-shadow: 0 0 10px rgba(200,155,60,0.3); }
            .radio-group input[value="SECOND"]:checked + .radio-label { border-color: #c89b3c; background: rgba(200,155,60,0.15); color: #c89b3c; box-shadow: 0 0 10px rgba(200,155,60,0.3); }
            
            .submit-btn { width: 100%; padding: 15px; background: #c89b3c; color: black; border: none; font-weight: bold; font-size: 15px; border-radius: 4px; cursor: pointer; margin-top: 10px; transition: 0.2s; }
            .submit-btn:hover { background: #e0b85c; transform: translateY(-1px); }
            .info-text { font-size: 11px; color: #555; margin-top: 15px; }
        </style>
    </head>
    <body>
    <div class="setup-box">
        <h1>NEXT SET INTERACTION</h1>
        <div class="set-indicator">NEXT GAME : <?php echo $next_set; ?>세트 세팅 (<?php echo strtoupper($mode); ?> MODE)</div>
        
        <form method="POST" action="next_game.php">
            <input type="hidden" name="mode" value="<?php echo $mode; ?>">
            
            <div class="section-title">▶ 진형 선택 (SIDE SELECTION)</div>
            <div class="radio-group">
                <input type="radio" name="side" id="sideBlue" value="BLUE" checked>
                <label for="sideBlue" class="radio-label">BLUE TEAM</label>
                
                <input type="radio" name="side" id="sideRed" value="RED">
                <label for="sideRed" class="radio-label">RED TEAM</label>
            </div>
            
            <div class="section-title">▶ 선택권 설정 (PICK PRIORITY)</div>
            <div class="radio-group">
                <input type="radio" name="order" id="pickFirst" value="FIRST" checked>
                <label for="pickFirst" class="radio-label">FIRST PICK (선픽)</label>
                
                <input type="radio" name="order" id="pickSecond" value="SECOND">
                <label for="pickSecond" class="radio-label">SECOND PICK (후픽)</label>
            </div>
            
            <button type="submit" class="submit-btn"><?php echo $next_set; ?>세트 드래프트 시작 ⚔️</button>
        </form>
        <div class="info-text">※ 세트 이동 시 이전 게임의 모든 선택 캐릭터는 피어리스 룰에 의해 하이라이트 봉인됩니다.</div>
    </div>
    </body>
    </html>
<?php
    exit;
}

// [2] 페이즈 2: 유저가 설정을 마치고 제출했을 때 (POST) -> 세션 초기화 및 다음 세트 주입 주행
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 세트 번호 증가 및 진형 데이터 세션에 안전하게 고정
    $_SESSION['set_num'] = ($_SESSION['set_num'] ?? 1) + 1;
    $_SESSION['first_pick_side'] = $_POST['side'];
    
    // 현재 진행 카드 슬롯 완전 무결 세탁 (피어리스 데이터는 보존)
    $_SESSION['blue_bans'] = [];
    $_SESSION['red_bans'] = [];
    $_SESSION['blue_picks'] = [];
    $_SESSION['red_picks'] = [];
    $_SESSION['all_unavailable'] = [];
    $_SESSION['pick_count'] = 0;

    // 만약 멀티플레이 환경이면 공용 MySQL 레코드 칠판까지 동시 리셋 연동
    if ($mode === 'multi') {
        $sync_keys = ['blue_bans', 'red_bans', 'blue_picks', 'red_picks', 'all_unavailable', 'pick_count', 'fearless_list', 'set_num', 'first_pick_side'];
        $to_sync = [];
        foreach ($sync_keys as $k) {
            $to_sync[$k] = $_SESSION[$k];
        }
        $payload_json = mysqli_real_escape_string($conn, json_encode($to_sync));
        mysqli_query($conn, "UPDATE draft_state SET pick_count = 0, payload = '$payload_json' WHERE id = 1");
        
        header("Location: multi.php");
    } else {
        // 로컬 싱글 모드면 세션 들고 select 코어로 진입
        header("Location: select.php");
    }
    exit;
}
