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
    $search_condition = "WHERE title LIKE '%$search%' 
                         OR description LIKE '%$search%' 
                         OR category LIKE '%$search%'
                         OR username LIKE '%$search%'";
}

// Buat folder gallery jika belum ada
if (!file_exists('gallery_uploads')) {
    mkdir('gallery_uploads', 0777, true);
}

// ========== HAPUS GALLERY ==========
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    
    // Ambil nama file
    $sql_select = "SELECT image FROM gallery WHERE id = $id";
    $hasil = mysqli_query($conn, $sql_select);
    if ($row = mysqli_fetch_assoc($hasil)) {
        if (!empty($row['image']) && file_exists('gallery_uploads/' . $row['image'])) {
            unlink('gallery_uploads/' . $row['image']);
        }
    }
    
    // Hapus dari database
    $hapus = "DELETE FROM gallery WHERE id = $id";
    if (mysqli_query($conn, $hapus)) {
        $msg = '<div class="alert alert-success">Gallery berhasil dihapus!</div>';
    } else {
        $msg = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
    }
}

// ========== UPDATE GALLERY ==========
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Validasi input
    if (empty($judul) || empty($kategori)) {
        $msg = '<div class="alert alert-danger">Judul dan kategori harus diisi!</div>';
    } else {
        // Upload gambar baru
        $gambar = isset($_POST['gambar_lama']) ? $_POST['gambar_lama'] : '';
        if (!empty($_FILES['gambar']['name'])) {
            $nama_file = $_FILES['gambar']['name'];
            $tmp_file = $_FILES['gambar']['tmp_name'];
            $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($ext, $allowed)) {
                // Validasi ukuran file (max 5MB)
                $max_size = 5 * 1024 * 1024; // 5MB
                if ($_FILES['gambar']['size'] <= $max_size) {
                    $nama_baru = time() . '_' . uniqid() . '.' . $ext;
                    if (move_uploaded_file($tmp_file, 'gallery_uploads/' . $nama_baru)) {
                        // Hapus gambar lama
                        if (!empty($gambar) && file_exists('gallery_uploads/' . $gambar)) {
                            unlink('gallery_uploads/' . $gambar);
                        }
                        $gambar = $nama_baru;
                    } else {
                        $msg = '<div class="alert alert-danger">Gagal mengupload gambar!</div>';
                    }
                } else {
                    $msg = '<div class="alert alert-danger">Ukuran gambar terlalu besar! Maksimal 5MB.</div>';
                }
            } else {
                $msg = '<div class="alert alert-danger">Format gambar tidak didukung! Hanya JPG, PNG, GIF.</div>';
            }
        }
        
        // Jika tidak ada error dari upload
        if (empty($msg) || strpos($msg, 'success') !== false) {
            $update = "UPDATE gallery SET 
                      title = '$judul', 
                      description = '$deskripsi', 
                      image = '$gambar', 
                      category = '$kategori', 
                      status = '$status' 
                      WHERE id = $id";
            
            if (mysqli_query($conn, $update)) {
                $msg = '<div class="alert alert-success">Gallery berhasil diupdate!</div>';
            } else {
                $msg = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
            }
        }
    }
}

// ========== TAMBAH GALLERY ==========
if (isset($_POST['tambah'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Validasi input
    if (empty($judul) || empty($kategori)) {
        $msg = '<div class="alert alert-danger">Judul dan kategori harus diisi!</div>';
    } elseif (empty($_FILES['gambar']['name'])) {
        $msg = '<div class="alert alert-danger">Gambar harus diupload!</div>';
    } else {
        // Upload gambar
        $gambar = '';
        $nama_file = $_FILES['gambar']['name'];
        $tmp_file = $_FILES['gambar']['tmp_name'];
        $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($ext, $allowed)) {
            // Validasi ukuran file (max 5MB)
            $max_size = 5 * 1024 * 1024; // 5MB
            if ($_FILES['gambar']['size'] <= $max_size) {
                $nama_baru = time() . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($tmp_file, 'gallery_uploads/' . $nama_baru)) {
                    $gambar = $nama_baru;
                } else {
                    $msg = '<div class="alert alert-danger">Gagal mengupload gambar!</div>';
                }
            } else {
                $msg = '<div class="alert alert-danger">Ukuran gambar terlalu besar! Maksimal 5MB.</div>';
            }
        } else {
            $msg = '<div class="alert alert-danger">Format gambar tidak didukung! Hanya JPG, PNG, GIF.</div>';
        }
        
        // Jika upload berhasil
        if (!empty($gambar)) {
            $tambah = "INSERT INTO gallery (title, description, image, category, username, status) 
                      VALUES ('$judul', '$deskripsi', '$gambar', '$kategori', '$username', '$status')";
            
            if (mysqli_query($conn, $tambah)) {
                $msg = '<div class="alert alert-success">Gallery berhasil ditambahkan!</div>';
                // Clear form
                $_POST = array();
            } else {
                $msg = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
            }
        }
    }
}

