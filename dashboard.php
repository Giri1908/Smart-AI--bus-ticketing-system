<?php
session_start();
if (!isset($_SESSION['unique_id'])) {
    echo "<script>alert('Please log in first.'); window.location.href='login.php';</script>";
    exit();
}

require_once 'config.php';

// ✅ Handle QR scan
if (isset($_GET['qr'])) {
    $qr = mysqli_real_escape_string($conn, $_GET['qr']);
    $res = $conn->query("SELECT * FROM tickets WHERE qr_code = '$qr'");

    if ($res->num_rows === 0) {
        echo "❌ Invalid QR code.";
    } else {
        $ticket = $res->fetch_assoc();
        if ($ticket['status'] !== 'active') {
            echo "❌ This ticket has already been used.";
        } else {
            $conn->query("UPDATE tickets SET status = 'completed' WHERE qr_code = '$qr'");
            $wallet_snapshot = floatval($ticket['wallet_snapshot']);
            $fare = floatval($ticket['fare']);
            $remaining_balance = $wallet_snapshot - $fare;

            echo "
            ✅ Ticket Verified<br>
            🚪 Exit Successful<br><br>
            Name: {$ticket['name']}<br>
            From: {$ticket['source']}<br>
            To: {$ticket['destination']}<br>
            Fare: ₹{$ticket['fare']}<br>
            Wallet Snapshot: ₹{$ticket['wallet_snapshot']}<br>
            <strong>Remaining Balance: ₹{$remaining_balance}</strong><br>
            Time: {$ticket['timestamp']}
            ";
        }
    }
    exit;
  }
// ✅ Mark ticket completed manually
if (isset($_GET['ticket_id'])) {
    $ticket_id = $_GET['ticket_id'];
    $conn->query("UPDATE tickets SET status = 'completed' WHERE ticket_id = '$ticket_id'");
}

// ✅ Load stops
$stops = [];
$result = $conn->query("SELECT stop_name, stop_order, km_from_start FROM stops WHERE route_id = 410 ORDER BY stop_order ASC");
while ($row = $result->fetch_assoc()) {
    $stops[] = $row;
}

