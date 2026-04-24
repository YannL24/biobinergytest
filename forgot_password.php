<?php
session_start();
require_once 'db.php';

$message = '';
$otpCode = null;
$sentTo = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');

    if ($identifier === '') {
        $message = 'Please enter your username, email address, or phone number.';
    } else {
        $stmt = $conn->prepare('SELECT id, email, phone FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1');
        $stmt->bind_param('sss', $identifier, $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$user) {
            $message = 'No user was found with that information.';
        } else {
            $otpCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expires = time() + 300;
            $sentTo = $user['email'] ?: $user['phone'];

            $update = $conn->prepare('UPDATE users SET reset_otp = ?, reset_expires = ? WHERE id = ?');
            $update->bind_param('sii', $otpCode, $expires, $user['id']);
            $update->execute();
            $update->close();

            $message = 'A reset code has been generated. Enter it on the next screen.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Zll1ta68zw4Iw6N3e9CqUe0sqKzbaFdlyD6vNqNRs0P4TKdXW3Nb1Ou4n1uH5Qy" crossorigin="anonymous">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 flex items-center justify-center min-h-screen">
    <div class="bg-slate-800 w-full max-w-md rounded-3xl p-8 text-white shadow-xl">
        <h1 class="text-3xl font-bold mb-4">Forgot Password</h1>
        <p class="text-slate-300 mb-6">Enter the username, email, or phone number for your account and we will generate a reset code.</p>

        <?php if ($message): ?>
            <div class="mb-4 rounded-xl bg-emerald-500/10 border border-emerald-500 px-4 py-3 text-sm text-emerald-100"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <label class="block text-sm text-slate-300">
                <span>Username, email, or phone</span>
                <input type="text" name="identifier" required class="form-control mt-2 w-full rounded-2xl border border-slate-700 bg-slate-900 px-4 py-3 text-white outline-none focus:border-emerald-500" />
            </label>
            <button type="submit" class="btn btn-success w-full rounded-2xl bg-emerald-500 px-4 py-3 text-slate-900 font-semibold">Generate Reset Code</button>
        </form>

        <?php if ($otpCode): ?>
            <div class="mt-6 rounded-2xl border border-slate-700 bg-slate-900 p-4 text-sm text-slate-200">
                <p><strong>Demo reset code:</strong> <?php echo htmlspecialchars($otpCode); ?></p>
                <p class="mt-1"><strong>Sent to:</strong> <?php echo htmlspecialchars($sentTo); ?></p>
                <p class="mt-2 text-slate-400">Use this code on the reset page below.</p>
                <a href="reset_password.php" class="inline-block mt-4 text-emerald-400">Go to Reset Password</a>
            </div>
        <?php endif; ?>

        <p class="mt-6 text-sm text-slate-400">Remembered it? <a href="login.html" class="text-emerald-400">Back to login</a></p>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-D4mDKOYrBzEbA2wObtqcyHgGqT3wYKdQ4xJ5FhG76oapN5bBOjR4sBjdLUWv0J6w" crossorigin="anonymous"></script>
</body>
</html>