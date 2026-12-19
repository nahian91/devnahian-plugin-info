<?php
// === PHP Backend: সরাসরি সার্ভার থেকে WordPress.org API ফেচ (কোনো CORS সমস্যা নেই) ===
if (isset($_GET['action']) && $_GET['action'] === 'stats' && isset($_GET['slug'])) {
    header('Content-Type: application/json');
    $slug = preg_replace('/[^a-zA-Z0-9\-]/', '', $_GET['slug']);
    $url = "https://api.wordpress.org/stats/plugin/1.0/downloads.php?slug={$slug}&limit=14";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; WP-Stats-Dashboard/1.0)');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        echo $response;
    } else {
        echo json_encode(['error' => 'Failed to fetch']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>nahian91 - Live WordPress Plugins Stats</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        body {
            background-color: #f4f6f8;
            color: #1d2327;
            padding: 30px 15px;
        }
        .container {
            max-width: 1120px;
            margin: 0 auto;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .header {
            background: #1d2327;
            color: #fff;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .header h2 { font-size: 1.3rem; }
        .header-actions { display: flex; align-items: center; gap: 15px; }
        .header a { color: #72aee6; text-decoration: none; font-size: 0.9rem; }
        .header a:hover { text-decoration: underline; }
        .btn-refresh {
            background: #2271b1;
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
        }
        .btn-refresh:hover { background: #135e96; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td {
            padding: 13px 16px;
            border-bottom: 1px solid #e2e4e7;
            font-size: 0.92rem;
            vertical-align: middle;
        }
        th {
            background-color: #f6f7f7;
            font-weight: 600;
            color: #2c3338;
            white-space: nowrap;
        }
        tr:hover { background-color: #f9fafb; }
        td a { color: #2271b1; text-decoration: none; font-weight: 500; }
        td a:hover { text-decoration: underline; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .date-badge {
            display: block;
            font-size: 0.72rem;
            color: #646970;
            font-weight: normal;
            margin-top: 2px;
        }
        .trend-up {
            color: #007017; background: #edfaef;
            padding: 3px 8px; border-radius: 12px;
            font-size: 0.82rem; font-weight: 600; display: inline-block;
        }
        .trend-down {
            color: #b32d2e; background: #fcf0f1;
            padding: 3px 8px; border-radius: 12px;
            font-size: 0.82rem; font-weight: 600; display: inline-block;
        }
        .trend-neutral {
            color: #50575e; background: #f0f0f1;
            padding: 3px 8px; border-radius: 12px;
            font-size: 0.82rem; font-weight: 600; display: inline-block;
        }
        .loading, .error { text-align: center; padding: 30px; color: #646970; }
        .mini-loading { font-size: 0.82rem; color: #8c8f94; }
        tfoot td {
            font-weight: 700;
            background-color: #f0f0f1;
            border-top: 2px solid #c3c4c7;
        }
        .note {
            padding: 12px 20px;
            font-size: 0.82rem;
            color: #646970;
            background: #fafafa;
            border-top: 1px solid #e2e4e7;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header">
            <h2>WordPress Plugins (Live Stats) — nahian91</h2>
            <div class="header-actions">
                <button class="btn-refresh" onclick="loadPlugins()">↻ Refresh</button>
                <a href="https://profiles.wordpress.org/nahian91/" target="_blank">Official Profile ↗</a>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Plugin Name</th>
                        <th class="num">Active Installs</th>
                        <th class="num">Total Downloads</th>
                        <th class="num">Daily Downloads</th>
                        <th class="num">Last 7 Days</th>
                        <th class="num">vs Prev. 7 Days</th>
                    </tr>
                </thead>
                <tbody id="plugin-table-body">
                    <tr><td colspan="7" class="loading">প্লাগইন ডাটা লোড হচ্ছে...</td></tr>
                </tbody>
                <tfoot id="plugin-table-foot" style="display: none;">
                    <tr>
                        <td colspan="2">Total (<span id="total-count">0</span> Plugins)</td>
                        <td class="num" id="total-active">0</td>
                        <td class="num" id="total-downloads">0</td>
                        <td class="num" id="total-daily">0</td>
                        <td class="num" id="total-last7">0</td>
                        <td class="num" id="total-compare">-</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="note">
            * PHP cURL এর মাধ্যমে সরাসরি WordPress.org অফিসিয়াল API থেকে ১৪ দিনের লাইভ ডাউনলোড ডাটা আনা হচ্ছে—কোনো CORS প্রক্সি ছাড়াই।
        </div>
    </div>

    <script>
        const USERNAME = 'nahian91';
        let totals = { daily: 0, last7: 0, prev7: 0 };

        function formatComparison(current, previous) {
            if (previous === 0 && current === 0) return `<span class="trend-neutral">0%</span>`;
            if (previous === 0 && current > 0) return `<span class="trend-up">▲ New (+${current.toLocaleString()})</span>`;
            const diff = current - previous;
            const percent = ((diff / previous) * 100).toFixed(1);
            if (diff > 0) {
                return `<span class="trend-up">▲ +${percent}%</span><span class="date-badge">+${diff.toLocaleString()} vs ${previous.toLocaleString()}</span>`;
            } else if (diff < 0) {
                return `<span class="trend-down">▼ ${percent}%</span><span class="date-badge">${diff.toLocaleString()} vs ${previous.toLocaleString()}</span>`;
            }
            return `<span class="trend-neutral">0.0%</span><span class="date-badge">Same as ${previous.toLocaleString()}</span>`;
        }

        function updateFooterTotals() {
            document.getElementById('total-daily').textContent = totals.daily.toLocaleString();
            document.getElementById('total-last7').textContent = totals.last7.toLocaleString();
            document.getElementById('total-compare').innerHTML = formatComparison(totals.last7, totals.prev7);
        }

        async function loadPlugins() {
            const tbody = document.getElementById('plugin-table-body');
            const tfoot = document.getElementById('plugin-table-foot');
            tbody.innerHTML = '<tr><td colspan="7" class="loading">প্লাগইন ডাটা লোড হচ্ছে...</td></tr>';
            tfoot.style.display = 'none';
            totals = { daily: 0, last7: 0, prev7: 0 };

            const apiUrl = `https://api.wordpress.org/plugins/info/1.2/?action=query_plugins&request[author]=${USERNAME}&request[per_page]=100&request[fields][active_installs]=1&request[fields][downloaded]=1`;

            try {
                const res = await fetch(apiUrl);
                const data = await res.json();
                const plugins = data.plugins || [];

                plugins.sort((a, b) => (b.active_installs || 0) - (a.active_installs || 0));

                let sumActive = 0;
                let sumDownloads = 0;
                tbody.innerHTML = '';

                plugins.forEach((plugin, index) => {
                    const active = plugin.active_installs || 0;
                    const downloads = plugin.downloaded || 0;
                    sumActive += active;
                    sumDownloads += downloads;

                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${index + 1}</td>
                        <td><a href="https://wordpress.org/plugins/${plugin.slug}/" target="_blank">${plugin.name}</a></td>
                        <td class="num">${active.toLocaleString()}+</td>
                        <td class="num">${downloads.toLocaleString()}</td>
                        <td class="num" id="daily-${plugin.slug}"><span class="mini-loading">Loading...</span></td>
                        <td class="num" id="last7-${plugin.slug}"><span class="mini-loading">Loading...</span></td>
                        <td class="num" id="comp-${plugin.slug}"><span class="mini-loading">...</span></td>
                    `;
                    tbody.appendChild(tr);
                });

                document.getElementById('total-count').textContent = plugins.length;
                document.getElementById('total-active').textContent = sumActive.toLocaleString() + '+';
                document.getElementById('total-downloads').textContent = sumDownloads.toLocaleString();
                tfoot.style.display = 'table-footer-group';

                // প্রতিটি প্লাগইনের জন্য লোকাল PHP এন্ডপয়েন্ট কল করা
                await Promise.all(plugins.map(async (plugin) => {
                    const dailyCell = document.getElementById(`daily-${plugin.slug}`);
                    const last7Cell = document.getElementById(`last7-${plugin.slug}`);
                    const compCell = document.getElementById(`comp-${plugin.slug}`);

                    try {
                        const r = await fetch(`?action=stats&slug=${encodeURIComponent(plugin.slug)}`);
                        const statsData = await r.json();

                        if (!statsData || statsData.error || Object.keys(statsData).length === 0) {
                            dailyCell.innerHTML = '<span class="mini-loading">N/A</span>';
                            last7Cell.innerHTML = '<span class="mini-loading">N/A</span>';
                            compCell.innerHTML = '<span class="mini-loading">-</span>';
                            return;
                        }

                        const dates = Object.keys(statsData).sort();
                        const latestDate = dates[dates.length - 1];
                        const latestCount = parseInt(statsData[latestDate], 10) || 0;

                        const last7Dates = dates.slice(-7);
                        const prev7Dates = dates.slice(-14, -7);

                        const last7Sum = last7Dates.reduce((acc, d) => acc + (parseInt(statsData[d], 10) || 0), 0);
                        const prev7Sum = prev7Dates.reduce((acc, d) => acc + (parseInt(statsData[d], 10) || 0), 0);

                        totals.daily += latestCount;
                        totals.last7 += last7Sum;
                        totals.prev7 += prev7Sum;

                        dailyCell.innerHTML = `<strong>${latestCount.toLocaleString()}</strong><span class="date-badge">${latestDate}</span>`;
                        last7Cell.innerHTML = `<strong>${last7Sum.toLocaleString()}</strong><span class="date-badge">${last7Dates.length} days</span>`;
                        compCell.innerHTML = formatComparison(last7Sum, prev7Sum);
                        updateFooterTotals();
                    } catch (err) {
                        dailyCell.innerHTML = '<span class="mini-loading">Err</span>';
                        last7Cell.innerHTML = '<span class="mini-loading">Err</span>';
                        compCell.innerHTML = '<span class="mini-loading">-</span>';
                    }
                }));

            } catch (err) {
                tbody.innerHTML = '<tr><td colspan="7" class="error">ডাটা লোড করতে সমস্যা হয়েছে।</td></tr>';
            }
        }

        loadPlugins();
    </script>
</body>
</html>