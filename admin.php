<?php
session_start();

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';

if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
}

$admin_username = $_SESSION['admin_username'];
$message = '';

// Tambah Artikel
if (isset($_POST['tambah_artikel'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $isi = mysqli_real_escape_string($conn, $_POST['isi']);
    $tanggal = date('Y-m-d');
    
    // Upload gambar
    $gambar = '';
    if ($_FILES['gambar']['name']) {
        $gambar_name = $_FILES['gambar']['name'];
        $gambar_tmp = $_FILES['gambar']['tmp_name'];
        $gambar_ext = strtolower(pathinfo($gambar_name, PATHINFO_EXTENSION));
        $allowed_ext = array('jpg', 'jpeg', 'png', 'gif');
        
        if (in_array($gambar_ext, $allowed_ext)) {
            $gambar_new_name = time() . '_' . uniqid() . '.' . $gambar_ext;
            $upload_path = 'uploads/' . $gambar_new_name;
            
            if (move_uploaded_file($gambar_tmp, $upload_path)) {
                $gambar = $gambar_new_name;
            }
        }
    }
    
    $query = "INSERT INTO article (judul, isi, gambar, tanggal, username) 
              VALUES ('$judul', '$isi', '$gambar', '$tanggal', '$admin_username')";
    
    if (mysqli_query($conn, $query)) {
        $message = '<div class="alert alert-success">Artikel berhasil ditambahkan!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
    }
}

// Edit Artikel
if (isset($_POST['edit_artikel'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $isi = mysqli_real_escape_string($conn, $_POST['isi']);
    
    // Upload gambar baru jika ada
    $gambar = $_POST['gambar_lama'];
    if ($_FILES['gambar']['name']) {
        $gambar_name = $_FILES['gambar']['name'];
        $gambar_tmp = $_FILES['gambar']['tmp_name'];
        $gambar_ext = strtolower(pathinfo($gambar_name, PATHINFO_EXTENSION));
        $allowed_ext = array('jpg', 'jpeg', 'png', 'gif');
        
        if (in_array($gambar_ext, $allowed_ext)) {
            $gambar_new_name = time() . '_' . uniqid() . '.' . $gambar_ext;
            $upload_path = 'uploads/' . $gambar_new_name;
            
            if (move_uploaded_file($gambar_tmp, $upload_path)) {
                // Hapus gambar lama
                if ($gambar && file_exists('uploads/' . $gambar)) {
                    unlink('uploads/' . $gambar);
                }
                $gambar = $gambar_new_name;
            }
        }
    }
    
    $query = "UPDATE article SET 
              judul = '$judul', 
              isi = '$isi', 
              gambar = '$gambar' 
              WHERE id = '$id'";
    
    if (mysqli_query($conn, $query)) {
        $message = '<div class="alert alert-success">Artikel berhasil diupdate!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
    }
}

// Hapus Artikel
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    // Hapus gambar
    $query_gambar = "SELECT gambar FROM article WHERE id = '$id'";
    $result_gambar = mysqli_query($conn, $query_gambar);
    $row = mysqli_fetch_assoc($result_gambar);
    
    if ($row['gambar'] && file_exists('uploads/' . $row['gambar'])) {
        unlink('uploads/' . $row['gambar']);
    }
    
    $query = "DELETE FROM article WHERE id = '$id'";
    
    if (mysqli_query($conn, $query)) {
        $message = '<div class="alert alert-success">Artikel berhasil dihapus!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error: ' . mysqli_error($conn) . '</div>';
    }
}

// Ambil data artikel untuk ditampilkan
$query_artikel = "SELECT * FROM article ORDER BY tanggal DESC";
$result_artikel = mysqli_query($conn, $query_artikel);

// Ambil data artikel untuk edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = mysqli_real_escape_string($conn, $_GET['edit']);
    $query_edit = "SELECT * FROM article WHERE id = '$id'";
    $result_edit = mysqli_query($conn, $query_edit);
    $edit_data = mysqli_fetch_assoc($result_edit);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CRUD Artikel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            background: #343a40;
            color: white;
            padding-top: 20px;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        
        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            display: block;
            border-bottom: 1px solid #495057;
        }
        
        .sidebar a:hover {
            background: #495057;
        }
        
        .sidebar a.active {
            background: #0d6efd;
        }
        
        .card {
            border: none;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .btn-action {
            padding: 5px 10px;
            margin: 0 5px;
            font-size: 12px;
        }
        
        .table th {
            background: #f8f9fa;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="text-center mb-4">
            <h4>Admin Panel</h4>
            <small>Selamat datang, <?php echo htmlspecialchars($admin_username); ?></small>
        </div>
        
        <a href="admin.php" class="active">
            <i class="bi bi-newspaper me-2"></i> Kelola Artikel
        </a>
        <a href="index.php" class="mt-5">
            <i class="bi bi-house me-2"></i> Kembali ke Blog
        </a>
        <a href="logout.php">
            <i class="bi bi-box-arrow-right me-2"></i> Logout
        </a>
    </div>
    
    <div class="main-content">
        <h2 class="mb-4">Kelola Artikel</h2>
        
        <?php echo $message; ?>
        
        <!-- Form Tambah/Edit Artikel -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <?php echo $edit_data ? 'Edit Artikel' : 'Tambah Artikel Baru'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                        <input type="hidden" name="gambar_lama" value="<?php echo $edit_data['gambar']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Judul Artikel</label>
                        <input type="text" class="form-control" name="judul" 
                               value="<?php echo $edit_data ? htmlspecialchars($edit_data['judul']) : ''; ?>" 
                               required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Isi Artikel</label>
                        <textarea class="form-control" name="isi" rows="5" required><?php echo $edit_data ? htmlspecialchars($edit_data['isi']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Gambar</label>
                        <input type="file" class="form-control" name="gambar" accept="image/*">
                        <?php if ($edit_data && $edit_data['gambar']): ?>
                            <small class="text-muted">Kosongkan jika tidak ingin mengganti gambar</small>
                            <div class="mt-2">
                                <img src="uploads/<?php echo $edit_data['gambar']; ?>" width="100">
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <?php if ($edit_data): ?>
                            <button type="submit" name="edit_artikel" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i> Update Artikel
                            </button>
                            <a href="admin.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle me-1"></i> Batal
                            </a>
                        <?php else: ?>
                            <button type="submit" name="tambah_artikel" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i> Tambah Artikel
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Daftar Artikel -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Daftar Artikel</h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($result_artikel) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Gambar</th>
                                    <th>Judul</th>
                                    <th>Tanggal</th>
                                    <th>Penulis</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($result_artikel)): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td>
                                            <?php if ($row['gambar']): ?>
                                                <img src="uploads/<?php echo $row['gambar']; ?>" width="50" height="50" style="object-fit: cover;">
                                            <?php else: ?>
                                                <span class="text-muted">Tidak ada gambar</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['judul']); ?></strong><br>
                                            <small class="text-muted">
                                                <?php echo substr(strip_tags($row['isi']), 0, 100) . '...'; ?>
                                            </small>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                                        <td>
                                            <a href="admin.php?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="bi bi-pencil"></i> Edit
                                            </a>
                                            <a href="admin.php?hapus=<?php echo $row['id']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Yakin ingin menghapus artikel ini?')">
                                                <i class="bi bi-trash"></i> Hapus
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-newspaper display-1 text-muted"></i>
                        <h5 class="mt-3">Belum ada artikel</h5>
                        <p class="text-muted">Mulai tambah artikel pertama Anda</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>