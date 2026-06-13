<?php
session_start();
include 'db.php';

// [★버그 수정] 다른 브라우저로 들어왔을 때 setup.php로 튕겨서 싱글 모드로 납치당하는 현상 원천 차단
if (!isset($_SESSION['first_pick_side'])) {
    $_SESSION['first_pick_side'] = 'BLUE'; // 멀티 모드는 DB 동기화가 우선이므로 세션 체크 패스시킴
}

// 멀티 전용 리셋: 공용 DB와 세션을 동시에 초기화 후 select_multi.php로 리다이렉트
if (isset($_GET['reset'])) {
    $_SESSION['blue_bans'] = []; $_SESSION['red_bans'] = [];
    $_SESSION['blue_picks'] = []; $_SESSION['red_picks'] = [];
    $_SESSION['all_unavailable'] = []; $_SESSION['pick_count'] = 0;
    mysqli_query($conn, "UPDATE draft_state SET pick_count = 0, payload = '{}' WHERE id = 1");
    header("Location: select_multi.php");
    exit;
}

// 공용 DB 상태를 세션에 실시간 강제 오버라이드 (멀티 동기화 핵심)
$sync_res = mysqli_query($conn, "SELECT payload FROM draft_state WHERE id = 1");
$sync_row = mysqli_fetch_assoc($sync_res);
if ($sync_row && !empty($sync_row['payload'])) {
    $db_session = json_decode($sync_row['payload'], true);
    if (is_array($db_session)) {
        foreach ($db_session as $k => $v) {
            $_SESSION[$k] = $v;
        }
    }
}

if (!isset($_SESSION['set_num'])) $_SESSION['set_num'] = 1;
if (!isset($_SESSION['pick_count'])) $_SESSION['pick_count'] = 0;
if (!isset($_SESSION['fearless_list'])) $_SESSION['fearless_list'] = [];

if (!isset($_SESSION['lol_version'])) {
    $v_json = @file_get_contents("https://ddragon.leagueoflegends.com/api/versions.json");
    if ($v_json) {
        $versions = json_decode($v_json, true);
        $_SESSION['lol_version'] = $versions[0];
    } else {
        $_SESSION['lol_version'] = '16.1.1';
    }
}

$keys = ['blue_bans', 'red_bans', 'blue_picks', 'red_picks', 'all_unavailable'];
foreach ($keys as $key) {
    if (!isset($_SESSION[$key]) || !is_array($_SESSION[$key])) $_SESSION[$key] = [];
}

$pos_filter = $_GET['pos'] ?? 'ALL';

$draft_order = [
    ['type' => 'BAN',  'team' => 'BLUE', 'label' => '블루 1밴'], ['type' => 'BAN',  'team' => 'RED', 'label' => '레드 1밴'], 
    ['type' => 'BAN',  'team' => 'BLUE', 'label' => '블루 2밴'], ['type' => 'BAN',  'team' => 'RED', 'label' => '레드 2밴'],
    ['type' => 'BAN',  'team' => 'BLUE', 'label' => '블루 3밴'], ['type' => 'BAN',  'team' => 'RED', 'label' => '레드 3밴'],
    ['type' => 'PICK', 'team' => 'BLUE', 'label' => '블루 1픽'], ['type' => 'PICK', 'team' => 'RED', 'label' => '레드 1픽'], 
    ['type' => 'PICK', 'team' => 'RED',  'label' => '레드 2픽'], ['type' => 'PICK', 'team' => 'BLUE', 'label' => '블루 2픽'],
    ['type' => 'PICK', 'team' => 'BLUE', 'label' => '블루 3픽'], ['type' => 'PICK', 'team' => 'RED',  'label' => '레드 3픽'],
    ['type' => 'BAN',  'team' => 'RED',  'label' => '레드 4밴'], ['type' => 'BAN',  'team' => 'BLUE', 'label' => '블루 4밴'], 
    ['type' => 'BAN',  'team' => 'RED',  'label' => '레드 5밴'], ['type' => 'BAN',  'team' => 'BLUE', 'label' => '블루 5밴'],
    ['type' => 'PICK', 'team' => 'RED',  'label' => '레드 4픽'], ['type' => 'PICK', 'team' => 'BLUE', 'label' => '블루 4픽'], 
    ['type' => 'PICK', 'team' => 'BLUE', 'label' => '블루 5픽'], ['type' => 'PICK', 'team' => 'RED',  'label' => '레드 5픽']
];

