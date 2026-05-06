<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// "localhost" 대신 도커가 본체를 가리키는 기본 IP인 "172.17.0.1"을 사용합니다.
$host = "172.17.0.1"; 
$user = "minwoo";
$pass = "linux"; 
$dbName = "lol_db"; 

$conn = mysqli_connect($host, $user, $pass, $dbName);

if (!$conn) {
    die("DB 연결 실패: " . mysqli_connect_error());
} 
?>
