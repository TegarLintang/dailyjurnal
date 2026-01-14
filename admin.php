<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';

$username = $_SESSION['admin_username'];
$msg = '';

// Ambil data user yang login dari session
$sql_user = "SELECT * FROM user WHERE username = '$username'";
$hasil_user = mysqli_query($conn, $sql_user);
$user_data = mysqli_fetch_assoc($hasil_user);

// Hitung jumlah data
$sql_count = "SELECT 
    (SELECT COUNT(*) FROM article) as total_artikel,
    (SELECT COUNT(*) FROM gallery) as total_gallery,
    (SELECT COUNT(*) FROM gallery WHERE status = 'active') as gallery_aktif,
    (SELECT COUNT(*) FROM user) as total_user";

$hasil_count = mysqli_query($conn, $sql_count);
$count_data = mysqli_fetch_assoc($hasil_count);

// Ambil 4 gallery terbaru untuk ditampilkan
$sql_gallery = "SELECT * FROM gallery WHERE status = 'active' ORDER BY upload_date DESC LIMIT 4";
$hasil_gallery = mysqli_query($conn, $sql_gallery);

// Ambil 3 artikel terbaru
$sql_artikel = "SELECT * FROM article ORDER BY tanggal DESC LIMIT 3";
$hasil_artikel = mysqli_query($conn, $sql_artikel);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BlogKu</title>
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
            transition: transform 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .theme-btn {
            border: 2px solid #dee2e6;
            padding: 5px 15px;
            border-radius: 8px;
            cursor: pointer;
        }

        /* User Profile */
        .user-profile {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            color: white;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            margin-bottom: 15px;
        }

        /* Stats Cards */
        .stat-card {
            text-align: center;
            padding: 20px;
            border-radius: 10px;
            color: white;
            margin-bottom: 15px;
        }

        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .stat-article {
            background: linear-gradient(45deg, #ff6b6b, #ff8e53);
        }

        .stat-gallery {
            background: linear-gradient(45deg, #4776E6, #8E54E9);
        }

        .stat-user {
            background: linear-gradient(45deg, #00b09b, #96c93d);
        }

        /* Gallery Card */
        .gallery-card img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
        }

        /* Quick Actions */
        .quick-action {
            display: block;
            padding: 15px;
            text-align: center;
            background: #f8f9fa;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
            margin-bottom: 10px;
        }

        .quick-action:hover {
            background: #e9ecef;
            transform: translateY(-3px);
            text-decoration: none;
            color: #333;
        }

        .dark-theme .quick-action {
            background: #343a40;
            color: white;
        }

        .dark-theme .quick-action:hover {
            background: #495057;
        }
    </style>
</head>
<body class="bg-light">
    
    <!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="admin.php">
            <i class="bi bi-speedometer2 me-2"></i>Dashboard
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link active" href="admin.php">Dashboard</a>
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
                        <?php if ($user_data['foto'] && file_exists('profile_uploads/' . $user_data['foto'])): ?>
                            <img src="profile_uploads/<?php echo $user_data['foto']; ?>" 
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
            <h1 class="display-5 fw-bold">Admin Dashboard</h1>
            <p class="lead">Selamat datang, <?php echo $username; ?>!</p>
        </div>
    </header>

    <div class="container mt-4">
        <?php echo $msg; ?>
        
        <!-- ROW 1: USER PROFILE & STATS -->
        <div class="row mb-4">
            <!-- User Profile -->
            <div class="col-md-4">
                <div class="user-profile">
                    <?php if ($user_data['foto'] && file_exists('profile_uploads/' . $user_data['foto'])): ?>
                        <img src="profile_uploads/<?php echo $user_data['foto']; ?>" 
                             class="user-avatar" 
                             alt="Foto Profil">
                    <?php else: ?>
                        <div class="user-avatar bg-white text-primary d-flex align-items-center justify-content-center mx-auto">
                            <i class="bi bi-person-fill" style="font-size: 2rem;"></i>
                        </div>
                    <?php endif; ?>
                    
                    <h4><?php echo $username; ?></h4>
                    <p class="mb-2">Administrator</p>
                    <p class="small">ID: <?php echo $user_data['id']; ?></p>
                    
                    <a href="profile.php" class="btn btn-light btn-sm">
                        <i class="bi bi-pencil-square me-1"></i> Edit Profile
                    </a>
                </div>
            </div>
            
            <!-- Stats -->
            <div class="col-md-8">
                <div class="row">
                    <div class="col-md-4">
                        <div class="stat-card stat-article">
                            <i class="bi bi-newspaper"></i>
                            <h3><?php echo $count_data['total_artikel']; ?></h3>
                            <p>Total Artikel</p>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="stat-card stat-gallery">
                            <i class="bi bi-images"></i>
                            <h3><?php echo $count_data['total_gallery']; ?></h3>
                            <p>Total Gallery</p>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="stat-card stat-user">
                            <i class="bi bi-people"></i>
                            <h3><?php echo $count_data['total_user']; ?></h3>
                            <p>Total User</p>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
        
        <!-- ROW 2: QUICK ACTIONS & GALLERY -->
        <div class="row">
            <!-- Quick Actions -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-lightning me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <a href="artikel.php?tambah=1" class="quick-action">
                            <i class="bi bi-plus-circle display-6 text-primary mb-2"></i>
                            <h6>Tambah Artikel</h6>
                            <small>Buat artikel baru</small>
                        </a>
                        
                        <a href="gallery.php?tambah=1" class="quick-action">
                            <i class="bi bi-image display-6 text-success mb-2"></i>
                            <h6>Tambah Gallery</h6>
                            <small>Upload gambar baru</small>
                        </a>
                        
                        <a href="profile.php" class="quick-action">
                            <i class="bi bi-person display-6 text-warning mb-2"></i>
                            <h6>Profile Saya</h6>
                            <small>Edit data profile</small>
                        </a>
                        
                        <a href="index.php" class="quick-action">
                            <i class="bi bi-eye display-6 text-info mb-2"></i>
                            <h6>Lihat Website</h6>
                            <small>Preview blog</small>
                        </a>
                    </div>
                </div>
                
            </div>
            
            <!-- Gallery Preview -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-images me-2"></i>Gallery Terbaru</h5>
                        <a href="gallery.php" class="btn btn-sm btn-primary">
                            Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($hasil_gallery) > 0): ?>
                            <div class="row">
                                <?php while ($gallery = mysqli_fetch_assoc($hasil_gallery)): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="gallery-card">
                                            <?php if ($gallery['image'] && file_exists('gallery_uploads/' . $gallery['image'])): ?>
                                                <img src="gallery_uploads/<?php echo $gallery['image']; ?>" 
                                                     alt="<?php echo htmlspecialchars($gallery['title']); ?>">
                                            <?php else: ?>
                                                <div class="bg-light d-flex align-items-center justify-content-center" 
                                                     style="height: 150px; border-radius: 8px;">
                                                    <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="mt-2">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($gallery['title']); ?></h6>
                                                <div class="d-flex justify-content-between">
                                                    <small class="text-muted">
                                                        <i class="bi bi-tag me-1"></i>
                                                        <?php echo $gallery['category']; ?>
                                                    </small>
                                                    <small class="text-muted">
                                                        <?php echo date('d/m/Y', strtotime($gallery['upload_date'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                            
                            <!-- Info jumlah gallery -->
                            <div class="alert alert-info mt-3">
                                <i class="bi bi-info-circle me-2"></i>
                                Menampilkan <?php echo mysqli_num_rows($hasil_gallery); ?> dari <?php echo $count_data['total_gallery']; ?> gallery
                                (<?php echo $count_data['gallery_aktif']; ?> aktif)
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="bi bi-images display-1 text-muted"></i>
                                <h5 class="mt-3">Belum ada gallery</h5>
                                <p class="text-muted">Mulai tambah gallery pertama Anda</p>
                                <a href="gallery.php" class="btn btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i> Tambah Gallery
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Artikel Terbaru -->
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-newspaper me-2"></i>Artikel Terbaru</h5>
                        <a href="artikel.php" class="btn btn-sm btn-primary">
                            Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($hasil_artikel) > 0): ?>
                            <div class="list-group">
                                <?php while ($artikel = mysqli_fetch_assoc($hasil_artikel)): ?>
                                    <div class="list-group-item border-0">
                                        <div class="d-flex align-items-center">
                                            <?php if ($artikel['gambar']): ?>
                                                <img src="uploads/<?php echo $artikel['gambar']; ?>" 
                                                     width="60" height="60" 
                                                     class="rounded me-3" 
                                                     style="object-fit: cover;">
                                            <?php endif; ?>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($artikel['judul']); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo date('d M Y', strtotime($artikel['tanggal'])); ?> 
                                                    • Oleh: <?php echo $artikel['username']; ?>
                                                </small>
                                            </div>
                                            <a href="artikel.php?edit=<?php echo $artikel['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="bi bi-newspaper display-1 text-muted"></i>
                                <p class="mt-3 text-muted">Belum ada artikel</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-5">
        <div class="container">
            <p class="mb-0">
                &copy; 2025 BlogKu - Dashboard Admin | 
                Login sebagai: <strong><?php echo $username; ?></strong> | 
                <?php echo date('d F Y H:i:s'); ?>
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Theme Switcher
            const lightBtn = document.getElementById('lightThemeBtn');
            const darkBtn = document.getElementById('darkThemeBtn');
            const body = document.body;
            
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
            
            // Update waktu real-time
            function updateTime() {
                const now = new Date();
                const timeElement = document.querySelector('.current-time');
                if (timeElement) {
                    timeElement.textContent = now.toLocaleTimeString();
                }
            }
            
            setInterval(updateTime, 1000);
        });
    </script>
</body>
</html>