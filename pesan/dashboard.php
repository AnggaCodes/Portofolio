<?php
require_once 'session_config.php';
require_once './koneksi.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// --------------------------------------------------------------------
// Handle status-changing actions (delete, read, unread, archive, unarchive).
// All of them arrive as ?action=xxx&id=yyy links, same pattern the original
// delete button already used, so this stays consistent with the rest of
// the file instead of introducing a new convention.
// --------------------------------------------------------------------
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']); // intval() guards against anything but a plain number reaching the query
    $action = $_GET['action'];
    $isAjaxRequest = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM pesan_kontak WHERE id = :id");
        $stmt->execute([':id' => $id]);
    } elseif (in_array($action, ['read', 'unread', 'archive', 'unarchive'], true)) {
        // Map the action name to the actual status value stored in the DB.
        $statusMap = [
            'read'      => 'read',
            'unread'    => 'unread',
            'archive'   => 'archived',
            'unarchive' => 'read', // unarchiving puts it back as "read" rather than guessing it should be unread again
        ];
        $stmt = $pdo->prepare("UPDATE pesan_kontak SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $statusMap[$action], ':id' => $id]);
    }

    if ($isAjaxRequest) {
        $view = $_GET['view'] ?? 'inbox';

        if ($view === 'unread') {
            $whereClause = "WHERE status = 'unread'";
        } elseif ($view === 'archived') {
            $whereClause = "WHERE status = 'archived'";
        } else {
            $view = 'inbox';
            $whereClause = "WHERE status != 'archived'";
        }

        $row = null;
        if ($action !== 'delete') {
            $stmt = $pdo->prepare("SELECT * FROM pesan_kontak WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $unreadCount = (int) $pdo->query("SELECT COUNT(*) FROM pesan_kontak WHERE status = 'unread'")->fetchColumn();
        $archivedCount = (int) $pdo->query("SELECT COUNT(*) FROM pesan_kontak WHERE status = 'archived'")->fetchColumn();
        $inboxCount = (int) $pdo->query("SELECT COUNT(*) FROM pesan_kontak WHERE status != 'archived'")->fetchColumn();

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'action' => $action,
            'id' => $id,
            'view' => $view,
            'row' => $row,
            'counts' => [
                'inbox' => $inboxCount,
                'unread' => $unreadCount,
                'archived' => $archivedCount,
            ],
        ]);
        exit;
    }

    header("Location: dashboard.php?view=" . urlencode($_GET['view'] ?? 'inbox'));
    exit;
}

// --------------------------------------------------------------------
// Which tab is active. "inbox" is everything not archived (read + unread
// together) since that's what you want to see day-to-day; "unread" and
// "archived" narrow it down further.
// --------------------------------------------------------------------
$currentView = $_GET['view'] ?? 'inbox';

if ($currentView === 'unread') {
    $whereClause = "WHERE status = 'unread'";
} elseif ($currentView === 'archived') {
    $whereClause = "WHERE status = 'archived'";
} else {
    $currentView = 'inbox';
    $whereClause = "WHERE status != 'archived'";
}

$stmt = $pdo->query("SELECT * FROM pesan_kontak $whereClause ORDER BY tanggal DESC");
$semua_pesan = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_pesan = count($semua_pesan);

// Separate counts for the tab badges, queried directly rather than filtered
// in PHP so the numbers stay correct regardless of which tab is open.
$unread_count = $pdo->query("SELECT COUNT(*) FROM pesan_kontak WHERE status = 'unread'")->fetchColumn();
$archived_count = $pdo->query("SELECT COUNT(*) FROM pesan_kontak WHERE status = 'archived'")->fetchColumn();
$inbox_count = $pdo->query("SELECT COUNT(*) FROM pesan_kontak WHERE status != 'archived'")->fetchColumn();

