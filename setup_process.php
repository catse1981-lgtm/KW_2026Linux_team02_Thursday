<?php
session_start();
$choice = $_POST['choice'] ?? '';
$set_num = $_SESSION['set_num'] ?? 1;
$last_winner = $_SESSION['last_winner'] ?? 'BLUE';

// 현재 선택 중인 팀과 남은 선택을 할 팀 계산
$choosing_team = ($set_num == 1) ? "우선권 팀" : (($last_winner == 'BLUE') ? "RED" : "BLUE");
$other_team = ($choosing_team == "RED") ? "BLUE" : "RED";

?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>남은 선택권 확정</title>
    <style>
        body { background: #010a13; color: white; text-align: center; padding-top: 100px; font-family: sans-serif; }
        button { background: #c89b3c; border: none; padding: 15px 30px; margin: 10px; cursor: pointer; font-weight: bold; }
        .msg { color: #c89b3c; font-size: 20px; margin-bottom: 30px; }
    </style>
</head>
<body>
<div class="msg">
    <?php echo $choosing_team; ?>이(가) <b><?php echo $choice; ?></b>를 선택했습니다.<br>
    이제 <span style="color:#fff;"><?php echo $other_team; ?></span>이(가) 남은 권리를 결정합니다.
</div>

<form action="final_step.php" method="POST">
    <?php if (in_array($choice, ['FP', 'SP'])): ?>
        <!-- 순서를 골랐으니 진형을 고를 차례 -->
        <input type="hidden" name="order" value="<?php echo $choice; ?>">
        <button name="side" value="BLUE">BLUE SIDE</button>
        <button name="side" value="RED">RED SIDE</button>
    <?php else: ?>
        <!-- 진형을 골랐으니 순서를 고를 차례 -->
        <input type="hidden" name="side" value="<?php echo $choice; ?>">
        <button name="order" value="FP">First Pick</button>
        <button name="order" value="SP">Second Pick</button>
    <?php endif; ?>
</form>
</body>
</html>
