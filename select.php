<?php
session_start();
include 'db.php';

// [1] 수문장 로직 (설정 안 되어 있으면 강제 송환)
if (!isset($_SESSION['first_pick_side'])) {
    header("Location: setup.php");
    exit;
}

// [2] 모든 변수 초기화 및 세션 방어
if (!isset($_SESSION['set_num'])) $_SESSION['set_num'] = 1;
if (!isset($_SESSION['pick_count'])) $_SESSION['pick_count'] = 0;
if (!isset($_SESSION['fearless_list'])) $_SESSION['fearless_list'] = [];

// [★추가] 웹 서버도 실시간 최신 롤 패치 버전을 자동으로 가져오도록 세팅 (최초 1회만 호출하여 최적화)
if (!isset($_SESSION['lol_version'])) {
    $v_json = @file_get_contents("https://ddragon.leagueoflegends.com/api/versions.json");
    if ($v_json) {
        $versions = json_decode($v_json, true);
        $_SESSION['lol_version'] = $versions[0]; // 가장 최신 버전 저장
    } else {
        $_SESSION['lol_version'] = '16.1.1'; // API 호출 실패 시 비상용 폴백 버전
    }
}

$keys = ['blue_bans', 'red_bans', 'blue_picks', 'red_picks', 'all_unavailable'];
foreach ($keys as $key) {
    if (!isset($_SESSION[$key]) || !is_array($_SESSION[$key])) $_SESSION[$key] = [];
}

// [3] 포지션 필터 로직 추가
$pos_filter = $_GET['pos'] ?? 'ALL'; // URL 파라미터로 포지션 받음

// [4] 드래프트 순서 (기본 제공하신 20단계 유지)
$draft_order = [
    ['type' => 'BAN',  'team' => 'BLUE'], ['type' => 'BAN',  'team' => 'RED'], 
    ['type' => 'BAN',  'team' => 'BLUE'], ['type' => 'BAN',  'team' => 'RED'],
    ['type' => 'BAN',  'team' => 'BLUE'], ['type' => 'BAN',  'team' => 'RED'],
    ['type' => 'PICK', 'team' => 'BLUE'], ['type' => 'PICK', 'team' => 'RED'], 
    ['type' => 'PICK', 'team' => 'RED'],  ['type' => 'PICK', 'team' => 'BLUE'],
    ['type' => 'PICK', 'team' => 'BLUE'], ['type' => 'PICK', 'team' => 'RED'],
    ['type' => 'BAN',  'team' => 'RED'],  ['type' => 'BAN',  'team' => 'BLUE'], 
    ['type' => 'BAN',  'team' => 'RED'],  ['type' => 'BAN',  'team' => 'BLUE'],
    ['type' => 'PICK', 'team' => 'RED'],  ['type' => 'PICK', 'team' => 'BLUE'], 
    ['type' => 'PICK', 'team' => 'BLUE'], ['type' => 'PICK', 'team' => 'RED']
];

$count = $_SESSION['pick_count'];
$is_finished = ($count >= 20);

