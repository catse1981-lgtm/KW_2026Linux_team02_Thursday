<?php
session_start();
include 'db.php';

if (!isset($_SESSION['lol_version'])) {
    $_SESSION['lol_version'] = '16.1.1';
}

// 1. DB 마스터 메모리 캐싱 맵 빌드
$champ_map = [];
$map_res = mysqli_query($conn, "SELECT name, eng_name, role, timing, position, score_early, score_mid, score_late FROM champions");
while($m_row = mysqli_fetch_assoc($map_res)) {
    $champ_map[trim($m_row['name'])] = $m_row;
}

$teams = [
    'blue' => $_SESSION['blue_picks'] ?? [],
    'red'  => $_SESSION['red_picks'] ?? []
];

$final_scores = [
    'blue' => ['early' => 0.0, 'mid' => 0.0, 'late' => 0.0],
    'red'  => ['early' => 0.0, 'mid' => 0.0, 'late' => 0.0]
];

// 2. 양 팀 최종 5인 로스터 스냅샷 기반 11대 매트릭스 전술 최종 연산
foreach ($teams as $side => $picks) {
    $tank_count = 0; $bruiser_count = 0; $ap_count = 0; $ad_count = 0;
    $early_count = 0; $late_count = 0; $adc_count = 0; $sup_count = 0; $assassin_count = 0;
    $picked_positions = [];

    // 기본 점수 누적 및 속성 카운팅
    foreach ($picks as $p_name) {
        $name_key = trim($p_name);
        if (isset($champ_map[$name_key])) {
            $c = $champ_map[$name_key];
            $final_scores[$side]['early'] += $c['score_early'];
            $final_scores[$side]['mid']   += $c['score_mid'];
            $final_scores[$side]['late']  += $c['score_late'];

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

    $pick_len = count($picks);
    $unique_pos_count = count(array_unique($picked_positions));

    // 11대 조건 매칭 검증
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

    // 가중치 보정 연산 적용
    if ($rule1_frontline) { $final_scores[$side]['early'] -= 1.5; $final_scores[$side]['mid'] -= 1.5; $final_scores[$side]['late'] -= 1.5; }
    if ($rule2_ap_over) { $final_scores[$side]['early'] -= 1.0; $final_scores[$side]['mid'] -= 1.0; $final_scores[$side]['late'] -= 1.0; }
    if ($rule3_ad_over) { $final_scores[$side]['early'] -= 1.0; $final_scores[$side]['mid'] -= 1.0; $final_scores[$side]['late'] -= 1.0; }
    if ($rule4_no_adc) { $final_scores[$side]['early'] -= 1.2; $final_scores[$side]['mid'] -= 1.2; $final_scores[$side]['late'] -= 1.2; }
    if ($rule5_early_rush) { $final_scores[$side]['early'] += 1.0; $final_scores[$side]['mid'] += 0.5; }
    if ($rule6_late_value) { $final_scores[$side]['mid'] += 0.5; $final_scores[$side]['late'] += 1.0; }
    if ($rule7_hyper_protect) { $final_scores[$side]['early'] += 0.5; $final_scores[$side]['mid'] += 1.0; $final_scores[$side]['late'] += 1.2; }
    if ($rule8_dive_comp) { $final_scores[$side]['early'] += 0.8; $final_scores[$side]['mid'] += 0.8; }
    if ($rule9_poke_comp) { $final_scores[$side]['mid'] += 0.8; $final_scores[$side]['late'] += 0.5; }
    if ($rule10_cc_wombo) { $final_scores[$side]['mid'] += 0.7; $final_scores[$side]['late'] += 0.7; }
    if ($rule11_flex_swap) { $final_scores[$side]['early'] += 0.5; $final_scores[$side]['mid'] += 0.5; $final_scores[$side]['late'] += 0.5; }

    // 음수 방지 하한선 제한
    $final_scores[$side]['early'] = max(0.0, $final_scores[$side]['early']);
    $final_scores[$side]['mid']   = max(0.0, $final_scores[$side]['mid']);
    $final_scores[$side]['late']  = max(0.0, $final_scores[$side]['late']);
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>Bo5 Fearless Draft Engine - Final Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.css" />
    <style>
        body { background: #010a13; color: white; font-family: 'Pretendard', sans-serif; margin: 0; padding: 40px 20px; text-align: center; }
        .container { max-width: 1200px; margin: 0 auto; background: rgba(0,0,0,0.9); border: 2px solid #c89b3c; border-radius: 8px; padding: 40px; box-shadow: 0 0 30px rgba(200,155,60,0.15); }
        h1 { color: #c89b3c; font-size: 28px; margin-bottom: 5px; letter-spacing: 1px; }
        .subtitle { color: #888; font-size: 14px; margin-bottom: 40px; }
        .dashboard-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 40px; }
        .team-board { background: #0b1520; border: 1px solid #1e2834; border-radius: 6px; padding: 25px; }
        .blue-board { border-top: 5px solid #1a78ae; }
        .red-board { border-top: 5px solid #c83c3c; }
        .team-title { font-size: 20px; font-weight: bold; margin-bottom: 20px; letter-spacing: 0.5px; }
        .blue-title { color: #1a78ae; }
        .red-title { color: #c83c3c; }
        .score-row { display: flex; justify-content: space-around; background: rgba(0,0,0,0.3); padding: 15px; border-radius: 4px; margin-bottom: 25px; }
        .score-node { text-align: center; }
        .score-node div { font-size: 11px; color: #888; margin-bottom: 4px; font-weight: 600; }
        .score-node strong { font-size: 24px; color: #f0e6d2; }
        .roster-list { display: flex; flex-direction: column; gap: 10px; }
        .roster-card { display: flex; align-items: center; gap: 15px; padding: 10px; background: rgba(255,255,255,0.02); border: 1px solid #232a31; border-radius: 4px; text-align: left; }
        .roster-img { width: 50px; height: 50px; border-radius: 3px; border: 1px solid #444; }
        .roster-info h4 { margin: 0; font-size: 15px; color: #f0e6d2; }
        .roster-info span { font-size: 11px; color: #c89b3c; opacity: 0.8; display: block; margin-top: 3px; }
        .btn-group { margin-top: 30px; }
        .action-btn { display: inline-block; padding: 12px 35px; background: #c89b3c; color: black; text-decoration: none; font-weight: bold; font-size: 14px; border-radius: 3px; transition: 0.2s; }
        .action-btn:hover { background: #e0b85c; transform: translateY(-1px); }
    </style>
</head>
<body>

<div class="container">
    <h1>🏆 MATCH REAL-TIME TACTICAL REPORT</h1>
    <div class="subtitle">11-Matrix 지능형 추천 엔진 전술 점수 최종 연산 결과</div>

    <div class="dashboard-grid">
        <div class="team-board blue-board">
            <div class="team-title blue-title">BLUE TEAM ROSTER</div>
            <div class="score-row">
                <div class="score-node"><div>초반 주도권</div><strong><?php echo number_format($final_scores['blue']['early'], 1); ?></strong></div>
                <div class="score-node"><div>중반 밸런스</div><strong><?php echo number_format($final_scores['blue']['mid'], 1); ?></strong></div>
                <div class="score-node"><div>후반 벨류치</div><strong><?php echo number_format($final_scores['blue']['late'], 1); ?></strong></div>
            </div>
            <div class="roster-list">
                <?php foreach ($teams['blue'] as $p): 
                    $eng = isset($champ_map[trim($p)]) ? $champ_map[trim($p)]['eng_name'] : 'Unknown';
                    $role = isset($champ_map[trim($p)]) ? $champ_map[trim($p)]['role'] : '-';
                    $pos = isset($champ_map[trim($p)]) ? $champ_map[trim($p)]['position'] : '-';
                    $img = "https://ddragon.leagueoflegends.com/cdn/" . $_SESSION['lol_version'] . "/img/champion/" . trim($eng) . ".png";
                ?>
                    <div class="roster-card" style="border-left: 3px solid #1a78ae;">
                        <img src="<?php echo $img; ?>" class="roster-img">
                        <div class="roster-info">
                            <h4><?php echo $p; ?></h4>
                            <span><?php echo $pos; ?> · <?php echo $role; ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="team-board red-board">
            <div class="team-title red-title">RED TEAM ROSTER</div>
            <div class="score-row">
                <div class="score-node"><div>초반 주도권</div><strong><?php echo number_format($final_scores['red']['early'], 1); ?></strong></div>
                <div class="score-node"><div>중반 밸런스</div><strong><?php echo number_format($final_scores['red']['mid'], 1); ?></strong></div>
                <div class="score-node"><div>후반 벨류치</div><strong><?php echo number_format($final_scores['red']['late'], 1); ?></strong></div>
            </div>
            <div class="roster-list">
                <?php foreach ($teams['red'] as $p): 
                    $eng = isset($champ_map[trim($p)]) ? $champ_map[trim($p)]['eng_name'] : 'Unknown';
                    $role = isset($champ_map[trim($p)]) ? $champ_map[trim($p)]['role'] : '-';
                    $pos = isset($champ_map[trim($p)]) ? $champ_map[trim($p)]['position'] : '-';
                    $img = "https://ddragon.leagueoflegends.com/cdn/" . $_SESSION['lol_version'] . "/img/champion/" . trim($eng) . ".png";
                ?>
                    <div class="roster-card" style="border-right: 3px solid #c83c3c; flex-direction: row-reverse; text-align: right;">
                        <img src="<?php echo $img; ?>" class="roster-img">
                        <div class="roster-info">
                            <h4><?php echo $p; ?></h4>
                            <span><?php echo $pos; ?> · <?php echo $role; ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="btn-group">
        <a href="reset.php" class="action-btn">새 매치 시작 (세션 초기화)</a>
    </div>
</div>

</body>
</html>
