<?php
session_start();
include 'koneksi.php';

$isLoggedIn = isset($_SESSION['admin_logged_in']);
$search_query = '';
$search_results = array();

// Tangani pencarian
if (isset($_GET['search'])) {
    $search_query = mysqli_real_escape_string($conn, $_GET['search_keyword']);
    
    if ($search_query) {
        $query = "SELECT * FROM article 
                 WHERE judul LIKE '%$search_query%' 
                 OR isi LIKE '%$search_query%'
                 ORDER BY tanggal DESC";
        $result = mysqli_query($conn, $query);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $search_results[] = $row;
        }
    }
} else {
    // Ambil artikel terbaru (tanpa search)
    $query = "SELECT * FROM article ORDER BY tanggal DESC LIMIT 6";
    $result = mysqli_query($conn, $query);
}

// Hitung total artikel untuk tampilan normal
$query_total = "SELECT COUNT(*) as total FROM article";
$result_total = mysqli_query($conn, $query_total);
$total_articles = mysqli_fetch_assoc($result_total)['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Saya</title>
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

        body.dark-theme {
            background-color: var(--bg-dark);
            color: var(--text-dark);
        }

        .dark-theme .navbar,
        .dark-theme .card {
            background-color: #343a40 !important;
            color: var(--text-dark) !important;
            border-color: #495057 !important;
        }

        header {
            background: linear-gradient(45deg, #e63030, #ff6b6b);
            color: white;
        }

        .dark-theme header {
            background: linear-gradient(45deg, #343a40, #495057);
        }

        .article-card {
            transition: transform 0.3s ease;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-radius: 10px;
            overflow: hidden;
            height: 100%;
        }

        .article-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.15);
        }

        .article-img {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }

        .article-excerpt {
            color: #6c757d;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .dark-theme .article-excerpt {
            color: #adb5bd;
        }

        .read-more-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
        }

        .read-more-btn:hover {
            background: #ff6b6b;
            color: white;
        }

        .login-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .login-btn:hover {
            background: #ff6b6b;
            color: white;
        }

        .admin-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .admin-btn:hover {
            background: #20c997;
            color: white;
        }

        .theme-btn {
            border: 2px solid #dee2e6;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        #scrollToTop {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            font-size: 24px;
            cursor: pointer;
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        /* Search Form Styles */
        .search-form {
            max-width: 500px;
            margin: 0 auto;
        }

        .search-form .input-group {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        .search-form input {
            border: none;
            padding: 12px 15px;
        }

        .search-form button {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 12px 20px;
        }

        .search-form button:hover {
            background: #ff6b6b;
        }

        .search-info {
            background: rgba(230, 48, 48, 0.1);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .dark-theme .search-info {
            background: rgba(255, 107, 107, 0.2);
        }

        .search-highlight {
            background: yellow;
            padding: 0 2px;
            border-radius: 2px;
        }

        .dark-theme .search-highlight {
            background: #ffd700;
            color: #212529;
        }

        .no-results {
            text-align: center;
            padding: 50px 0;
        }

        .no-results i {
            font-size: 3rem;
            color: #dee2e6;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .article-img {
                height: 150px;
            }
            
            .search-form {
                max-width: 100%;
            }
        }
    </style>
</head>

<body class="bg-light">
    
    <nav class="navbar navbar-expand-lg navbar-light bg-light sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">BlogKu</a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="#artikel">Artikel</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#tentang">Tentang</a>
                </li>
            </ul>

            <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-3 mt-3 mt-lg-0">
                <?php if ($isLoggedIn): ?>
                    <a href="admin.php" class="admin-btn justify-content-center">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                    <a href="logout.php" class="login-btn justify-content-center">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="login.php" class="login-btn justify-content-center">
                        <i class="bi bi-person-circle"></i> Admin
                    </a>
                <?php endif; ?>
                
                <div class="d-flex gap-2 justify-content-center">
                    <button id="lightThemeBtn" class="theme-btn flex-fill justify-content-center">
                        <i class="bi bi-sun-fill"></i>
                    </button>
                    <button id="darkThemeBtn" class="theme-btn flex-fill justify-content-center">
                        <i class="bi bi-moon-fill"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</nav>

    <header class="text-white text-center py-5">
        <div class="container">
            <h1 class="display-4 fw-bold">BlogKu</h1>
            <p class="lead">Tempat berbagi pengetahuan dan pengalaman</p>
            
            <!-- Search Form di Header -->
            <div class="mt-4">
                <form method="GET" action="index.php" class="search-form">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search_keyword" 
                               placeholder="Cari artikel..."
                               value="<?php echo htmlspecialchars($search_query); ?>"
                               autocomplete="off">
                        <button type="submit" name="search" class="btn">
                            <i class="bi bi-search"></i> Cari
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </header>

    <!-- ARTIKEL -->
    <div class="container mt-5" id="artikel">
        <?php if (isset($_GET['search']) && $search_query): ?>
            <!-- Tampilkan info pencarian -->
            <div class="search-info mb-4">
                <h4 class="mb-2">
                    <i class="bi bi-search me-2"></i>
                    Hasil Pencarian untuk: "<?php echo htmlspecialchars($search_query); ?>"
                </h4>
                <p class="mb-0">
                    Ditemukan: <strong><?php echo count($search_results); ?></strong> artikel
                    <?php if (count($search_results) > 0): ?>
                        | <a href="index.php" class="text-decoration-none">
                            <i class="bi bi-x-circle me-1"></i>Tampilkan semua artikel
                        </a>
                    <?php endif; ?>
                </p>
            </div>
        <?php else: ?>
            <h2 class="mb-4">Artikel Terbaru</h2>
        <?php endif; ?>
        
        <div class="row g-4">
            <?php 
            // Tentukan data yang akan ditampilkan
            if (isset($_GET['search']) && $search_query) {
                $articles = $search_results;
            } else {
                $articles = array();
                while ($row = mysqli_fetch_assoc($result)) {
                    $articles[] = $row;
                }
            }
            
            if (count($articles) > 0): 
                foreach ($articles as $row): 
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card article-card">
                        <?php if ($row['gambar']): ?>
                            <img src="uploads/<?php echo $row['gambar']; ?>" 
                                 class="card-img-top article-img" alt="<?php echo htmlspecialchars($row['judul']); ?>">
                        <?php else: ?>
                            <img src="https://images.unsplash.com/photo-1555066931-4365d14bab8c?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                                 class="card-img-top article-img" alt="Default Image">
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title">
                                <?php 
                                // Highlight keyword jika sedang search
                                if ($search_query) {
                                    $highlighted = preg_replace(
                                        "/($search_query)/i", 
                                        '<span class="search-highlight">$1</span>', 
                                        htmlspecialchars($row['judul'])
                                    );
                                    echo $highlighted;
                                } else {
                                    echo htmlspecialchars($row['judul']);
                                }
                                ?>
                            </h5>
                            <p class="article-excerpt">
                                <?php 
                                $excerpt = strip_tags($row['isi']);
                                // Highlight keyword dalam excerpt jika sedang search
                                if ($search_query) {
                                    $excerpt = preg_replace(
                                        "/($search_query)/i", 
                                        '<span class="search-highlight">$1</span>', 
                                        substr($excerpt, 0, 100)
                                    );
                                    echo $excerpt . (strlen($excerpt) >= 100 ? '...' : '');
                                } else {
                                    echo strlen($excerpt) > 100 ? substr($excerpt, 0, 100) . '...' : $excerpt;
                                }
                                ?>
                            </p>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <small class="text-muted">
                                    <?php echo date('d M Y', strtotime($row['tanggal'])); ?>
                                </small>
                                <a href="#" class="read-more-btn">Baca</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php 
                endforeach; 
            else: 
                // Tampilkan pesan berbeda berdasarkan kondisi
                if (isset($_GET['search']) && $search_query): 
            ?>
                <div class="col-12">
                    <div class="no-results">
                        <i class="bi bi-search"></i>
                        <h4 class="mt-3">Tidak ditemukan artikel</h4>
                        <p class="text-muted">
                            Tidak ada artikel yang cocok dengan kata kunci "<?php echo htmlspecialchars($search_query); ?>"
                        </p>
                        <a href="index.php" class="read-more-btn mt-2">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke semua artikel
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <p class="text-muted">Belum ada artikel. Admin bisa menambahkan artikel baru.</p>
                </div>
            <?php endif; endif; ?>
        </div>
        
        <?php if (!isset($_GET['search'])): ?>
            <!-- Tampilkan info total artikel hanya di halaman utama -->
            <div class="mt-4 pt-4 border-top text-center">
                <p class="text-muted">
                    <i class="bi bi-newspaper me-1"></i>
                    Total artikel: <strong><?php echo $total_articles; ?></strong>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <!-- TENTANG -->
    <div class="container mt-5 py-5" id="tentang">
        <h2 class="mb-4">Tentang Saya</h2>
        
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="foto.jpg" class="rounded-circle mb-3" alt="Foto Profil" width="120" height="120">
                        <h5>Tegar Lintang</h5>
                        <p>Mahasiswa UDINUS - Teknik Informatika</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Informasi</h5>
                        <div class="row">
                            <div class="col-6">
                                <p><strong>Nama:</strong> Tegar Lintang</p>
                                <p><strong>TTL:</strong> Kendal, 14 Desember 2005</p>
                                <p><strong>Email:</strong> tank@student.dinus.ac.id</p>
                            </div>
                            <div class="col-6">
                                <p><strong>Pendidikan:</strong></p>
                                <ul>
                                    <li>UDINUS - TI (2024-sekarang)</li>
                                    <li>SMK N 5 KENDAL - RPL</li>
                                    <li>SMP Negeri 1 Pageruyung</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <button id="scrollToTop" title="Kembali ke atas">
        <i class="bi bi-arrow-up"></i>
    </button>

    <footer class="bg-dark text-white text-center py-4 mt-5">
        <div class="container">
            <p class="mb-0">&copy; 2025 BlogKu - Tegar Lintang Wahyudi</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Theme Switcher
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
            
            // Scroll to Top
            const scrollToTopBtn = document.getElementById('scrollToTop');
            
            window.addEventListener('scroll', function() {
                if (window.pageYOffset > 300) {
                    scrollToTopBtn.style.display = 'flex';
                } else {
                    scrollToTopBtn.style.display = 'none';
                }
            });
            
            scrollToTopBtn.addEventListener('click', function() {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
            
            // Auto focus pada search input jika ada parameter search
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('search')) {
                const searchInput = document.querySelector('input[name="search_keyword"]');
                if (searchInput) {
                    searchInput.focus();
                    // Pilih semua teks di input
                    searchInput.select();
                }
            }
            
            // Instant Search (Opsional)
            const searchInput = document.querySelector('input[name="search_keyword"]');
            if (searchInput) {
                let searchTimeout;
                
                searchInput.addEventListener('input', function() {
                    const keyword = this.value.trim();
                    
                    clearTimeout(searchTimeout);
                    
                    // Jika user menghapus semua teks, langsung reload ke halaman utama
                    if (keyword === '' && urlParams.has('search')) {
                        window.location.href = 'index.php';
                        return;
                    }
                    
                    // Auto search setelah 500ms tanpa mengetik
                    searchTimeout = setTimeout(() => {
                        if (keyword.length >= 2) {
                            // Submit form secara otomatis
                            const searchForm = document.querySelector('.search-form');
                            if (searchForm) {
                                // Tambahkan parameter search
                                if (!urlParams.has('search')) {
                                    const input = document.createElement('input');
                                    input.type = 'hidden';
                                    input.name = 'search';
                                    input.value = '1';
                                    searchForm.appendChild(input);
                                }
                                searchForm.submit();
                            }
                        }
                    }, 500);
                });
                
                // Clear search dengan Escape key
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && searchInput.value) {
                        searchInput.value = '';
                        window.location.href = 'index.php';
                    }
                });
            }
        });
    </script>
</body>
</html>