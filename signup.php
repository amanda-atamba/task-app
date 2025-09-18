<?php
// Load PHPMailer (installed via Composer)
require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/conf.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($name && $email && $pass) {
        // 1. Hash password
        $hashedPass = password_hash($pass, PASSWORD_BCRYPT);

        // 2. Generate verification token
        $token = bin2hex(random_bytes(16));

        // 3. Save to database
        $mysqli = new mysqli($conf['db_host'], $conf['db_user'], $conf['db_pass'], $conf['db_name']);
        if ($mysqli->connect_error) {
            die("DB connection failed: " . $mysqli->connect_error);
        }

        $stmt = $mysqli->prepare("INSERT INTO users (name, email, password, token, verified) VALUES (?, ?, ?, ?, 0)");
        $stmt->bind_param("ssss", $name, $email, $hashedPass, $token);

        if ($stmt->execute()) {
            // 4. Prepare verification link
            $verifyLink = $conf['site_url'] . "/verify.php?token=$token&email=" . urlencode($email);

            // 5. Send verification email
            $mail = new PHPMailer(true);
            try {
                $mail->SMTPDebug = 2; // Debug info in browser
                $mail->Debugoutput = 'html';

                $mail->isSMTP();
                $mail->Host       = $conf['smtp_host'];
                $mail->SMTPAuth   = true;
                $mail->Username   = $conf['smtp_user'];
                $mail->Password   = $conf['smtp_pass'];

                // Use config, fallback if needed
                if ($conf['smtp_secure'] === 'ssl') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                    $mail->Port = 465;
                } else {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = 587;
                }

                $mail->setFrom($conf['smtp_user'], $conf['site_name']);
                $mail->addAddress($email, $name);

                $mail->isHTML(true);
                $mail->Subject = "Welcome to {$conf['site_name']}! Verify Your Account";
                $mail->Body    = "
                    Hello $name,<br><br>
                    Thanks for signing up at <b>{$conf['site_name']}</b>!<br>
                    Please <a href='$verifyLink'>click here</a> to verify your account.<br><br>
                    Regards,<br>
                    {$conf['site_name']} Admin
                ";

                $mail->send();
                echo "Signup successful! Please check your email to verify your account.";
            } catch (Exception $e) {
                echo "Signup saved, but email could not be sent.<br>";
                echo "Mailer Error: {$mail->ErrorInfo}";
            }
        } else {
            echo "Error saving user: " . $stmt->error;
        }

        $stmt->close();
        $mysqli->close();
    } else {
        echo "All fields are required.";
    }
}
?>

<!-- HTML signup form -->
<!DOCTYPE html>
<html>
<head>
    <title>Signup</title>
</head>
<body>
    <h2>Signup Form</h2>
    <form method="post" action="">
        <label>Name:</label><br>
        <input type="text" name="name" required><br><br>

        <label>Email:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <input type="submit" value="Sign Up">
    </form>
</body>
</html>