// ========== AMBIL DATA GALLERY ==========
$sql = "SELECT * FROM gallery $search_condition ORDER BY upload_date DESC";
$hasil_gallery = mysqli_query($conn, $sql);
$total_gallery_display = mysqli_num_rows($hasil_gallery);

// Hitung total sesuai pencarian
$sql_total = "SELECT COUNT(*) as total FROM gallery $search_condition";
$sql_aktif = "SELECT COUNT(*) as total FROM gallery WHERE status = 'active'";
if (!empty($search_condition)) {
    $sql_aktif = "SELECT COUNT(*) as total FROM gallery WHERE status = 'active' $search_condition";
}

$hasil_total = mysqli_query($conn, $sql_total);
$total_gallery_count = mysqli_fetch_assoc($hasil_total)['total'];

$hasil_aktif = mysqli_query($conn, $sql_aktif);
$total_aktif = mysqli_fetch_assoc($hasil_aktif)['total'];

$kategori_list = ['Nature', 'City', 'Technology', 'Art', 'People', 'Travel', 'Food', 'Other'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Gallery - BlogKu</title>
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

        /* Gallery Image in Table */
        .gallery-table-img {
            width: 80px;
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

        /* Description Style */
        .gallery-description {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-size: 0.9rem;
            color: #6c757d;
        }

        .dark-theme .gallery-description {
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

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .dark-theme .status-active {
            background: #155724;
            color: #d4edda;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .dark-theme .status-inactive {
            background: #721c24;
            color: #f8d7da;
        }

        /* Category Badge */
        .category-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            background: #e7f1ff;
            color: #0d6efd;
        }

        .dark-theme .category-badge {
            background: #0d6efd;
            color: #e7f1ff;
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
                        <a class="nav-link" href="admin.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="artikel.php">Artikel</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="gallery.php">Gallery</a>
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
            <h1 class="display-5 fw-bold">Kelola Gallery</h1>
            <p class="lead">Kelola gallery foto Anda dengan mudah</p>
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
                                   placeholder="Cari gallery berdasarkan judul, deskripsi, atau kategori..."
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
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addGalleryModal">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Gallery
                        </button>
                        <a href="gallery.php" class="btn btn-outline-secondary btn-sm">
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
                        <span><?php echo $total_gallery_count; ?></span> gallery ditemukan untuk: 
                        "<strong><?php echo htmlspecialchars($search); ?></strong>"
                    </div>
                    <a href="gallery.php" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-x-circle me-1"></i> Hapus Pencarian
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Gallery Table -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-images me-2"></i>
                    Daftar Gallery
                    <span class="badge bg-primary ms-2"><?php echo $total_gallery_count; ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($hasil_gallery) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="50">No</th>
                                    <th width="100">Gambar</th>
                                    <th>Judul Gallery</th>
                                    <th width="120">Kategori</th>
                                    <th width="100">Status</th>
                                    <th width="150">Tanggal</th>
                                    <th width="180" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="galleryTableBody">
                                <?php 
                                $no = 1;
                                while ($row = mysqli_fetch_assoc($hasil_gallery)): 
                                    // Highlight search term jika ada
                                    $highlighted_title = htmlspecialchars($row['title']);
                                    $highlighted_desc = htmlspecialchars(substr($row['description'], 0, 100));
                                    
                                    if (!empty($search)) {
                                        $highlighted_title = preg_replace(
                                            "/($search)/i", 
                                            '<span class="highlight">$1</span>', 
                                            $highlighted_title
                                        );
                                        $highlighted_desc = preg_replace(
                                            "/($search)/i", 
                                            '<span class="highlight">$1</span>', 
                                            $highlighted_desc
                                        );
                                    }
                                ?>
                                    <tr>
                                        <td class="text-center"><?php echo $no++; ?></td>
                                        <td>
                                            <?php if (!empty($row['image'])): ?>
                                                <img src="gallery_uploads/<?php echo $row['image']; ?>" 
                                                     class="gallery-table-img" 
                                                     alt="<?php echo htmlspecialchars($row['title']); ?>"
                                                     onclick="viewImage('gallery_uploads/<?php echo $row['image']; ?>', '<?php echo htmlspecialchars($row['title']); ?>')"
                                                     style="cursor: pointer;">
                                            <?php else: ?>
                                                <div class="gallery-table-img bg-light d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div>
                                                <strong class="d-block"><?php echo $highlighted_title; ?></strong>
                                                <small class="gallery-description">
                                                    <?php echo $highlighted_desc; ?>...
                                                </small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="category-badge">
                                                <?php echo $row['category']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($row['status'] == 'active'): ?>
                                                <span class="status-badge status-active">
                                                    <i class="bi bi-check-circle me-1"></i> Aktif
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge status-inactive">
                                                    <i class="bi bi-x-circle me-1"></i> Nonaktif
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo date('d M Y', strtotime($row['upload_date'])); ?>
                                            </small>
                                        </td>
                                        <td class="text-center">
                                            <button class="btn btn-action btn-warning" 
                                                    onclick="editGallery(<?php echo $row['id']; ?>)" 
                                                    title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <a href="gallery.php?hapus=<?php echo $row['id']; ?>" 
                                               class="btn btn-action btn-danger" 
                                               onclick="return confirm('Yakin ingin menghapus gallery ini?')"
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
                                <h4 class="mt-3">Tidak ditemukan gallery</h4>
                                <p class="text-muted">
                                    Tidak ada gallery yang cocok dengan kata kunci 
                                    "<strong><?php echo htmlspecialchars($search); ?></strong>"
                                </p>
                                <a href="gallery.php" class="btn btn-primary mt-3">
                                    <i class="bi bi-arrow-left me-1"></i> Lihat Semua Gallery
                                </a>
                            </div>
                        <?php else: ?>
                            <i class="bi bi-images display-1 text-muted mb-3"></i>
                            <h4 class="mb-2">Belum ada gallery</h4>
                            <p class="text-muted mb-4">Mulai tambah gallery pertama Anda</p>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGalleryModal">
                                <i class="bi bi-plus-circle me-1"></i> Tambah Gallery Pertama
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Floating Add Button -->
    <button class="floating-add-btn" data-bs-toggle="modal" data-bs-target="#addGalleryModal">
        <i class="bi bi-plus-lg"></i>
    </button>

    <!-- FOOTER -->
    <footer class="bg-dark text-white text-center py-3 mt-5">
        <div class="container">
            <p class="mb-0">&copy; 2025 BlogKu - Gallery Management</p>
        </div>
    </footer>

    <!-- MODAL TAMBAH/EDIT GALLERY -->
    <div class="modal fade" id="addGalleryModal" tabindex="-1" aria-labelledby="addGalleryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addGalleryModalLabel">
                        <i class="bi bi-plus-circle me-2"></i>Tambah Gallery Baru
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" enctype="multipart/form-data" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="editGalleryId">
                        <input type="hidden" name="gambar_lama" id="gambarLamaGallery">
                        
                        <div class="mb-3">
                            <label class="form-label">Judul Gallery <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="judul" id="judulGallery" 
                                   placeholder="Masukkan judul gallery" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea class="form-control" name="deskripsi" id="deskripsiGallery" 
                                      rows="3" placeholder="Deskripsi gallery"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kategori <span class="text-danger">*</span></label>
                                    <select class="form-select" name="kategori" id="kategoriGallery" required>
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach ($kategori_list as $kat): ?>
                                            <option value="<?php echo $kat; ?>"><?php echo $kat; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-select" name="status" id="statusGallery" required>
                                        <option value="active">Aktif</option>
                                        <option value="inactive">Tidak Aktif</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Gambar <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" name="gambar" id="gambarGallery" 
                                   accept="image/*" required>
                            
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i>
                                Format: JPG, PNG, GIF (max 5MB)
                            </div>
                            
                            <div class="mt-2" id="gambarPreviewContainerGallery">
                                <!-- Gambar preview akan muncul di sini -->
                            </div>
                        </div>
                        
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6><i class="bi bi-info-circle me-2"></i>Informasi</h6>
                                <p class="small mb-1">
                                    <strong>Upload oleh:</strong> <?php echo $username; ?>
                                </p>
                                <p class="small mb-1">
                                    <strong>Tanggal:</strong> <?php echo date('d F Y'); ?>
                                </p>
                                <p class="small mb-0">
                                    <strong>ID:</strong> <span id="galleryIdInfo">Auto Generate</span>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle me-1"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-primary" id="submitBtnGallery" name="tambah">
                            <i class="bi bi-check-circle me-1"></i> Simpan Gallery
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL PREVIEW GAMBAR -->
    <div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imagePreviewTitle">Preview Gambar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <img src="" id="previewImage" class="img-fluid" alt="Preview">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Tutup
                    </button>
                    <a href="#" id="downloadImage" class="btn btn-primary" download>
                        <i class="bi bi-download me-1"></i> Download
                    </a>
                </div>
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
            const addGalleryModal = document.getElementById('addGalleryModal');
            addGalleryModal.addEventListener('hidden.bs.modal', function() {
                resetGalleryForm();
            });
            
            // Image preview
            const gambarInput = document.getElementById('gambarGallery');
            if (gambarInput) {
                gambarInput.addEventListener('change', function(e) {
                    previewGalleryImage(this);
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
        
        // Function to reset gallery form
        function resetGalleryForm() {
            document.getElementById('judulGallery').value = '';
            document.getElementById('deskripsiGallery').value = '';
            document.getElementById('kategoriGallery').value = '';
            document.getElementById('statusGallery').value = 'active';
            document.getElementById('editGalleryId').value = '';
            document.getElementById('gambarLamaGallery').value = '';
            document.getElementById('gambarGallery').value = '';
            document.getElementById('gambarPreviewContainerGallery').innerHTML = '';
            document.getElementById('submitBtnGallery').innerHTML = '<i class="bi bi-check-circle me-1"></i> Simpan Gallery';
            document.getElementById('submitBtnGallery').name = 'tambah';
            document.getElementById('addGalleryModalLabel').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Tambah Gallery Baru';
            document.getElementById('galleryIdInfo').textContent = 'Auto Generate';
        }
        
        // Function to preview gallery image
        function previewGalleryImage(input) {
            const previewContainer = document.getElementById('gambarPreviewContainerGallery');
            
            if (input.files && input.files[0]) {
                // Validasi ukuran file (5MB)
                const maxSize = 5 * 1024 * 1024; // 5MB
                if (input.files[0].size > maxSize) {
                    alert('Ukuran gambar terlalu besar! Maksimal 5MB.');
                    input.value = '';
                    previewContainer.innerHTML = '';
                    return;
                }
                
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewContainer.innerHTML = `
                        <div class="mt-2">
                            <img src="${e.target.result}" class="img-thumbnail" width="200">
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
        
        // Function to edit gallery
        function editGallery(id) {
            // Fetch gallery data
            fetch(`get_gallery.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('editGalleryId').value = data.id;
                        document.getElementById('judulGallery').value = data.title;
                        document.getElementById('deskripsiGallery').value = data.description;
                        document.getElementById('kategoriGallery').value = data.category;
                        document.getElementById('statusGallery').value = data.status;
                        document.getElementById('gambarLamaGallery').value = data.image;
                        document.getElementById('submitBtnGallery').innerHTML = '<i class="bi bi-check-circle me-1"></i> Update Gallery';
                        document.getElementById('submitBtnGallery').name = 'update';
                        document.getElementById('addGalleryModalLabel').innerHTML = '<i class="bi bi-pencil me-2"></i>Edit Gallery';
                        document.getElementById('galleryIdInfo').textContent = 'ID: ' + data.id;
                        
                        // Show current image if exists
                        const previewContainer = document.getElementById('gambarPreviewContainerGallery');
                        if (data.image) {
                            previewContainer.innerHTML = `
                                <div class="mt-2">
                                    <img src="gallery_uploads/${data.image}" class="img-thumbnail" width="200">
                                    <p class="small text-muted mt-1 mb-0">
                                        <i class="bi bi-info-circle me-1"></i>Gambar saat ini
                                    </p>
                                </div>
                            `;
                        }
                        
                        // Remove required attribute for edit
                        document.getElementById('gambarGallery').removeAttribute('required');
                        
                        // Show modal
                        const modal = new bootstrap.Modal(document.getElementById('addGalleryModal'));
                        modal.show();
                    } else {
                        alert('Gagal memuat data gallery: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Gagal memuat data gallery');
                });
        }
        
        // Function to view image in modal
        function viewImage(imageUrl, title = '') {
            const previewModal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));
            const previewImage = document.getElementById('previewImage');
            const downloadLink = document.getElementById('downloadImage');
            const modalTitle = document.getElementById('imagePreviewTitle');
            
            previewImage.src = imageUrl;
            downloadLink.href = imageUrl;
            downloadLink.download = title || 'gallery_image.jpg';
            modalTitle.textContent = title ? `Preview: ${title}` : 'Preview Gambar';
            
            previewModal.show();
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