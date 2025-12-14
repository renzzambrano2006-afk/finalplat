<?php
// CSRF protection
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Feedback form handling
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Security token invalid. Please refresh the page.";
    } else {
        $name = htmlspecialchars(trim($_POST["name"]));
        $email = htmlspecialchars(trim($_POST["email"]));
        $subject = htmlspecialchars(trim($_POST["subject"]));
        $message = htmlspecialchars(trim($_POST["message"]));

        // Validate inputs
        $errors = [];
        
        if (empty($name)) {
            $errors['name'] = "Name is required.";
        } elseif (strlen($name) < 2) {
            $errors['name'] = "Name must be at least 2 characters.";
        } elseif (strlen($name) > 100) {
            $errors['name'] = "Name must be less than 100 characters.";
        }
        
        if (empty($email)) {
            $errors['email'] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Please enter a valid email address.";
        } elseif (strlen($email) > 255) {
            $errors['email'] = "Email is too long.";
        }
        
        if (empty($subject)) {
            $errors['subject'] = "Subject is required.";
        } elseif (strlen($subject) > 200) {
            $errors['subject'] = "Subject must be less than 200 characters.";
        }
        
        if (empty($message)) {
            $errors['message'] = "Message is required.";
        } elseif (strlen($message) < 10) {
            $errors['message'] = "Message must be at least 10 characters.";
        } elseif (strlen($message) > 5000) {
            $errors['message'] = "Message must be less than 5000 characters.";
        }

        // If no errors, save to file
        if (empty($errors)) {
            // Create directory if it doesn't exist
            if (!file_exists('data')) {
                mkdir('data', 0777, true);
            }
            
            $file = fopen("data/contacts.txt", "a");
            fwrite($file, "Date: " . date('Y-m-d H:i:s') . "\n");
            fwrite($file, "Name: $name\n");
            fwrite($file, "Email: $email\n");
            fwrite($file, "Subject: $subject\n");
            fwrite($file, "Message: $message\n");
            fwrite($file, "IP: " . $_SERVER['REMOTE_ADDR'] . "\n");
            fwrite($file, "User Agent: " . $_SERVER['HTTP_USER_AGENT'] . "\n");
            fwrite($file, "=====\n\n");
            fclose($file);

            // Regenerate CSRF token after successful submission
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            $success = "Thank you, $name! Your message has been sent successfully. I'll get back to you soon!";
            
            // Clear form data
            $name = $email = $subject = $message = '';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Contact | Renz Ivan Zambrano</title>
  <meta name="description" content="Contact Renz Ivan Zambrano - Get in touch for collaboration, questions, or feedback">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    /* ===== Simple Reset & Variables ===== */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    :root {
      --primary: #6366f1;
      --primary-dark: #4f46e5;
      --secondary: #06b6d4;
      --accent: #8b5cf6;
      --dark: #0f172a;
      --darker: #020617;
      --light: #f8fafc;
      --text-light: #f1f5f9;
      --text-muted: #94a3b8;
      --success: #10b981;
      --error: #ef4444;
      --container-max: 1200px;
    }
    
    body {
      font-family: 'Inter', sans-serif;
      color: var(--text-light);
      background: var(--darker);
      line-height: 1.6;
      overflow-x: hidden;
    }
    
    /* ===== Background Effects ===== */
    .gradient-bg {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      z-index: -3;
      background: 
        radial-gradient(circle at 0% 0%, rgba(99, 102, 241, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 100% 0%, rgba(139, 92, 246, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 100% 100%, rgba(6, 182, 212, 0.1) 0%, transparent 50%),
        linear-gradient(45deg, var(--darker) 0%, #111827 100%);
    }
    
    .noise-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 400 400' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)' opacity='0.05'/%3E%3C/svg%3E");
      z-index: -2;
      opacity: 0.3;
      pointer-events: none;
    }
    
    /* ===== Particles Container ===== */
    .particles-container {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      z-index: -1;
      pointer-events: none;
    }
    
    /* ===== Back to Top Button ===== */
    .back-to-top {
      position: fixed;
      bottom: 2rem;
      right: 2rem;
      width: 3rem;
      height: 3rem;
      border-radius: 50%;
      background: var(--primary);
      color: white;
      border: none;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.2rem;
      opacity: 0;
      visibility: hidden;
      transform: translateY(20px);
      transition: all 0.3s ease;
      z-index: 999;
      box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
    }
    
    .back-to-top.visible {
      opacity: 1;
      visibility: visible;
      transform: translateY(0);
    }
    
    .back-to-top:hover {
      background: var(--primary-dark);
      transform: translateY(-5px);
      box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
    }
    
    /* ===== Navigation ===== */
    nav {
      position: fixed;
      top: 0;
      width: 100%;
      background: rgba(15, 23, 42, 0.95);
      backdrop-filter: blur(10px);
      padding: 1.25rem 5%;
      z-index: 1000;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .nav-container {
      max-width: var(--container-max);
      margin: 0 auto;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .logo {
      font-family: 'Poppins', sans-serif;
      font-weight: 700;
      font-size: 1.5rem;
      color: var(--primary);
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .logo:hover {
      color: var(--secondary);
    }
    
    .nav-links {
      display: flex;
      gap: 2rem;
    }
    
    .nav-links a {
      color: var(--text-light);
      text-decoration: none;
      font-weight: 500;
      transition: color 0.3s;
      position: relative;
    }
    
    .nav-links a::after {
      content: '';
      position: absolute;
      bottom: -5px;
      left: 0;
      width: 0;
      height: 2px;
      background: var(--primary);
      transition: width 0.3s;
    }
    
    .nav-links a:hover::after {
      width: 100%;
    }
    
    .nav-links a:hover {
      color: var(--primary);
    }
    
    .nav-links a.active {
      color: var(--primary);
    }
    
    .nav-links a.active::after {
      width: 100%;
    }
    
    /* Mobile Menu Button */
    .menu-toggle {
      display: none;
      background: none;
      border: none;
      color: var(--text-light);
      font-size: 1.5rem;
      cursor: pointer;
    }
    
    /* ===== Hero Section ===== */
    .hero {
      min-height: 70vh;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      padding: 8rem 5% 4rem;
      position: relative;
      overflow: hidden;
    }
    
    .hero::before {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 600px;
      height: 600px;
      background: linear-gradient(45deg, var(--primary), var(--accent));
      border-radius: 50%;
      filter: blur(100px);
      opacity: 0.1;
      z-index: -1;
    }
    
    .hero-content {
      max-width: 800px;
      position: relative;
      z-index: 1;
    }
    
    .hero h1 {
      font-family: 'Poppins', sans-serif;
      font-size: 3.5rem;
      font-weight: 700;
      margin-bottom: 1.5rem;
      color: var(--text-light);
    }
    
    .hero h1 span {
      background: linear-gradient(45deg, var(--primary), var(--secondary));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    
    .hero-subtitle {
      font-size: 1.5rem;
      color: var(--text-muted);
      margin-bottom: 2rem;
    }
    
    .hero-cta {
      display: flex;
      gap: 1rem;
      justify-content: center;
      margin-top: 2rem;
    }
    
    .btn {
      padding: 0.875rem 2rem;
      border-radius: 0.5rem;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.3s;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      cursor: pointer;
      border: none;
      font-size: 1rem;
    }
    
    .btn-primary {
      background: linear-gradient(45deg, var(--primary), var(--accent));
      color: white;
      box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
    }
    
    .btn-primary:hover {
      transform: translateY(-3px);
      box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
    }
    
    .btn-outline {
      background: transparent;
      color: var(--text-light);
      border: 2px solid rgba(255, 255, 255, 0.2);
    }
    
    .btn-outline:hover {
      border-color: var(--primary);
      color: var(--primary);
      transform: translateY(-3px);
    }
    
    /* ===== Sections Common ===== */
    section {
      padding: 5rem 5%;
      position: relative;
    }
    
    .section-container {
      max-width: var(--container-max);
      margin: 0 auto;
      position: relative;
    }
    
    .section-title {
      font-family: 'Poppins', sans-serif;
      font-size: 2.5rem;
      font-weight: 700;
      text-align: center;
      margin-bottom: 1rem;
      color: var(--text-light);
    }
    
    .section-subtitle {
      text-align: center;
      color: var(--text-muted);
      max-width: 600px;
      margin: 0 auto 3rem;
    }
    
    /* ===== Contact Grid ===== */
    .contact-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 3rem;
      margin-bottom: 4rem;
    }
    
    @media (max-width: 992px) {
      .contact-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
      }
    }
    
    /* ===== Contact Form Card ===== */
    .contact-card {
      background: rgba(255, 255, 255, 0.05);
      backdrop-filter: blur(10px);
      padding: 2.5rem;
      border-radius: 1.5rem;
      border: 1px solid rgba(255, 255, 255, 0.1);
      transition: all 0.3s ease;
    }
    
    .contact-card:hover {
      transform: translateY(-5px);
      border-color: var(--primary);
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
    }
    
    .card-title {
      font-family: 'Poppins', sans-serif;
      font-size: 1.75rem;
      margin-bottom: 1.5rem;
      color: var(--text-light);
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }
    
    .card-title i {
      color: var(--primary);
    }
    
    /* ===== Form Styling ===== */
    .form-group {
      margin-bottom: 1.5rem;
      position: relative;
    }
    
    .form-label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 500;
      color: var(--text-light);
      font-size: 0.95rem;
    }
    
    .form-control {
      width: 100%;
      padding: 1rem;
      background: rgba(255, 255, 255, 0.05);
      border: 2px solid rgba(255, 255, 255, 0.1);
      border-radius: 0.5rem;
      color: var(--text-light);
      font-family: 'Inter', sans-serif;
      font-size: 1rem;
      transition: all 0.3s;
    }
    
    .form-control:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
    }
    
    .form-control.success {
      border-color: var(--success);
    }
    
    .form-control.error {
      border-color: var(--error);
    }
    
    .error-message {
      color: var(--error);
      font-size: 0.875rem;
      margin-top: 0.5rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    textarea.form-control {
      min-height: 150px;
      resize: vertical;
    }
    
    .btn-submit {
      width: 100%;
      padding: 1rem 2rem;
      background: linear-gradient(45deg, var(--primary), var(--accent));
      color: white;
      border: none;
      border-radius: 0.5rem;
      font-size: 1.1rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      margin-top: 1rem;
    }
    
    .btn-submit:hover:not(:disabled) {
      transform: translateY(-3px);
      box-shadow: 0 10px 25px rgba(99, 102, 241, 0.3);
    }
    
    .btn-submit:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }
    
    /* ===== Messages ===== */
    .alert {
      padding: 1rem 1.25rem;
      border-radius: 0.5rem;
      margin-bottom: 1.5rem;
      font-weight: 500;
      display: flex;
      align-items: center;
      gap: 0.75rem;
      animation: slideDown 0.3s ease;
    }
    
    @keyframes slideDown {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
    
    .alert-success {
      background: rgba(16, 185, 129, 0.1);
      color: var(--success);
      border: 1px solid rgba(16, 185, 129, 0.2);
    }
    
    .alert-error {
      background: rgba(239, 68, 68, 0.1);
      color: var(--error);
      border: 1px solid rgba(239, 68, 68, 0.2);
    }
    
    /* ===== Contact Info ===== */
    .contact-info-card {
      background: rgba(255, 255, 255, 0.05);
      backdrop-filter: blur(10px);
      border-radius: 1.5rem;
      padding: 2.5rem;
      border: 1px solid rgba(255, 255, 255, 0.1);
      height: 100%;
    }
    
    .info-item {
      background: rgba(255, 255, 255, 0.05);
      padding: 1.5rem;
      border-radius: 1rem;
      margin-bottom: 1.5rem;
      transition: all 0.3s ease;
      border-left: 4px solid var(--primary);
    }
    
    .info-item:hover {
      transform: translateX(5px);
      background: rgba(255, 255, 255, 0.08);
    }
    
    .info-item i {
      font-size: 1.5rem;
      color: var(--primary);
      margin-bottom: 1rem;
    }
    
    .info-item h3 {
      font-size: 1.1rem;
      color: var(--text-light);
      margin-bottom: 0.5rem;
    }
    
    .info-item p {
      color: var(--text-muted);
      font-size: 0.95rem;
    }
    
    .info-item a {
      color: var(--primary);
      text-decoration: none;
      transition: color 0.3s;
    }
    
    .info-item a:hover {
      color: var(--secondary);
      text-decoration: underline;
    }
    
    .social-links {
      display: flex;
      gap: 1rem;
      margin-top: 2rem;
      justify-content: center;
    }
    
    .social-link {
      width: 3rem;
      height: 3rem;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.1);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--text-light);
      text-decoration: none;
      transition: all 0.3s;
    }
    
    .social-link:hover {
      background: linear-gradient(45deg, var(--primary), var(--accent));
      color: white;
      transform: translateY(-3px);
    }
    
    /* ===== Stats Section ===== */
    .stats-section {
      text-align: center;
      padding: 3rem 0;
      background: rgba(255, 255, 255, 0.05);
      border-radius: 1.5rem;
      margin-top: 4rem;
    }
    
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 2rem;
    }
    
    .stat-item {
      padding: 1.5rem;
    }
    
    .stat-number {
      font-size: 2.5rem;
      font-weight: 700;
      color: var(--primary);
      margin-bottom: 0.5rem;
    }
    
    .stat-label {
      color: var(--text-muted);
      font-size: 0.95rem;
    }
    
    /* ===== Footer ===== */
    footer {
      background: rgba(15, 23, 42, 0.95);
      backdrop-filter: blur(10px);
      padding: 4rem 5% 2rem;
      margin-top: 4rem;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .footer-content {
      max-width: var(--container-max);
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 3rem;
      margin-bottom: 3rem;
    }
    
    .footer-section h3 {
      font-family: 'Poppins', sans-serif;
      font-size: 1.25rem;
      color: var(--text-light);
      margin-bottom: 1rem;
    }
    
    .footer-section p {
      color: var(--text-muted);
      margin-bottom: 1.5rem;
    }
    
    .copyright {
      text-align: center;
      padding-top: 2rem;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      color: var(--text-muted);
      font-size: 0.875rem;
    }
    
    /* ===== Responsive Design ===== */
    @media (max-width: 768px) {
      .hero h1 {
        font-size: 2.5rem;
      }
      
      .contact-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
      }
      
      .menu-toggle {
        display: block;
      }
      
      .nav-links {
        position: fixed;
        top: 70px;
        left: 0;
        width: 100%;
        background: rgba(15, 23, 42, 0.98);
        backdrop-filter: blur(20px);
        flex-direction: column;
        padding: 2rem;
        gap: 1.5rem;
        transform: translateY(-100%);
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
      }
      
      .nav-links.active {
        transform: translateY(0);
        opacity: 1;
        visibility: visible;
      }
      
      .hero-cta {
        flex-direction: column;
        align-items: center;
      }
      
      .btn {
        width: 100%;
        max-width: 300px;
        justify-content: center;
      }
      
      .section-title {
        font-size: 2rem;
      }
    }
    
    @media (max-width: 480px) {
      .hero h1 {
        font-size: 2rem;
      }
      
      .hero {
        min-height: 60vh;
        padding: 7rem 5% 3rem;
      }
      
      .contact-card,
      .contact-info-card {
        padding: 2rem;
      }
      
      .stats-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <!-- Background Effects -->
  <div class="gradient-bg"></div>
  <div class="noise-overlay"></div>
  <div class="particles-container" id="particles"></div>
  
  <!-- Back to Top Button -->
  <button class="back-to-top" id="backToTop" aria-label="Back to top">
    <i class="fas fa-chevron-up"></i>
  </button>
  
  <!-- Navigation -->
  <nav>
    <div class="nav-container">
      <a href="index.html" class="logo">
        <i class="fas fa-code"></i> RenzDev
      </a>
      
      <button class="menu-toggle" id="menuToggle" aria-label="Toggle menu">
        <i class="fas fa-bars"></i>
      </button>
      
      <div class="nav-links" id="navLinks">
        <a href="index.html">Home</a>
        <a href="about.php">About</a>
        <a href="skills.html">Skills</a>
        <a href="hobbies.html">Hobbies</a>
        <a href="contact.php" class="active">Contact</a>
        <a href="projects.html">Projects</a>
      </div>
    </div>
  </nav>
  
  <!-- Hero Section -->
  <header class="hero">
    <div class="hero-content">
      <h1>Get In <span>Touch</span></h1>
      <p class="hero-subtitle">Have questions, feedback, or want to collaborate? Let's connect!</p>
      <div class="hero-cta">
        <a href="#contact" class="btn btn-primary">
          <i class="fas fa-envelope"></i> Send Message
        </a>
        <a href="#info" class="btn btn-outline">
          <i class="fas fa-info-circle"></i> Contact Info
        </a>
      </div>
    </div>
  </header>
  
  <!-- Contact Section -->
  <section id="contact">
    <div class="section-container">
      <h2 class="section-title">Contact Me</h2>
      <p class="section-subtitle">Send me a message and I'll respond within 24 hours</p>
      
      <div class="contact-grid">
        <!-- Contact Form -->
        <div class="contact-card">
          <h2 class="card-title">
            <i class="fas fa-paper-plane"></i>
            Send a Message
          </h2>

          <?php if (isset($success)): ?>
            <div class="alert alert-success">
              <i class="fas fa-check-circle"></i>
              <?php echo $success; ?>
            </div>
          <?php elseif (isset($error)): ?>
            <div class="alert alert-error">
              <i class="fas fa-exclamation-circle"></i>
              <?php echo $error; ?>
            </div>
          <?php endif; ?>

          <form method="POST" id="contactForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
            <div class="form-group">
              <label for="name" class="form-label">Full Name *</label>
              <input type="text" 
                     id="name" 
                     name="name" 
                     class="form-control <?php echo isset($errors['name']) ? 'error' : ''; ?>" 
                     placeholder="Enter your full name" 
                     value="<?php echo htmlspecialchars($name ?? ''); ?>"
                     required>
              <?php if (isset($errors['name'])): ?>
                <div class="error-message">
                  <i class="fas fa-exclamation-circle"></i>
                  <?php echo $errors['name']; ?>
                </div>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="email" class="form-label">Email Address *</label>
              <input type="email" 
                     id="email" 
                     name="email" 
                     class="form-control <?php echo isset($errors['email']) ? 'error' : ''; ?>" 
                     placeholder="Enter your email address" 
                     value="<?php echo htmlspecialchars($email ?? ''); ?>"
                     required>
              <?php if (isset($errors['email'])): ?>
                <div class="error-message">
                  <i class="fas fa-exclamation-circle"></i>
                  <?php echo $errors['email']; ?>
                </div>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="subject" class="form-label">Subject *</label>
              <input type="text" 
                     id="subject" 
                     name="subject" 
                     class="form-control <?php echo isset($errors['subject']) ? 'error' : ''; ?>" 
                     placeholder="What is this regarding?" 
                     value="<?php echo htmlspecialchars($subject ?? ''); ?>"
                     required>
              <?php if (isset($errors['subject'])): ?>
                <div class="error-message">
                  <i class="fas fa-exclamation-circle"></i>
                  <?php echo $errors['subject']; ?>
                </div>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="message" class="form-label">Message *</label>
              <textarea id="message" 
                        name="message" 
                        class="form-control <?php echo isset($errors['message']) ? 'error' : ''; ?>" 
                        placeholder="Type your message here..." 
                        rows="5"
                        required><?php echo htmlspecialchars($message ?? ''); ?></textarea>
              <div class="char-count" style="text-align: right; font-size: 0.85rem; color: var(--text-muted); margin-top: 0.5rem;">
                <span id="charCount">0</span> / 5000 characters
              </div>
              <?php if (isset($errors['message'])): ?>
                <div class="error-message">
                  <i class="fas fa-exclamation-circle"></i>
                  <?php echo $errors['message']; ?>
                </div>
              <?php endif; ?>
            </div>

            <button type="submit" class="btn-submit" id="submitBtn">
              <i class="fas fa-paper-plane"></i>
              Send Message
            </button>
          </form>
        </div>

        <!-- Contact Information -->
        <div class="contact-info-card" id="info">
          <h2 class="card-title">
            <i class="fas fa-info-circle"></i>
            Contact Information
          </h2>

          <div class="info-item">
            <i class="fas fa-envelope"></i>
            <h3>Email Address</h3>
            <p>
              <a href="mailto:renzzambrano2006@gmail.com">renzzambrano2006@gmail.com</a>
            </p>
          </div>

          <div class="info-item">
            <i class="fas fa-phone"></i>
            <h3>Phone Number</h3>
            <p>
              <a href="tel:+639508471640">+63 950 847 1640</a>
            </p>
          </div>

          <div class="info-item">
            <i class="fas fa-map-marker-alt"></i>
            <h3>Location</h3>
            <p>Bautista, Pangasinan, Philippines</p>
          </div>

          <div class="info-item">
            <i class="fas fa-clock"></i>
            <h3>Response Time</h3>
            <p>Typically responds within 24 hours</p>
          </div>

          <div style="text-align: center; margin-top: 2rem;">
            <h3 style="margin-bottom: 1rem; color: var(--text-light);">Connect with me</h3>
            <div class="social-links">
              <a href="#" class="social-link" aria-label="LinkedIn">
                <i class="fab fa-linkedin-in"></i>
              </a>
              <a href="#" class="social-link" aria-label="GitHub">
                <i class="fab fa-github"></i>
              </a>
              <a href="#" class="social-link" aria-label="Twitter">
                <i class="fab fa-twitter"></i>
              </a>
              <a href="#" class="social-link" aria-label="Facebook">
                <i class="fab fa-facebook-f"></i>
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Stats Section -->
      <div class="stats-section">
        <h2 style="color: var(--text-light); margin-bottom: 2rem; font-size: 1.75rem;">Contact Statistics</h2>
        <div class="stats-grid">
          <div class="stat-item">
            <div class="stat-number">
              <i class="fas fa-bolt"></i> 24h
            </div>
            <div class="stat-label">Average Response Time</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">
              <i class="fas fa-check-circle"></i> 100%
            </div>
            <div class="stat-label">Response Rate</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">
              <i class="fas fa-users"></i> 50+
            </div>
            <div class="stat-label">Happy Collaborators</div>
          </div>
          <div class="stat-item">
            <div class="stat-number">
              <i class="fas fa-star"></i> 5.0
            </div>
            <div class="stat-label">Satisfaction Rating</div>
          </div>
        </div>
      </div>
    </div>
  </section>
  
  <!-- Footer -->
  <footer>
    <div class="section-container">
      <div class="footer-content">
        <div class="footer-section">
          <h3>Renz Zambrano</h3>
          <p>IT Student & Full Stack Developer passionate about creating digital experiences through code and creativity.</p>
          <div class="social-links">
            <a href="#" class="social-link" aria-label="LinkedIn">
              <i class="fab fa-linkedin-in"></i>
            </a>
            <a href="#" class="social-link" aria-label="GitHub">
              <i class="fab fa-github"></i>
            </a>
            <a href="#" class="social-link" aria-label="Twitter">
              <i class="fab fa-twitter"></i>
            </a>
          </div>
        </div>
        
        <div class="footer-section">
          <h3>Contact Info</h3>
          <div class="contact-info">
            <div class="info-item" style="background: none; padding: 0; border-left: none;">
              <i class="fas fa-envelope"></i>
              <span>renzzambrano2006@gmail.com</span>
            </div>
            <div class="info-item" style="background: none; padding: 0; border-left: none;">
              <i class="fas fa-phone"></i>
              <span>+63 950 847 1640</span>
            </div>
            <div class="info-item" style="background: none; padding: 0; border-left: none;">
              <i class="fas fa-map-marker-alt"></i>
              <span>Bautista, Pangasinan, Philippines</span>
            </div>
          </div>
        </div>
        
        <div class="footer-section">
          <h3>Quick Links</h3>
          <div style="display: flex; flex-direction: column; gap: 0.5rem;">
            <a href="index.html" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Home</a>
            <a href="about.php" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">About</a>
            <a href="skills.html" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Skills</a>
            <a href="hobbies.html" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Hobbies</a>
            <a href="contact.php" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Contact</a>
            <a href="projects.html" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;">Projects</a>
          </div>
        </div>
      </div>
      
      <div class="copyright">
        <p>© <?php echo date('Y'); ?> Renz Ivan Zambrano. All rights reserved.</p>
        <p style="margin-top: 0.5rem; font-size: 0.8rem;">Designed & Developed by Renz</p>
      </div>
    </div>
  </footer>
  
  <script>
    // ===== DOM Elements =====
    const navLinks = document.getElementById('navLinks');
    const menuToggle = document.getElementById('menuToggle');
    const backToTop = document.getElementById('backToTop');
    const particlesContainer = document.getElementById('particles');
    const contactForm = document.getElementById('contactForm');
    const submitBtn = document.getElementById('submitBtn');
    const messageTextarea = document.getElementById('message');
    const charCount = document.getElementById('charCount');
    
    // ===== Mobile Menu Toggle =====
    menuToggle.addEventListener('click', () => {
      navLinks.classList.toggle('active');
      menuToggle.innerHTML = navLinks.classList.contains('active') 
        ? '<i class="fas fa-times"></i>' 
        : '<i class="fas fa-bars"></i>';
    });
    
    // Close mobile menu when clicking links
    document.querySelectorAll('.nav-links a').forEach(link => {
      link.addEventListener('click', () => {
        navLinks.classList.remove('active');
        menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
      });
    });
    
    // ===== Back to Top Button =====
    window.addEventListener('scroll', () => {
      if (window.scrollY > 300) {
        backToTop.classList.add('visible');
      } else {
        backToTop.classList.remove('visible');
      }
    });
    
    backToTop.addEventListener('click', () => {
      window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });
    });
    
    // ===== Enhanced Smooth Scroll =====
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function(e) {
        const href = this.getAttribute('href');
        if (href.startsWith('#')) {
          e.preventDefault();
          const targetId = href;
          if (targetId === '#') return;
          
          const targetElement = document.querySelector(targetId);
          if (targetElement) {
            window.scrollTo({
              top: targetElement.offsetTop - 80,
              behavior: 'smooth'
            });
          }
        }
      });
    });
    
    // ===== Particles System =====
    function createParticles() {
      const particleCount = window.innerWidth < 768 ? 20 : 40;
      
      for (let i = 0; i < particleCount; i++) {
        const particle = document.createElement('div');
        particle.style.position = 'absolute';
        particle.style.borderRadius = '50%';
        particle.style.background = `linear-gradient(45deg, var(--primary), var(--accent))`;
        particle.style.opacity = Math.random() * 0.3 + 0.1;
        particle.style.filter = 'blur(2px)';
        
        // Random properties
        const size = Math.random() * 60 + 20;
        const posX = Math.random() * 100;
        const posY = Math.random() * 100;
        const duration = Math.random() * 20 + 10;
        
        particle.style.width = `${size}px`;
        particle.style.height = `${size}px`;
        particle.style.left = `${posX}%`;
        particle.style.top = `${posY}%`;
        
        // Add animation
        particle.style.animation = `float ${duration}s linear infinite`;
        
        // Add CSS for float animation
        if (!document.querySelector('#float-animation')) {
          const style = document.createElement('style');
          style.id = 'float-animation';
          style.textContent = `
            @keyframes float {
              0%, 100% { transform: translate(0, 0) rotate(0deg); }
              25% { transform: translate(20px, 20px) rotate(90deg); }
              50% { transform: translate(0, 40px) rotate(180deg); }
              75% { transform: translate(-20px, 20px) rotate(270deg); }
            }
          `;
          document.head.appendChild(style);
        }
        
        particlesContainer.appendChild(particle);
      }
    }
    
    // ===== Character Counter =====
    messageTextarea.addEventListener('input', function() {
      const length = this.value.length;
      charCount.textContent = length;
      
      if (length > 5000) {
        this.value = this.value.substring(0, 5000);
        charCount.textContent = 5000;
        charCount.style.color = 'var(--error)';
      } else if (length > 4500) {
        charCount.style.color = '#f59e0b';
      } else {
        charCount.style.color = 'var(--text-muted)';
      }
    });
    
    // ===== Form Validation =====
    contactForm.addEventListener('submit', function(e) {
      let isValid = true;
      
      // Clear previous errors
      document.querySelectorAll('.error-message').forEach(el => el.remove());
      document.querySelectorAll('.form-control.error').forEach(el => el.classList.remove('error'));
      
      // Validate name
      const name = document.getElementById('name');
      if (!name.value.trim()) {
        isValid = false;
        name.classList.add('error');
        showError(name, 'Name is required');
      } else if (name.value.length < 2) {
        isValid = false;
        name.classList.add('error');
        showError(name, 'Name must be at least 2 characters');
      } else if (name.value.length > 100) {
        isValid = false;
        name.classList.add('error');
        showError(name, 'Name must be less than 100 characters');
      }
      
      // Validate email
      const email = document.getElementById('email');
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!email.value.trim()) {
        isValid = false;
        email.classList.add('error');
        showError(email, 'Email is required');
      } else if (!emailRegex.test(email.value)) {
        isValid = false;
        email.classList.add('error');
        showError(email, 'Please enter a valid email address');
      }
      
      // Validate subject
      const subject = document.getElementById('subject');
      if (!subject.value.trim()) {
        isValid = false;
        subject.classList.add('error');
        showError(subject, 'Subject is required');
      } else if (subject.value.length > 200) {
        isValid = false;
        subject.classList.add('error');
        showError(subject, 'Subject must be less than 200 characters');
      }
      
      // Validate message
      const message = document.getElementById('message');
      if (!message.value.trim()) {
        isValid = false;
        message.classList.add('error');
        showError(message, 'Message is required');
      } else if (message.value.length < 10) {
        isValid = false;
        message.classList.add('error');
        showError(message, 'Message must be at least 10 characters');
      } else if (message.value.length > 5000) {
        isValid = false;
        message.classList.add('error');
        showError(message, 'Message must be less than 5000 characters');
      }
      
      if (!isValid) {
        e.preventDefault();
        
        // Scroll to first error
        const firstError = document.querySelector('.form-control.error');
        if (firstError) {
          firstError.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'center'
          });
          firstError.focus();
        }
      } else {
        // Disable submit button and show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
      }
    });
    
    function showError(input, message) {
      const errorDiv = document.createElement('div');
      errorDiv.className = 'error-message';
      errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
      input.parentNode.insertBefore(errorDiv, input.nextSibling);
    }
    
    // ===== Initialize =====
    function init() {
      createParticles();
      
      // Update copyright year
      document.querySelector('.copyright p:first-child').innerHTML = 
        `© ${new Date().getFullYear()} Renz Ivan Zambrano. All rights reserved.`;
      
      // Initialize character counter
      charCount.textContent = messageTextarea.value.length;
      
      // Add hover effects for info items
      document.querySelectorAll('.info-item').forEach(item => {
        item.addEventListener('mouseenter', () => {
          item.style.transform = 'translateX(5px)';
        });
        
        item.addEventListener('mouseleave', () => {
          item.style.transform = 'translateX(0)';
        });
      });
    }
    
    // Initialize when DOM is loaded
    document.addEventListener('DOMContentLoaded', init);
    
    // ===== Keyboard Navigation =====
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        navLinks.classList.remove('active');
        menuToggle.innerHTML = '<i class="fas fa-bars"></i>';
      }
    });
  </script>
</body>
</html>