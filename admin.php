<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.html');
    exit();
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

require_once 'db.php';

$overrideFile = __DIR__ . '/admin_overrides.json';
$adminOverrides = [];
$messages = [];

$liveSensorData = [
    'ph' => 7.2,
    'temp' => 35.0,
    'pressure' => 102,
    'gas' => 65,
    'slurryLevel' => 78,
    'gasStorage' => 62
];

$sensorQuery = $conn->query("SELECT ph, temperature, pressure, gas, slurry_level, gas_storage FROM sensors ORDER BY timestamp DESC LIMIT 1");
if ($sensorQuery && $sensorQuery->num_rows > 0) {
    $row = $sensorQuery->fetch_assoc();
    $liveSensorData['ph'] = isset($row['ph']) ? $row['ph'] : $liveSensorData['ph'];
    $liveSensorData['temp'] = isset($row['temperature']) ? $row['temperature'] : $liveSensorData['temp'];
    $liveSensorData['pressure'] = isset($row['pressure']) ? $row['pressure'] : $liveSensorData['pressure'];
    $liveSensorData['gas'] = isset($row['gas']) ? $row['gas'] : $liveSensorData['gas'];
    $liveSensorData['slurryLevel'] = isset($row['slurry_level']) ? $row['slurry_level'] : $liveSensorData['slurryLevel'];
    $liveSensorData['gasStorage'] = isset($row['gas_storage']) ? $row['gas_storage'] : $liveSensorData['gasStorage'];
}

if (file_exists($overrideFile)) {
    $overrideJson = file_get_contents($overrideFile);
    $adminOverrides = json_decode($overrideJson, true) ?? [];
    if (!is_array($adminOverrides)) {
        $adminOverrides = [];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $adminOverrides = [
            'ph' => floatval($_POST['ph'] ?? $liveSensorData['ph']),
            'temp' => floatval($_POST['temp'] ?? $liveSensorData['temp']),
            'pressure' => floatval($_POST['pressure'] ?? $liveSensorData['pressure']),
            'gas' => floatval($_POST['gas'] ?? $liveSensorData['gas']),
            'slurryLevel' => floatval($_POST['slurryLevel'] ?? $liveSensorData['slurryLevel']),
            'gasStorage' => floatval($_POST['gasStorage'] ?? $liveSensorData['gasStorage']),
        ];
        file_put_contents($overrideFile, json_encode($adminOverrides, JSON_PRETTY_PRINT));
        $messages[] = 'Admin override has been saved successfully.';
    }
    if ($action === 'reset') {
        if (file_exists($overrideFile)) {
            unlink($overrideFile);
        }
        $adminOverrides = [];
        $messages[] = 'Admin override has been reset. Dashboard will show live sensor values again.';
    }
}

