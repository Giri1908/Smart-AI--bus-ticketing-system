<?php
include 'config.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['username'] ?? '');
    $uid = trim($_POST['password'] ?? '');

    if (!is_numeric($uid)) {
        echo "<script>alert('Unique ID must be numeric'); window.location.href='login.php';</script>";
        exit();
    }

    $stmt = $conn->prepare("SELECT unique_id, name, password_hash,role FROM users WHERE name = ?");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $stmt->bind_result($db_uid, $db_name, $hash, $role);
    $stmt->fetch();

    if ($hash && password_verify($uid, $hash)) {
        session_regenerate_id(true);
        $_SESSION['unique_id'] = $db_uid;
        $_SESSION['name'] = $db_name;
        $_SESSION['role'] = $role;

       echo "<script>alert('Login successful!');</script>";
header("Refresh:0; url=dashboard.php");
exit();

    } else {
        echo "<script>alert('Invalid name or unique ID'); window.location.href='login.php';</script>";
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Login</title>
  <style>
    body {
  margin: 0;
  font-family: 'Segoe UI', sans-serif;
  background: url('bus_background.png') no-repeat center center fixed;
  background-size: cover;
  color: #fff;
}

.form-container {
  background: rgba(0, 0, 0, 0.7);
  padding: 30px;
  border-radius: 12px;
  width: 320px;
  margin: 100px auto;
  text-align: center;
}

.form-container h2 {
  margin-bottom: 20px;
  color: #ffffff; /* White heading */
}

input[type="text"],
input[type="password"] {
  width: 90%;
  padding: 10px;
  margin: 10px 0;
  border: none;
  border-radius: 6px;
}

button {
  padding: 10px 20px;
  background-color: #000000; /* Black button */
  border: none;
  border-radius: 6px;
  color: #ffffff; /* White text */
  font-weight: bold;
  cursor: pointer;
}

button:hover {
  background-color: #333333; /* Slight hover effect */
}
  </style>
</head>
<body>
  <div class="form-container">
    <h2>Login</h2>
    <form method="POST" action="login.php" onsubmit="return validateLogin()">
      <input type="text" name="username" placeholder="Your Name" required><br>
      <input type="password" name="password" placeholder="Your Unique ID" required><br>
      <button type="submit">Login</button>
    </form>
  </div>

  <script>
    function validateLogin() {
      const uid = document.querySelector('input[name="password"]').value.trim();
      if (!/^\d+$/.test(uid)) {
        alert("Unique ID must be numeric.");
        return false;
      }
      return true;
    }
  </script>
</body>
</html>