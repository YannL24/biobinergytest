<?php
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: login.html');
    exit();
}

require_once 'db.php';

$sensorData = [
    'ph' => 7.2,
    'temp' => 35.0,
    'pressure' => 102,
    'gas' => 65,
    'slurryLevel' => 78,
    'gasStorage' => 62
];

$alertRows = [];

$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$overrideFile = __DIR__ . '/admin_overrides.json';
$adminOverrides = [];
$applyOverride = false;
if (file_exists($overrideFile)) {
    $overrideJson = file_get_contents($overrideFile);
    $adminOverrides = json_decode($overrideJson, true) ?? [];
    if (!is_array($adminOverrides)) {
        $adminOverrides = [];
    }
    foreach (['ph', 'temp', 'pressure', 'gas', 'slurryLevel', 'gasStorage'] as $key) {
        if (isset($adminOverrides[$key])) {
            $sensorData[$key] = $adminOverrides[$key];
            $applyOverride = true;
        }
    }
}

$sensorQuery = $conn->query("SELECT ph, temperature, pressure, gas, slurry_level, gas_storage FROM sensors ORDER BY timestamp DESC LIMIT 1");
if ($sensorQuery && $sensorQuery->num_rows > 0) {
    $row = $sensorQuery->fetch_assoc();
    $sensorData['ph'] = isset($row['ph']) ? $row['ph'] : $sensorData['ph'];
    $sensorData['temp'] = isset($row['temperature']) ? $row['temperature'] : $sensorData['temp'];
    $sensorData['pressure'] = isset($row['pressure']) ? $row['pressure'] : $sensorData['pressure'];
    $sensorData['gas'] = isset($row['gas']) ? $row['gas'] : $sensorData['gas'];
    $sensorData['slurryLevel'] = isset($row['slurry_level']) ? $row['slurry_level'] : $sensorData['slurryLevel'];
    $sensorData['gasStorage'] = isset($row['gas_storage']) ? $row['gas_storage'] : $sensorData['gasStorage'];
}

