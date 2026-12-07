<?php
// db.php (database connection file)
// include 'connect_help.php';
// $conn = OpenCon();
$host = 'localhost';
$dbname = 'uniquevi_helpdb';
$username = 'uniquevi_Admin';
$password = 'kondix2025';

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
  echo 'Connection failed: ' . $e->getMessage();
}
?>

<!-- online-users.php -->
// <?php
// require_once 'db.php';

function getOnlineUsersCount($pdo) {
  $timeout = 300; // 5 minutes
  $sql = "SELECT COUNT(*) FROM help_user WHERE last_activity > NOW() - INTERVAL $timeout SECOND";
  $stmt = $pdo->prepare($sql);
  $stmt->execute();
  return $stmt->fetchColumn();
}

$onlineUsersCount = getOnlineUsersCount($pdo);

function getOnlineUsers($pdo) {
  $timeout = 300; // 5 minutes
  $sql = "SELECT username FROM help_user WHERE last_activity > NOW() - INTERVAL $timeout SECOND";
  $stmt = $pdo->prepare($sql);
  $stmt->execute();
  return $stmt->fetchAll();
}

$onlineUsers = getOnlineUsers($pdo);
?>

<a href="online-users-list.php" class="online-users-ribbon">
  <span id="online-users-count"><?php echo $onlineUsersCount; ?> users online</span>
</a>

<h1>Online Users</h1>
<ul>
  <?php foreach ($onlineUsers as $user): ?>
    <li><?php echo $user['username']; ?></li>
  <?php endforeach; ?>
</ul>