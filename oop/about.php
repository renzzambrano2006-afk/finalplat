<?php
// ---------------- PHP FORM PROCESSING ----------------
$success = false;
$error = '';
$name = $email = $message = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = htmlspecialchars(trim($_POST["name"]));
    $email = htmlspecialchars(trim($_POST["email"]));
    $message = htmlspecialchars(trim($_POST["message"]));

    if (empty($name) || empty($email) || empty($message)) {
        $error = "All fields are required.";
    } else {

        $content  = "Name: " . $name . "\n";
        $content .= "Email: " . $email . "\n";
        $content .= "Message: " . $message . "\n";
        $content .= "Time: " . date("Y-m-d H:i:s") . "\n";

        $file = fopen("suggestion.txt", "w");
        fwrite($file, $content);
        fclose($file);

        $success = true;
    }
}

// ---------------- LOAD LATEST SUGGESTION ----------------
$latest = [
    "name" => "No name yet",
    "email" => "No email yet",
    "message" => "No suggestion submitted yet.",
    "time" => "-"
];

if (file_exists("suggestion.txt")) {
    $data = file("suggestion.txt", FILE_IGNORE_NEW_LINES);

    if (count($data) >= 4) {
        $latest["name"] = str_replace("Name: ", "", $data[0]);
        $latest["email"] = str_replace("Email: ", "", $data[1]);
        $latest["message"] = str_replace("Message: ", "", $data[2]);
        $latest["time"] = str_replace("Time: ", "", $data[3]);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contact & Suggestions | Renz Ivan Zambrano</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
/* -------- YOUR CSS START -------- */

/* CSS Reset & Variables */
*{margin:0;padding:0;box-sizing:border-box}
:root{
  --primary:#6366f1;--primary-dark:#4f46e5;--secondary:#06b6d4;--accent:#8b5cf6;
  --dark:#0f172a;--darker:#020617;--light:#f8fafc;--text-light:#f1f5f9;
  --text-muted:#94a3b8;--container-max:1200px;
}
/* Base */
body{
  font-family:'Inter',sans-serif;color:var(--text-light);
  background:var(--darker);line-height:1.6;overflow-x:hidden;
}
/* Background */
.gradient-bg{position:fixed;top:0;left:0;width:100%;height:100%;z-index:-3;
  background:radial-gradient(circle at 0% 0%,rgba(99,102,241,.1) 0%,transparent 50%),
  radial-gradient(circle at 100% 0%,rgba(139,92,246,.1) 0%,transparent 50%),
  radial-gradient(circle at 100% 100%,rgba(6,182,212,.1) 0%,transparent 50%),
  linear-gradient(45deg,var(--darker) 0%,#111827 100%)}
/* Navigation */
nav{
  position:fixed;top:0;width:100%;background:rgba(15,23,42,.95);
  backdrop-filter:blur(10px);padding:1.25rem 5%;z-index:1000;
  border-bottom:1px solid rgba(255,255,255,.1);
}
.nav-container{
  max-width:var(--container-max);margin:0 auto;display:flex;
  justify-content:space-between;align-items:center;
}
.logo{
  font-family:'Poppins',sans-serif;font-weight:700;font-size:1.5rem;
  color:var(--primary);text-decoration:none;display:flex;gap:.5rem;
}
.nav-links{
  display:flex;gap:2rem;
}
.nav-links a{
  color:var(--text-light);text-decoration:none;font-weight:500;
  transition:.3s;position:relative;
}
.nav-links a::after{
  content:'';position:absolute;bottom:-5px;left:0;width:0;height:2px;
  background:var(--primary);transition:.3s;
}
.nav-links a:hover::after{width:100%}
.nav-links a:hover{color:var(--primary)}

/* Contact Form Styling */
.contact-section{
  padding:8rem 5% 5rem;max-width:900px;margin:auto;
}
form{
  background:rgba(255,255,255,0.05);padding:2rem;border-radius:1rem;
  border:1px solid rgba(255,255,255,0.1);backdrop-filter:blur(10px);
}
form input,form textarea{
  width:100%;padding:1rem;margin-bottom:1rem;border-radius:.5rem;
  border:1px solid rgba(255,255,255,0.1);background:rgba(0,0,0,.3);
  color:white;font-size:1rem;
}
form button{
  padding:1rem 2rem;border:none;border-radius:.5rem;cursor:pointer;
  background:var(--primary);color:white;font-weight:600;font-size:1rem;
  transition:.3s;
}
form button:hover{background:var(--primary-dark)}

/* Latest Suggestion Box */
.latest-box{
  margin-top:2rem;background:rgba(255,255,255,0.05);
  padding:1.5rem;border-radius:1rem;border:1px solid rgba(255,255,255,.1);
}
/* -------- YOUR CSS END -------- */
</style>
</head>

<body>

<div class="gradient-bg"></div>

<!-- NAVIGATION -->
<nav>
  <div class="nav-container">
    <a class="logo" href="#">Renz</a>
    <div class="nav-links">
      <a href="index.php">Home</a>
      <a href="gallery.php">Gallery</a>
      <a href="contact.php" class="active">Contact</a>
    </div>
  </div>
</nav>

<section class="contact-section">
  <h1>Send a Suggestion</h1>
  <p style="color:var(--text-muted);margin-bottom:2rem;">Your feedback helps me improve!</p>

  <?php if ($error): ?>
    <p style="color:#f87171;font-weight:bold;">⚠️ <?= $error ?></p>
  <?php endif; ?>

  <?php if ($success): ?>
    <p style="color:#4ade80;font-weight:bold;">✔️ Suggestion saved successfully!</p>
  <?php endif; ?>

  <!-- FORM -->
  <form method="POST">
    <input type="text" name="name" placeholder="Your Name" value="<?= $name ?>">
    <input type="email" name="email" placeholder="Your Email" value="<?= $email ?>">
    <textarea name="message" rows="5" placeholder="Your Message"><?= $message ?></textarea>
    <button type="submit">Submit Suggestion</button>
  </form>

  <!-- LATEST SUGGESTION -->
  <div class="latest-box">
    <h2>Latest Suggestion</h2>
    <p><strong>Name:</strong> <?= $latest["name"] ?></p>
    <p><strong>Email:</strong> <?= $latest["email"] ?></p>
    <p><strong>Message:</strong> <?= $latest["message"] ?></p>
    <p><strong>Time:</strong> <?= $latest["time"] ?></p>
  </div>
</section>

</body>
</html>