// ✅ Handle ticket generation for multiple passengers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unique_id'])) {
    $source = mysqli_real_escape_string($conn, $_POST['source']);
    $destination = mysqli_real_escape_string($conn, $_POST['destination']);
    $unique_id = (int) $_POST['unique_id'];
    $ticket_count = (int) ($_POST['ticket_count'] ?? 0);

    if ($source === $destination) {
        echo "<div style='color:red;'>Source and destination cannot be the same.</div>";
        exit;
    }

    if ($ticket_count < 1 || $ticket_count > 10) {
        echo "<div style='color:red;'>Ticket count must be between 1 and 10.</div>";
        exit;
    }

    $source_order = $conn->query("SELECT stop_order FROM stops WHERE stop_name = '$source' AND route_id = 410")->fetch_assoc()['stop_order'];
    $destination_order = $conn->query("SELECT stop_order FROM stops WHERE stop_name = '$destination' AND route_id = 410")->fetch_assoc()['stop_order'];

    if ($destination_order <= $source_order) {
        echo "<div style='color:red;'>Destination must come after source.</div>";
        exit;
    }

    $activeTripCheck = $conn->query("
        SELECT * FROM tickets
        WHERE unique_id = $unique_id
          AND status = 'active'
          AND timestamp > NOW() - INTERVAL 15 MINUTE
    ");
    if ($activeTripCheck->num_rows > 0) {
        echo "<div style='color:red;'>You already have an active trip or recently booked. Please complete it before booking again.</div>";
        exit;
    }

    $source_km = $conn->query("SELECT km_from_start FROM stops WHERE stop_name = '$source'")->fetch_assoc()['km_from_start'];
    $destination_km = $conn->query("SELECT km_from_start FROM stops WHERE stop_name = '$destination'")->fetch_assoc()['km_from_start'];
    $distance = abs($destination_km - $source_km);

    if ($distance <= 2) {
        $fare = 6;
    } elseif ($distance <= 4) {
        $fare = 12;
    } elseif ($distance <= 6) {
        $fare = 18;
    } elseif ($distance <= 8 || $distance <= 10) {
        $fare = 23;
    } elseif ($distance <= 12 || $distance <= 14) {
        $fare = 24;
    } elseif ($distance <= 16) {
        $fare = 28;
    } else {
        $fare = 30;
    }

    $user = $conn->query("SELECT * FROM users WHERE unique_id = $unique_id")->fetch_assoc();
    $total_fare = $fare * $ticket_count;

    if (!$user || $user['wallet_balance'] < $total_fare) {
        echo "<div style='color:red;'>Insufficient balance. You need ₹$total_fare for $ticket_count ticket(s).</div>";
        exit;
    }

    if ($user['wallet_balance'] < 200.00) {
        echo "<div style='color:red;'>Booking denied: Wallet must have at least ₹200 to initiate ticket generation.</div>";
        exit;
    }

    $wallet_snapshot = $user['wallet_balance'];
    $conn->query("UPDATE users SET wallet_balance = wallet_balance - $total_fare WHERE unique_id = $unique_id");

  
  $qr_data = md5($unique_id . time() . rand());

$conn->query("INSERT INTO tickets (
    unique_id, route_id, source, destination, fare, qr_code, status,
    name, mobile, wallet_snapshot, ticket_count
) VALUES (
    $unique_id, 410, '$source', '$destination', $fare * $ticket_count, '$qr_data', 'active',
    '{$user['name']}', '{$user['mobile']}', $wallet_snapshot, $ticket_count
)");


    
    // ✅ Display ticket details with QR codes
    $res = $conn->query("
    SELECT qr_code, source, destination, fare, timestamp, ticket_count
    FROM tickets
    WHERE unique_id = $unique_id
    ORDER BY timestamp DESC
    LIMIT 1
");

    echo "<div style='background:#fff; color:#000; padding:20px; border-radius:10px; width:90%; margin:auto; text-align:center;'>";
    echo "<h3>🎫 $ticket_count Ticket(s) Booked for ₹$total_fare</h3>";

    while ($row = $res->fetch_assoc()) {
        echo "
<div style='background:#fff; color:#000; padding:20px; border-radius:10px; width:320px; margin:auto; text-align:center;'>
    <h3>🎫 Group Ticket</h3>
    <p><strong>Name:</strong> {$user['name']}</p>
    <p><strong>Mobile:</strong> {$user['mobile']}</p>
    <p><strong>From:</strong> $source</p>
    <p><strong>To:</strong> $destination</p>
    <p><strong>Tickets:</strong> $ticket_count</p>
    <p><strong>Total Fare:</strong> ₹" . ($fare * $ticket_count) . "</p>
    <p><strong>Wallet Snapshot:</strong> ₹{$wallet_snapshot}</p>
    <img src='https://api.qrserver.com/v1/create-qr-code/?data=$qr_data&size=150x150' alt='QR Code'>
    <p style='color:green;'>✅ Ticket booked successfully!</p>
</div>
";
    }

    echo "</div>";
    exit;
}

// ✅ Traveler list
if (isset($_GET['list'])) {
  $res = $conn->query("
    SELECT u.name, u.wallet_balance,
           t.source, t.destination, t.timestamp,
           SUM(t.ticket_count) AS ticket_count
    FROM tickets t
    JOIN users u ON t.unique_id = u.unique_id
    WHERE t.status = 'active'
    GROUP BY u.name, u.wallet_balance, t.source, t.destination, t.timestamp,t.ticket_count
    ORDER BY t.timestamp DESC
");

   echo "<table border='1' cellpadding='8' cellspacing='0' style='margin:auto; background:#fff; color:#000; border-collapse:collapse;'>
        <thead style='background:#0077cc; color:#fff;'>
          <tr>
            <th>Name</th>
            <th>Wallet Balance</th>
            <th>Source</th>
            <th>Destination</th>
            <th>Timestamp</th>
            <th>Tickets Booked</th>
          </tr>
        </thead>
        <tbody>";
while ($row = $res->fetch_assoc()) {
    echo "<tr>
            <td>{$row['name']}</td>
            <td>₹{$row['wallet_balance']}</td>
            <td>{$row['source']}</td>
            <td>{$row['destination']}</td>
            <td>{$row['timestamp']}</td>
            <td>{$row['ticket_count']}</td>
          </tr>";
}
echo "</tbody></table>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Smart Bus Ticketing Dashboard</title>
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      background: url('bus_background.png') no-repeat center center fixed;
      background-size: cover;
      color: #fff;
    }
    .dashboard {
      background-color: rgba(0, 0, 0, 0.6);
      min-height: 100vh;
      padding: 20px;
    }
    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 10px 20px;
    }
    nav ul {
      list-style: none;
      display: flex;
      gap: 15px;
      margin: 0;
      padding: 0;
    }
    nav li {
      cursor: pointer;
      background: #0077cc;
      padding: 8px 16px;
      border-radius: 5px;
      font-weight: bold;
    }
    nav li:hover {
      background: #005fa3;
    }
    .tab {
      display: none;
      transition: opacity 0.3s ease-in-out;
    }
    .tab.active {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 70vh;
      text-align: center;
    }
    form {
      background-color: rgba(0, 0, 0, 0.5);
      padding: 20px;
      border-radius: 10px;
    }
    form input, form select, form button {
      display: block;
      margin: 10px auto;
      padding: 10px;
      width: 300px;
      border: none;
      border-radius: 5px;
    }
  </style>
</head>
<body>
  <div class="dashboard">
    <header>
      <h1>Smart AI Bus Ticketing</h1>
      <nav>
        <ul>
          <li onclick="showTab('book')">Book a Ticket</li>
          <li onclick="showTab('scan')">QR Scanning</li>
          <li onclick="showTab('list')">Travelers List</li>
        </ul>
      </nav>
    </header>

    <main>
      <section id="book" class="tab active">
        <h2>🎟 Book a Ticket</h2>
        <form id="ticketForm">
          <input type="text" name="unique_id" value="<?php echo $_SESSION['unique_id']; ?>" readonly>

          <select name="source" id="source" required>
            <option value="">Select Source</option>
            <?php foreach ($stops as $stop): ?>
              <option 
                value="<?= htmlspecialchars($stop['stop_name']) ?>" 
                data-order="<?= $stop['stop_order'] ?>" 
                data-km="<?= $stop['km_from_start'] ?>">
                <?= htmlspecialchars($stop['stop_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <select name="destination" id="destination" required>
            <option value="">Select Destination</option>
            <?php foreach ($stops as $stop): ?>
              <option 
                value="<?= htmlspecialchars($stop['stop_name']) ?>" 
                data-order="<?= $stop['stop_order'] ?>" 
                data-km="<?= $stop['km_from_start'] ?>">
                <?= htmlspecialchars($stop['stop_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <p id="farePreview" style="color:#fff; font-weight:bold;"></p>

          <label style="font-weight:bold;">Number of Tickets:</label>
          <select name="ticket_count" id="ticketCount" required>
            <?php for ($i = 1; $i <= 10; $i++): ?>
              <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
            <?php endfor; ?>
          </select>

          <div id="passengerInputs"></div>

          <button type="submit">Generate Ticket</button>
        </form>
        <div id="ticketResult"></div>
      </section>

      <section id="scan" class="tab">
        <h2>📷 QR Code Scanning</h2>
        <div id="reader" style="width:300px;"></div>
      </section>

      <section id="list" class="tab">
        <h2>🧑‍🤝‍🧑 Who's Traveling</h2>
        <div id="travelerList" style="max-height: 400px; overflow-y: auto; background: #fff; color: #000; padding: 10px; border-radius: 10px;">
          Loading...
        </div>
      </section>
    </main>
  </div>

  <script src="https://unpkg.com/html5-qrcode"></script>
  <script>
    let html5QrCode;
    let qrScannerStarted = false;
    const sourceSelect = document.getElementById('source');
    const destinationSelect = document.getElementById('destination');
    const ticketCountSelect = document.getElementById('ticketCount');
    const passengerInputsDiv = document.getElementById('passengerInputs');

    const stops = <?php echo json_encode($stops); ?>;

    function showTab(tabId) {
      document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
      document.getElementById(tabId).classList.add('active');
      if (tabId === 'scan') startQrScanner();
    }

    function startQrScanner() {
      if (qrScannerStarted) return;
      qrScannerStarted = true;
      Html5Qrcode.getCameras().then(devices => {
        if (devices && devices.length) {
          let cameraId = devices[0].id;
          html5QrCode = new Html5Qrcode("reader");
          html5QrCode.start(cameraId, { fps: 10, qrbox: 250 }, onScanSuccess);
        }
      }).catch(err => {
        console.error("Camera access error:", err);
        document.getElementById('reader').innerHTML = "<p style='color:red;'>Unable to access camera.</p>";
      });
    }

    function onScanSuccess(decodedText) {
      html5QrCode.stop().then(() => {
        fetch('?qr=' + decodedText)
          .then(res => res.text())
          .then(data => {
            document.getElementById('reader').innerHTML = data;
          });
      }).catch(err => {
        console.error("Failed to stop scanner:", err);
      });
    }

    document.getElementById('ticketForm').onsubmit = async function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      const res = await fetch('', { method: 'POST', body: formData });
      const data = await res.text();
      document.getElementById('ticketResult').innerHTML = data;
      showTab('book');
    };

    async function loadTravelers() {
      const res = await fetch('?list=true');
      const html = await res.text();
      document.getElementById('travelerList').innerHTML = html;
    }
    loadTravelers();

    function calculateFarePreview() {
      const sourceKm = parseFloat(sourceSelect.selectedOptions[0]?.getAttribute('data-km'));
      const destKm = parseFloat(destinationSelect.selectedOptions[0]?.getAttribute('data-km'));
      if (!isNaN(sourceKm) && !isNaN(destKm)) {
        const distance = Math.abs(destKm - sourceKm);
        let fare = 30;
        if (distance <= 2) fare = 6;
        else if (distance <= 4) fare = 12;
        else if (distance <= 6) fare = 18;
        else if (distance <= 8 || distance <= 10) fare = 23;
        else if (distance <= 12 || distance <= 14) fare = 24;
        else if (distance <= 16) fare = 28;
        document.getElementById('farePreview').textContent = `Estimated Fare: ₹${fare}`;
      }
    }

    sourceSelect.addEventListener('change', function () {
      const selectedOrder = parseInt(this.selectedOptions[0].getAttribute('data-order'));
      destinationSelect.innerHTML = '<option value="">Select Destination</option>';
      stops.forEach(stop => {
        if (stop.stop_order > selectedOrder) {
          const opt = document.createElement('option');
          opt.value = stop.stop_name;
          opt.textContent = stop.stop_name;
          opt.setAttribute('data-order', stop.stop_order);
          opt.setAttribute('data-km', stop.km_from_start);
          destinationSelect.appendChild(opt);
        }
      });
      calculateFarePreview();
    });
    destinationSelect.addEventListener('change', calculateFarePreview);

    ticketCountSelect.addEventListener('change', function () {
      const count = parseInt(this.value);
      passengerInputsDiv.innerHTML = '';
    });
  </script>
</body>
</html>