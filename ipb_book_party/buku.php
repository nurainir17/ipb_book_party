<?php
include 'koneksi.php';

// Generate ID Buku otomatis berikutnya
$res_max = pg_query($conn, "SELECT MAX(CAST(SUBSTRING(bukuid FROM 3) AS INTEGER)) AS max_angka FROM buku WHERE bukuid LIKE 'BK%'");
$row_max = pg_fetch_assoc($res_max);
$angka_terakhir = ($row_max && $row_max['max_angka']) ? (int) $row_max['max_angka'] : 0;
$id_otomatis = "BK" . str_pad($angka_terakhir + 1, 3, "0", STR_PAD_LEFT);

// Fungsi bantu proses cover (Link URL atau Upload File lokal)
function prosesCover($fileInputName, $urlInputName, $idBuku, $coverLama = null) {
    $url = isset($_POST[$urlInputName]) ? trim($_POST[$urlInputName]) : '';
    if ($url !== '') {
        return $url;
    }

    if (isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES[$fileInputName]['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed)) {
            $namaFileBaru = $idBuku . '_' . time() . '.' . $ext;
            $tujuan = 'uploads/' . $namaFileBaru;
            if (move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $tujuan)) {
                return $namaFileBaru;
            }
        }
    }
    return $coverLama;
}

// Proses Tambah Buku (CREATE)
if (isset($_POST['tambah'])) {
    $id = $_POST['bukuid'];
    $judul = $_POST['judulbuku'];
    $coverFinal = prosesCover('cover_file', 'cover_url', $id, null);

    pg_query_params($conn, "INSERT INTO buku (bukuid, judulbuku, cover) VALUES ($1, $2, $3)", [$id, $judul, $coverFinal]);
    header("Location: buku.php");
    exit;
}

// Proses Update Buku (UPDATE)
if (isset($_POST['update'])) {
    $id = $_POST['bukuid'];
    $judul = $_POST['judulbuku'];
    $coverLama = $_POST['cover_lama'];
    $coverFinal = prosesCover('cover_file', 'cover_url', $id, $coverLama);

    pg_query_params($conn, "UPDATE buku SET judulbuku = $1, cover = $2 WHERE bukuid = $3", [$judul, $coverFinal, $id]);
    header("Location: buku.php");
    exit;
}

// Proses Hapus Buku (DELETE)
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    pg_query_params($conn, "DELETE FROM buku WHERE bukuid = $1", [$id]);
    header("Location: buku.php");
    exit;
}

// Cek mode Edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $res_edit = pg_query_params($conn, "SELECT * FROM buku WHERE bukuid = $1", [$id_edit]);
    $edit_data = pg_fetch_assoc($res_edit);
}

