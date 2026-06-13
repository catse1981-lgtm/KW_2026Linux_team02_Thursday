<?php
// DB 연결 정보
$host = 'localhost';
$user = 'webuser';
$pass = 'webpass'; 
$db   = 'simpledb';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("DB 연결 실패: " . $conn->connect_error);
}

// 폼 제출 처리
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name  = $_POST['name'];
    $email = $_POST['email'];

    $stmt = $conn->prepare("INSERT INTO users (name, email) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $email);
    $stmt->execute();
    echo "<p><strong>사용자 추가 완료!</strong></p>";
    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>사용자 추가</title>
</head>
<body>
    <h1>사용자 등록 폼</h1>
    <form method="POST" action="">
        이름: <input type="text" name="name" required><br>
        이메일: <input type="email" name="email" required><br>
        <input type="submit" value="추가">
    </form>

    <h2>전체 사용자 목록</h2>
    <ul>
        <?php
        $result = $conn->query("SELECT * FROM users");
        while ($row = $result->fetch_assoc()) {
            echo "<li>{$row['name']} - {$row['email']}</li>";
        }
        $conn->close();
        ?>
    </ul>
</body>
</html>
