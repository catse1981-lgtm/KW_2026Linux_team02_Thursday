<?php
session_start();
include 'db.php';

// 세트 번호 및 승자 정보 안전하게 가져오기 (Warning 방지)
$set_num = $_SESSION['set_num'] ?? 1;
$last_winner = $_SESSION['last_winner'] ?? 'BLUE'; // 없으면 BLUE를 기본 승자로 가정
$choosing_team = ($set_num == 1) ? "우선권 팀" : (($last_winner == 'BLUE') ? "RED" : "BLUE");
$other_team = ($choosing_team == "RED") ? "BLUE" : "RED";
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>SET <?php echo $set_num; ?> 설정</title>
    <style>
        body { background: #010a13; color: white; text-align: center; padding-top: 50px; font-family: sans-serif; }
        .box { background: rgba(255,255,255,0.05); width: 600px; margin: 0 auto; padding: 40px; border: 1px solid #c89b3c; }
        button { background: #c89b3c; border: none; padding: 15px 25px; margin: 10px; cursor: pointer; font-weight: bold; color: black; }
        .team-name { color: #c89b3c; font-size: 1.2em; }
    </style>
</head>
<body>
<div class="box">
    <h1>SET <?php echo $set_num; ?> 경기 설정</h1>
    <p><span class="team-name"><?php echo $choosing_team; ?></span>의 차례입니다. 하나를 선택하세요.</p>
    
    <form action="setup_process.php" method="POST">
        <p><b>[진형 선택]</b> - 선택 시 상대팀이 순서를 결정합니다.</p>
        <button name="choice" value="BLUE">BLUE SIDE</button>
        <button name="choice" value="RED">RED SIDE</button>
        
        <p style="margin-top:30px;"><b>[순서 선택]</b> - 선택 시 상대팀이 진형을 결정합니다.</p>
        <button name="choice" value="FP">First Pick (선픽)</button>
        <button name="choice" value="SP">Second Pick (후픽)</button>
    </form>
    
    <p style="margin-top:40px;"><a href="reset.php" style="color:#666; font-size:12px;">매치 전체 초기화</a></p>
</div>
</body>
</html>
