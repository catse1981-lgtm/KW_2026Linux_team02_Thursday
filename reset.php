<?php
session_start();
include 'db.php';

// 1. 멀티모드 공용 DB 테이블 칠판 깨끗하게 공백으로 리셋
mysqli_query($conn, "UPDATE draft_state SET pick_count = 0, payload = '{}' WHERE id = 1");

// 2. 서버에 쌓인 현재 세션 데이터 원천 파괴 및 삭제
$_SESSION = array();
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// 3. 완전 처음 메인 포털 대문(index.php)으로 안전하게 리다이렉트
header("Location: index.php");
exit;
?>