// Fitur Pencarian Buku + Hitung Jumlah Ulasan per Buku
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
if ($cari !== '') {
    $query_buku = pg_query_params($conn, "
        SELECT b.bukuid, b.judulbuku, b.cover, COUNT(r.reviewid) AS total_review
        FROM buku b
        LEFT JOIN review r ON b.bukuid = r.bukuid
        WHERE b.bukuid ILIKE $1 OR b.judulbuku ILIKE $1
        GROUP BY b.bukuid, b.judulbuku, b.cover
        ORDER BY CAST(SUBSTRING(b.bukuid FROM 3) AS INTEGER) ASC
    ", ['%' . $cari . '%']);
} else {
    $query_buku = pg_query($conn, "
        SELECT b.bukuid, b.judulbuku, b.cover, COUNT(r.reviewid) AS total_review
        FROM buku b
        LEFT JOIN review r ON b.bukuid = r.bukuid
        GROUP BY b.bukuid, b.judulbuku, b.cover
        ORDER BY CAST(SUBSTRING(b.bukuid FROM 3) AS INTEGER) ASC
    ");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koleksi Buku - IPB Book Party</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; background-color: #f3f6f4; color: #1e272e; display: flex; flex-direction: column; min-height: 100vh; }

        /* Full-Width Sticky Top Navbar */
        .topbar { background: linear-gradient(135deg, #163518, #275635); color: white; position: sticky; top: 0; z-index: 100; box-shadow: 0 3px 12px rgba(0,0,0,0.1); }
        .topbar-inner { max-width: 1440px; margin: 0 auto; padding: 13px 28px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; }
        .brand h1 { margin: 0; font-size: 19px; font-weight: 800; letter-spacing: -0.2px; }
        .brand p { margin: 2px 0 0 0; opacity: 0.82; font-size: 11.5px; font-weight: 500; }
        nav { display: flex; gap: 6px; flex-wrap: wrap; }
        nav a { color: #d8e6dc; text-decoration: none; padding: 7px 14px; border-radius: 7px; font-weight: 600; font-size: 13.5px; transition: 0.2s; }
        nav a:hover, nav a.active { background: rgba(255,255,255,0.18); color: white; }

        /* Kontainer Utama */
        .main-wrap { max-width: 1440px; width: 100%; margin: 0 auto; padding: 22px 28px 40px 28px; flex: 1; }

        /* Toolbar Atas Katalog */
        .catalog-toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; }
        .toolbar-title h2 { margin: 0; font-size: 20px; font-weight: 800; color: #163518; }
        .toolbar-title p { margin: 2px 0 0 0; font-size: 13px; color: #636e72; }
        .toolbar-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }

        .search-box { display: flex; gap: 8px; }
        .search-box input { width: 250px; background: white; padding: 9px 13px; border: 1px solid #d1d8d4; border-radius: 8px; font-size: 13.5px; font-family: inherit; }
        .search-box input:focus { outline: none; border-color: #275635; box-shadow: 0 0 0 3px rgba(39, 86, 53, 0.12); }
        .search-box a { background: #dfe6e9; color: #2d3436; text-decoration: none; padding: 9px 13px; border-radius: 8px; font-size: 13px; font-weight: 600; }

        .btn-primary { background: #275635; color: white; padding: 9px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 13px; font-family: inherit; transition: 0.2s; }
        .btn-primary:hover { background: #163518; }
        .btn-toggle-form { background: #163518; color: white; padding: 9px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 700; font-size: 13px; font-family: inherit; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; }
        .btn-toggle-form:hover { background: #275635; }
        .btn-batal { background: #95a5a6; color: white; padding: 9px 14px; text-decoration: none; border-radius: 8px; font-size: 13px; font-weight: 600; display: inline-block; }

        /* Collapsible Form Card */
        .form-drawer { display: <?= $edit_data ? 'block' : 'none'; ?>; background: white; padding: 18px 22px; border-radius: 12px; box-shadow: 0 4px 14px rgba(0,0,0,0.05); border: 1px solid #c3dfd0; border-left: 5px solid #275635; margin-bottom: 22px; animation: fadeIn 0.2s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }
        .form-drawer h3 { margin: 0 0 14px 0; font-size: 16px; color: #163518; }
        .form-grid { display: grid; grid-template-columns: 115px 1.3fr 1.2fr 210px auto; gap: 10px; align-items: end; }
        label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 5px; color: #444; }
        .form-grid input { width: 100%; padding: 8px 11px; border: 1px solid #d1d8d4; border-radius: 7px; font-size: 13.5px; font-family: inherit; }
        .form-grid input[readonly] { background-color: #eef2f0; color: #555; font-weight: 700; }

        /* Modern Book Card Grid */
        .book-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(185px, 1fr)); gap: 18px; }
        .book-card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.04); border: 1px solid #e2e8e4; display: flex; flex-direction: column; transition: transform 0.22s ease, box-shadow 0.22s ease; }
        .book-card:hover { transform: translateY(-5px); box-shadow: 0 12px 24px rgba(22, 53, 24, 0.13); }

        .book-cover-wrap { position: relative; width: 100%; aspect-ratio: 2 / 3; background: linear-gradient(145deg, #e8f3ec, #d3e4d8); overflow: hidden; }
        .book-cover-wrap img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.35s ease; }
        .book-card:hover .book-cover-wrap img { transform: scale(1.04); }
        .no-cover-placeholder { width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #275635; padding: 15px; text-align: center; }
        .no-cover-placeholder span { font-size: 32px; margin-bottom: 6px; opacity: 0.75; }
        .no-cover-placeholder small { font-size: 11.5px; font-weight: 600; opacity: 0.75; }

        .badge-id-float { position: absolute; top: 9px; left: 9px; background: rgba(22, 53, 24, 0.9); color: #fff; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; }
        .badge-review-float { position: absolute; bottom: 9px; right: 9px; background: rgba(255, 255, 255, 0.95); color: #163518; padding: 3px 9px; border-radius: 20px; font-size: 11px; font-weight: 700; box-shadow: 0 2px 6px rgba(0,0,0,0.12); }

        .book-info { padding: 13px; display: flex; flex-direction: column; flex-grow: 1; justify-content: space-between; }
        .book-title { font-size: 14px; font-weight: 700; color: #1e272e; line-height: 1.38; margin: 0 0 11px 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

        .book-actions { display: flex; flex-direction: column; gap: 6px; }
        .btn-ulasan-full { display: block; text-align: center; background: #e8f3ec; color: #163518; border: 1px solid #c3dfd0; padding: 6px 8px; border-radius: 7px; text-decoration: none; font-weight: 700; font-size: 12px; transition: 0.2s; }
        .btn-ulasan-full:hover { background: #275635; color: white; border-color: #275635; }
        .action-row { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
        .btn-edit { text-align: center; background: #fef5e7; color: #d35400; border: 1px solid #f5cba7; padding: 5px 6px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 11.5px; }
        .btn-edit:hover { background: #fdebd0; }
        .btn-hapus { text-align: center; background: #fdedec; color: #c0392b; border: 1px solid #f5b7b1; padding: 5px 6px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 11.5px; }
        .btn-hapus:hover { background: #fadbd8; }

        .empty-state { background: white; padding: 40px 20px; text-align: center; border-radius: 12px; color: #7f8c8d; font-size: 14px; }

        /* Footer */
        footer { background: #163518; color: #c8dcd0; padding: 18px 28px; font-size: 12.5px; margin-top: auto; }
        .footer-inner { max-width: 1440px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .footer-inner strong { color: white; }

        @media (max-width: 960px) {
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <h1>IPB Book Party</h1>
            <p>Sistem Informasi Komunitas Literasi, Ulasan Buku & Kolaborasi</p>
        </div>
        <nav>
            <a href="index.php">Beranda</a>
            <a href="weekly_reading.php">Weekly Reading</a>
            <a href="buku.php" class="active">Koleksi Buku</a>
            <a href="member.php">Data Member</a>
            <a href="review.php">Review Buku</a>
            <a href="kolaborasi.php">Kolaborasi</a>
        </nav>
    </div>
</div>

<div class="main-wrap">
    <div class="catalog-toolbar">
        <div class="toolbar-title">
            <h2>Katalog Koleksi Buku Komunitas</h2>
            <p>Jelajahi daftar bacaan pilihan, cek ulasan pembaca, dan kelola koleksi pustaka komunitas</p>
        </div>
        <div class="toolbar-actions">
            <form method="GET" class="search-box">
                <input type="text" name="cari" placeholder="Cari ID atau judul buku..." value="<?= htmlspecialchars($cari); ?>">
                <button type="submit" class="btn-primary">Cari</button>
                <?php if ($cari !== '') : ?>
                    <a href="buku.php">Reset</a>
                <?php endif; ?>
            </form>
            <button type="button" class="btn-toggle-form" onclick="toggleFormBuku()">
                <?= $edit_data ? '✏️ Mode Edit Aktif' : '➕ Tambah Buku Baru'; ?>
            </button>
        </div>
    </div>

    <div id="formDrawer" class="form-drawer">
        <h3><?= $edit_data ? "Edit Data Buku" : "Tambah Koleksi Buku Baru"; ?></h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="cover_lama" value="<?= $edit_data ? htmlspecialchars($edit_data['cover'] ?? '') : ''; ?>">
            <div class="form-grid">
                <div>
                    <label>ID Buku (Otomatis)</label>
                    <input type="text" name="bukuid" value="<?= $edit_data ? htmlspecialchars($edit_data['bukuid']) : $id_otomatis; ?>" readonly>
                </div>
                <div>
                    <label>Judul Buku & Penulis</label>
                    <input type="text" name="judulbuku" placeholder="Contoh: Laskar Pelangi - Andrea Hirata" value="<?= $edit_data ? htmlspecialchars($edit_data['judulbuku']) : ''; ?>" required>
                </div>
                <div>
                    <label>Link URL Cover (Opsional)</label>
                    <input type="url" name="cover_url" placeholder="https://contoh.com/cover.jpg" value="<?= ($edit_data && filter_var($edit_data['cover'] ?? '', FILTER_VALIDATE_URL)) ? htmlspecialchars($edit_data['cover']) : ''; ?>">
                </div>
                <div>
                    <label>Atau Upload File (Opsional)</label>
                    <input type="file" name="cover_file" accept="image/*">
                </div>
                <div>
                    <?php if ($edit_data) : ?>
                        <button type="submit" name="update" class="btn-primary">Update</button>
                        <a class="btn-batal" href="buku.php">Batal</a>
                    <?php else : ?>
                        <button type="submit" name="tambah" class="btn-primary">Simpan</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <?php if (pg_num_rows($query_buku) == 0) : ?>
        <div class="empty-state">Data buku tidak ditemukan. Klik tombol <strong>+ Tambah Buku Baru</strong> di atas untuk menambahkan koleksi.</div>
    <?php else : ?>
        <div class="book-grid">
            <?php while ($b = pg_fetch_assoc($query_buku)) : ?>
                <div class="book-card">
                    <div class="book-cover-wrap">
                        <span class="badge-id-float"><?= htmlspecialchars($b['bukuid']); ?></span>
                        <span class="badge-review-float"><?= $b['total_review']; ?> Ulasan</span>

                        <?php
                        $cover = $b['cover'] ?? '';
                        if ($cover !== '' && filter_var($cover, FILTER_VALIDATE_URL)) : ?>
                            <img src="<?= htmlspecialchars($cover); ?>" alt="<?= htmlspecialchars($b['judulbuku']); ?>">
                        <?php elseif ($cover !== '' && file_exists('uploads/' . $cover)) : ?>
                            <img src="uploads/<?= htmlspecialchars($cover); ?>" alt="<?= htmlspecialchars($b['judulbuku']); ?>">
                        <?php else : ?>
                            <div class="no-cover-placeholder">
                                <span>📚</span>
                                <small>Belum Ada Sampul</small>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="book-info">
                        <h3 class="book-title" title="<?= htmlspecialchars($b['judulbuku']); ?>">
                            <?= htmlspecialchars($b['judulbuku']); ?>
                        </h3>
                        <div class="book-actions">
                            <a class="btn-ulasan-full" href="review.php?cari=<?= urlencode($b['judulbuku']); ?>">Lihat Ulasan</a>
                            <div class="action-row">
                                <a class="btn-edit" href="buku.php?edit=<?= urlencode($b['bukuid']); ?>">Edit</a>
                                <a class="btn-hapus" href="buku.php?hapus=<?= urlencode($b['bukuid']); ?>" onclick="return confirm('Hapus buku ini dari koleksi?')">Hapus</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<footer>
    <div class="footer-inner">
        <div><strong>IPB Book Party</strong> — Sistem Informasi Komunitas Literasi Kampus</div>
        <div>Dibangun dengan PHP & PostgreSQL</div>
    </div>
</footer>

<script>
function toggleFormBuku() {
    const drawer = document.getElementById('formDrawer');
    drawer.style.display = (drawer.style.display === 'block') ? 'none' : 'block';
}
</script>

</body>
</html>