<?php
session_start();
include 'koneksi.php';

$error = '';
$success = '';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    
    if (empty($username) || empty($password)) {
        $error = "Username dan password harus diisi!";
    } else {
        $password_md5 = md5($password);
        
        $query = "SELECT * FROM user WHERE username = '$username' AND pass = '$password_md5'";
        $result = mysqli_query($conn, $query);
        
        if (mysqli_num_rows($result) == 1) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $username;
            $success = "Login berhasil! Mengalihkan ke dashboard...";
            
            echo '<script>
                setTimeout(function() {
                    window.location.href = "admin.php";
                }, 1500);
            </script>';
        } else {
            $error = "Username atau password salah!";
        }
    }
}

// Cek jika admin sudah login
if (isset($_SESSION['admin_logged_in'])) {
    header("Location: admin.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - BlogKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #e63030;
            --primary-light: #ff6b6b;
            --bg-light: #f8f9fa;
            --text-light: #212529;
            --bg-dark: #212529;
            --text-dark: #f8f9fa;
        }

        body {
            background-color: var(--bg-light);
            color: var(--text-light);
            transition: background-color 0.3s, color 0.3s;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }

        body.dark-theme {
            background: linear-gradient(135deg, #2c3e50 0%, #1a1a2e 100%);
            color: var(--text-dark);
        }

        .login-container {
            max-width: 450px;
            width: 100%;
            margin: 0 auto;
        }

        .login-card {
            background-color: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            padding: 40px 35px;
            border: none;
            backdrop-filter: blur(10px);
        }

        .dark-theme .login-card {
            background-color: rgba(52, 58, 64, 0.9);
            color: var(--text-dark);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-logo {
            background: linear-gradient(45deg, var(--primary-color), var(--primary-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 3.5rem;
            margin-bottom: 15px;
        }

        .login-title {
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--primary-color);
        }

        .dark-theme .login-title {
            color: var(--primary-light);
        }

        .login-subtitle {
            color: #6c757d;
            font-size: 0.95rem;
        }

        .dark-theme .login-subtitle {
            color: #adb5bd;
        }

        .admin-badge {
            background: linear-gradient(45deg, var(--primary-color), var(--primary-light));
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
            margin-top: 5px;
        }

        .form-control {
            border: 2px solid #dee2e6;
            border-radius: 10px;
            padding: 12px 15px;
            transition: all 0.3s;
            font-size: 1rem;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(230, 48, 48, 0.25);
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #495057;
        }

        .dark-theme .form-label {
            color: #e9ecef;
        }

        .input-group-text {
            background-color: #f8f9fa;
            border: 2px solid #dee2e6;
            border-right: none;
        }

        .dark-theme .input-group-text {
            background-color: #495057;
            border-color: #6c757d;
            color: #e9ecef;
        }

        .dark-theme .form-control {
            background-color: #495057;
            border-color: #6c757d;
            color: var(--text-dark);
        }

        .btn-login {
            background: linear-gradient(45deg, var(--primary-color), var(--primary-light));
            color: white;
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
            margin-top: 10px;
            font-size: 1rem;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(230, 48, 48, 0.3);
            color: white;
        }

        .login-footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
        }

        .dark-theme .login-footer {
            border-top-color: #495057;
        }

        .back-to-home {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.3s;
        }

        .back-to-home:hover {
            color: var(--primary-light);
            text-decoration: underline;
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 12px 15px;
            margin-bottom: 20px;
        }

        .alert-danger {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
            border-left: 4px solid #dc3545;
        }

        .dark-theme .alert-danger {
            background-color: rgba(220, 53, 69, 0.2);
            color: #ff6b7a;
        }

        .alert-success {
            background-color: rgba(25, 135, 84, 0.1);
            color: #198754;
            border-left: 4px solid #198754;
        }

        .dark-theme .alert-success {
            background-color: rgba(25, 135, 84, 0.2);
            color: #20c997;
        }

        .theme-btn {
            border: 2px solid transparent;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        #lightThemeBtn {
            background-color: #ffffff;
            color: #212529;
            border-color: #dee2e6;
        }

        #lightThemeBtn:hover {
            background-color: #f8f9fa;
            border-color: #adb5bd;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        #darkThemeBtn {
            background-color: #212529;
            color: #ffffff;
            border-color: #343a40;
        }

        #darkThemeBtn:hover {
            background-color: #343a40;
            border-color: #495057;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .dark-theme #lightThemeBtn {
            background-color: #495057;
            color: #ffffff;
            border-color: #6c757d;
        }

        .dark-theme #darkThemeBtn {
            background-color: #0d6efd;
            border-color: #0a58ca;
        }

        .theme-switcher {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .password-toggle {
            cursor: pointer;
            color: #6c757d;
            transition: color 0.3s;
            border-left: none;
        }

        .password-toggle:hover {
            color: var(--primary-color);
        }

        .dark-theme .password-toggle {
            color: #adb5bd;
        }

        .login-info {
            background-color: rgba(230, 48, 48, 0.1);
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            border-left: 4px solid var(--primary-color);
        }

        .dark-theme .login-info {
            background-color: rgba(230, 48, 48, 0.2);
        }
    </style>
</head>
<body class="bg-light">
    <div class="login-container">
        <div class="theme-switcher">
            <button id="lightThemeBtn" class="theme-btn">
                <i class="bi bi-sun-fill"></i> Light
            </button>
            <button id="darkThemeBtn" class="theme-btn">
                <i class="bi bi-moon-fill"></i> Dark
            </button>
        </div>

        <div class="login-card">
            <div class="login-header">
                <div class="login-logo">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h2 class="login-title">Admin Dashboard</h2>
                <p class="login-subtitle">Login untuk mengelola konten blog</p>
                <span class="admin-badge">
                    <i class="bi bi-key me-1"></i> Admin Access
                </span>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-4">
                    <label for="username" class="form-label">
                        <i class="bi bi-person-badge-fill me-1"></i> Username Admin
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text" class="form-control" id="username" name="username" 
                               placeholder="Masukkan username admin" required
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">
                        <i class="bi bi-key-fill me-1"></i> Password Admin
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-lock-fill"></i>
                        </span>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Masukkan password admin" required>
                        <span class="input-group-text password-toggle" id="togglePassword">
                            <i class="bi bi-eye"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" name="login" class="btn btn-login">
                    <i class="bi bi-box-arrow-in-right me-2"></i> Login ke Dashboard
                </button>
            </form>

            <div class="login-info">
                <h6><i class="bi bi-info-circle me-2"></i>Informasi Login</h6>
                <p class="mb-1 small"><strong>Username:</strong> admin</p>
                <p class="mb-0 small"><strong>Password:</strong> 123456</p>
            </div>

            <div class="login-footer">
                <a href="index.php" class="back-to-home">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Halaman Utama
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const lightThemeBtn = document.getElementById('lightThemeBtn');
            const darkThemeBtn = document.getElementById('darkThemeBtn');
            const body = document.body;
            
            const currentTheme = localStorage.getItem('theme');
            
            if (currentTheme === 'dark') {
                body.classList.add('dark-theme');
            }
            
            lightThemeBtn.addEventListener('click', function() {
                body.classList.remove('dark-theme');
                localStorage.setItem('theme', 'light');
            });
            
            darkThemeBtn.addEventListener('click', function() {
                body.classList.add('dark-theme');
                localStorage.setItem('theme', 'dark');
            });
            
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                const icon = this.querySelector('i');
                if (type === 'password') {
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                } else {
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                }
            });
            
            document.getElementById('username').focus();
        });
    </script>
</body>
</html>