$count = $_SESSION['pick_count'];
$is_finished = ($count >= 20);

$champ_map = [];
$map_res = mysqli_query($conn, "SELECT name, eng_name, role, timing, position, score_early, score_mid, score_late FROM champions");
while($m_row = mysqli_fetch_assoc($map_res)) {
    $champ_map[trim($m_row['name'])] = $m_row;
}

$current_team = $is_finished ? '' : $draft_order[$count]['team'];
$picked_names = ($current_team == 'BLUE') ? $_SESSION['blue_picks'] : $_SESSION['red_picks'];

$tank_count = 0; $bruiser_count = 0; $ap_count = 0; $ad_count = 0;
$early_count = 0; $late_count = 0; $adc_count = 0; $sup_count = 0; $assassin_count = 0;
$picked_positions = [];

foreach ($picked_names as $p_name) {
    $name_key = is_array($p_name) ? trim($p_name['name']) : trim($p_name);
    if (isset($champ_map[$name_key])) {
        $c = $champ_map[$name_key];
        if ($c['role'] == '탱커') $tank_count++;
        if ($c['role'] == '전사') $bruiser_count++;
        if ($c['role'] == '마법사') $ap_count++;
        if ($c['role'] == '원딜') $adc_count++;
        if ($c['role'] == '서포터') $sup_count++;
        if ($c['role'] == '암살자') $assassin_count++;
        if (in_array($c['role'], ['전사', '암살자', '원딜'])) $ad_count++;
        if ($c['timing'] == '초반주도권') $early_count++;
        if ($c['timing'] == '후반왕귀') $late_count++;
        $picked_positions[] = $c['position'];
    }
}

$pick_len = count($picked_names);
$unique_pos_count = count(array_unique($picked_positions));

$rule1_frontline = ($tank_count == 0 && $bruiser_count < 2);
$rule2_ap_over = ($ap_count >= 3);
$rule3_ad_over = ($ad_count >= 4);
$rule4_no_adc = ($pick_len >= 3 && $adc_count == 0);
$rule5_early_rush = ($early_count >= 2);
$rule6_late_value = ($late_count >= 2);
$rule7_hyper_protect = ($adc_count == 1 && $sup_count >= 1);
$rule8_dive_comp = (($bruiser_count + $assassin_count) >= 3);
$rule9_poke_comp = (($ap_count + $adc_count) >= 3);
$rule10_cc_wombo = (($tank_count + $sup_count) >= 2);
$rule11_flex_swap = ($pick_len > 0 && $unique_pos_count == $pick_len);

