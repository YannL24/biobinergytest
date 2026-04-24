<?php
session_start();

if (!isset($_SESSION['pending_login']) || !isset($_SESSION['otp_code'])) {
    header('Location: login.html');
    exit();
}

$message = '';
$debugCode = $_SESSION['otp_code'];
$expires = $_SESSION['otp_expires'] ?? 0;
$pending = $_SESSION['pending_login'];
$sentTo = isset($_SESSION['otp_sent_to']) ? $_SESSION['otp_sent_to'] : 'your email or phone';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCode = trim($_POST['otp'] ?? '');

    if (time() > $expires) {
        $message = 'The OTP has expired. Please log in again.';
        session_unset();
        session_destroy();
    } elseif ($submittedCode === $_SESSION['otp_code']) {
        $_SESSION['user'] = $pending['username'];
        $_SESSION['role'] = $pending['role'];
        $_SESSION['email'] = $pending['email'];
        $_SESSION['phone'] = $pending['phone'];

        unset($_SESSION['pending_login'], $_SESSION['otp_code'], $_SESSION['otp_expires'], $_SESSION['otp_sent_to']);

        header('Location: dashboard.php');
        exit();
    } else {
        $message = 'Invalid OTP code. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OTP Verification</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Zll1ta68zw4Iw6N3e9CqUe0sqKzbaFdlyD6vNqNRs0P4TKdXW3Nb1Ou4n1uH5Qy" crossorigin="anonymous">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 flex items-center justify-center min-h-screen">
    <div class="bg-slate-800 p-8 rounded-xl w-full max-w-md text-white">
        <h2 class="text-2xl font-bold mb-4">OTP Verification</h2>
        <p class="text-slate-300 mb-4">A one-time code has been sent to <span class="font-semibold text-emerald-300"><?php echo htmlspecialchars($sentTo); ?></span>.</p>
        <?php if ($message): ?>
            <div class="mb-4 rounded-xl bg-red-600/20 border border-red-500 px-4 py-3 text-sm text-red-100"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <form method="POST" class="space-y-4">
            <label class="block text-sm text-slate-300">
                <span>Enter OTP Code</span>
                <input type="text" name="otp" maxlength="6" required class="form-control mt-2 w-full rounded-xl border border-slate-600 bg-slate-900 px-4 py-3 text-white outline-none focus:border-emerald-500" />
            </label>
            <button type="submit" class="btn btn-success w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-semibold text-slate-900 hover:bg-emerald-400">Verify OTP</button>
        </form>
        <div class="mt-6 text-sm text-slate-400">
            <p>This is a demo flow. The OTP code is currently displayed for testing.</p>
            <p class="mt-2"><strong>Demo OTP:</strong> <?php echo htmlspecialchars($debugCode); ?></p>
        </div>
        <div class="mt-6 text-xs text-slate-500">
            <p>Note: Replace this demo delivery with an email/SMS provider later for real OTP behavior.</p>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-D4mDKOYrBzEbA2wObtqcyHgGqT3wYKdQ4xJ5FhG76oapN5bBOjR4sBjdLUWv0J6w" crossorigin="anonymous"></script>
</body>
</html>