$alertQuery = $conn->query("SELECT timestamp, severity, sensor, message, status FROM alerts ORDER BY timestamp DESC LIMIT 5");
if ($alertQuery) {
    while ($alertRow = $alertQuery->fetch_assoc()) {
        $alertRows[] = $alertRow;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BioBinergy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Zll1ta68zw4Iw6N3e9CqUe0sqKzbaFdlyD6vNqNRs0P4TKdXW3Nb1Ou4n1uH5Qy" crossorigin="anonymous">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F1F5F9; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        .chart-container { position: relative; width: 100%; height: 250px; max-height: 300px; margin: 0 auto; }
        .chart-container-lg { position: relative; width: 100%; height: 350px; max-height: 400px; }
        .nav-item { transition: all 0.2s ease; border-left: 3px solid transparent; }
        .nav-item:hover { background-color: rgba(255,255,255,0.05); }
        .nav-item.active { background-color: rgba(16, 185, 129, 0.1); border-left-color: #10B981; color: #10B981; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #1e293b; }
        ::-webkit-scrollbar-thumb { background: #475569; border-radius: 3px; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">
    <aside class="w-64 bg-slate-900 text-slate-300 flex-shrink-0 hidden md:flex flex-col justify-between">
        <div>
            <div class="h-16 flex items-center px-6 bg-slate-950 border-b border-slate-800">
                <img src="images/logo.png" alt="BioBinergy" class="w-8 h-8 mr-3">
                <span class="font-bold text-lg tracking-wider text-white">BIOBINERGY</span>
            </div>
            <div class="px-6 py-6 flex items-center gap-3 border-b border-slate-800">
                <div class="w-10 h-10 rounded-full bg-emerald-600 flex items-center justify-center text-white font-bold">B</div>
                <div>
                    <div class="text-sm font-medium text-white"><?php echo htmlspecialchars($_SESSION['user']); ?></div>
                    <div class="text-xs text-emerald-400">● Online • <?php echo $isAdmin ? 'Admin' : 'User'; ?></div>
                </div>
            </div>
            <nav class="mt-6 px-2 space-y-1">
                <p class="px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Navigation</p>
                <?php if ($isAdmin): ?>
                <button onclick="window.location.href='admin.php'" class="nav-item w-full group flex items-center px-4 py-3 text-sm font-medium rounded-r-md">
                    <span class="w-5 h-5 mr-3 flex items-center justify-center text-slate-300">⚙</span> Admin Panel
                </button>
                <?php endif; ?>
                <button onclick="switchTab('monitoring')" id="btn-monitoring" class="nav-item active w-full group flex items-center px-4 py-3 text-sm font-medium rounded-r-md">
                    <img src="images/dashboard.png" alt="Dashboard" class="w-5 h-5 mr-3"> Dashboard
                </button>
                <button onclick="switchTab('alerts')" id="btn-alerts" class="nav-item w-full group flex items-center px-4 py-3 text-sm font-medium rounded-r-md">
                    <img src="images/crisis.png" alt="Alerts" class="w-5 h-5 mr-3"> Alerts
                </button>
                <button onclick="window.location.href='change_password.php'" class="nav-item w-full group flex items-center px-4 py-3 text-sm font-medium rounded-r-md">
                    <span class="w-5 h-5 mr-3 flex items-center justify-center text-slate-300">🔒</span> Change Password
                </button>
                <button onclick="switchTab('analytics')" id="btn-analytics" class="nav-item w-full group flex items-center px-4 py-3 text-sm font-medium rounded-r-md">
                    <img src="images/data-analytics.png" alt="Analytics" class="w-5 h-5 mr-3"> Analytics
                </button>
            </nav>
        </div>
        <div class="p-4 bg-slate-950">
            <form action="logout.php" method="POST">
                <button class="bg-red-500 px-4 py-2 rounded w-full">Logout</button>
            </form>
        </div>
    </aside>
    <div class="md:hidden fixed top-0 w-full bg-slate-900 text-white z-50 h-16 flex items-center justify-between px-4">
        <span class="font-bold">BIOBINERGY</span>
        <button onclick="document.getElementById('mobile-menu').classList.toggle('hidden')" class="text-2xl">☰</button>
    </div>
    <div id="mobile-menu" class="hidden md:hidden fixed top-16 left-0 w-full bg-slate-800 z-40 text-white p-4 space-y-2 shadow-xl">
        <?php if ($isAdmin): ?>
        <button onclick="window.location.href='admin.php'" class="block w-full text-left py-2 px-4 rounded hover:bg-slate-700">Admin Panel</button>
        <?php endif; ?>
        <button onclick="switchTab('monitoring')" class="block w-full text-left py-2 px-4 rounded hover:bg-slate-700">Monitoring</button>
        <button onclick="switchTab('alerts')" class="block w-full text-left py-2 px-4 rounded hover:bg-slate-700">Alerts</button>
        <button onclick="window.location.href='change_password.php'" class="block w-full text-left py-2 px-4 rounded hover:bg-slate-700">Change Password</button>
        <button onclick="switchTab('analytics')" class="block w-full text-left py-2 px-4 rounded hover:bg-slate-700">Analytics</button>
    </div>
    <main class="flex-1 overflow-y-auto bg-slate-100 p-4 md:p-8 mt-16 md:mt-0">
        <div class="flex justify-between items-end mb-8">
            <div>
                <h1 id="page-title" class="text-2xl md:text-3xl font-bold text-slate-800">Dashboard Overview</h1>
                <p id="page-desc" class="text-slate-500 text-sm mt-1">System Status: <span class="text-emerald-600 font-bold">Operational</span></p>
                <?php if ($applyOverride): ?>
                <div class="mt-3 inline-flex items-center gap-2 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-2 text-sm text-emerald-700">
                    <span class="font-semibold">Admin override active</span>
                    <span class="text-slate-500">Dashboard values are showing administrator-set data.</span>
                </div>
                <?php endif; ?>
            </div>
            <div class="text-right hidden sm:block">
                <div class="text-xs text-slate-400">Last Updated</div>
                <div class="font-mono text-sm font-bold text-slate-700" id="clock">00:00:00</div>
            </div>
        </div>
        <div id="view-monitoring" class="space-y-6 fade-in">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="text-sm font-medium text-slate-500">Acidity (pH)</h3>
                        <span class="bg-emerald-100 text-emerald-800 text-xs px-2 py-0.5 rounded-full">Normal</span>
                    </div>
                    <div class="flex items-end gap-2">
                        <span class="text-3xl font-bold text-slate-800" id="val-ph"><?php echo htmlspecialchars($sensorData['ph']); ?></span>
                        <span class="text-sm text-slate-400 mb-1">pH</span>
                    </div>
                    <div class="mt-4 h-1 w-full bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-500" style="width: <?php echo min(100, max(0, ($sensorData['ph'] / 14) * 100)); ?>%;"></div>
                    </div>
                </div>
                <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="text-sm font-medium text-slate-500">Temperature</h3>
                        <span class="bg-emerald-100 text-emerald-800 text-xs px-2 py-0.5 rounded-full">Optimal</span>
                    </div>
                    <div class="flex items-end gap-2">
                        <span class="text-3xl font-bold text-slate-800" id="val-temp"><?php echo htmlspecialchars($sensorData['temp']); ?></span>
                        <span class="text-sm text-slate-400 mb-1">°C</span>
                    </div>
                    <div class="mt-4 h-1 w-full bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-amber-500" style="width: <?php echo min(100, max(0, ($sensorData['temp'] / 50) * 100)); ?>%;"></div>
                    </div>
                </div>
                <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="text-sm font-medium text-slate-500">Pressure</h3>
                        <span class="bg-blue-100 text-blue-800 text-xs px-2 py-0.5 rounded-full">Safe</span>
                    </div>
                    <div class="flex items-end gap-2">
                        <span class="text-3xl font-bold text-slate-800" id="val-pres"><?php echo htmlspecialchars($sensorData['pressure']); ?></span>
                        <span class="text-sm text-slate-400 mb-1">kPa</span>
                    </div>
                    <div class="mt-4 h-1 w-full bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-blue-500" style="width: <?php echo min(100, max(0, ($sensorData['pressure'] / 200) * 100)); ?>%;"></div>
                    </div>
                </div>
                <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                    <div class="flex justify-between items-start mb-2">
                        <h3 class="text-sm font-medium text-slate-500">Methane (CH4)</h3>
                        <span class="bg-emerald-100 text-emerald-800 text-xs px-2 py-0.5 rounded-full">Active</span>
                    </div>
                    <div class="flex items-end gap-2">
                        <span class="text-3xl font-bold text-slate-800" id="val-gas"><?php echo htmlspecialchars($sensorData['gas']); ?></span>
                        <span class="text-sm text-slate-400 mb-1">% Vol</span>
                    </div>
                    <div class="mt-4 h-1 w-full bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-purple-500" style="width: <?php echo min(100, max(0, $sensorData['gas'])); ?>%;"></div>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                    <h3 class="font-bold text-slate-700 text-center mb-4">Digester Status</h3>
                    <div class="chart-container">
                        <canvas id="gaugeCombined"></canvas>
                    </div>
                    <div class="text-center mt-2 text-xs text-slate-400">Composite Health Score</div>
                </div>
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 p-4 flex flex-col">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-bold text-slate-700">Real-Time Sensor Feed</h3>
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span class="text-xs text-slate-500 font-mono">LIVE</span>
                        </div>
                    </div>
                    <div class="chart-container-lg flex-grow">
                        <canvas id="liveLineChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div id="view-alerts" class="hidden space-y-6 fade-in">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                    <h2 class="font-bold text-lg text-slate-800">System Notification Log</h2>
                    <button class="text-sm text-slate-500 hover:text-slate-800">Clear All</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-500">
                        <thead class="text-xs text-slate-700 uppercase bg-slate-50">
                            <tr>
                                <th class="px-6 py-3">Timestamp</th>
                                <th class="px-6 py-3">Severity</th>
                                <th class="px-6 py-3">Sensor</th>
                                <th class="px-6 py-3">Message</th>
                                <th class="px-6 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody id="alert-table-body">
                            <?php if (!empty($alertRows)): ?>
                                <?php foreach ($alertRows as $alert): ?>
                                    <tr class="bg-white border-b hover:bg-slate-50">
                                        <td class="px-6 py-4 font-mono"><?php echo htmlspecialchars($alert['timestamp']); ?></td>
                                        <td class="px-6 py-4"><span class="bg-amber-100 text-amber-800 px-2 py-1 rounded-full text-xs font-bold"><?php echo htmlspecialchars($alert['severity']); ?></span></td>
                                        <td class="px-6 py-4"><?php echo htmlspecialchars($alert['sensor']); ?></td>
                                        <td class="px-6 py-4"><?php echo htmlspecialchars($alert['message']); ?></td>
                                        <td class="px-6 py-4"><?php echo htmlspecialchars($alert['status']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr class="bg-white border-b hover:bg-slate-50">
                                    <td class="px-6 py-4 font-mono">2027-10-12 08:30:12</td>
                                    <td class="px-6 py-4"><span class="bg-red-100 text-red-800 px-2 py-1 rounded-full text-xs font-bold">CRITICAL</span></td>
                                    <td class="px-6 py-4">Pressure Sensor A</td>
                                    <td class="px-6 py-4">Pressure exceeded 140 kPa safety limit.</td>
                                    <td class="px-6 py-4">Resolved (Auto-Vent)</td>
                                </tr>
                                <tr class="bg-white border-b hover:bg-slate-50">
                                    <td class="px-6 py-4 font-mono">2027-10-12 04:15:00</td>
                                    <td class="px-6 py-4"><span class="bg-amber-100 text-amber-800 px-2 py-1 rounded-full text-xs font-bold">WARNING</span></td>
                                    <td class="px-6 py-4">pH Sensor</td>
                                    <td class="px-6 py-4">Acidic levels detected (pH 6.1).</td>
                                    <td class="px-6 py-4">Pending Review</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div id="view-analytics" class="hidden space-y-6 fade-in">
            <div class="flex justify-between items-center bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                <h2 class="font-bold text-lg text-slate-800">Historical Analysis</h2>
                <select class="bg-slate-100 border-none text-sm rounded-lg p-2 focus:ring-2 focus:ring-emerald-500 outline-none">
                    <option>Last 24 Hours</option>
                    <option>Last 7 Days</option>
                    <option>Last 30 Days</option>
                </select>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <h3 class="font-bold text-slate-700 mb-4">Biogas Production Volume (m³)</h3>
                <div class="chart-container-lg">
                    <canvas id="analyticsMainChart"></canvas>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                    <h3 class="font-bold text-slate-700 mb-4">Temperature vs. pH Correlation</h3>
                    <div class="chart-container">
                        <canvas id="analyticsCorrelationChart"></canvas>
                    </div>
                    <p class="text-xs text-slate-500 mt-4 text-center">Identifying conditions for optimal Anaerobic Digestion.</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                    <h3 class="font-bold text-slate-700 mb-4">Efficiency Rating</h3>
                    <div class="flex items-center justify-center h-full pb-8">
                        <div class="text-center">
                            <div class="text-5xl font-bold text-emerald-600 mb-2">94%</div>
                            <div class="text-slate-500">System Uptime</div>
                            <div class="mt-4 text-sm text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full inline-block">+12% vs Manual</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script>
        const state = {
            currentView: 'monitoring',
            sensors: {
                ph: <?php echo json_encode($sensorData['ph']); ?>,
                temp: <?php echo json_encode($sensorData['temp']); ?>,
                pressure: <?php echo json_encode($sensorData['pressure']); ?>,
                gas: <?php echo json_encode($sensorData['gas']); ?>,
                slurryLevel: <?php echo json_encode($sensorData['slurryLevel']); ?>,
                gasStorage: <?php echo json_encode($sensorData['gasStorage']); ?>
            }
        };
        function switchTab(viewId) {
            document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
            const btn = document.getElementById(`btn-${viewId}`);
            if (btn) btn.classList.add('active');
            ['monitoring', 'alerts', 'analytics'].forEach(id => {
                document.getElementById(`view-${id}`).classList.add('hidden');
            });
            document.getElementById(`view-${viewId}`).classList.remove('hidden');
            document.getElementById('mobile-menu').classList.add('hidden');
            const titles = {
                'monitoring': 'Dashboard Overview',
                'alerts': 'Alerts & Notifications',
                'analytics': 'Data Analytics'
            };
            document.getElementById('page-title').innerText = titles[viewId] || 'Dashboard Overview';
        }
        let gaugeChart, liveChart, analyticsChart, corrChart;
        function initCharts() {
            Chart.defaults.font.family = "'Inter', sans-serif";
            Chart.defaults.color = '#64748b';
            const ctxGauge = document.getElementById('gaugeCombined').getContext('2d');
            gaugeChart = new Chart(ctxGauge, {
                type: 'doughnut',
                data: {
                    labels: ['Optimal', 'Warning', 'Critical'],
                    datasets: [{
                        data: [75, 15, 10],
                        backgroundColor: ['#10B981', '#F59E0B', '#EF4444'],
                        borderWidth: 0,
                        cutout: '75%'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } }
                }
            });
            const ctxLive = document.getElementById('liveLineChart').getContext('2d');
            liveChart = new Chart(ctxLive, {
                type: 'line',
                data: {
                    labels: Array(10).fill(''),
                    datasets: [
                        { label: 'Temp (°C)', data: Array(10).fill(state.sensors.temp), borderColor: '#F59E0B', tension: 0.4 },
                        { label: 'pH', data: Array(10).fill(state.sensors.ph), borderColor: '#10B981', tension: 0.4, yAxisID: 'y1' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    scales: {
                        y: { position: 'left', min: 20, max: 50 },
                        y1: { position: 'right', min: 0, max: 14, grid: { drawOnChartArea: false } }
                    }
                }
            });
            const ctxAnalytics = document.getElementById('analyticsMainChart').getContext('2d');
            analyticsChart = new Chart(ctxAnalytics, {
                type: 'bar',
                data: {
                    labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    datasets: [{
                        label: 'Methane Production',
                        data: [12, 19, 15, 17, 22, 24, 20],
                        backgroundColor: '#10B981',
                        borderRadius: 4
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
            const ctxCorr = document.getElementById('analyticsCorrelationChart').getContext('2d');
            corrChart = new Chart(ctxCorr, {
                type: 'scatter',
                data: {
                    datasets: [{
                        label: 'pH vs Temp',
                        data: Array.from({ length: 20 }, () => ({ x: 30 + Math.random() * 10, y: 6.5 + Math.random() })),
                        backgroundColor: '#3B82F6'
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }
        function updateClock() {
            const now = new Date();
            document.getElementById('clock').innerText = now.toLocaleTimeString();
        }
        function simulateLiveData() {
            state.sensors.ph = parseFloat((7.2 + (Math.random() * 0.4 - 0.2)).toFixed(2));
            state.sensors.temp = parseFloat((35.0 + (Math.random() * 1.0 - 0.5)).toFixed(1));
            state.sensors.pressure = Math.floor(102 + (Math.random() * 10 - 5));
            state.sensors.gas = Math.floor(65 + (Math.random() * 4 - 2));
            const elPh = document.getElementById('val-ph'); if(elPh) elPh.innerText = state.sensors.ph;
            const elTemp = document.getElementById('val-temp'); if(elTemp) elTemp.innerText = state.sensors.temp;
            const elPres = document.getElementById('val-pres'); if(elPres) elPres.innerText = state.sensors.pressure;
            const elGas = document.getElementById('val-gas'); if(elGas) elGas.innerText = state.sensors.gas;
            const label = new Date().toLocaleTimeString().split(' ')[0];
            if (liveChart) {
                liveChart.data.labels.push(label);
                liveChart.data.datasets[0].data.push(state.sensors.temp);
                liveChart.data.datasets[1].data.push(state.sensors.ph);
                if (liveChart.data.labels.length > 15) {
                    liveChart.data.labels.shift();
                    liveChart.data.datasets[0].data.shift();
                    liveChart.data.datasets[1].data.shift();
                }
                liveChart.update('none');
            }
        }
        document.addEventListener('DOMContentLoaded', () => {
            initCharts();
            setInterval(updateClock, 1000);
            setInterval(simulateLiveData, 2000);
            updateClock();
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-D4mDKOYrBzEbA2wObtqcyHgGqT3wYKdQ4xJ5FhG76oapN5bBOjR4sBjdLUWv0J6w" crossorigin="anonymous"></script>
</body>
</html>