// [5] 클릭 시 데이터 처리
if (!$is_finished && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $phase = $draft_order[$count]['type'];
    $team  = $draft_order[$count]['team'];

    if (!in_array($id, $_SESSION['all_unavailable']) && !in_array($id, $_SESSION['fearless_list'])) {
        if ($phase == "BAN") {
            if ($team == "BLUE") $_SESSION['blue_bans'][] = $name;
            else $_SESSION['red_bans'][] = $name;
        } else {
            if ($team == "BLUE") $_SESSION['blue_picks'][] = $name;
            else $_SESSION['red_picks'][] = $name;
        }
        $_SESSION['all_unavailable'][] = $id;
        $_SESSION['pick_count']++;
        header("Location: select.php?pos=" . $pos_filter); // 필터 유지하며 리로드
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>Bo5 Fearless Draft</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.css" />
    <style>
        body { background: #010a13; color: white; font-family: 'Pretendard', sans-serif; margin: 0; text-align: center; }
        .header { background: #000; padding: 20px; border-bottom: 2px solid #c89b3c; }
        .main { display: flex; justify-content: space-between; padding: 20px; min-height: 600px; }
        .side { width: 220px; background: rgba(0,0,0,0.7); padding: 15px; border-radius: 5px; }
        .blue { border-left: 5px solid #1a78ae; }
        .red { border-right: 5px solid #c83c3c; }
        .center-content { flex: 1; padding: 0 20px; }
        
        /* 포지션 필터 스타일 */
        .pos-tabs { display: flex; justify-content: center; gap: 10px; margin-bottom: 20px; }
        .pos-btn { background: #1e2328; color: #a09b8c; border: 1px solid #463714; padding: 10px 20px; text-decoration: none; font-size: 14px; }
        .pos-btn:hover, .pos-btn.active { border-color: #c89b3c; color: #c89b3c; background: #2a3035; }

        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px; }
        .champ-card { background: #1e2328; border: 1px solid #463714; color: #a09b8c; padding: 10px; cursor: pointer; font-size: 12px; transition: 0.2s; display: block; width: 100%; box-sizing: border-box; }
        .champ-card:hover { border-color: #f0e6d2; color: #f0e6d2; transform: translateY(-2px); }
        .disabled { opacity: 0.1; filter: grayscale(100%); pointer-events: none; }
        .ban-list { font-size: 11px; color: #ff4e50; min-height: 60px; border-bottom: 1px solid #333; margin-bottom: 15px; }
        .pick-item { font-size: 18px; font-weight: bold; margin: 15px 0; padding: 12px; background: rgba(255,255,255,0.05); border-radius: 4px; }
        .next-btn { display: inline-block; padding: 15px 40px; background: #c89b3c; color: black; text-decoration: none; font-weight: bold; margin-top: 20px; }
    </style>
</head>
<body>

<div class="header">
    <h1 style="margin:0; color:#c89b3c;">SET <?php echo $_SESSION['set_num']; ?></h1>
    <?php if ($is_finished): ?>
        <h2 style="color: #00ff00;">세트 종료!</h2>
        <a href="next_game.php" class="next-btn">다음 세트로 이동 (픽 봉인)</a>
    <?php else: ?>
        <h2 style="color: <?php echo ($draft_order[$count]['team'] == 'BLUE' ? '#1a78ae' : '#c83c3c'); ?>">
            <?php echo $draft_order[$count]['team']; ?> 차례 (<?php echo $draft_order[$count]['type']; ?>)
        </h2>
    <?php endif; ?>
</div>

<div class="main">
    <div class="side blue">
        <h3 style="color:#1a78ae">BLUE TEAM</h3>
        <div class="ban-list">BANS: <?php echo implode(", ", $_SESSION['blue_bans']); ?></div>
        <?php foreach($_SESSION['blue_picks'] as $p) echo "<div class='pick-item'>$p</div>"; ?>
    </div>

    <div class="center-content">
        <div class="pos-tabs">
            <?php 
            $positions = ['ALL' => '전체', 'TOP' => '탑', 'JGL' => '정글', 'MID' => '미드', 'ADC' => '원딜', 'SUP' => '서포터'];
            foreach($positions as $val => $name) {
                $active = ($pos_filter == $val) ? 'active' : '';
                echo "<a href='select.php?pos=$val' class='pos-btn $active'>$name</a>";
            }
            ?>
        </div>

        <div class="grid">
            <?php
            // 동적 쿼리: 포지션 필터 적용
            $sql = "SELECT * FROM champions";
            if ($pos_filter !== 'ALL') {
                $sql .= " WHERE position = '" . mysqli_real_escape_string($conn, $pos_filter) . "'";
            }
            $sql .= " ORDER BY name ASC";
            
            $res = mysqli_query($conn, $sql);
            while($row = mysqli_fetch_assoc($res)) {
                $is_locked = in_array($row['id'], $_SESSION['all_unavailable']) || in_array($row['id'], $_SESSION['fearless_list']);
                $class = $is_locked ? "disabled" : "";

                // [★핵심 변경] 하드코딩 주소를 세션에 저장된 실시간 패치 버전($_SESSION['lol_version'])으로 연동
                $engName = $row['eng_name'];
                $imageUrl = "https://ddragon.leagueoflegends.com/cdn/" . $_SESSION['lol_version'] . "/img/champion/" . $engName . ".png";
            ?>
                <form method="POST">
                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                    <input type="hidden" name="name" value="<?php echo $row['name']; ?>">
                    <button type="submit" class="champ-card <?php echo $class; ?>">
                        <?php if (!empty($engName)): ?>
                            <img src="<?php echo $imageUrl; ?>" alt="<?php echo $row['name']; ?>" style="width:55px; height:55px; margin:0 auto 8px; border-radius:4px; border:1px solid #333; display:block;">
                        <?php else: ?>
                            <div style="width:55px; height:55px; background:#000; margin:0 auto 8px; border-radius:4px; border:1px solid #333;"></div>
                        <?php endif; ?>
                        
                        <strong><?php echo $row['name']; ?></strong><br>
                        <small style="font-size:10px; opacity:0.5;"><?php echo $row['position']; ?></small>
                    </button>
                </form>
            <?php } ?>
        </div>
    </div>

    <div class="side red">
        <h3 style="color:#c83c3c">RED TEAM</h3>
        <div class="ban-list">BANS: <?php echo implode(", ", $_SESSION['red_bans']); ?></div>
        <?php foreach($_SESSION['red_picks'] as $p) echo "<div class='pick-item'>$p</div>"; ?>
    </div>
</div>

<div style="padding: 40px; background: #000; border-top: 1px solid #333;">
    <p>현재까지 사용 불가 챔피언(Fearless): <?php echo count($_SESSION['fearless_list']); ?>명</p>
    <a href="reset.php" style="color: #666; font-size: 13px;">전체 매치 초기화 (1세트로)</a>
</div>

</body>
</html>