function formatValue($value) {
    return is_numeric($value) ? number_format((float)$value, 2, '.', '') : htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | BioBinergy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Zll1ta68zw4Iw6N3e9CqUe0sqKzbaFdlyD6vNqNRs0P4TKdXW3Nb1Ou4n1uH5Qy" crossorigin="anonymous">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F8FAFC; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="min-h-screen text-slate-800">
    <div class="max-w-6xl mx-auto p-4 md:p-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900">Admin Dashboard Controls</h1>
                <p class="text-slate-500 mt-2">Modify the dashboard sensor outputs shown to viewing users.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="dashboard.php" class="bg-slate-900 text-white px-4 py-2 rounded-lg">Back to Dashboard</a>
                <form action="logout.php" method="POST" class="inline">
                    <button class="bg-red-500 text-white px-4 py-2 rounded-lg">Logout</button>
                </form>
            </div>
        </div>

        <?php if (!empty($messages)): ?>
            <div class="space-y-2 mb-6">
                <?php foreach ($messages as $message): ?>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold mb-4">Current Live Sensor Values</h2>
                <div class="grid grid-cols-2 gap-4 text-sm text-slate-600">
                    <div class="space-y-1"><div class="font-semibold">Acidity (pH)</div><div><?php echo formatValue($liveSensorData['ph']); ?></div></div>
                    <div class="space-y-1"><div class="font-semibold">Temperature (°C)</div><div><?php echo formatValue($liveSensorData['temp']); ?></div></div>
                    <div class="space-y-1"><div class="font-semibold">Pressure (kPa)</div><div><?php echo formatValue($liveSensorData['pressure']); ?></div></div>
                    <div class="space-y-1"><div class="font-semibold">Methane (%)</div><div><?php echo formatValue($liveSensorData['gas']); ?></div></div>
                    <div class="space-y-1"><div class="font-semibold">Slurry Level (%)</div><div><?php echo formatValue($liveSensorData['slurryLevel']); ?></div></div>
                    <div class="space-y-1"><div class="font-semibold">Storage (%)</div><div><?php echo formatValue($liveSensorData['gasStorage']); ?></div></div>
                </div>
            </div>
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-semibold mb-4">Active Admin Override</h2>
                <?php if (!empty($adminOverrides)): ?>
                    <div class="grid grid-cols-2 gap-4 text-sm text-slate-600">
                        <div class="space-y-1"><div class="font-semibold">Acidity (pH)</div><div><?php echo formatValue($adminOverrides['ph'] ?? '-'); ?></div></div>
                        <div class="space-y-1"><div class="font-semibold">Temperature (°C)</div><div><?php echo formatValue($adminOverrides['temp'] ?? '-'); ?></div></div>
                        <div class="space-y-1"><div class="font-semibold">Pressure (kPa)</div><div><?php echo formatValue($adminOverrides['pressure'] ?? '-'); ?></div></div>
                        <div class="space-y-1"><div class="font-semibold">Methane (%)</div><div><?php echo formatValue($adminOverrides['gas'] ?? '-'); ?></div></div>
                        <div class="space-y-1"><div class="font-semibold">Slurry Level (%)</div><div><?php echo formatValue($adminOverrides['slurryLevel'] ?? '-'); ?></div></div>
                        <div class="space-y-1"><div class="font-semibold">Storage (%)</div><div><?php echo formatValue($adminOverrides['gasStorage'] ?? '-'); ?></div></div>
                    </div>
                <?php else: ?>
                    <p class="text-slate-500">No admin override is currently active. Saving the form below will update dashboard output for regular users.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-semibold mb-4">Edit Dashboard Output</h2>
            <form method="POST">
                <input type="hidden" name="action" value="save">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <label class="space-y-2">
                        <span class="text-sm font-medium text-slate-700">Acidity (pH)</span>
                        <input type="number" step="0.01" name="ph" value="<?php echo formatValue($adminOverrides['ph'] ?? $liveSensorData['ph']); ?>" class="w-full rounded-xl border border-slate-300 bg-slate-50 p-3 outline-none focus:border-emerald-500">
                    </label>
                    <label class="space-y-2">
                        <span class="text-sm font-medium text-slate-700">Temperature (°C)</span>
                        <input type="number" step="0.1" name="temp" value="<?php echo formatValue($adminOverrides['temp'] ?? $liveSensorData['temp']); ?>" class="w-full rounded-xl border border-slate-300 bg-slate-50 p-3 outline-none focus:border-emerald-500">
                    </label>
                    <label class="space-y-2">
                        <span class="text-sm font-medium text-slate-700">Pressure (kPa)</span>
                        <input type="number" step="1" name="pressure" value="<?php echo formatValue($adminOverrides['pressure'] ?? $liveSensorData['pressure']); ?>" class="w-full rounded-xl border border-slate-300 bg-slate-50 p-3 outline-none focus:border-emerald-500">
                    </label>
                    <label class="space-y-2">
                        <span class="text-sm font-medium text-slate-700">Methane (%)</span>
                        <input type="number" step="1" name="gas" value="<?php echo formatValue($adminOverrides['gas'] ?? $liveSensorData['gas']); ?>" class="w-full rounded-xl border border-slate-300 bg-slate-50 p-3 outline-none focus:border-emerald-500">
                    </label>
                    <label class="space-y-2">
                        <span class="text-sm font-medium text-slate-700">Slurry Level (%)</span>
                        <input type="number" step="1" name="slurryLevel" value="<?php echo formatValue($adminOverrides['slurryLevel'] ?? $liveSensorData['slurryLevel']); ?>" class="w-full rounded-xl border border-slate-300 bg-slate-50 p-3 outline-none focus:border-emerald-500">
                    </label>
                    <label class="space-y-2">
                        <span class="text-sm font-medium text-slate-700">Storage (%)</span>
                        <input type="number" step="1" name="gasStorage" value="<?php echo formatValue($adminOverrides['gasStorage'] ?? $liveSensorData['gasStorage']); ?>" class="w-full rounded-xl border border-slate-300 bg-slate-50 p-3 outline-none focus:border-emerald-500">
                    </label>
                </div>
                <div class="mt-6 flex flex-col sm:flex-row gap-3">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-700">Save Override</button>
                </div>
            </form>
            <form method="POST" class="mt-4">
                <input type="hidden" name="action" value="reset">
                <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset to Live Values</button>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-D4mDKOYrBzEbA2wObtqcyHgGqT3wYKdQ4xJ5FhG76oapN5bBOjR4sBjdLUWv0J6w" crossorigin="anonymous"></script>
</body>
</html>
