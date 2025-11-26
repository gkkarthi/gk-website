<?php
// ===================== PHP BACKEND CONFIG =====================
$host = 'localhost';
$dbname = 'ecohabit_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// ===================== INSERT DAILY HABIT DATA =====================
$formMessage = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_habit"])) {
    $name    = $_POST["student_name"] ?? "";
    $usn     = $_POST["usn"] ?? "";
    $dept    = $_POST["department"] ?? "";
    $date    = $_POST["log_date"] ?? "";
    $water   = (int)($_POST["water_saved"] ?? 0);
    $waste   = (int)($_POST["waste_reduced"] ?? 0);
    $plastic = (int)($_POST["plastic_saved"] ?? 0);

    if ($name && $usn && $dept && $date) {
        $stmt = $pdo->prepare("INSERT INTO habits 
            (student_name, usn, department, log_date, water_saved, waste_reduced, plastic_saved)
            VALUES (:name, :usn, :dept, :log_date, :water, :waste, :plastic)");
        $stmt->execute([
            ':name'     => $name,
            ':usn'      => $usn,
            ':dept'     => $dept,
            ':log_date' => $date,
            ':water'    => $water,
            ':waste'    => $waste,
            ':plastic'  => $plastic
        ]);
        $formMessage = "Eco-habit logged successfully! 🌿";
    } else {
        $formMessage = "Please fill all required fields.";
    }
}

// ===================== LEADERBOARD DATA =====================
$leaderboard = [];
try {
    $sql = "SELECT student_name, usn, department,
                   SUM(water_saved)   AS total_water,
                   SUM(waste_reduced) AS total_waste,
                   SUM(plastic_saved) AS total_plastic,
                   COUNT(*)           AS days_logged,
                   (SUM(water_saved) + SUM(waste_reduced)*10 + SUM(plastic_saved)*2) AS score
            FROM habits
            GROUP BY student_name, usn, department
            ORDER BY score DESC
            LIMIT 10";
    $stmt = $pdo->query($sql);
    $leaderboard = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // ignore for now
}

// ===================== WEEKLY PROGRESS DATA (LAST 7 DAYS) =====================
$weeklyLabels  = [];
$weeklyWater   = [];
$weeklyWaste   = [];
$weeklyPlastic = [];

try {
    $sql = "SELECT log_date,
                   SUM(water_saved)   AS total_water,
                   SUM(waste_reduced) AS total_waste,
                   SUM(plastic_saved) AS total_plastic
            FROM habits
            WHERE log_date >= CURDATE() - INTERVAL 6 DAY
            GROUP BY log_date
            ORDER BY log_date";
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $weeklyLabels[]  = $row['log_date'];
        $weeklyWater[]   = (int)$row['total_water'];
        $weeklyWaste[]   = (int)$row['total_waste'];
        $weeklyPlastic[] = (int)$row['total_plastic'];
    }
} catch (PDOException $e) {
    // ignore
}

