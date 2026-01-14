<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';

$username = $_SESSION['admin_username'];
$msg = '';

// Ambil data user
$sql = "SELECT * FROM user WHERE username = '$username'";
$hasil = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($hasil);

// Update profile
if (isset($_POST['update'])) {
    $pass_lama = $_POST['pass_lama'];
    $pass_baru = $_POST['pass_baru'];
    $pass_konfirm = $_POST['pass_konfirm'];
    
    // Upload foto
    $foto = $data['foto'];
    if ($_FILES['foto']['name']) {
        $nama_file = $_FILES['foto']['name'];
        $tmp_file = $_FILES['foto']['tmp_name'];
        
        // Buat folder
        $folder = 'profile_uploads/';
        if (!file_exists($folder)) {
            mkdir($folder, 0777, true);
        }
        
        $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            $nama_baru = 'profile_' . time() . '.' . $ext;
            if (move_uploaded_file($tmp_file, $folder . $nama_baru)) {
                // Hapus foto lama
                if ($foto && file_exists($folder . $foto)) {
                    unlink($folder . $foto);
                }
                $foto = $nama_baru;
            }
        }
    }
    
    // Update password jika diisi
    if ($pass_lama || $pass_baru || $pass_konfirm) {
        if (md5($pass_lama) == $data['pass']) {
            if ($pass_baru == $pass_konfirm) {
                $pass_md5 = md5($pass_baru);
                $update = "UPDATE user SET pass = '$pass_md5', foto = '$foto' WHERE username = '$username'";
            } else {
                $msg = '<div class="alert alert-danger">Password baru tidak sama!</div>';
            }
        } else {
            $msg = '<div class="alert alert-danger">Password lama salah!</div>';
        }
    } else {
        $update = "UPDATE user SET foto = '$foto' WHERE username = '$username'";
    }
    
    if (isset($update) && mysqli_query($conn, $update)) {
        $msg = '<div class="alert alert-success">Profile berhasil diupdate!</div>';
        // Refresh data
        $hasil = mysqli_query($conn, $sql);
        $data = mysqli_fetch_assoc($hasil);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Saya - BlogKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #e63030;
            --bg-light: #f8f9fa;
            --text-light: #212529;
            --bg-dark: #212529;
            --text-dark: #f8f9fa;
        }

        body {
            background-color: var(--bg-light);
            color: var(--text-light);
            transition: background-color 0.3s, color 0.3s;
        }

        .dark-theme {
            background-color: var(--bg-dark);
            color: var(--text-dark);
        }

        .dark-theme .navbar,
        .dark-theme .card {
            background-color: #343a40 !important;
            color: var(--text-dark) !important;
            border-color: #495057 !important;
        }

        .dark-theme .navbar-brand,
        .dark-theme .nav-link,
        .dark-theme .card-title {
            color: var(--text-dark) !important;
        }

        .dark-theme .bg-light {
            background-color: #343a40 !important;
        }

        .navbar {
            background: linear-gradient(45deg, #e63030, #ff6b6b);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .dark-theme .navbar {
            background: linear-gradient(45deg, #343a40, #495057);
        }

        .btn-primary {
            background: var(--primary-color);
            border: none;
        }

        .btn-primary:hover {
            background: #ff6b6b;
        }

        .card {
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .foto-profil {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #fff;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .theme-btn {
            border: 2px solid #dee2e6;
            padding: 5px 15px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .info-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .dark-theme .info-box {
            background: #343a40;
        }
    </style>
</head>
<body class="bg-light">
    
  <!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="admin.php">Admin BlogKu</a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="admin.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="artikel.php">Artikel</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="gallery.php">Gallery</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-3">
                <!-- User Profile Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-transparent text-white dropdown-toggle d-flex align-items-center gap-2" 
                            type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php if ($data['foto'] && file_exists('profile_uploads/' . $data['foto'])): ?>
                            <img src="profile_uploads/<?php echo $data['foto']; ?>" 
                                 class="rounded-circle" 
                                 width="32" height="32" 
                                 style="object-fit: cover;">
                        <?php else: ?>
                            <div class="rounded-circle bg-white text-primary d-flex align-items-center justify-content-center" 
                                 style="width: 32px; height: 32px;">
                                <i class="bi bi-person-fill"></i>
                            </div>
                        <?php endif; ?>
                        <span><?php echo $username; ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                        <li>
                            <a class="dropdown-item" href="profile.php">
                                <i class="bi bi-person-circle me-2"></i> Profile Saya
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="index.php">
                                <i class="bi bi-house me-2"></i> Kembali ke Blog
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Theme Switcher -->
                <div class="d-flex gap-2">
                    <button id="lightThemeBtn" class="theme-btn bg-white">
                        <i class="bi bi-sun-fill"></i>
                    </button>
                    <button id="darkThemeBtn" class="theme-btn bg-dark text-white">
                        <i class="bi bi-moon-fill"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</nav>

    <!-- HEADER -->
    <header class="text-white text-center py-4" style="background: linear-gradient(45deg, #e63030, #ff6b6b);">
        <div class="container">
            <h1 class="display-5 fw-bold">Profile Saya</h1>
            <p class="lead">Kelola data dan keamanan akun Anda</p>
        </div>
    </header>

    <div class="container mt-4">
        <?php echo $msg; ?>
        
        <div class="row">
            <!-- PROFILE INFO -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <?php if ($data['foto'] && file_exists('profile_uploads/' . $data['foto'])): ?>
                            <img src="profile_uploads/<?php echo $data['foto']; ?>" 
                                 class="foto-profil">
                        <?php else: ?>
                            <img src="https://ui-avatars.com/api/?name=<?php echo $username; ?>&size=150&background=0d6efd&color=fff" 
                                 class="foto-profil">
                        <?php endif; ?>
                        
                        <h5 class="mt-3"><?php echo $username; ?></h5>
                        <p class="text-muted">Administrator</p>
                        
                        <div class="info-box text-start mt-3">
                            <h6><i class="bi bi-info-circle me-2"></i>Info Akun</h6>
                            <p class="mb-1"><small>ID: <?php echo $data['id']; ?></small></p>
                            <p class="mb-0"><small>Role: Admin</small></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- FORM UPDATE -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Update Profile</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label>Username</label>
                                <input type="text" class="form-control" value="<?php echo $username; ?>" readonly>
                                <small class="text-muted">Username tidak bisa diubah</small>
                            </div>
                            
                            <div class="mb-3">
                                <label>Foto Profil</label>
                                <input type="file" class="form-control" name="foto" accept="image/*">
                                <small class="text-muted">Format: JPG, PNG, GIF (max 2MB)</small>
                            </div>
                            
                            <hr>
                            
                            <h6>Ganti Password</h6>
                            <p class="text-muted mb-3">Isi hanya jika ingin mengganti password</p>
                            
                            <div class="mb-3">
                                <label>Password Lama</label>
                                <input type="password" class="form-control" name="pass_lama">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label>Password Baru</label>
                                        <input type="password" class="form-control" name="pass_baru">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label>Konfirmasi Password</label>
                                        <input type="password" class="form-control" name="pass_konfirm">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <small>
                                    <i class="bi bi-lightbulb me-1"></i>
                                    <strong>Tips:</strong> Password minimal 6 karakter
                                </small>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" name="update" class="btn btn-primary">
                                    <i class="bi bi-check-circle me-1"></i> Update Profile
                                </button>
                                <a href="admin.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left me-1"></i> Kembali
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
              
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-5">
        <div class="container">
            <p class="mb-0">&copy; 2025 BlogKu - Profile Management</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Theme Switcher
            const lightBtn = document.getElementById('lightThemeBtn');
            const darkBtn = document.getElementById('darkThemeBtn');
            const body = document.body;
            
            // Cek tema tersimpan
            if (localStorage.getItem('theme') === 'dark') {
                body.classList.add('dark-theme');
            }
            
            lightBtn.addEventListener('click', function() {
                body.classList.remove('dark-theme');
                localStorage.setItem('theme', 'light');
            });
            
            darkBtn.addEventListener('click', function() {
                body.classList.add('dark-theme');
                localStorage.setItem('theme', 'dark');
            });
            
            // Preview foto
            const fotoInput = document.querySelector('input[name="foto"]');
            if (fotoInput) {
                fotoInput.addEventListener('change', function(e) {
                    if (e.target.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            alert('Foto siap diupload: ' + e.target.files[0].name);
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>