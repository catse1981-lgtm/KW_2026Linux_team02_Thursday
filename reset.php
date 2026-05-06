<?php
session_start();
session_unset();
session_destroy();
session_start(); // 다시 시작해서 깨끗한 세션 확보
$_SESSION['set_num'] = 1; // 1세트 강제 지정
header("Location: setup.php");
exit;
?>