if (!$is_finished && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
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
        
        // 클릭 시 공용 DB 스냅샷 업로드
        $sync_keys = ['blue_bans', 'red_bans', 'blue_picks', 'red_picks', 'all_unavailable', 'pick_count'];
        $to_sync = [];
        foreach ($sync_keys as $k) { $to_sync[$k] = $_SESSION[$k]; }
        $payload_json = mysqli_real_escape_string($conn, json_encode($to_sync));
        mysqli_query($conn, "UPDATE draft_state SET pick_count = ".(int)$_SESSION['pick_count'].", payload = '$payload_json' WHERE id = 1");

        header("Location: select_multi.php?pos=" . $pos_filter);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>Bo5 Fearless Draft Engine (Network Mode)</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.css" />
    <style>
        body { background: #010a13; color: white; font-family: 'Pretendard', sans-serif; margin: 0; text-align: center; }
        .header { background: #000; padding: 15px 20px 5px; border-bottom: 2px solid #c89b3c; }
        .timeline-container { display: flex; justify-content: center; overflow-x: auto; gap: 4px; padding: 10px 0; border-top: 1px solid #1e2328; margin-top: 10px; }
        .step-node { font-size: 10px; padding: 4px 8px; border-radius: 3px; background: #12181d; color: #666; border: 1px solid #232a31; white-space: nowrap; }
        .step-node.past { opacity: 0.4; color: #999; }
        .step-node.active-blue { background: #1a78ae; color: white; border-color: #3b82f6; font-weight: bold; box-shadow: 0 0 8px rgba(59,130,246,0.6); }
        .step-node.active-red { background: #c83c3c; color: white; border-color: #ef4444; font-weight: bold; box-shadow: 0 0 8px rgba(239,68,68,0.6); }
        .main { display: flex; justify-content: space-between; padding: 20px; min-height: 600px; }
        .side { width: 230px; background: rgba(0,0,0,0.85); padding: 15px; border-radius: 5px; box-sizing: border-box; }
        .blue { border-left: 5px solid #1a78ae; }
        .red { border-right: 5px solid #c83c3c; }
        .center-content { flex: 1; padding: 0 20px; }
        .search-wrapper { margin-bottom: 20px; display: flex; gap: 10px; justify-content: center; }
        .search-input { width: 100%; max-width: 350px; background: #12181d; border: 1px solid #463714; color: #f0e6d2; padding: 10px 15px; border-radius: 4px; font-size: 14px; outline: none; }
        .search-input:focus { border-color: #c89b3c; box-shadow: 0 0 5px rgba(200,155,60,0.3); }
        .ai-analysis-board { background: #0b1520; border: 1px solid #1e2834; border-radius: 6px; padding: 15px 20px; margin-bottom: 20px; text-align: left; }
        .ai-title { color: #c89b3c; font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px; display: flex; align-items: center; gap: 6px; border-bottom: 1px solid #1e2834; padding-bottom: 6px; }
        .ai-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 11px; }
        .ai-line { display: flex; align-items: center; gap: 8px; background: rgba(0,0,0,0.2); padding: 6px 10px; border-radius: 4px; }
        .ai-badge { padding: 2px 6px; border-radius: 3px; font-size: 9px; font-weight: bold; color: #000; min-width: 95px; text-align: center; }
        .badge-warn { background: #f87171; }
        .badge-good { background: #34d399; }
        .badge-info { background: #60a5fa; }
        .pos-tabs { display: flex; justify-content: center; gap: 10px; margin-bottom: 15px; }
        .pos-btn { background: #1e2328; color: #a09b8c; border: 1px solid #463714; padding: 8px 16px; text-decoration: none; font-size: 13px; }
        .pos-btn:hover, .pos-btn.active { border-color: #c89b3c; color: #c89b3c; background: #2a3035; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(115px, 1fr)); gap: 10px; }
        .champ-form { display: block; }
        .champ-card { background: #1e2328; border: 1px solid #463714; color: #a09b8c; padding: 10px 5px; cursor: pointer; font-size: 12px; transition: 0.2s; display: block; width: 100%; box-sizing: border-box; }
        .champ-card:hover { border-color: #f0e6d2; color: #f0e6d2; transform: translateY(-2px); }
        .disabled { opacity: 0.1; filter: grayscale(100%); pointer-events: none; }
        .off-meta { opacity: 0.35; }
        .ban-title-label { font-size: 11px; font-weight: bold; margin-bottom: 6px; letter-spacing: 0.5px; display: block; text-align: left; }
        .ban-wrapper-flex { display: flex; gap: 6px; flex-wrap: wrap; justify-content: flex-start; min-height: 36px; margin-bottom: 15px; border-bottom: 1px solid #232a31; padding-bottom: 10px; }
        .ban-portrait-node { position: relative; width: 34px; height: 34px; border: 1px solid #444; border-radius: 3px; overflow: hidden; }
        .ban-cross-line { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(45deg, transparent 46%, #ff4e50 46%, #ff4e50 54%, transparent 54%); }
        .pick-list-container { display: flex; flex-direction: column; gap: 8px; }
        .broadcast-pick-card { display: flex; align-items: center; gap: 10px; text-align: left; padding: 8px; border-radius: 4px; background: rgba(255,255,255,0.05); border: 1px solid #232a31; }
        .pick-portrait { width: 45px; height: 45px; border-radius: 3px; display: block; }
        .next-btn { display: inline-block; padding: 12px 35px; background: #c89b3c; color: black; text-decoration: none; font-weight: bold; margin-top: 15px; }
        .timeline-box { display: flex; justify-content: center; gap: 3px; margin: 6px auto 2px; font-size: 9px; font-weight: bold; }
        .t-badge { padding: 1px 3px; border-radius: 2px; color: black; }
        .t-early { background: #22c55e; }
        .t-mid { background: #eab308; }
        .t-late { background: #3b82f6; }
        .t-zero { background: #555 !important; color: #aaa; }
        .trait-text { font-size: 10px; color: #c89b3c; opacity: 0.85; display: inline-block; margin-top: 2px; font-weight: 500; }
    </style>
</head>
<body>

<div class="header">
    <h1 style="margin:0; color:#c89b3c; font-size: 24px;">SET <?php echo $_SESSION['set_num']; ?> (NETWORK)</h1>
    <?php if ($is_finished): ?>
        <h2 style="color: #00ff00; margin: 5px 0;">세트 종료!</h2>
        <a href="next_game.php" class="next-btn">다음 세트로 이동 (픽 봉인)</a>
    <?php else: ?>
        <h2 style="margin: 5px 0; font-size: 18px; color: <?php echo ($draft_order[$count]['team'] == 'BLUE' ? '#1a78ae' : '#c83c3c'); ?>">
            <?php echo $draft_order[$count]['label']; ?> 차례 (<?php echo $draft_order[$count]['type']; ?>)
        </h2>
    <?php endif; ?>

    <div class="timeline-container">
        <?php foreach ($draft_order as $idx => $step): 
            $status_class = "future";
            if ($idx < $count) $status_class = "past";
            elseif ($idx === $count) { $status_class = ($step['team'] == 'BLUE') ? "active-blue" : "active-red"; }
            $short_label = ($step['type'] == 'BAN' ? '🚫' : '⚔️') . str_replace(['블루 ', '레드 '], '', $step['label']);
        ?>
            <div class="step-node <?php echo $status_class; ?>"><?php echo $short_label; ?></div>
        <?php endforeach; ?>
    </div>
</div>

<div class="main">
    <div class="side blue">
        <span class="ban-title-label" style="color: #ff4e50;">BLUE BANS</span>
        <div class="ban-wrapper-flex">
            <?php foreach($_SESSION['blue_bans'] as $b): 
                $eng = isset($champ_map[trim($b)]) ? $champ_map[trim($b)]['eng_name'] : 'Unknown';
                $b_img = "https://ddragon.leagueoflegends.com/cdn/" . $_SESSION['lol_version'] . "/img/champion/" . trim($eng) . ".png";
            ?>
                <div class="ban-portrait-node" style="border-color: #1a78ae;">
                    <img src="<?php echo $b_img; ?>" style="width:100%; height:100%; filter: grayscale(100%) brightness(50%);">
                    <div class="ban-cross-line"></div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <span class="ban-title-label" style="color: #1a78ae; margin-bottom: 10px;">BLUE PICKS</span>
        <div class="pick-list-container">
            <?php foreach($_SESSION['blue_picks'] as $p): 
                $eng = isset($champ_map[trim($p)]) ? $champ_map[trim($p)]['eng_name'] : 'Unknown';
                $p_img = "https://ddragon.leagueoflegends.com/cdn/" . $_SESSION['lol_version'] . "/img/champion/" . trim($eng) . ".png";
            ?>
                <div class="broadcast-pick-card" style="border-left: 4px solid #1a78ae; background: linear-gradient(90deg, rgba(26,120,174,0.15) 0%, transparent 100%);">
                    <img src="<?php echo $p_img; ?>" class="pick-portrait" style="border: 1px solid #1a78ae;">
                    <div><div style="font-size:14px; font-weight:bold; color:#fff;"><?php echo $p; ?></div><div style="font-size:10px; color:#1a78ae; font-weight:600; text-transform:uppercase; margin-top:2px;">Active</div></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="center-content">
        <?php if (!$is_finished && $draft_order[$count]['type'] == 'PICK'): ?>
            <div class="ai-analysis-board">
                <div class="ai-title">AI Real-time Draft 11-Matrix Decision Board</div>
                <div class="ai-grid">
                    <div class="ai-line"><span class="ai-badge <?php echo $rule1_frontline ? 'badge-warn':'badge-good'; ?>"><?php echo $rule1_frontline ? '1. 앞라인 결손':'1. 앞라인 안정'; ?></span><span>탱커 0명 및 브루저 부족 상태 체크</span></div>
                    <div class="ai-line"><span class="ai-badge <?php echo $rule2_ap_over ? 'badge-warn':'badge-info'; ?>"><?php echo $rule2_ap_over ? '2. 올 AP 위험':'2. AP 밸런스 정상'; ?></span><span>팀 내 마법사 군집도 3명 이상 여부 감시</span></div>
                    <div class="ai-line"><span class="ai-badge <?php echo $rule3_ad_over ? 'badge-warn':'badge-info'; ?>"><?php echo $rule3_ad_over ? '3. 올 AD 편중':'3. AD 밸런스 정상'; ?></span><span>팀 내 물리 공격군 4명 이상 여부 감시</span></div>
                    <div class="ai-line"><span class="ai-badge <?php echo $rule4_no_adc ? 'badge-warn':'badge-info'; ?>"><?php echo $rule4_no_adc ? '4. 지속딜 부족':'4. 지속딜러 확보'; ?></span><span>3픽 이상 진행 중 원거리 딜러 부재 검증</span></div>
                    <div class="ai-line"><span class="ai-badge <?php echo $rule5_early_rush ? 'badge-good':'badge-info'; ?>"><?php echo $rule5_early_rush ? '5. 스노우볼 컨셉':'5. 타임라인 대기'; ?></span><span>초반 주도권 성향 챔피언 군집 시너지</span></div>
                    <div class="ai-line"><span class="ai-badge <?php echo $rule6_late_value ? 'badge-good':'badge-info'; ?>"><?php echo $rule6_late_value ? '6. 후반 왕귀 벨류':'6. 타임라인 대기'; ?></span><span>후반 대기만성 성향 챔피언 군집 시너지</span></div>
                    <div class="ai-line"><span class="ai-badge <?php echo $rule7_hyper_protect ? 'badge-good':'badge-info'; ?>"><?php echo $rule7_hyper_protect ? '7. 하이퍼캐리 보호':'7. 일반 조합 성향'; ?></span><span>원거리 딜러와 서포터 간의 캐리 케어 시너지</span></div>
                    <div class="ai-line"><span class="ai-badge <?php echo $rule8_dive_comp ? 'badge-good':'badge-info'; ?>"><?php echo $rule8_dive_comp ? '8. DIVE 돌진 시너지':'8. 일반 인파이트'; ?></span><span>전사와 암살자 연계를 통한 진형 붕괴 보너스</span></div>
                    <div class="ai-line"><span class="ai-badge <?php echo $rule9_poke_comp ? 'badge-good':'badge-info'; ?>"><?php echo $rule9_poke_comp ? '9. POKE 포킹 시너지':'9. 일반 사거리'; ?></span><span>마법사와 원딜 기반의 원거리 수성/포킹 보너스</span></div>
                    <div class="ai-line"><span class="ai-badge <?php echo $rule10_cc_wombo ? 'badge-good':'badge-info'; ?>"><?php echo $rule10_cc_wombo ? '10. 한타 CC 연계':'10. 연계 조건 대기'; ?></span><span>탱커와 서포터 합산 군중제어기 연계 융합</span></div>
                    <div class="ai-line" style="grid-column: span 2;"><span class="ai-badge <?php echo $rule11_flex_swap ? 'badge-good':'badge-warn'; ?>"><?php echo $rule11_flex_swap ? '11. 포지션 무치치':'11. 포지션 중복 발생'; ?></span><span>라인이 꼬이지 않는 유동적인 정석 라인 분배 가치 검증</span></div>
                </div>
            </div>
        <?php endif; ?>

        <div class="search-wrapper">
            <input type="text" id="champSearch" class="search-input" placeholder="🔍 실시간 멀티 모드 검색..." onkeyup="filterChampions()">
        </div>

        <div class="pos-tabs">
            <?php 
            $positions = ['ALL' => '전체', 'TOP' => '탑', 'JGL' => '정글', 'MID' => '미드', 'ADC' => '원딜', 'SUP' => '서포터'];
            foreach($positions as $val => $name) {
                $active = ($pos_filter == $val) ? 'active' : '';
                echo "<a href='select_multi.php?pos=$val' class='pos-btn $active'>$name</a>";
            }
            ?>
        </div>

        <div class="grid">
            <?php
            foreach($champ_map as $name => $row) {
                $is_locked = in_array($row['name'], $_SESSION['all_unavailable']) || in_array($row['name'], $_SESSION['fearless_list']);
                $early = $row['score_early'] ?? 0.00; $mid = $row['score_mid'] ?? 0.00; $late = $row['score_late'] ?? 0.00;
                $is_meta = true;
                
                if ($pos_filter !== 'ALL' && $row['position'] !== $pos_filter) { $early = $mid = $late = 0.00; $is_meta = false; }
                
                if ($is_meta) {
                    if ($rule1_frontline && $row['role'] !== '탱커' && $row['role'] !== '전사') { $early -= 1.5; $mid -= 1.5; $late -= 1.5; }
                    if ($rule2_ap_over && $row['role'] == '마법사') { $early -= 1.0; $mid -= 1.0; $late -= 1.0; }
                    if ($rule3_ad_over && in_array($row['role'], ['전사', '암살자', '원딜'])) { $early -= 1.0; $mid -= 1.0; $late -= 1.0; }
                    if ($rule4_no_adc) { $early -= 1.2; $mid -= 1.2; $late -= 1.2; }
                    if ($rule5_early_rush && $row['timing'] == '초반주도권') { $early += 1.0; $mid += 0.5; }
                    if ($rule6_late_value && $row['timing'] == '후반왕귀') { $mid += 0.5; $late += 1.0; }
                    if ($rule7_hyper_protect && $row['role'] == '원딜') { $early += 0.5; $mid += 1.0; $late += 1.2; }
                    if ($rule8_dive_comp && in_array($row['role'], ['암살자', '전사'])) { $early += 0.8; $mid += 0.8; }
                    if ($rule9_poke_comp && in_array($row['role'], ['마법사', '원딜'])) { $mid += 0.8; $late += 0.5; }
                    if ($rule10_cc_wombo && in_array($row['role'], ['탱커', '서포터'])) { $mid += 0.7; $late += 0.7; }
                    if ($rule11_flex_swap) { $early += 0.5; $mid += 0.5; $late += 0.5; }
                    $early = max(0.0, $early); $mid = max(0.0, $mid); $late = max(0.0, $late);
                }
                
                $class = $is_locked ? "disabled" : ($is_meta ? "" : "off-meta");
                $zero_class = (!$is_meta) ? "t-zero" : "";
                $engName = $row['eng_name'];
                $imageUrl = "https://ddragon.leagueoflegends.com/cdn/" . $_SESSION['lol_version'] . "/img/champion/" . trim($engName) . ".png";
            ?>
                <form method="POST" class="champ-form" data-name="<?php echo $row['name']; ?>" data-eng="<?php echo strtolower(trim($engName)); ?>">
                    <input type="hidden" name="id" value="<?php echo $row['name']; ?>">
                    <input type="hidden" name="name" value="<?php echo $row['name']; ?>">
                    <button type="submit" class="champ-card <?php echo $class; ?>">
                        <img src="<?php echo $imageUrl; ?>" style="width:55px; height:55px; margin:0 auto 4px; border-radius:4px; border:1px solid #333; display:block;">
                        <strong style="font-size:13px; display:block; margin-bottom:2px; color:#f0e6d2;"><?php echo $row['name']; ?></strong>
                        <div class="timeline-box">
                            <span class="t-badge t-early <?php echo $zero_class; ?>">초 <?php echo number_format($early, 1); ?></span>
                            <span class="t-badge t-mid <?php echo $zero_class; ?>">중 <?php echo number_format($mid, 1); ?></span>
                            <span class="t-badge t-late <?php echo $zero_class; ?>">후 <?php echo number_format($late, 1); ?></span>
                        </div>
                        <span class="trait-text"><?php echo $row['role']; ?> · <?php echo $row['timing']; ?></span><br>
                        <small style="font-size:10px; opacity:0.4; display:block; margin-top:2px;"><?php echo $row['position']; ?></small>
                    </button>
                </form>
            <?php } ?>
        </div>
    </div>

    <div class="side red">
        <span class="ban-title-label" style="color: #ff4e50; text-align: right;">RED BANS</span>
        <div class="ban-wrapper-flex" style="justify-content: flex-end;">
            <?php foreach($_SESSION['red_bans'] as $b): 
                $eng = isset($champ_map[trim($b)]) ? $champ_map[trim($b)]['eng_name'] : 'Unknown';
                $b_img = "https://ddragon.leagueoflegends.com/cdn/" . $_SESSION['lol_version'] . "/img/champion/" . trim($eng) . ".png";
            ?>
                <div class="ban-portrait-node" style="border-color: #c83c3c;">
                    <img src="<?php echo $b_img; ?>" style="width:100%; height:100%; filter: grayscale(100%) brightness(50%);">
                    <div class="ban-cross-line"></div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <span class="ban-title-label" style="color: #c83c3c; text-align: right; margin-bottom: 10px;">RED PICKS</span>
        <div class="pick-list-container">
            <?php foreach($_SESSION['red_picks'] as $p): 
                $eng = isset($champ_map[trim($p)]) ? $champ_map[trim($p)]['eng_name'] : 'Unknown';
                $p_img = "https://ddragon.leagueoflegends.com/cdn/" . $_SESSION['lol_version'] . "/img/champion/" . trim($eng) . ".png";
            ?>
                <div class="broadcast-pick-card" style="border-right: 4px solid #c83c3c; flex-direction: row-reverse; text-align: right; background: linear-gradient(270deg, rgba(200,60,60,0.15) 0%, transparent 100%);">
                    <img src="<?php echo $p_img; ?>" class="pick-portrait" style="border: 1px solid #c83c3c;">
                    <div><div style="font-size:14px; font-weight:bold; color:#fff;"><?php echo $p; ?></div><div style="font-size:10px; color:#c83c3c; font-weight:600; text-transform:uppercase; margin-top:2px;">Active</div></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div style="padding: 40px; background: #000; border-top: 1px solid #333;">
    <p>현재까지 사용 불가 챔피언(Fearless): <?php echo count($_SESSION['fearless_list']); ?>명</p>
    <a href="select_multi.php?reset=1" style="color: #666; font-size: 13px;">전체 매치 초기화 (1세트로)</a>
</div>

<script>
let currentCount = <?php echo (int)$_SESSION['pick_count']; ?>;
if (!<?php echo $is_finished ? 'true' : 'false'; ?>) {
    setInterval(function() {
        fetch('check_sync.php')
            .then(res => res.json())
            .then(data => {
                if (data.pick_count !== currentCount) {
                    window.location.reload();
                }
            });
    }, 1000);
}

function filterChampions() {
    let query = document.getElementById('champSearch').value.toLowerCase().trim();
    let forms = document.querySelectorAll('.champ-form');
    forms.forEach(form => {
        let name = form.getAttribute('data-name');
        let eng = form.getAttribute('data-eng');
        if (name.includes(query) || eng.includes(query)) form.style.display = "block";
        else form.style.display = "none";
    });
}
</script>

</body>
</html>
