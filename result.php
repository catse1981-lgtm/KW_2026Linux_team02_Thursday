<?php
include 'db.php';

// 사용자가 선택한 챔피언 ID 배열
$selected_champs = isset($_POST['champ']) ? $_POST['champ'] : [];

if (count($selected_champs) == 0) {
    die("챔피언을 한 명도 선택하지 않았습니다. <a href='select.php'>뒤로 가기</a>");
}

$total_score = 0;
$picked_names = [];

foreach ($selected_champs as $id) {
    // DB에서 해당 챔피언의 티어 정보 조회[cite: 1]
    $id = mysqli_real_escape_string($conn, $id);
    $res = mysqli_query($conn, "SELECT name, tier FROM champions WHERE id = '$id'");
    $row = mysqli_fetch_assoc($res);
    
    if ($row) {
        $picked_names[] = $row['name'];
        // ss.cpp 로직: 1티어=30점, 2티어=20점, 3티어=10점
        $total_score += (4 - $row['tier']) * 10;
    }
}
if ($blue_score > $red_score) {
    $_SESSION['last_winner'] = 'BLUE';
} else if ($red_score > $blue_score) {
    $_SESSION['last_winner'] = 'RED';
} else {
    $_SESSION['last_winner'] = 'DRAW'; // 무승부 시 별도 처리 필요
}

// 피어리스 리스트 업데이트 (이번 판에 쓴 10명 추가)
foreach($_SESSION['blue_ids'] as $id) $_SESSION['fearless_list'][] = $id;
foreach($_SESSION['red_ids'] as $id) $_SESSION['fearless_list'][] = $id;
?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <title>밴픽 결과</title>
    <style>
        body { background-color: rgb(0, 24, 35); color: #fff; text-align: center; padding-top: 50px; }
        .score { font-size: 3rem; color: goldenrod; }
    </style>
</head>
<body>
    <h1>선택한 조합 분석 결과</h1>
    <p>선택된 챔피언: <?php echo implode(", ", $picked_names); ?></p>
    <div class="score">조합 점수: <?php echo $total_score; ?>점</div>
    <br>
    <a href="select.php" style="color: white;">다시 선택하기</a>
</body>
</html>
