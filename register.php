<?php
include 'config.php';
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $wallet = floatval($_POST['wallet_balance'] ?? 0);

    if (empty($name) || empty($email) || empty($mobile) || $wallet <= 0) {
        echo "<script>alert('All fields are required!'); window.location.href='register.php';</script>";
        exit();
    }

    if (!preg_match("/^[a-zA-Z\s]+$/", $name)) {
        echo "<script>alert('Name should contain only letters and spaces.'); window.location.href='register.php';</script>";
        exit();
    }

    if (!str_ends_with($email, '.com')) {
        echo "<script>alert('Email must end with .com'); window.location.href='register.php';</script>";
        exit();
    }

    if (!preg_match("/^\d{10}$/", $mobile)) {
        echo "<script>alert('Mobile number must be exactly 10 digits.'); window.location.href='register.php';</script>";
        exit();
    }

    if ($wallet < 200.00) {
        echo "<script>alert('Wallet balance must be at least ₹200'); window.location.href='register.php';</script>";
        exit();
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE name = ? OR email = ?");
    $stmt->bind_param("ss", $name, $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo "<script>alert('Name or Email already registered!'); window.location.href='register.php';</script>";
        $stmt->close();
        exit();
    }
    $stmt->close();

    try {
        $stmt = $conn->prepare("INSERT INTO users (name, email, mobile, wallet_balance, role) VALUES (?, ?, ?, ?, 'traveler')");
        $stmt->bind_param("sssd", $name, $email, $mobile, $wallet);

        if ($stmt->execute()) {
            $new_id = $stmt->insert_id;
            $hashed = password_hash($new_id, PASSWORD_BCRYPT);

            $update = $conn->prepare("UPDATE users SET password_hash = ? WHERE unique_id = ?");
            $update->bind_param("si", $hashed, $new_id);
            $update->execute();
            $update->close();

            echo "<script>alert('Registered successfully! Your password is your Unique ID: $new_id'); window.location.href='login.php';</script>";
        }

        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $errorMsg = $e->getMessage();
            if (strpos($errorMsg, 'mobile') !== false) {
                echo "<script>alert('Mobile number is already registered with another user.'); window.location.href='register.php';</script>";
            } elseif (strpos($errorMsg, 'email') !== false) {
                echo "<script>alert('Email is already registered.'); window.location.href='register.php';</script>";
            } elseif (strpos($errorMsg, 'name') !== false) {
                echo "<script>alert('Name is already taken.'); window.location.href='register.php';</script>";
            } else {
                echo "<script>alert('Duplicate entry detected.'); window.location.href='register.php';</script>";
            }
        } else {
            echo "<script>alert('Registration failed due to a system error.'); window.location.href='register.php';</script>";
        }
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Register</title>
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
      color: #ffffff;
    }
    input[type="text"],
    input[type="email"],
    input[type="number"] {
      width: 90%;
      padding: 10px;
      margin: 10px 0;
      border: none;
      border-radius: 6px;
    }
    button {
      padding: 10px 20px;
      background-color: #000000;
      border: none;
      border-radius: 6px;
      color: #fff;
      font-weight: bold;
      cursor: pointer;
    }
    button:hover {
      background-color: #333333;
    }
  </style>
</head>
<body>
  <div class="form-container">
    <h2>Register</h2>
    <form method="POST" action="register.php" onsubmit="return validateForm()">
      <input type="text" name="name" placeholder="Full Name" required><br>
      <input type="email" name="email" placeholder="Email (must end with .com)" required><br>
      <input type="text" name="mobile" placeholder="Mobile (10 digits)" required><br>
      <input type="text" name="wallet_balance" placeholder="Wallet Balance (min ₹200)" required>
      <button type="submit">Register</button>
    </form>
  </div>

  <script>
    function validateForm() {
      const name = document.querySelector('input[name="name"]').value.trim();
      const email = document.querySelector('input[name="email"]').value.trim();
      const mobile = document.querySelector('input[name="mobile"]').value.trim();
      const wallet = parseFloat(document.querySelector('input[name="wallet_balance"]').value.trim());

      if (!/^[A-Za-z\s]+$/.test(name)) {
        alert("Name should contain only letters and spaces.");
        return false;
      }

      if (!email.endsWith('.com')) {
        alert("Email must end with .com");
        return false;
      }

      if (!/^\d{10}$/.test(mobile)) {
        alert("Mobile number must be exactly 10 digits.");
        return false;
      }

      if (isNaN(wallet) || wallet < 200) {
        alert("Wallet balance must be at least ₹200.");
        return false;
      }

      return true;
    }
  </script>
</body>
</html>