if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest' && !isset($_GET['action'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'view' => $currentView,
        'rows' => $semua_pesan,
        'counts' => [
            'inbox' => (int) $inbox_count,
            'unread' => (int) $unread_count,
            'archived' => (int) $archived_count,
        ],
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kontak</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        html, body { width: 100%; max-width: 100%; overflow-x: hidden; }
        body { background-color: #f8f9fa; display: flex; min-height: 100vh; align-items: stretch; }
        .sidebar { width: 240px; background: #1e293b; color: white; padding: 25px 20px; flex: 0 0 240px; }
        .sidebar h4 { text-align: center; font-size: 20px; font-weight: 700; margin-bottom: 30px; letter-spacing: 1px; color: #f8fafc; }
        .sidebar hr { border: 0; border-top: 1px solid #334155; margin-bottom: 20px; }
        .nav-link { display: block; padding: 12px 15px; color: #94a3b8; text-decoration: none; font-weight: 500; border-radius: 8px; margin-bottom: 8px; transition: 0.2s; }
        .nav-link.active, .nav-link:hover { background: #334155; color: #f8fafc; }
        .nav-link.text-danger { color: #f87171; margin-top: 50px; }
        .nav-link.text-danger:hover { background: #451a1a; }
        .main-content { flex: 1 1 auto; min-width: 0; padding: clamp(16px, 3vw, 40px); }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 30px; flex-wrap: wrap; }
        .header h2 { font-size: 28px; font-weight: 700; color: #1e293b; }
        .header p { color: #64748b; font-size: 14px; margin-top: 4px; }
        .stat-row { display: flex; gap: 20px; margin-bottom: 30px; flex-wrap: wrap; }
        .card-stat { background: white; padding: 24px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); flex: 1 1 220px; min-width: 180px; border: 1px solid #e2e8f0; }
        .card-stat .title { color: #64748b; font-size: 14px; font-weight: 500; }
        .card-stat .count { font-size: 32px; font-weight: 700; color: #1e293b; margin-top: 8px; }
        h5 { font-size: 18px; font-weight: 600; color: #64748b; margin-bottom: 15px; }

        /* Filter tabs, styled like pill buttons so the active one is obvious at a glance */
        .tabs { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .tab { padding: 8px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; font-weight: 600; background: #e2e8f0; color: #475569; }
        .tab.active { background: #2563eb; color: white; }

        .table-responsive { background: white; border-radius: 12px; padding: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); border: 1px solid #e2e8f0; overflow-x: auto; max-width: 100%; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: #f8fafc; padding: 14px 16px; color: #64748b; font-size: 13px; font-weight: 600; letter-spacing: 0.5px; border-bottom: 1px solid #e2e8f0; }
        td { padding: 16px; color: #334155; font-size: 14px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        tr:hover td { background: #f8fafc; }
        /* Unread rows get a subtle left accent + bold name, so they stand out in the list
           without needing a whole separate "unread view" to notice them */
        tr.is-unread td:first-child { border-left: 3px solid #2563eb; }
        tr.is-unread .fw-semibold { font-weight: 700; }
        .fw-semibold { font-weight: 600; color: #0f172a; }
        .text-muted { color: #64748b; }

        .status-pill { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .status-pill.unread { background: #dbeafe; color: #2563eb; }
        .status-pill.read { background: #f1f5f9; color: #64748b; }
        .status-pill.archived { background: #fef3c7; color: #b45309; }

        .action-link { display: inline-block; padding: 6px 12px; text-decoration: none; border-radius: 6px; font-size: 13px; font-weight: 500; margin-right: 5px; margin-bottom: 5px; }
        .action-link.blue { background: #dbeafe; color: #2563eb; }
        .action-link.gray { background: #f1f5f9; color: #475569; }
        .action-link.amber { background: #fef3c7; color: #b45309; }
        .action-link.red { background: #fee2e2; color: #dc2626; }
        .export-btn { display: inline-block; padding: 10px 18px; background: #16a34a; color: white; text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600; margin-bottom: 15px; }
        .export-btn:hover { background: #15803d; }
        .action-link.is-busy { pointer-events: none; opacity: 0.6; }
        .tab.is-busy { pointer-events: none; opacity: 0.7; }

        @media (max-width: 992px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; flex: 0 0 auto; }
            .nav-link.text-danger { margin-top: 20px; }
        }

        @media (max-width: 640px) {
            .sidebar { padding: 18px 16px; }
            .main-content { padding: 16px; }
            .header h2 { font-size: 22px; }
            .card-stat { min-width: 100%; }
            .tab { width: 100%; text-align: center; }
            .table-responsive { padding: 6px; }
            th, td { padding: 12px 10px; }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h4>ADMIN PANEL</h4>
    <hr>
    <a class="nav-link active" href="dashboard.php">Dashboard</a>
    <a class="nav-link text-danger" href="logout.php">Sign Out</a>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="header">
        <div>
            <h2>Dashboard</h2>
            <p>Selamat datang kembali, <?= htmlspecialchars($_SESSION['admin_username']) ?>!</p>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="stat-row">
        <div class="card-stat">
            <div class="title">Inbox</div>
            <div class="count" data-count-key="inbox"><?= $inbox_count ?></div>
        </div>
        <div class="card-stat">
            <div class="title">Unread</div>
                <div class="count" data-count-key="unread"><?= $unread_count ?></div>
        </div>
        <div class="card-stat">
            <div class="title">Archived</div>
                <div class="count" data-count-key="archived"><?= $archived_count ?></div>
        </div>
    </div>

    <a href="ekspor.php" class="export-btn">📥 Ekspor ke Excel</a>

    <!-- Message trends chart. Chart.js draws into this canvas once the page loads;
         see the script tag near the bottom of this file. -->
    <div class="table-responsive" style="margin-bottom: 30px; padding: 20px;">
        <h5>Pesan Masuk (14 Hari Terakhir)</h5>
        <canvas id="trendsChart" height="80"></canvas>
    </div>

    <h5>Daftar Pesan Masuk</h5>

    <!-- Filter tabs -->
    <div class="tabs">
        <a href="?view=inbox" class="tab <?= $currentView === 'inbox' ? 'active' : '' ?> js-dashboard-tab" data-view="inbox">Inbox (<?= $inbox_count ?>)</a>
        <a href="?view=unread" class="tab <?= $currentView === 'unread' ? 'active' : '' ?> js-dashboard-tab" data-view="unread">Unread (<?= $unread_count ?>)</a>
        <a href="?view=archived" class="tab <?= $currentView === 'archived' ? 'active' : '' ?> js-dashboard-tab" data-view="archived">Archived (<?= $archived_count ?>)</a>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>NAMA</th>
                    <th>EMAIL</th>
                    <th>TELEPON</th>
                    <th>ALAMAT</th>
                    <th>PESAN</th>
                    <th>STATUS</th>
                    <th style="text-align: center;">AKSI</th>
                </tr>
            </thead>
            <tbody id="dashboardTableBody">
                <?php if ($total_pesan === 0): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 30px; color: #94a3b8;">Tidak ada pesan di tab ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($semua_pesan as $row): ?>
                        <tr class="<?= $row['status'] === 'unread' ? 'is-unread' : '' ?>" data-message-row data-message-id="<?= $row['id'] ?>">
                            <td class="fw-semibold"><?= htmlspecialchars($row['nama']) ?></td>
                            <td class="text-muted"><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['telepon']) ?></td>
                            <td><?= htmlspecialchars($row['alamat']) ?></td>
                            <td class="text-muted" style="max-width: 300px; white-space: pre-line;"><?= htmlspecialchars($row['pesan']) ?></td>
                            <td><span class="status-pill <?= htmlspecialchars($row['status']) ?>"><?= htmlspecialchars(ucfirst($row['status'])) ?></span></td>
                            <td style="text-align: center; white-space: nowrap;">
                                <?php if ($row['status'] === 'unread'): ?>
                                    <a href="dashboard.php?action=read&id=<?= $row['id'] ?>&view=<?= $currentView ?>" class="action-link blue js-dashboard-action">Mark Read</a>
                                <?php elseif ($row['status'] === 'read'): ?>
                                    <a href="dashboard.php?action=unread&id=<?= $row['id'] ?>&view=<?= $currentView ?>" class="action-link gray js-dashboard-action">Mark Unread</a>
                                <?php endif; ?>

                                <?php if ($row['status'] !== 'archived'): ?>
                                    <a href="dashboard.php?action=archive&id=<?= $row['id'] ?>&view=<?= $currentView ?>" class="action-link amber js-dashboard-action">Archive</a>
                                <?php else: ?>
                                    <a href="dashboard.php?action=unarchive&id=<?= $row['id'] ?>&view=<?= $currentView ?>" class="action-link gray js-dashboard-action">Unarchive</a>
                                <?php endif; ?>

                                <a href="edit.php?id=<?= $row['id'] ?>" class="action-link blue">Edit</a>

                                          <a href="dashboard.php?action=delete&id=<?= $row['id'] ?>&view=<?= $currentView ?>"
                                              class="action-link red js-dashboard-action"
                                   onclick="return confirm('Apakah Anda yakin ingin menghapus data pesan ini?')">
                                   Hapus
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Chart.js via CDN - a single <script> tag, no build step or npm install needed -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
  // Fetch the last-14-days counts from our own endpoint, then draw the chart.
  // Doing this as a separate fetch (rather than embedding PHP-generated
  // arrays directly in this script) keeps the chart data reusable and easy
  // to re-fetch later without a full page reload.
  fetch('chart_data.php')
    .then((response) => response.json())
    .then((chartData) => {
      const canvas = document.getElementById('trendsChart');
            const chartFactory = window['Chart'];
            if (typeof chartFactory !== 'function') {
                console.error('Chart.js failed to load.');
                return;
            }

            new chartFactory(canvas, {
        type: 'line',
        data: {
          labels: chartData.labels,
          datasets: [{
            label: 'Pesan Masuk',
            data: chartData.data,
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37, 99, 235, 0.1)',
            fill: true,
            tension: 0.3, // slightly curved line instead of sharp angles between points
          }],
        },
        options: {
          responsive: true,
          plugins: {
            legend: { display: false }, // only one dataset, a legend would just repeat the chart title
          },
          scales: {
            y: {
              beginAtZero: true,
              ticks: { stepSize: 1 }, // message counts are whole numbers, no need for 1.5 on the axis
            },
          },
        },
      });
    })
    .catch((error) => console.error('Could not load chart data:', error));

    const currentView = <?= json_encode($currentView) ?>;
    const countNodes = document.querySelectorAll('[data-count-key]');
    const tableBody = document.getElementById('dashboardTableBody');
    const tabLinks = document.querySelectorAll('.js-dashboard-tab');

    function escapeHtml(value) {
        return String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    }

    function updateCounts(counts) {
        countNodes.forEach((countNode) => {
            const key = countNode.dataset.countKey;
            if (counts[key] !== undefined) {
                countNode.textContent = counts[key];
            }
        });

        tabLinks.forEach((tabLink) => {
            const key = tabLink.dataset.view;
            const label = key.charAt(0).toUpperCase() + key.slice(1);
            if (counts[key] !== undefined) {
                tabLink.textContent = `${label} (${counts[key]})`;
            }
        });
    }

    function setActiveTab(view) {
        tabLinks.forEach((tabLink) => {
            tabLink.classList.toggle('active', tabLink.dataset.view === view);
        });
    }

    function buildRowHtml(row, view) {
        const status = row.status;
        const unreadClass = status === 'unread' ? 'is-unread' : '';
        const statusLabel = status.charAt(0).toUpperCase() + status.slice(1);
        const primaryAction = status === 'unread'
            ? `<a href="dashboard.php?action=read&id=${row.id}&view=${view}" class="action-link blue js-dashboard-action">Mark Read</a>`
            : status === 'read'
                ? `<a href="dashboard.php?action=unread&id=${row.id}&view=${view}" class="action-link gray js-dashboard-action">Mark Unread</a>`
                : '';
        const archiveAction = status !== 'archived'
            ? `<a href="dashboard.php?action=archive&id=${row.id}&view=${view}" class="action-link amber js-dashboard-action">Archive</a>`
            : `<a href="dashboard.php?action=unarchive&id=${row.id}&view=${view}" class="action-link gray js-dashboard-action">Unarchive</a>`;

        return `
            <tr class="${unreadClass}" data-message-row data-message-id="${row.id}">
                <td class="fw-semibold">${escapeHtml(row.nama)}</td>
                <td class="text-muted">${escapeHtml(row.email)}</td>
                <td>${escapeHtml(row.telepon)}</td>
                <td>${escapeHtml(row.alamat)}</td>
                <td class="text-muted" style="max-width: 300px; white-space: pre-line;">${escapeHtml(row.pesan)}</td>
                <td><span class="status-pill ${escapeHtml(status)}">${escapeHtml(statusLabel)}</span></td>
                <td style="text-align: center; white-space: nowrap;">
                    ${primaryAction}
                    ${archiveAction}
                    <a href="edit.php?id=${row.id}" class="action-link blue">Edit</a>
                    <a href="dashboard.php?action=delete&id=${row.id}&view=${currentView}" class="action-link red js-dashboard-action" onclick="return confirm('Apakah Anda yakin ingin menghapus data pesan ini?')">Hapus</a>
                </td>
            </tr>
        `;
    }

    function renderRows(rows, view) {
        if (!tableBody) return;

        if (!rows.length) {
            tableBody.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 30px; color: #94a3b8;">Tidak ada pesan di tab ini.</td></tr>';
            return;
        }

        tableBody.innerHTML = rows.map((row) => buildRowHtml(row, view)).join('');
    }

    document.addEventListener('click', async (event) => {
        const tabLink = event.target.closest('.js-dashboard-tab');
        if (tabLink) {
            event.preventDefault();

            if (tabLink.classList.contains('is-busy')) return;

            tabLink.classList.add('is-busy');

            try {
                const response = await fetch(tabLink.href, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });

                const result = await response.json();

                if (!result.success) {
                    throw new Error('Tab switch failed');
                }

                renderRows(result.rows || [], result.view || 'inbox');
                updateCounts(result.counts || {});
                setActiveTab(result.view || 'inbox');
                window.history.replaceState({}, '', `dashboard.php?view=${encodeURIComponent(result.view || 'inbox')}`);
            } catch (error) {
                console.error('Dashboard tab switch failed:', error);
                window.location.href = tabLink.href;
            } finally {
                tabLink.classList.remove('is-busy');
            }

            return;
        }

        const actionLink = event.target.closest('.js-dashboard-action');
        if (!actionLink) return;

        event.preventDefault();

        if (actionLink.classList.contains('is-busy')) return;

        const row = actionLink.closest('[data-message-row]');
        actionLink.classList.add('is-busy');

        try {
            const response = await fetch(actionLink.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });

            const result = await response.json();

            if (!result.success) {
                throw new Error('Dashboard action failed');
            }

            updateCounts(result.counts || {});

            if (!row) return;

            const shouldRemove = (
                result.action === 'delete' ||
                (currentView === 'inbox' && result.action === 'archive') ||
                (currentView === 'unread' && (result.action === 'read' || result.action === 'archive')) ||
                (currentView === 'archived' && result.action === 'unarchive')
            );

            if (shouldRemove || !result.row) {
                row.remove();
                return;
            }

            row.outerHTML = buildRowHtml(result.row, currentView);
        } catch (error) {
            console.error('Dashboard action failed:', error);
            window.location.href = actionLink.href;
        } finally {
            actionLink.classList.remove('is-busy');
        }
    });
</script>

</body>
</html>
