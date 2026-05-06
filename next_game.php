<?php
session_start();
include 'db.php';

// [1] 승자 기록 (없으면 임시로 BLUE 승리 처리 - 나중에 버튼으로 교체 가능)
if (!isset($_SESSION['last_winner'])) {
    $_SESSION['last_winner'] = 'BLUE'; 
}

// [2] 픽 봉인 (에러 방지용 ?? [] 추가)
$all_picks = array_merge($_SESSION['blue_picks'] ?? [], $_SESSION['red_picks'] ?? []);
foreach ($all_picks as $name) {
    $res = mysqli_query($conn, "SELECT id FROM champions WHERE name = '".mysqli_real_escape_string($conn, $name)."'");
    if ($row = mysqli_fetch_assoc($res)) {
        $_SESSION['fearless_list'][] = $row['id'];
    }
}

// [3] 다음 세트 준비 및 초기화
$_SESSION['set_num'] = ($_SESSION['set_num'] ?? 1) + 1;
$_SESSION['pick_count'] = 0;
$_SESSION['blue_bans'] = []; $_SESSION['red_bans'] = [];
$_SESSION['blue_picks'] = []; $_SESSION['red_picks'] = [];
$_SESSION['all_unavailable'] = [];

header("Location: setup.php");
exit;
?>
