<?php
session_start();
include("../conn.php");

$error   = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredOtp   = trim(implode('', $_POST['otp'] ?? []));
    $sessionToken = $_SESSION['token'] ?? '';
    $userId       = $_SESSION['userId'] ?? '';

    if (strlen($enteredOtp) === 6 && is_numeric($enteredOtp)) {
        if ($enteredOtp === $sessionToken) {
            // Mark as verified in DB and clear the token
            $stmt = $conn->prepare(
                "UPDATE user_verification SET verified = 1, verifiedAt = NOW(), token = NULL WHERE userId = ?"
            );
            $stmt->bind_param('s', $userId);
            $stmt->execute();

            // Update session
            $_SESSION['verified'] = 1;
            unset($_SESSION['token']);

            $success = "Account verified successfully!";
            header("Refresh: 2; url=../index.php");
        } else {
            $error = "Invalid OTP. Please try again.";
        }
    } else {
        $error = "Please enter all 6 digits.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Verify Account</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f4f6f9;
            font-family: 'Segoe UI', sans-serif;
            padding: 1rem;
        }

        .card {
            background: #fff;
            border-radius: 12px;
            padding: 2.5rem 2rem;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 4px 24px rgba(0,0,0,.08);
            text-align: center;
        }

        .card h1 {
            font-size: 1.4rem;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: .5rem;
        }

        .card p {
            font-size: .875rem;
            color: #666;
            margin-bottom: 2rem;
        }

        /* OTP Inputs */
        .otp-group {
            display: flex;
            gap: .5rem;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .otp-group input {
            width: 48px;
            height: 54px;
            text-align: center;
            font-size: 1.4rem;
            font-weight: 600;
            color: #1a1a1a;
            background: #f8f9fb;
            border: 1.5px solid #dde1e9;
            border-radius: 8px;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
            -moz-appearance: textfield;
        }
        .otp-group input::-webkit-outer-spin-button,
        .otp-group input::-webkit-inner-spin-button { -webkit-appearance: none; }

        .otp-group input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,.15);
            background: #fff;
        }

        /* Alerts */
        .alert {
            padding: .7rem 1rem;
            border-radius: 8px;
            font-size: .85rem;
            margin-bottom: 1.25rem;
            text-align: left;
        }
        .alert.error   { background: #fff0f0; border: 1px solid #fcc; color: #c0392b; }
        .alert.success { background: #f0fff6; border: 1px solid #b2dfcc; color: #1e7e4f; }

        /* Button */
        .btn {
            width: 100%;
            padding: .8rem;
            font-size: .95rem;
            font-weight: 600;
            color: #fff;
            background: #ef233c;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background .2s;
        }
        .btn:hover { background: #2563eb; }

        .back-link {
            display: block;
            margin-top: 1.25rem;
            font-size: .8rem;
            color: #888;
            text-decoration: none;
        }
        .back-link:hover { color: #3b82f6; }
    </style>
</head>
<body>

<div class="card">
    <h1>Enter OTP</h1>
    <p>Enter the 6-digit code sent to your email.</p>

    <?php if ($error): ?>
        <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="otp-group">
            <input type="number" name="otp[]" maxlength="1" min="0" max="9" autocomplete="off" required autofocus />
            <input type="number" name="otp[]" maxlength="1" min="0" max="9" autocomplete="off" required />
            <input type="number" name="otp[]" maxlength="1" min="0" max="9" autocomplete="off" required />
            <input type="number" name="otp[]" maxlength="1" min="0" max="9" autocomplete="off" required />
            <input type="number" name="otp[]" maxlength="1" min="0" max="9" autocomplete="off" required />
            <input type="number" name="otp[]" maxlength="1" min="0" max="9" autocomplete="off" required />
        </div>

        <button type="submit" class="btn">Verify</button>
    </form>

    <a href="../login.php" class="back-link">← Back to login</a>
</div>

<script>
    const inputs = document.querySelectorAll('.otp-group input');

    inputs.forEach((input, i) => {
        input.addEventListener('input', function () {
            if (this.value.length > 1) this.value = this.value.slice(-1);
            if (this.value && i < inputs.length - 1) inputs[i + 1].focus();
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !this.value && i > 0) {
                inputs[i - 1].value = '';
                inputs[i - 1].focus();
            }
        });
    });

    // Paste support
    inputs[0].addEventListener('paste', function (e) {
        e.preventDefault();
        const pasted = (e.clipboardData || window.clipboardData)
            .getData('text').replace(/\D/g, '').slice(0, 6);
        pasted.split('').forEach((ch, i) => { if (inputs[i]) inputs[i].value = ch; });
        const next = Math.min(pasted.length, inputs.length - 1);
        inputs[next].focus();
    });
</script>

</body>
</html>