<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';

$username = $_SESSION['admin_username'];
$msg = '';

// ========== SEARCH FUNCTIONALITY ==========
$search = '';
$search_condition = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $search_condition = "WHERE judul LIKE '%$search%' 
                         OR isi LIKE '%$search%' 
                         OR username LIKE '%$search%'";
}

// Buat folder uploads jika belum ada
if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
}

// ========== TAMBAH ARTIKEL ==========
if (isset($_POST['tambah_artikel'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $isi = mysqli_real_escape_string($conn, $_POST['isi']);
    $tanggal = date('Y-m-d');
    
    // Validasi input
    if (empty($judul) || empty($isi)) {
        $msg = '<div class="alert alert-danger">Judul dan isi artikel harus diisi!</div>';
    } else {
        // Upload gambar
        $gambar = '';
        if (!empty($_FILES['gambar']['name'])) {
            $nama_file = $_FILES['gambar']['name'];
            $tmp_file = $_FILES['gambar']['tmp_name'];
            $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($ext, $allowed)) {
                // Validasi ukuran file (max 2MB)
                $max_size = 2 * 1024 * 1024; // 2MB
                if ($_FILES['gambar']['size'] <= $max_size) {
                    $nama_baru = time() . '_' . uniqid() . '.' . $ext;
                    $upload_path = 'uploads/' . $nama_baru;
                    
                    if (move_uploaded_file($tmp_file, $upload_path)) {
                        $gambar = $nama_baru;
                    } else {
                        $msg = '<div class="alert alert-danger">Gagal mengupload gambar!</div>';
                    }
                } else {
                    $msg = '<div class="alert alert-danger">Ukuran gambar terlalu besar! Maksimal 2MB.</div>';
                }
            } else {
                $msg = '<div class="alert alert-danger">Format gambar tidak didukung! Hanya JPG, PNG, GIF.</div>';
            }
        }
        
        // Jika tidak ada error dari upload
        if (empty($msg) || strpos($msg, 'success') !== false) {
            $sql = "INSERT INTO article (judul, isi, gambar, tanggal, username) 
                    VALUES ('$judul', '$isi', '$gambar', '$tanggal', '$username')";
            
            if (mysqli_query($conn, $sql)) {
                $msg = '<div class="alert alert-success">Artikel berhasil ditambahkan!</div>';
                // Clear form
                $_POST = array();
            } else {
                $msg = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
            }
        }
    }
}

// ========== EDIT ARTIKEL ==========
if (isset($_POST['edit_artikel'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $isi = mysqli_real_escape_string($conn, $_POST['isi']);
    
    // Validasi input
    if (empty($judul) || empty($isi)) {
        $msg = '<div class="alert alert-danger">Judul dan isi artikel harus diisi!</div>';
    } else {
        // Upload gambar baru jika ada
        $gambar = isset($_POST['gambar_lama']) ? $_POST['gambar_lama'] : '';
        if (!empty($_FILES['gambar']['name'])) {
            $nama_file = $_FILES['gambar']['name'];
            $tmp_file = $_FILES['gambar']['tmp_name'];
            $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($ext, $allowed)) {
                $max_size = 2 * 1024 * 1024; // 2MB
                if ($_FILES['gambar']['size'] <= $max_size) {
                    $nama_baru = time() . '_' . uniqid() . '.' . $ext;
                    $upload_path = 'uploads/' . $nama_baru;
                    
                    if (move_uploaded_file($tmp_file, $upload_path)) {
                        // Hapus gambar lama jika ada
                        if (!empty($gambar) && file_exists('uploads/' . $gambar)) {
                            unlink('uploads/' . $gambar);
                        }
                        $gambar = $nama_baru;
                    }
                } else {
                    $msg = '<div class="alert alert-danger">Ukuran gambar terlalu besar! Maksimal 2MB.</div>';
                }
            } else {
                $msg = '<div class="alert alert-danger">Format gambar tidak didukung! Hanya JPG, PNG, GIF.</div>';
            }
        }
        
        // Jika tidak ada error dari upload
        if (empty($msg) || strpos($msg, 'success') !== false) {
            $sql = "UPDATE article SET 
                    judul = '$judul', 
                    isi = '$isi', 
                    gambar = '$gambar' 
                    WHERE id = '$id'";
            
            if (mysqli_query($conn, $sql)) {
                $msg = '<div class="alert alert-success">Artikel berhasil diupdate!</div>';
            } else {
                $msg = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
            }
        }
    }
}

// ========== HAPUS ARTIKEL ==========
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    // Hapus gambar artikel
    $sql = "SELECT gambar FROM article WHERE id = '$id'";
    $hasil = mysqli_query($conn, $sql);
    if ($row = mysqli_fetch_assoc($hasil)) {
        if (!empty($row['gambar']) && file_exists('uploads/' . $row['gambar'])) {
            unlink('uploads/' . $row['gambar']);
        }
    }
    
    $sql = "DELETE FROM article WHERE id = '$id'";
    
    if (mysqli_query($conn, $sql)) {
        $msg = '<div class="alert alert-success">Artikel berhasil dihapus!</div>';
    } else {
        $msg = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
    }
}

// ========== AMBIL DATA ARTIKEL ==========
$sql_artikel = "SELECT * FROM article $search_condition ORDER BY tanggal DESC";
$hasil_artikel = mysqli_query($conn, $sql_artikel);

// Hitung total artikel
$sql_count = "SELECT COUNT(*) as total FROM article $search_condition";
$hasil_count = mysqli_query($conn, $sql_count);
$total_artikel = mysqli_fetch_assoc($hasil_count)['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Artikel - BlogKu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* CSS sama seperti sebelumnya... */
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
        .dark-theme .card,
        .dark-theme .table {
            background-color: #343a40 !important;
            color: var(--text-dark) !important;
            border-color: #495057 !important;
        }

        .dark-theme .navbar-brand,
        .dark-theme .nav-link,
        .dark-theme .card-title,
        .dark-theme .table th,
        .dark-theme .table td {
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

        .theme-btn {
            border: 2px solid #dee2e6;
            padding: 5px 15px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* Table Styles */
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .table th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
            padding: 15px;
        }

        .dark-theme .table th {
            background-color: #495057;
            border-color: #6c757d;
        }

        .table td {
            padding: 15px;
            vertical-align: middle;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(0,0,0,0.02);
        }

        .dark-theme .table-hover tbody tr:hover {
            background-color: rgba(255,255,255,0.05);
        }

        /* Article Image in Table */
        .article-table-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
            border: 2px solid #dee2e6;
        }

        /* Action Buttons */
        .btn-action {
            width: 35px;
            height: 35px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 5px;
            margin: 0 2px;
        }

        /* Excerpt Style */
        .article-excerpt {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-size: 0.9rem;
            color: #6c757d;
        }

        .dark-theme .article-excerpt {
            color: #adb5bd;
        }

        /* Modal Styles */
        .modal-header {
            background: linear-gradient(45deg, var(--primary-color), #ff6b6b);
            color: white;
            border-radius: 10px 10px 0 0;
        }

        .dark-theme .modal-content {
            background-color: #343a40;
            color: var(--text-dark);
        }

        /* Dropdown Styles */
        .btn-transparent {
            background: transparent;
            border: none;
            padding: 5px 10px;
        }

        .btn-transparent:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .dropdown-menu {
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            border-radius: 10px;
            padding: 10px 0;
            min-width: 200px;
        }

        .dark-theme .dropdown-menu {
            background-color: #343a40;
            border: 1px solid #495057;
        }

        .dropdown-item {
            padding: 8px 15px;
            border-radius: 5px;
            margin: 2px 5px;
            font-size: 0.9rem;
        }

        /* Floating Add Button */
        .floating-add-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            border: none;
            box-shadow: 0 5px 15px rgba(230, 48, 48, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            z-index: 1000;
            transition: all 0.3s;
        }

        .floating-add-btn:hover {
            background: #ff6b6b;
            transform: scale(1.1);
            box-shadow: 0 8px 20px rgba(230, 48, 48, 0.5);
        }

        /* Status Badge */
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-published {
            background: #d4edda;
            color: #155724;
        }

        .dark-theme .status-published {
            background: #155724;
            color: #d4edda;
        }

        .status-draft {
            background: #fff3cd;
            color: #856404;
        }

        .dark-theme .status-draft {
            background: #856404;
            color: #fff3cd;
        }

        /* Search Styles */
        .search-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }

        .dark-theme .search-container {
            background: #343a40;
            border-color: #495057;
        }

        .search-box .input-group {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        .search-box input {
            border: none;
            padding: 12px 15px;
            font-size: 1rem;
        }

        .dark-theme .search-box input {
            background: #495057;
            color: white;
        }

        .search-box input:focus {
            box-shadow: none;
            border-color: var(--primary-color);
        }

        .search-stats {
            background: rgba(230, 48, 48, 0.1);
            border-radius: 8px;
            padding: 12px 15px;
            margin-top: 15px;
            border-left: 4px solid var(--primary-color);
        }

        .dark-theme .search-stats {
            background: rgba(255, 107, 107, 0.2);
        }

        /* Highlight search results */
        .highlight {
            background-color: #ffec99;
            padding: 0 2px;
            border-radius: 3px;
            font-weight: bold;
        }

        .dark-theme .highlight {
            background-color: #856404;
            color: #ffec99;
        }

        /* No results message */
        .no-results {
            text-align: center;
            padding: 50px 0;
        }

        .no-results i {
            font-size: 3rem;
            color: #dee2e6;
            margin-bottom: 15px;
        }

        .dark-theme .no-results i {
            color: #495057;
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
                        <a class="nav-link" href="admin.php">Dasboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="artikel.php">Artikel</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="gallery.php">Gallery</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-3">
                    <!-- User Profile Dropdown -->
                    <?php
                    $sql_user = "SELECT * FROM user WHERE username = '$username'";
                    $hasil_user = mysqli_query($conn, $sql_user);
                    $user_data = mysqli_fetch_assoc($hasil_user);
                    ?>
                    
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
            <h1 class="display-5 fw-bold">Kelola Artikel</h1>
            <p class="lead">Kelola artikel blog Anda dengan mudah</p>
        </div>
    </header>

    <div class="container mt-4">
        <?php echo $msg; ?>
        

        <!-- Search Box -->
        <div class="search-container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <form method="GET" action="" class="search-box">
                        <div class="input-group">
                            <input type="text" class="form-control" 
                                   name="search" 
                                   placeholder="Cari artikel berdasarkan judul, isi, atau penulis..."
                                   value="<?php echo htmlspecialchars($search); ?>"
                                   autocomplete="off">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Cari
                            </button>
                        </div>
                    </form>
                </div>
                <div class="col-md-4">
                    <div class="d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addArticleModal">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Artikel
                        </button>
                        <a href="artikel.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-clockwise"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($search)): ?>
            <div class="search-stats mt-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <i class="bi bi-info-circle me-2"></i>
                        <span><?php echo $total_artikel; ?></span> artikel ditemukan untuk: 
                        "<strong><?php echo htmlspecialchars($search); ?></strong>"
                    </div>
                    <a href="artikel.php" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-x-circle me-1"></i> Hapus Pencarian
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Articles Table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-newspaper me-2"></i>
                    Daftar Artikel
                    <span class="badge bg-primary ms-2"><?php echo $total_artikel; ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($hasil_artikel) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover" id="articlesTable">
                            <thead>
                                <tr>
                                    <th width="50">No</th>
                                    <th width="80">Gambar</th>
                                    <th>Judul Artikel</th>
                                    <th width="150">Tanggal</th>
                                    <th width="120">Penulis</th>
                                    <th width="180" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="articlesTableBody">
                                <?php 
                                $no = 1;
                                while ($artikel = mysqli_fetch_assoc($hasil_artikel)): 
                                    // Highlight search term jika ada
                                    $highlighted_title = htmlspecialchars($artikel['judul']);
                                    $highlighted_content = strip_tags(substr($artikel['isi'], 0, 100));
                                    
                                    if (!empty($search)) {
                                        $highlighted_title = preg_replace(
                                            "/($search)/i", 
                                            '<span class="highlight">$1</span>', 
                                            $highlighted_title
                                        );
                                        $highlighted_content = preg_replace(
                                            "/($search)/i", 
                                            '<span class="highlight">$1</span>', 
                                            $highlighted_content
                                        );
                                    }
                                ?>
                                    <tr>
                                        <td class="text-center"><?php echo $no++; ?></td>
                                        <td>
                                            <?php if (!empty($artikel['gambar'])): ?>
                                                <img src="uploads/<?php echo $artikel['gambar']; ?>" 
                                                     class="article-table-img" 
                                                     alt="Gambar Artikel">
                                            <?php else: ?>
                                                <div class="article-table-img bg-light d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div>
                                                <strong class="d-block article-title"><?php echo $highlighted_title; ?></strong>
                                                <small class="article-excerpt article-content">
                                                    <?php echo $highlighted_content; ?>...
                                                </small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark article-date">
                                                <?php echo date('d M Y', strtotime($artikel['tanggal'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-info article-author">
                                                <i class="bi bi-person me-1"></i>
                                                <?php echo htmlspecialchars($artikel['username']); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <button class="btn btn-action btn-warning" 
                                                    onclick="editArticle(<?php echo $artikel['id']; ?>)" 
                                                    title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <a href="artikel.php?hapus=<?php echo $artikel['id']; ?>" 
                                               class="btn btn-action btn-danger" 
                                               onclick="return confirm('Yakin ingin menghapus artikel ini?')"
                                               title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                            
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <?php if (!empty($search)): ?>
                            <div class="no-results">
                                <i class="bi bi-search"></i>
                                <h4 class="mt-3">Tidak ditemukan artikel</h4>
                                <p class="text-muted">
                                    Tidak ada artikel yang cocok dengan kata kunci 
                                    "<strong><?php echo htmlspecialchars($search); ?></strong>"
                                </p>
                                <a href="artikel.php" class="btn btn-primary mt-3">
                                    <i class="bi bi-arrow-left me-1"></i> Lihat Semua Artikel
                                </a>
                            </div>
                        <?php else: ?>
                            <i class="bi bi-newspaper display-1 text-muted mb-3"></i>
                            <h4 class="mb-2">Belum ada artikel</h4>
                            <p class="text-muted mb-4">Mulai tambah artikel pertama Anda</p>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addArticleModal">
                                <i class="bi bi-plus-circle me-1"></i> Tambah Artikel Pertama
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Floating Add Button -->
    <button class="floating-add-btn" data-bs-toggle="modal" data-bs-target="#addArticleModal">
        <i class="bi bi-plus-lg"></i>
    </button>

    <!-- FOOTER -->
    <footer class="bg-dark text-white text-center py-3 mt-5">
        <div class="container">
            <p class="mb-0">&copy; 2025 BlogKu - Artikel Management</p>
        </div>
    </footer>

    <!-- MODAL TAMBAH/EDIT ARTIKEL -->
    <div class="modal fade" id="addArticleModal" tabindex="-1" aria-labelledby="addArticleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addArticleModalLabel">
                        <i class="bi bi-plus-circle me-2"></i>Tambah Artikel Baru
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="editArticleId">
                        <input type="hidden" name="gambar_lama" id="gambarLama">
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Judul Artikel <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="judul" id="judul" 
                                           placeholder="Masukkan judul artikel" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Isi Artikel <span class="text-danger">*</span></label>
                                    <textarea class="form-control" name="isi" id="isi" rows="8" 
                                              placeholder="Tulis isi artikel di sini..." required></textarea>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Gambar Artikel</label>
                                    <input type="file" class="form-control" name="gambar" id="gambar" accept="image/*">
                                    
                                    <div class="form-text">
                                        <i class="bi bi-info-circle me-1"></i>
                                        Format: JPG, PNG, GIF (max 2MB)
                                    </div>
                                    
                                    <div class="mt-2" id="gambarPreviewContainer">
                                        <!-- Gambar preview akan muncul di sini -->
                                    </div>
                                </div>
                                
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6><i class="bi bi-info-circle me-2"></i>Informasi</h6>
                                        <p class="small mb-1">
                                            <strong>Penulis:</strong> <?php echo $username; ?>
                                        </p>
                                        <p class="small mb-1">
                                            <strong>Tanggal:</strong> <span id="articleDate"><?php echo date('d F Y'); ?></span>
                                        </p>
                                        <p class="small mb-0">
                                            <strong>Status:</strong> 
                                            <span class="badge bg-success">Akan Dipublikasikan</span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle me-1"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-primary" id="submitBtn" name="tambah_artikel">
                            <i class="bi bi-check-circle me-1"></i> Simpan Artikel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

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
            
            // Reset modal form ketika ditutup
            const addArticleModal = document.getElementById('addArticleModal');
            addArticleModal.addEventListener('hidden.bs.modal', function() {
                resetForm();
            });
            
            // Image preview
            const gambarInput = document.getElementById('gambar');
            if (gambarInput) {
                gambarInput.addEventListener('change', function(e) {
                    previewImage(this);
                });
            }
            
            // Auto-hide alert setelah 5 detik
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
        
        // Function to reset form
        function resetForm() {
            document.getElementById('judul').value = '';
            document.getElementById('isi').value = '';
            document.getElementById('editArticleId').value = '';
            document.getElementById('gambarLama').value = '';
            document.getElementById('gambar').value = '';
            document.getElementById('gambarPreviewContainer').innerHTML = '';
            document.getElementById('submitBtn').innerHTML = '<i class="bi bi-check-circle me-1"></i> Simpan Artikel';
            document.getElementById('submitBtn').name = 'tambah_artikel';
            document.getElementById('addArticleModalLabel').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Tambah Artikel Baru';
        }
        
        // Function to preview image
        function previewImage(input) {
            const previewContainer = document.getElementById('gambarPreviewContainer');
            
            if (input.files && input.files[0]) {
                // Validasi ukuran file (2MB)
                const maxSize = 2 * 1024 * 1024; // 2MB
                if (input.files[0].size > maxSize) {
                    alert('Ukuran gambar terlalu besar! Maksimal 2MB.');
                    input.value = '';
                    previewContainer.innerHTML = '';
                    return;
                }
                
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewContainer.innerHTML = `
                        <div class="mt-2">
                            <img src="${e.target.result}" class="img-thumbnail" width="150">
                            <p class="small text-success mt-1 mb-0">
                                <i class="bi bi-check-circle me-1"></i>Preview gambar baru
                            </p>
                        </div>
                    `;
                }
                
                reader.readAsDataURL(input.files[0]);
            } else {
                previewContainer.innerHTML = '';
            }
        }
        
        // Function to edit article
        function editArticle(id) {
            // Show loading
            const modal = new bootstrap.Modal(document.getElementById('addArticleModal'));
            
            // Fetch article data
            fetch(`get_article.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('editArticleId').value = data.id;
                        document.getElementById('judul').value = data.judul;
                        document.getElementById('isi').value = data.isi;
                        document.getElementById('gambarLama').value = data.gambar;
                        document.getElementById('submitBtn').innerHTML = '<i class="bi bi-check-circle me-1"></i> Update Artikel';
                        document.getElementById('submitBtn').name = 'edit_artikel';
                        document.getElementById('addArticleModalLabel').innerHTML = '<i class="bi bi-pencil me-2"></i>Edit Artikel';
                        
                        // Show current image if exists
                        const previewContainer = document.getElementById('gambarPreviewContainer');
                        if (data.gambar) {
                            previewContainer.innerHTML = `
                                <div class="mt-2">
                                    <img src="uploads/${data.gambar}" class="img-thumbnail" width="150">
                                    <p class="small text-muted mt-1 mb-0">
                                        <i class="bi bi-info-circle me-1"></i>Gambar saat ini
                                    </p>
                                </div>
                            `;
                        }
                        
                        modal.show();
                    } else {
                        alert('Gagal memuat data artikel: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Gagal memuat data artikel');
                });
        }
        
        // Function to preview article
        function previewArticle(id) {
            window.open(`preview_article.php?id=${id}`, '_blank');
        }
        
        // Function to copy link
        function copyLink(id) {
            const link = `${window.location.origin}/article.php?id=${id}`;
            navigator.clipboard.writeText(link)
                .then(() => {
                    alert('Link artikel berhasil disalin ke clipboard!');
                })
                .catch(err => {
                    console.error('Gagal menyalin link:', err);
                });
        }
        
        // Quick search dengan Enter key
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    this.closest('form').submit();
                }
            });
        }
    </script>
</body>
</html>