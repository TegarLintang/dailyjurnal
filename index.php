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

// Ambil data gallery untuk carousel
$gallery_query = "SELECT * FROM gallery WHERE status = 'active' ORDER BY upload_date DESC LIMIT 10";
$gallery_result = mysqli_query($conn, $gallery_query);
$gallery_items = array();

while ($row = mysqli_fetch_assoc($gallery_result)) {
    $gallery_items[] = $row;
}

// Hitung total artikel untuk tampilan normal
$query_total = "SELECT COUNT(*) as total FROM article";
$result_total = mysqli_query($conn, $query_total);
$total_articles = mysqli_fetch_assoc($result_total)['total'];

// Hitung total gallery aktif
$gallery_total_query = "SELECT COUNT(*) as total FROM gallery WHERE status = 'active'";
$gallery_total_result = mysqli_query($conn, $gallery_total_query);
$total_gallery = mysqli_fetch_assoc($gallery_total_result)['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Saya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #e63030;
            --bg-light: #f8f9fa;
            --text-light: #212529;
            --bg-dark: #212529;
            --text-dark: #f8f9fa;
            --accordion-pink: #e63030;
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
        .dark-theme .card,
        .dark-theme .accordion-item,
        .dark-theme .list-group-item {
            background-color: #343a40 !important;
            color: var(--text-dark) !important;
            border-color: #495057 !important;
        }

        .dark-theme .navbar-brand,
        .dark-theme .nav-link,
        .dark-theme .card-title,
        .dark-theme .card-text,
        .dark-theme strong {
            color: var(--text-dark) !important;
        }

        .dark-theme .bg-light {
            background-color: #343a40 !important;
        }

        .dark-theme .text-black {
            color: var(--text-dark) !important;
        }

        .dark-theme .border-bottom {
            border-bottom-color: #495057 !important;
        }

        .dark-theme .schedule-card {
            background-color: #343a40;
            color: var(--text-dark);
        }

        .dark-theme header {
            background-color: #a83232 !important;
        }

        .dark-theme .accordion {
            background-color: #a83232 !important;
        }

        header {
            background: linear-gradient(45deg, #e63030, #ff6b6b);
            color: white;
        }

        .dark-theme header {
            background: linear-gradient(45deg, #343a40, #495057);
        }

        .accordion {
            background-color: pink;
        }

        .accordion-button:not(.collapsed) {
            background-color: var(--accordion-pink) !important;
            color: #fff !important;
        }

        .article-card {
            transition: transform 0.3s ease;
            border: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            overflow: hidden;
            height: 100%;
        }

        .article-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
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

        .schedule-card {
            transition: transform 0.3s ease;
            border: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            height: 100%;
        }

        .schedule-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
        }

        .schedule-icon {
            color: #e63030;
            margin-bottom: 15px;
        }

        .dark-theme .schedule-icon {
            color: #ff6b6b;
        }

        .schedule-row-top {
            margin-bottom: 1.5rem;
        }

        .schedule-row-bottom {
            justify-content: center;
        }

        .schedule-row-bottom .col-lg-3 {
            max-width: 300px;
        }

        #header-clock {
            font-family: 'Courier New', monospace;
            font-size: 2.5rem;
            font-weight: bold;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
            display: inline-block;
            margin-top: 20px;
        }

        .dark-theme #header-clock {
            background: rgba(52, 58, 64, 0.2);
            color: #ff6b6b;
        }

        #header-date {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 1.3rem;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.9);
            margin-top: 15px;
            padding: 10px 20px;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            display: inline-block;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .dark-theme #header-date {
            background-color: rgba(52, 58, 64, 0.2);
            color: #adb5bd;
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
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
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

        /* GALLERY CAROUSEL STYLES - FIXED */
        .gallery-section {
            padding: 80px 0;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            scroll-margin-top: 80px;
            /* Offset untuk navbar fixed */
        }

        .dark-theme .gallery-section {
            background: linear-gradient(135deg, #2c3e50 0%, #1a1a2e 100%);
        }

        .gallery-carousel {
            position: relative;
            max-width: 1200px;
            margin: 0 auto;
        }

        .carousel-container {
            overflow: hidden;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .dark-theme .carousel-container {
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }

        .carousel-track {
            display: flex;
            transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            will-change: transform;
        }

        .carousel-slide {
            flex: 0 0 100%;
            position: relative;
            min-width: 100%;
        }

        .carousel-image {
            width: 100%;
            height: 500px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .carousel-caption {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 20px;
            border-bottom-left-radius: 15px;
            border-bottom-right-radius: 15px;
        }

        .carousel-controls {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }

        .carousel-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            z-index: 10;
        }

        .carousel-btn:hover {
            background: #ff6b6b;
            transform: scale(1.1);
        }

        .carousel-btn:active {
            transform: scale(0.95);
        }

        .carousel-indicators {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .carousel-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #dee2e6;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }

        .carousel-indicator.active {
            background: var(--primary-color);
            transform: scale(1.2);
        }

        .gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 50px;
        }

        .gallery-item {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
            height: 250px;
            animation: fadeIn 0.5s ease;
        }

        .gallery-item:hover {
            transform: translateY(-10px);
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .gallery-item:hover img {
            transform: scale(1.1);
        }

        .gallery-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s;
            padding: 20px;
        }

        .gallery-item:hover .gallery-overlay {
            opacity: 1;
        }

        .gallery-overlay-content {
            color: white;
            text-align: center;
        }

        .gallery-category {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--primary-color);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .no-gallery {
            text-align: center;
            padding: 50px 0;
        }

        .no-gallery i {
            font-size: 4rem;
            color: #dee2e6;
            margin-bottom: 20px;
        }

        .dark-theme .no-gallery i {
            color: #495057;
        }

        /* Artikel Card Styles */
        .article-card {
            transition: all 0.3s ease;
            border: 1px solid #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            height: 100%;
            background: white;
        }

        .article-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border-color: var(--primary-color);
        }

        .dark-theme .article-card {
            background: #343a40;
            border-color: #495057;
        }

        .dark-theme .article-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }

        .article-content {
            line-height: 1.7;
            font-size: 1rem;
            color: #495057;
        }

        .dark-theme .article-content {
            color: #adb5bd;
        }

        .article-content-modal {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #212529;
        }

        .dark-theme .article-content-modal {
            color: #e9ecef;
        }

        .article-content-modal img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            margin: 15px 0;
        }

        .article-content-modal h1,
        .article-content-modal h2,
        .article-content-modal h3,
        .article-content-modal h4,
        .article-content-modal h5,
        .article-content-modal h6 {
            margin-top: 1.5rem;
            margin-bottom: 1rem;
            color: #343a40;
            font-weight: 600;
        }

        .dark-theme .article-content-modal h1,
        .dark-theme .article-content-modal h2,
        .dark-theme .article-content-modal h3,
        .dark-theme .article-content-modal h4,
        .dark-theme .article-content-modal h5,
        .dark-theme .article-content-modal h6 {
            color: #f8f9fa;
        }

        .article-content-modal p {
            margin-bottom: 1.2rem;
        }

        .article-content-modal ul,
        .article-content-modal ol {
            margin-bottom: 1.2rem;
            padding-left: 1.5rem;
        }

        .article-content-modal li {
            margin-bottom: 0.5rem;
        }

        .article-content-modal blockquote {
            border-left: 4px solid var(--primary-color);
            padding-left: 1rem;
            margin-left: 0;
            font-style: italic;
            color: #6c757d;
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 0 8px 8px 0;
        }

        .dark-theme .article-content-modal blockquote {
            background: #495057;
            color: #adb5bd;
        }

        .article-content-modal pre {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            overflow-x: auto;
            margin: 1.5rem 0;
            border: 1px solid #e9ecef;
        }

        .dark-theme .article-content-modal pre {
            background: #2c3034;
            border-color: #495057;
        }

        .article-content-modal code {
            background: #f8f9fa;
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
        }

        .dark-theme .article-content-modal code {
            background: #495057;
        }

        .read-more-btn {
            background: transparent;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
            padding: 6px 15px;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .read-more-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .share-btn {
            background: transparent;
            color: #6c757d;
            border: 1px solid #dee2e6;
            padding: 6px 15px;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .share-btn:hover {
            background: #6c757d;
            color: white;
            border-color: #6c757d;
        }

        /* Modal Styles */
        .modal-xl {
            max-width: 900px;
        }

        #articleModal .modal-header {
            background: linear-gradient(45deg, var(--primary-color), #ff6b6b);
            color: white;
        }

        #articleModal .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
        }

        /* Artikel Tags */
        .tag-badge {
            background: rgba(230, 48, 48, 0.1);
            color: var(--primary-color);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            border: 1px solid rgba(230, 48, 48, 0.2);
            transition: all 0.3s;
        }

        .tag-badge:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .dark-theme .tag-badge {
            background: rgba(255, 107, 107, 0.2);
            color: #ff6b6b;
            border-color: rgba(255, 107, 107, 0.3);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .article-card .row {
                flex-direction: column;
            }

            .article-card .col-md-5 {
                height: 200px;
            }

            .article-card .col-md-5 img,
            .article-card .col-md-5 div {
                border-radius: 10px 10px 0 0 !important;
                height: 100%;
            }

            .article-card .col-md-7 {
                padding: 1rem;
            }

            .modal-xl {
                margin: 10px;
                max-width: calc(100% - 20px);
            }

            #articleModal .modal-body {
                padding: 1rem;
            }
        }

        /* Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Simple Biodata Styles */
        .profile-img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border: 4px solid #e63030;
        }

        .skill-badge {
            background: rgba(230, 48, 48, 0.1);
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            transition: transform 0.3s;
        }

        .skill-badge:hover {
            transform: translateY(-5px);
            background: rgba(230, 48, 48, 0.2);
        }

        .dark-theme .skill-badge {
            background: rgba(255, 107, 107, 0.2);
        }

        .dark-theme .skill-badge:hover {
            background: rgba(255, 107, 107, 0.3);
        }

        @media (max-width: 768px) {
            .article-img {
                height: 150px;
            }

            .search-form {
                max-width: 100%;
            }

            #header-clock {
                font-size: 2rem;
                padding: 15px 25px;
            }

            #header-date {
                font-size: 1.1rem;
            }

            .carousel-image {
                height: 300px;
            }

            .gallery-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            }

            .gallery-item {
                height: 200px;
            }

            .profile-img {
                width: 120px;
                height: 120px;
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
                        <a class="nav-link" href="#gallery" id="galleryLink">Gallery</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#tentang">Tentang</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#schedule">Schedule</a>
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

            <!-- Jam dan Tanggal -->
            <div class="header-clock-container">
                <div id="header-date">Minggu, 1 Januari 2023</div>
            </div>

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
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold mb-3">Artikel Terbaru</h2>
                <p class="lead">Baca artikel lengkap dari blog kami</p>
            </div>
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
                    // Ambil isi artikel lengkap
                    $isi_lengkap = $row['isi'];
                    // Hilangkan tag HTML untuk keamanan
                    $isi_clean = strip_tags($isi_lengkap);
                    // Potong jika terlalu panjang untuk preview
                    $isi_preview = strlen($isi_clean) > 500 ? substr($isi_clean, 0, 500) . '...' : $isi_clean;
            ?>
                    <div class="col-md-6 col-lg-6">
                        <div class="card article-card h-100">
                            <div class="row g-0 h-100">
                                <!-- Kolom Gambar -->
                                <div class="col-md-5">
                                    <?php if ($row['gambar']): ?>
                                        <img src="uploads/<?php echo $row['gambar']; ?>"
                                            class="img-fluid h-100 w-100"
                                            style="object-fit: cover; border-radius: 10px 0 0 10px;"
                                            alt="<?php echo htmlspecialchars($row['judul']); ?>">
                                    <?php else: ?>
                                        <div class="bg-light h-100 d-flex align-items-center justify-content-center"
                                            style="border-radius: 10px 0 0 10px;">
                                            <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Kolom Konten -->
                                <div class="col-md-7">
                                    <div class="card-body d-flex flex-column h-100">
                                        <!-- Judul -->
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

                                        <!-- Informasi Penulis & Tanggal -->
                                        <div class="d-flex align-items-center gap-3 mb-3">
                                            <small class="text-muted">
                                                <i class="bi bi-person-fill me-1"></i>
                                                <?php echo htmlspecialchars($row['username']); ?>
                                            </small>
                                            <small class="text-muted">
                                                <i class="bi bi-calendar me-1"></i>
                                                <?php echo date('d M Y', strtotime($row['tanggal'])); ?>
                                            </small>
                                        </div>

                                        <!-- Isi Artikel -->
                                        <div class="article-content mb-3 flex-grow-1">
                                            <p class="card-text">
                                                <?php
                                                // Tampilkan isi artikel
                                                if ($search_query) {
                                                    // Highlight keyword dalam isi jika sedang search
                                                    $highlighted_content = preg_replace(
                                                        "/($search_query)/i",
                                                        '<span class="search-highlight">$1</span>',
                                                        $isi_preview
                                                    );
                                                    echo $highlighted_content;
                                                } else {
                                                    echo $isi_preview;
                                                }
                                                ?>
                                            </p>

                                            <!-- Jika artikel dipotong, tampilkan indikator -->
                                            <?php if (strlen($isi_clean) > 500): ?>
                                                <div class="alert alert-light p-2 mt-2 mb-0">
                                                    <small>
                                                        <i class="bi bi-info-circle me-1"></i>
                                                        Artikel dipotong. Klik "Baca Selengkapnya" untuk membaca artikel lengkap.
                                                    </small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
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
                        <i class="bi bi-newspaper display-1 text-muted mb-4"></i>
                        <h4 class="mb-3">Belum ada artikel</h4>
                        <p class="text-muted mb-4">Admin bisa menambahkan artikel baru</p>
                        <?php if ($isLoggedIn): ?>
                            <a href="artikel.php" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i> Tambah Artikel Pertama
                            </a>
                        <?php endif; ?>
                    </div>
            <?php endif;
            endif; ?>
        </div>

        <?php if (!isset($_GET['search'])): ?>
            <!-- Pagination untuk halaman utama -->
            <div class="mt-5 pt-4 border-top">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <p class="text-muted mb-0">
                            <i class="bi bi-newspaper me-1"></i>
                            Total artikel: <strong><?php echo $total_articles; ?></strong>
                        </p>
                    </div>
                    <div class="col-md-8">
                        <div class="d-flex justify-content-end gap-2">
                            <?php if ($total_articles > 6): ?>
                                <a href="artikel.php" class="btn btn-outline-primary">
                                    <i class="bi bi-list-ul me-1"></i> Lihat Semua Artikel
                                </a>
                            <?php endif; ?>
                            <?php if ($isLoggedIn): ?>
                                <a href="artikel.php?tambah=1" class="btn btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i> Tambah Artikel Baru
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- GALLERY SECTION -->
<section class="gallery-section" id="gallery">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold mb-3">Gallery Foto</h2>
            <p class="lead">Koleksi gambar menarik dalam ukuran penuh</p>
            <div class="d-flex justify-content-center align-items-center gap-3 mt-3">
                <span class="badge bg-primary fs-6">
                    <i class="bi bi-images me-1"></i> Total: <?php echo $total_gallery; ?> foto
                </span>
                <?php if ($isLoggedIn): ?>
                    <a href="gallery.php" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-pencil me-1"></i> Kelola Gallery
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (count($gallery_items) > 0): ?>
            <!-- Gallery Carousel -->
            <div class="gallery-carousel">
                <div class="carousel-container">
                    <div class="carousel-track" id="carouselTrack">
                        <?php foreach ($gallery_items as $index => $item): ?>
                            <div class="carousel-slide" data-index="<?php echo $index; ?>">
                                <img src="gallery_uploads/<?php echo $item['image']; ?>" 
                                     class="carousel-image" 
                                     alt="<?php echo htmlspecialchars($item['title']); ?>"
                                     loading="lazy">
                                <div class="carousel-caption">
                                    <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                    <p class="mb-0"><?php echo htmlspecialchars($item['description']); ?></p>
                                    <div class="mt-3">
                                        <span class="badge bg-light text-dark me-2">
                                            <i class="bi bi-tag me-1"></i> <?php echo htmlspecialchars($item['category']); ?>
                                        </span>
                                        <span class="badge bg-light text-dark">
                                            <i class="bi bi-calendar me-1"></i> 
                                            <?php echo date('d M Y', strtotime($item['upload_date'])); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Carousel Controls -->
                <div class="carousel-controls">
                    <button class="carousel-btn" id="prevBtn" title="Slide sebelumnya">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <button class="carousel-btn" id="nextBtn" title="Slide berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>

                <!-- Carousel Indicators -->
                <div class="carousel-indicators" id="carouselIndicators">
                    <?php for ($i = 0; $i < count($gallery_items); $i++): ?>
                        <button class="carousel-indicator <?php echo $i === 0 ? 'active' : ''; ?>" 
                                data-index="<?php echo $i; ?>"
                                title="Go to slide <?php echo $i + 1; ?>"></button>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Gallery Grid -->
            <div class="mt-5">
                <h3 class="text-center mb-4">Lihat Semua Foto</h3>
                <div class="gallery-grid">
                    <?php foreach ($gallery_items as $item): ?>
                        <div class="gallery-item">
                            <img src="gallery_uploads/<?php echo $item['image']; ?>" 
                                 alt="<?php echo htmlspecialchars($item['title']); ?>"
                                 class="gallery-img"
                                 loading="lazy">
                            
                            <button class="gallery-fullscreen-btn" 
                                    onclick="openFullscreenImage('gallery_uploads/<?php echo $item['image']; ?>', '<?php echo htmlspecialchars($item['title']); ?>')"
                                    title="Lihat fullscreen">
                                <i class="bi bi-arrows-fullscreen"></i>
                            </button>
                            
                            <span class="gallery-category">
                                <?php echo htmlspecialchars($item['category']); ?>
                            </span>
                            
                            <div class="gallery-overlay">
                                <div class="gallery-overlay-content">
                                    <h5><?php echo htmlspecialchars($item['title']); ?></h5>
                                    <p class="small"><?php echo htmlspecialchars(substr($item['description'], 0, 100)); ?>...</p>
                                    <div class="d-flex gap-2">
                                        <a href="gallery_uploads/<?php echo $item['image']; ?>" 
                                           class="btn btn-sm btn-light" 
                                           data-fancybox="gallery-grid"
                                           data-caption="<?php echo htmlspecialchars($item['title'] . ' - ' . $item['description']); ?>">
                                            <i class="bi bi-zoom-in me-1"></i> Zoom
                                        </a>
                                        <button class="btn btn-sm btn-outline-light" 
                                                onclick="downloadImage('gallery_uploads/<?php echo $item['image']; ?>', '<?php echo htmlspecialchars($item['title']); ?>')">
                                            <i class="bi bi-download me-1"></i> Download
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="no-gallery">
                <i class="bi bi-images display-2 text-muted mb-3"></i>
                <h3 class="mt-3">Belum ada gallery</h3>
                <p class="text-muted">Gallery akan ditampilkan di sini</p>
                <?php if ($isLoggedIn): ?>
                    <a href="gallery.php" class="btn btn-primary mt-3">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Gallery
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

    <!-- TENTANG SAYA - SIMPLE -->
    <div class="container mt-5 py-5" id="tentang">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold mb-3">Tentang Saya</h2>
            <p class="lead">Seorang mahasiswa yang antusias dengan teknologi dan pengembangan web</p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Profil Singkat -->
                <div class="card mb-4 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <img src="foto/lintang.jpeg" class="rounded-circle profile-img mb-4" alt="Foto Profil">
                        <h3 class="card-title">Tegar Lintang Wahyudi</h3>
                        <p class="text-muted mb-3">Mahasiswa Teknik Informatika</p>
                        <p class="card-text">
                            Halo! Saya Tegar, mahasiswa semester 3 di Universitas Dian Nuswantoro (UDINUS).
                            Saat ini saya sedang mendalami pengembangan web, desain UI/UX, dan teknologi terkini.
                            Saya senang belajar hal baru dan berbagi pengetahuan melalui blog ini.
                        </p>
                    </div>
                </div>

                <!-- Informasi Singkat -->
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <h5><i class="bi bi-mortarboard-fill text-primary me-2"></i>Pendidikan</h5>
                                <ul class="list-unstyled mt-3">
                                    <li class="mb-2">
                                        <strong>UDINUS</strong><br>
                                        S1 Teknik Informatika<br>
                                        <small class="text-muted">2024 - Sekarang</small>
                                    </li>
                                    <li class="mb-2">
                                        <strong>SMK N 5 KENDAL</strong><br>
                                        Jurusan RPL<br>
                                        <small class="text-muted">2021 - 2024</small>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <h5><i class="bi bi-person-badge-fill text-success me-2"></i>Kontak</h5>
                                <ul class="list-unstyled mt-3">
                                    <li class="mb-2">
                                        <i class="bi bi-envelope me-2 text-muted"></i>
                                        tegarlintang1412@gmail.com
                                    </li>
                                    <li class="mb-2">
                                        <i class="bi bi-geo-alt me-2 text-muted"></i>
                                        Kendal, Jawa Tengah
                                    </li>
                                    <li class="mb-2">
                                        <i class="bi bi-calendar me-2 text-muted"></i>
                                        Lahir: 14 Desember 2005
                                    </li>
                                    <li class="mb-2">
                                        <i class="bi bi-github me-2 text-muted"></i>
                                        github.com/tegarlintang
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Minat & Skill -->
                <div class="card mt-4 border-0 shadow-sm">
                    <div class="card-body">
                        <h5><i class="bi bi-stars text-warning me-2"></i>Minat & Keahlian</h5>
                        <div class="row mt-3">
                            <div class="col-6 col-md-4 mb-3">
                                <div class="skill-badge">
                                    <i class="bi bi-code-slash display-6 text-primary mb-2"></i>
                                    <p class="mb-0 small fw-bold">Web Development</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 mb-3">
                                <div class="skill-badge">
                                    <i class="bi bi-palette display-6 text-success mb-2"></i>
                                    <p class="mb-0 small fw-bold">UI/UX Design</p>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 mb-3">
                                <div class="skill-badge">
                                    <i class="bi bi-database display-6 text-info mb-2"></i>
                                    <p class="mb-0 small fw-bold">Database</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SCHEDULE SECTION -->
    <section id="schedule" class="container mt-5 p-5">
        <center>
            <h2 class="mb-4 border-bottom pb-2 pt-2">Schedule</h2>
        </center>

        <div class="row schedule-row-top g-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 schedule-card">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-book display-4 schedule-icon"></i>
                        <h5 class="card-title">Membaca</h5>
                        <p class="card-text">Membaca buku setiap pagi sebelum beraktivitas.</p>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 schedule-card">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-pencil display-4 schedule-icon"></i>
                        <h5 class="card-title">Menulis</h5>
                        <p class="card-text">Mencatat setiap pengalaman harian di jurnal pribadi.</p>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 schedule-card">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-people display-4 schedule-icon"></i>
                        <h5 class="card-title">Diskusi</h5>
                        <p class="card-text">Berbagi ide dengan teman dalam kelompok belajar.</p>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 schedule-card">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-heart-pulse display-4 schedule-icon"></i>
                        <h5 class="card-title">Olahraga</h5>
                        <p class="card-text">Menjaga kesehatan dengan berolahraga teratur.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row schedule-row-bottom g-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 schedule-card">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-film display-4 schedule-icon"></i>
                        <h5 class="card-title">Movie</h5>
                        <p class="card-text">Menonton film yang bagus di waktu luang.</p>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 schedule-card">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-cart display-4 schedule-icon"></i>
                        <h5 class="card-title">Belanja</h5>
                        <p class="card-text">Membeli kebutuhan bulanan di supermarket.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ACCORDION SECTION -->
    <div class="accordion p-5" id="accordionExample">
        <center>
            <h2 class="mb-4 border-bottom pb-2 pt-2">Riwayat Pendidikan</h2>
        </center>
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingOne">
                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne"
                    aria-expanded="true" aria-controls="collapseOne">
                    Universitas Dian Nuswantoro (UDINUS)
                </button>
            </h2>
            <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne"
                data-bs-parent="#accordionExample">
                <div class="accordion-body">
                    Saya Berkuliah Di Universitas Dian Nuswantoro
                </div>
            </div>
        </div>
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingTwo">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                    data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                    SMA/SMK
                </button>
            </h2>
            <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo"
                data-bs-parent="#accordionExample">
                <div class="accordion-body">
                    Saya Menempuh Pendidikan jenjang atas Di SMK N 5 KENDAL
                </div>
            </div>
        </div>
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingThree">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                    data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                    SMP
                </button>
            </h2>
            <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree"
                data-bs-parent="#accordionExample">
                <div class="accordion-body">
                    Saya Menempuh Pendidikan jenjang menengah di SMP Negeri 1 Pageruyung
                </div>
            </div>
        </div>
        <div class="accordion-item">
            <h2 class="accordion-header" id="headingFour">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                    data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                    SD
                </button>
            </h2>
            <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingFour"
                data-bs-parent="#accordionExample">
                <div class="accordion-body">
                    Saya menempuh Pendidikan jenjang dasar di SD Muhammadiyah Sukorejo
                </div>
            </div>
        </div>
    </div>

    <button id="scrollToTop" title="Kembali ke atas">
        <i class="bi bi-arrow-up"></i>
    </button>

    <!-- MODAL BACA ARTIKEL LENGKAP -->
    <div class="modal fade" id="articleModal" tabindex="-1" aria-labelledby="articleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="articleModalTitle">Judul Artikel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Info Penulis & Tanggal -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <div class="d-flex align-items-center gap-3">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-person-circle me-2 text-primary"></i>
                                    <span id="articleAuthor"></span>
                                </div>
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-calendar me-2 text-success"></i>
                                    <span id="articleDate"></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex justify-content-end gap-2">
                                <button class="btn btn-sm btn-outline-primary" onclick="copyArticleLink()">
                                    <i class="bi bi-link-45deg"></i> Copy Link
                                </button>
                                <button class="btn btn-sm btn-outline-success" onclick="printArticle()">
                                    <i class="bi bi-printer"></i> Print
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Gambar Artikel -->
                    <div class="text-center mb-4">
                        <img id="articleImage" src="" class="img-fluid rounded"
                            style="max-height: 400px; object-fit: cover;"
                            alt="Gambar Artikel">
                    </div>

                    <!-- Isi Artikel -->
                    <div id="articleContent" class="article-content-modal">
                        <!-- Isi artikel akan dimuat di sini -->
                    </div>

                    <!-- Tags/Kategori -->
                    <div class="mt-4 pt-3 border-top">
                        <h6><i class="bi bi-tags me-2"></i>Tags:</h6>
                        <div id="articleTags" class="d-flex flex-wrap gap-2 mt-2">
                            <!-- Tags akan dimuat di sini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="d-flex justify-content-between w-100">
                        <div>
                            <button class="btn btn-sm btn-outline-secondary" onclick="closeArticle()">
                                <i class="bi bi-x-circle me-1"></i> Tutup
                            </button>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-primary" onclick="shareArticleModal()">
                                <i class="bi bi-share me-1"></i> Share Artikel
                            </button>
                            <?php if ($isLoggedIn): ?>
                                <button class="btn btn-sm btn-warning" id="editArticleBtn" style="display: none;">
                                    <i class="bi bi-pencil me-1"></i> Edit
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-4 mt-5">
        <div class="container">
            <p class="mb-0">&copy; 2025 BlogKu - Tegar Lintang Wahyudi</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/jquery.fancybox.min.js"></script>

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

            // Smooth scroll for navbar links
            document.querySelectorAll('.navbar-nav .nav-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');

                    // Jika link adalah anchor link (#)
                    if (href.startsWith('#')) {
                        e.preventDefault();

                        const targetId = href.substring(1);
                        const targetElement = document.getElementById(targetId);

                        if (targetElement) {
                            // Smooth scroll to target with offset for fixed navbar
                            window.scrollTo({
                                top: targetElement.offsetTop - 80,
                                behavior: 'smooth'
                            });

                            // Update URL tanpa reload
                            history.pushState(null, null, href);

                            // Close mobile menu if open
                            const navbarToggler = document.querySelector('.navbar-toggler');
                            const navbarCollapse = document.getElementById('navbarNav');
                            if (navbarToggler && !navbarToggler.classList.contains('collapsed')) {
                                const bsCollapse = new bootstrap.Collapse(navbarCollapse);
                                bsCollapse.hide();
                            }
                        }
                    }
                });
            });

            // Special handler for gallery link to prevent carousel conflict
            const galleryLink = document.getElementById('galleryLink');
            if (galleryLink) {
                galleryLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    const gallerySection = document.getElementById('gallery');
                    if (gallerySection) {
                        window.scrollTo({
                            top: gallerySection.offsetTop - 80,
                            behavior: 'smooth'
                        });
                        history.pushState(null, null, '#gallery');
                    }
                });
            }

            // Auto focus pada search input jika ada parameter search
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('search')) {
                const searchInput = document.querySelector('input[name="search_keyword"]');
                if (searchInput) {
                    searchInput.focus();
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

            // Clock Functionality
            function formatTime(number) {
                return number < 10 ? '0' + number : number;
            }

            function getIndonesianDay(day) {
                const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                return days[day];
            }

            function getIndonesianMonth(month) {
                const months = [
                    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
                ];
                return months[month];
            }

            function updateClock() {
                const now = new Date();

                const hours = formatTime(now.getHours());
                const minutes = formatTime(now.getMinutes());
                const seconds = formatTime(now.getSeconds());

                const timeString = `${hours}:${minutes}:${seconds}`;

                const day = getIndonesianDay(now.getDay());
                const date = now.getDate();
                const month = getIndonesianMonth(now.getMonth());
                const year = now.getFullYear();

                const dateString = `${day}, ${date} ${month} ${year}`;

                const headerClock = document.getElementById('header-clock');
                if (headerClock) {
                    headerClock.textContent = timeString;
                }

                const headerDate = document.getElementById('header-date');
                if (headerDate) {
                    headerDate.textContent = dateString;
                }
            }

            setInterval(updateClock, 1000);
            updateClock();

            // Gallery Carousel Functionality - CORRECT VERSION
            function initializeGalleryCarousel() {
                const carouselTrack = document.getElementById('carouselTrack');
                const prevBtn = document.getElementById('prevBtn');
                const nextBtn = document.getElementById('nextBtn');
                const indicators = document.querySelectorAll('.carousel-indicator');

                // Periksa apakah elemen carousel ada
                if (!carouselTrack || !prevBtn || !nextBtn || indicators.length === 0) {
                    console.log('Gallery carousel elements not found');
                    return null;
                }

                let currentIndex = 0;
                const slides = document.querySelectorAll('.carousel-slide');
                const totalSlides = slides.length;

                if (totalSlides === 0) {
                    console.log('No gallery slides found');
                    return null;
                }

                // Function to update carousel position
                function updateCarouselPosition() {
                    const slideWidth = carouselTrack.clientWidth;
                    carouselTrack.style.transform = `translateX(-${currentIndex * slideWidth}px)`;

                    // Update indicators
                    indicators.forEach((indicator, index) => {
                        indicator.classList.toggle('active', index === currentIndex);
                    });
                }

                // Function to go to specific slide
                function goToSlide(index) {
                    if (index < 0) index = totalSlides - 1;
                    if (index >= totalSlides) index = 0;

                    currentIndex = index;
                    updateCarouselPosition();
                }

                // Function to go to next slide
                function nextSlide() {
                    goToSlide(currentIndex + 1);
                }

                // Function to go to previous slide
                function prevSlide() {
                    goToSlide(currentIndex - 1);
                }

                // Add click events to buttons
                nextBtn.addEventListener('click', nextSlide);
                prevBtn.addEventListener('click', prevSlide);

                // Add click events to indicators
                indicators.forEach((indicator, index) => {
                    indicator.addEventListener('click', () => goToSlide(index));
                });

                // Auto slide functionality
                let autoSlideInterval;

                function startAutoSlide() {
                    autoSlideInterval = setInterval(nextSlide, 5000); // Change slide every 5 seconds
                }

                function stopAutoSlide() {
                    clearInterval(autoSlideInterval);
                }

                // Start auto slide
                startAutoSlide();

                // Pause auto slide on hover
                const carouselContainer = document.querySelector('.carousel-container');
                if (carouselContainer) {
                    carouselContainer.addEventListener('mouseenter', stopAutoSlide);
                    carouselContainer.addEventListener('mouseleave', startAutoSlide);
                }

                // Handle window resize
                let resizeTimeout;
                window.addEventListener('resize', () => {
                    clearTimeout(resizeTimeout);
                    resizeTimeout = setTimeout(updateCarouselPosition, 250);
                });

                // Keyboard navigation
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowRight') {
                        nextSlide();
                        e.preventDefault();
                    } else if (e.key === 'ArrowLeft') {
                        prevSlide();
                        e.preventDefault();
                    }
                });

                // Touch/swipe support for mobile
                let touchStartX = 0;
                let touchEndX = 0;

                if (carouselTrack) {
                    carouselTrack.addEventListener('touchstart', (e) => {
                        touchStartX = e.changedTouches[0].screenX;
                    });

                    carouselTrack.addEventListener('touchend', (e) => {
                        touchEndX = e.changedTouches[0].screenX;
                        handleSwipe();
                    });
                }

                function handleSwipe() {
                    const swipeThreshold = 50;
                    const diff = touchStartX - touchEndX;

                    if (Math.abs(diff) > swipeThreshold) {
                        if (diff > 0) {
                            // Swipe left - next slide
                            nextSlide();
                        } else {
                            // Swipe right - previous slide
                            prevSlide();
                        }
                    }
                }

                // Initialize carousel position
                updateCarouselPosition();

                console.log(`Gallery carousel initialized with ${totalSlides} slides`);

                // Return carousel controller for external access if needed
                return {
                    next: nextSlide,
                    prev: prevSlide,
                    goTo: goToSlide,
                    currentIndex: () => currentIndex,
                    totalSlides: totalSlides
                };
            }

            // Initialize gallery carousel dengan delay
            setTimeout(initializeGalleryCarousel, 1000);

            // Initialize Fancybox for gallery images
            $('[data-fancybox="gallery"]').fancybox({
                thumbs: {
                    autoStart: true
                },
                buttons: [
                    "zoom",
                    "slideShow",
                    "fullScreen",
                    "download",
                    "thumbs",
                    "close"
                ]
            });
        });
    </script>
</body>

</html>