// ===================== ACHIEVEMENT BADGE HELPER =====================
function getBadge($score, $days) {
    if ($score >= 500) return "🌍 Eco Legend";
    if ($score >= 250) return "🌱 Green Champion";
    if ($score >= 100) return "💧 Eco Warrior";
    if ($days >= 5)    return "🔥 Consistent Saver";
    return "🙂 Starter";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EcoHabit – Sustainable Living Challenge</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    body {
        font-family: Arial, sans-serif;
        line-height: 1.6;
        margin: 0;
        padding: 0;
        background: linear-gradient(135deg, #e0f9e6, #f0fff4);
    }
    header {
        background-color: #2f855a;
        color: #fff;
        padding: 20px;
        text-align: center;
    }
    header h1 {
        margin: 0;
    }
    .subtitle {
        font-size: 0.95rem;
        margin-top: 5px;
    }
    .container {
        max-width: 1100px;
        margin: 20px auto;
        padding: 20px;
        background: #ffffff;
        border-radius: 8px;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    h2 {
        color: #2f855a;
        margin-top: 0;
    }
    .grid {
        display: grid;
        grid-template-columns: repeat(auto-fit,minmax(280px,1fr));
        gap: 20px;
    }
    .card {
        background: #f7fafc;
        border-radius: 8px;
        padding: 15px 20px;
        box-shadow: 0 0 5px rgba(0,0,0,0.08);
    }
    label {
        display: block;
        margin-top: 8px;
        font-weight: bold;
        font-size: 0.9rem;
    }
    input[type="text"],
    input[type="date"],
    input[type="number"],
    select {
        width: 100%;
        padding: 8px;
        margin-top: 4px;
        border-radius: 5px;
        border: 1px solid #cbd5e0;
        box-sizing: border-box;
    }
    input[type="number"] {
        -moz-appearance: textfield;
    }
    input[type="number"]::-webkit-outer-spin-button,
    input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .btn {
        margin-top: 12px;
        padding: 10px 16px;
        background-color: #38a169;
        color: #fff;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-weight: bold;
    }
    .btn:hover {
        background-color: #2f855a;
    }
    .message {
        margin-top: 10px;
        font-weight: bold;
        color: #2b6cb0;
    }
    .impact-result {
        margin-top: 10px;
        padding: 8px;
        background-color: #e6fffa;
        border-radius: 5px;
        border: 1px solid #b2f5ea;
        font-size: 0.9rem;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
        font-size: 0.9rem;
    }
    th, td {
        border: 1px solid #e2e8f0;
        padding: 8px;
        text-align: left;
    }
    th {
        background-color: #edf2f7;
    }
    .badge {
        font-size: 0.9rem;
        font-weight: bold;
    }
    footer {
        text-align: center;
        padding: 10px;
        margin-top: 15px;
        font-size: 0.8rem;
        color: #4a5568;
    }
    .highlight {
        color: #2f855a;
        font-weight: bold;
    }
</style>
</head>
<body>

<header>
    <h1>EcoHabit – Sustainable Living Challenge</h1>
    <div class="subtitle">Track your daily eco-habits, see your impact, and climb the green leaderboard. 🌿</div>
</header>

<div class="container">
    <div class="grid">
        <!-- ===================== HABIT TRACKER FORM ===================== -->
        <div class="card">
            <h2>🌿 Habit Tracker</h2>
            <form method="post" action="">
                <label>Student Name</label>
                <input type="text" name="student_name" required>

                <label>USN</label>
                <input type="text" name="usn" required>

                <label>Department</label>
                <select name="department" required>
                    <option value="">-- Select Department --</option>
                    <option>CSE</option>
                    <option>ISE</option>
                    <option>ECE</option>
                    <option>EEE</option>
                    <option>MECH</option>
                    <option>CIVIL</option>
                    <option>Other</option>
                </select>

                <label>Date</label>
                <input type="date" name="log_date" required>

                <label>Water Saved (in litres)</label>
                <input type="number" name="water_saved" min="0" value="0">

                <label>Waste Reduced (in kg)</label>
                <input type="number" name="waste_reduced" min="0" value="0">

                <label>Plastic Saved (items/day)</label>
                <input type="number" name="plastic_saved" id="plastic_daily" min="0" value="0">

                <button type="submit" name="add_habit" class="btn">Save Eco Habit</button>

                <?php if ($formMessage): ?>
                    <div class="message"><?php echo htmlspecialchars($formMessage); ?></div>
                <?php endif; ?>
            </form>
        </div>

        <!-- ===================== IMPACT CALCULATOR ===================== -->
        <div class="card">
            <h2>🧮 Impact Calculator</h2>
            <p style="font-size:0.9rem;">
                Calculate your monthly impact based on plastic saved per day.
            </p>

            <label>Plastic Saved per Day (items)</label>
            <input type="number" id="calc_plastic_per_day" min="0" value="0">

            <label>Days per Month</label>
            <input type="number" id="calc_days" min="1" max="31" value="30">

            <button type="button" class="btn" onclick="calculateImpact()">Calculate Impact</button>

            <div id="impactResult" class="impact-result">
                Enter values and click <span class="highlight">Calculate Impact</span>.
            </div>

            <p style="margin-top:10px;font-size:0.85rem;">
                Tip: 1 plastic bottle ≈ 20g. Saving 30 bottles ≈ 600g of plastic kept out of landfills!
            </p>
        </div>
    </div>

    <!-- ===================== WEEKLY PROGRESS CHART ===================== -->
    <div class="card" style="margin-top:20px;">
        <h2>📊 Weekly Progress (Last 7 Days)</h2>
        <canvas id="weeklyChart" height="120"></canvas>
        <p style="font-size:0.85rem;margin-top:8px;">
            This chart shows total <span class="highlight">Water Saved</span>, 
            <span class="highlight">Waste Reduced</span>, and 
            <span class="highlight">Plastic Saved</span> across all students for each day.
        </p>
    </div>

    <!-- ===================== LEADERBOARD & ACHIEVEMENTS ===================== -->
    <div class="card" style="margin-top:20px;">
        <h2>🏆 Leaderboard & Achievements</h2>
        <?php if (count($leaderboard) > 0): ?>
            <table>
                <tr>
                    <th>Rank</th>
                    <th>Name</th>
                    <th>USN</th>
                    <th>Dept</th>
                    <th>Days</th>
                    <th>Total Water (L)</th>
                    <th>Total Waste (kg)</th>
                    <th>Total Plastic</th>
                    <th>Score</th>
                    <th>Badge</th>
                </tr>
                <?php 
                $rank = 1;
                foreach ($leaderboard as $row): 
                    $badge = getBadge($row['score'], $row['days_logged']);
                ?>
                    <tr>
                        <td><?php echo $rank++; ?></td>
                        <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['usn']); ?></td>
                        <td><?php echo htmlspecialchars($row['department']); ?></td>
                        <td><?php echo (int)$row['days_logged']; ?></td>
                        <td><?php echo (int)$row['total_water']; ?></td>
                        <td><?php echo (int)$row['total_waste']; ?></td>
                        <td><?php echo (int)$row['total_plastic']; ?></td>
                        <td><?php echo (int)$row['score']; ?></td>
                        <td class="badge"><?php echo $badge; ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <p>No data yet. Be the first to log your eco habits! 🌱</p>
        <?php endif; ?>
    </div>
</div>

<footer>
    EcoHabit – A mini-project on Environment & Sustainability • Built with HTML, CSS, JS & PHP + MySQL
</footer>

<!-- ===================== FRONTEND JAVASCRIPT ===================== -->
<script>
// ---------- Impact Calculator ----------
// ---------- Impact Calculator with Success Message ----------
/* ============================================================
   IMPACT CALCULATOR — STANDARDIZED VERSION WITH SUCCESS MESSAGE
   ============================================================ */
function calculateImpact() {
    const perDay = parseInt(document.getElementById('calc_plastic_per_day').value) || 0;
    const days   = parseInt(document.getElementById('calc_days').value) || 0;

    // ---- Calculation ----
    const totalItems = perDay * days;
    const totalKg = (totalItems * 20) / 1000; // 20g per item → kg

    // ---- Result Message ----
    const resultMessage =
        `In ${days} days, you can avoid approximately ${totalItems} plastic items `
        + `(${totalKg.toFixed(2)} kg) from the waste stream. 💚`;

    const resultBox = document.getElementById('impactResult');
    resultBox.textContent = resultMessage;

    // ---- SUCCESS MESSAGE ----
    const successMsg = document.createElement("div");
    successMsg.textContent = "✔ Impact calculated successfully!";
    successMsg.style.color = "#2f855a";
    successMsg.style.fontWeight = "bold";
    successMsg.style.marginTop = "10px";

    // Append success message
    resultBox.appendChild(successMsg);

    // Auto-remove success message after 3 seconds
    setTimeout(() => {
        successMsg.remove();
    }, 8000);
}



// ---------- Weekly Progress Chart using Chart.js ----------
var weeklyLabels  = <?php echo json_encode($weeklyLabels); ?>;
var weeklyWater   = <?php echo json_encode($weeklyWater); ?>;
var weeklyWaste   = <?php echo json_encode($weeklyWaste); ?>;
var weeklyPlastic = <?php echo json_encode($weeklyPlastic); ?>;

var ctx = document.getElementById('weeklyChart').getContext('2d');

var weeklyChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: weeklyLabels,
        datasets: [
            {
                label: 'Water Saved (L)',
                data: weeklyWater,
                borderColor: 'rgba(56, 161, 105, 1)',
                backgroundColor: 'rgba(56, 161, 105, 0.1)',
                borderWidth: 2,
                tension: 0.3
            },
            {
                label: 'Waste Reduced (kg)',
                data: weeklyWaste,
                borderColor: 'rgba(49, 130, 206, 1)',
                backgroundColor: 'rgba(49, 130, 206, 0.1)',
                borderWidth: 2,
                tension: 0.3
            },
            {
                label: 'Plastic Saved (items)',
                data: weeklyPlastic,
                borderColor: 'rgba(237, 137, 54, 1)',
                backgroundColor: 'rgba(237, 137, 54, 0.1)',
                borderWidth: 2,
                tension: 0.3
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

</body>
</html>
