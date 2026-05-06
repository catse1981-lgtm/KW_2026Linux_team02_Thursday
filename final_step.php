<?php
session_start();
include 'db.php';

// 값 받기 (1세트용 또는 setup_process용)
$final_side = $_POST['side'] ?? $_SESSION['tmp_side'] ?? 'BLUE';
$final_order = $_POST['order'] ?? $_SESSION['tmp_order'] ?? 'FP';

// 엔진이 체크할 최종 변수 생성
$_SESSION['first_pick_side'] = ($final_order == 'FP') ? $final_side : ($final_side == 'BLUE' ? 'RED' : 'BLUE');

// 게임 진행용 변수 초기화
$_SESSION['pick_count'] = 0;
$_SESSION['blue_bans'] = []; $_SESSION['red_bans'] = [];
$_SESSION['blue_picks'] = []; $_SESSION['red_picks'] = [];
$_SESSION['all_unavailable'] = [];

header("Location: select.php");
exit;
?>
