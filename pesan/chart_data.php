<?php
// ==========================================================================
// chart_data.php
// Returns the last 14 days of message counts as JSON, for Chart.js to plot
// on the dashboard. Kept as its own tiny endpoint rather than baking this
// query into dashboard.php, so the chart data can be fetched independently
// (and re-fetched later, e.g. on a refresh button, without reloading the
// whole page).
// ==========================================================================

require_once 'session_config.php';
require_once './koneksi.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authorized']);
    exit;
}

// Group messages by calendar day for the last 14 days.
// DATE(dibuat_pada) strips the time portion so multiple messages on the
// same day get grouped into a single count instead of one row each.
$sql = "
    SELECT DATE(dibuat_pada) AS day, COUNT(*) AS total
    FROM pesan_kontak
    WHERE dibuat_pada >= (CURDATE() - INTERVAL 13 DAY)
    GROUP BY DATE(dibuat_pada)
    ORDER BY day ASC
";
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// The query only returns rows for days that HAD messages. For a clean chart
// with no visual gaps, we build the full 14-day range here and fill in 0
// for any day that had no messages, rather than asking SQL to do that.
$countsByDay = [];
foreach ($rows as $row) {
    $countsByDay[$row['day']] = (int) $row['total'];
}

$labels = [];
$data = [];
for ($i = 13; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('M j', strtotime($date)); // e.g. "Jul 7", friendlier on a chart axis than "2026-07-07"
    $data[] = $countsByDay[$date] ?? 0;
}

echo json_encode(['labels' => $labels, 'data' => $data]);
?>
