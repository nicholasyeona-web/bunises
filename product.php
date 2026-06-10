<?php
session_start();


$host = 'localhost';
$db   = 'thread_shop';
$user = 'root'; 
$pass = ''; 
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     die("Database connection down: " . $e->getMessage());
}

if (isset($_POST['register'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $_SESSION['error'] = "Email profile already registered.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        if ($stmt->execute([$name, $email, $password])) {
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['success'] = "Account activation successful.";
        }
    }
    header("Location: b.php");
    exit;
}


if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['success'] = "Welcome back, " . $user['name'] . "!";
    } else {
        $_SESSION['error'] = "Invalid account credentials entered.";
    }
    header("Location: b.php");
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: b.php");
    exit;
}


if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    
  
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]++;
    } else {
        $_SESSION['cart'][$product_id] = 1;
    }
    
    $_SESSION['success'] = "Item successfully updated in your bag.";
    header("Location: b.php#orders");
    exit;
}


$products_stmt = $pdo->query("SELECT * FROM products");
$catalog_items = $products_stmt->fetchAll();


$cart_total_items = array_sum($_SESSION['cart']);
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>THREAD - Minimal PHP Architecture</title>
        <link rel="stylesheet" href="b.css" />
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    </head>
    <body>
        <header>
            <div class="navbar">
                <div class="logo">
                    <a href="b.php"><span class="logo-text">T H R E A D</span></a>
                </div>
                <input type="checkbox" id="menu-toggle" style="display: none" />

                <label for="menu-toggle" class="hamburger">
                    <span></span><span></span><span></span>
                </label>

                <nav>
                    <ul class="nav-links">
                        <li><a href="#home">HOME</a></li>
                        <li><a href="#shop">SHOP</a></li>
                        <li><a href="#orders">ORDERS</a></li>
                        <li><a href="#contact">CONTACT</a></li>
                    </ul>
                </nav>

                <div class="auth-cart-nav">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <span class="user-greeting">Hi, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Guest') ?></span>
                        
                        <span class="auth-divider">|</span>
                        <a href="b.php?logout=1" class="nav-auth-btn">LOGOUT</a>
                    <?php else: ?>
                        <a href="#login-modal" class="nav-auth-btn">LOGIN</a>
                        <span class="auth-divider">/</span>
                        <a href="#signup-modal" class="nav-auth-btn">SIGN UP</a>
                    <?php endif; ?>
                    
                    <a href="#" class="nav-cart-icon">
                        BAG <span class="cart-count">(<?= $cart_total_items ?>)</span>
                    </a>
                </div>
            </div>
        </header>

        <div class="container">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <section id="home">
                <div class="row">
                    <div class="col-2">
                       <h1>Clothes & Pants for Every Day</h1>
                    </div>
                </div>
            </section>

            <section id="shop" class="cr-section">
                <h2 class="cr-name">Shop by Category</h2>
                <div class="container-small">
                    <div class="col3-row">
                        <div class="col-3"><div class="front-col"><img src="images/redf.avif" alt="Jackets"/></div><div class="col-3-p"><p>Jackets</p></div></div>
                        <div class="col-3"><div class="front-col"><img src="images/greenf.avif" alt="Pants"/></div><div class="col-3-p"><p>Pants</p></div></div>
                        <div class="col-3"><div class="front-col"><img src="images/blackf.avif" alt="Shirts"/></div><div class="col-3-p"><p>Shirts</p></div></div>
                        <div class="col-3"><div class="front-col"><img src="images/whitef.avif" alt="T-Shirts"/></div><div class="col-3-p"><p>T-Shirts</p></div></div>
                    </div>
                </div>
            </section>

            <section id="orders" class="gallery-section">
                <h2 class="gallery-name">Popular Items</h2>
                <div class="photo-grid">
                    <?php foreach ($catalog_items as $item): ?>
                    <div class="grid-item">
                        <div class="product-image-wrapper">
                            <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" />
                            
                            <form action="b.php" method="POST">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>" />
                                <button type="submit" name="add_to_cart" class="add-to-cart-overlay-btn">ADD TO BAG</button>
                            </form>
                        </div>
                        <div class="product-info">
                            <span class="product-title"><?= htmlspecialchars($item['title']) ?></span>
                            <span class="product-price">$<?= number_format($item['price'], 2) ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <div id="login-modal" class="modal-overlay">
                <div class="modal-card">
                    <a href="#" class="close-modal">&times;</a>
                    <h3>Sign In</h3>
                    <p class="modal-subtitle">Welcome back. Enter your credentials to access your profile settings.</p>
                    <form action="b.php" method="POST" class="modal-form">
                        <input type="email" name="email" placeholder="Email Address" required />
                        <input type="password" name="password" placeholder="Password" required />
                        <button type="submit" name="login" class="btn">LOG IN</button>
                    </form>
                    <div class="modal-footer-switch">Don't have an account? <a href="#signup-modal">Register here</a></div>
                </div>
            </div>

            <div id="signup-modal" class="modal-overlay">
                <div class="modal-card">
                    <a href="#" class="close-modal">&times;</a>
                    <h3>Create Account</h3>
                    <p class="modal-subtitle">Join us to manage processing logs, configurations and parameters inside real time updates.</p>
                    <form action="b.php" method="POST" class="modal-form">
                        <input type="text" name="name" placeholder="Full Name" required />
                        <input type="email" name="email" placeholder="Email Address" required />
                        <input type="password" name="password" placeholder="Password" required />
                        <button type="submit" name="register" class="btn">REGISTER</button>
                    </form>
                    <div class="modal-footer-switch">Already have an account? <a href="#login-modal">Sign in</a></div>
                </div>
            </div>

            <section id="contact">
                <div class="contact-section">
                    <h2 class="contact-name">Newsletter & Contact</h2>
                    <div class="container contact-box">
                        <form action="#">
                            <div class="input-group"><input type="text" placeholder="Your Name" required /></div>
                            <div class="input-group"><input type="email" placeholder="Your Email" required /></div>
                            <div class="input-group"><textarea placeholder="Your Message" rows="4" required></textarea></div>
                            <button type="submit" class="btn">Send Message</button>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </body>
</html>