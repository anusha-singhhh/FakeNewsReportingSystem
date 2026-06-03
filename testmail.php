<?php
$to = "a0123nusha@gmail.com";  // send to yourself
$subject = "Test from Truth Check";
$message = "If you see this, email works!";
$headers = "From: a0123nusha@gmail.com\r\n";
$headers .= "Content-Type: text/html; charset=UTF-8\r\n";

if (mail($to, $subject, $message, $headers)) {
    echo "✅ Email sent! Check your inbox.";
} else {
    echo "❌ Failed to send. Check error logs.";
}
?>