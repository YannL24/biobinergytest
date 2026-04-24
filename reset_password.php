<?php
session_start();
require_once 'db.php';

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $otpCode = trim($_POST['otp'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($identifier === '' || $otpCode === '' || $password === '' || $confirm === '') {
        $message = 'Please fill in all fields.';
    } elseif ($password !== $confirm) {
        $message = 'Password and confirmation must match.';
    } else {
        $stmt = $conn->prepare('SELECT id, reset_otp, reset_expires FROM users WHERE username = ? OR email = ? OR phone = ? LIMIT 1');
        $stmt->bind_param('sss', $identifier, $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$user) {
            $message = 'No matching account found.';
        } elseif (empty($user['reset_otp']) || empty($user['reset_expires']) || time() > intval($user['reset_expires'])) {
            $message = 'The reset code is invalid or has expired. Please request a new code.';
        } elseif ($user['reset_otp'] !== $otpCode) {
            $message = 'Incorrect reset code.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $update = $conn->prepare('UPDATE users SET password = ?, reset_otp = NULL, reset_expires = NULL WHERE id = ?');
            $update->bind_param('si', $hash, $user['id']);
            $update->execute();
            $update->close();

            $message = 'Your password has been reset successfully. You can now log in.';
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4Zll1ta68zw4Iw6N3e9CqUe0sqKzbaFdlyD6vNqNRs0P4TKdXW3Nb1Ou4n1uH5Qy" crossorigin="anonymous">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 flex items-center justify-center min-h-screen">
    <div class="bg-slate-800 w-full max-w-md rounded-3xl p-8 text-white shadow-xl">
        <h1 class="text-3xl font-bold mb-4">Reset Password</h1>
        <p class="text-slate-300 mb-6">Enter your reset code and a new password.</p>

        <?php if ($message): ?>
            <div class="mb-4 rounded-xl border px-4 py-3 text-sm <?php echo $success ? 'border-emerald-500 bg-emerald-500/10 text-emerald-100' : 'border-red-500 bg-red-500/10 text-red-100'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>
            <form method="POST" class="space-y-4">
                <label class="block text-sm text-slate-300">
                    <span>Username, email, or phone</span>
                    <input type="text" name="identifier" required class="form-control mt-2 w-full rounded-2xl border border-slate-700 bg-slate-900 px-4 py-3 text-white outline-none focus:border-emerald-500" />
                </label>
                <label class="block text-sm text-slate-300">
                    <span>Reset code</span>
                    <input type="text" name="otp" maxlength="6" required class="form-control mt-2 w-full rounded-2xl border border-slate-700 bg-slate-900 px-4 py-3 text-white outline-none focus:border-emerald-500" />
                </label>
                <label class="block text-sm text-slate-300">
                    <span>New password</span>
                    <input type="password" name="password" required class="form-control mt-2 w-full rounded-2xl border border-slate-700 bg-slate-900 px-4 py-3 text-white outline-none focus:border-emerald-500" />
                </label>
                <label class="block text-sm text-slate-300">
                    <span>Confirm password</span>
                    <input type="password" name="confirm_password" required class="form-control mt-2 w-full rounded-2xl border border-slate-700 bg-slate-900 px-4 py-3 text-white outline-none focus:border-emerald-500" />
                </label>
                <button type="submit" class="btn btn-success w-full rounded-2xl bg-emerald-500 px-4 py-3 text-slate-900 font-semibold">Reset Password</button>
            </form>
        <?php else: ?>
            <div class="mt-6 text-sm text-slate-300">Return to <a href="login.html" class="text-emerald-400">login</a>.</div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-D4mDKOYrBzEbA2wObtqcyHgGqT3wYKdQ4xJ5FhG76oapN5bBOjR4sBjdLUWv0J6w" crossorigin="anonymous"></script>
</body>
</html>