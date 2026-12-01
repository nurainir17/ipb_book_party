<?php
include 'koneksi.php';

// Ambil ringkasan statistik database
$stat_buku = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS total FROM buku"))['total'] ?? 0;
$stat_member = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS total FROM member"))['total'] ?? 0;
$stat_review = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS total FROM review"))['total'] ?? 0;
$stat_kolab = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS total FROM kolaborasi"))['total'] ?? 0;

// Ambil jadwal Weekly Reading mendatang terdekat
$query_next_wr = pg_query($conn, "
    SELECT * FROM weekly_reading 
    WHERE tanggal >= CURRENT_DATE 
    ORDER BY tanggal ASC 
    LIMIT 2
");

// Ambil 6 buku untuk ditampilkan di etalase Beranda agar penuh 1 baris
$query_featured = pg_query($conn, "
    SELECT b.bukuid, b.judulbuku, b.cover, COUNT(r.reviewid) AS total_review
    FROM buku b
    LEFT JOIN review r ON b.bukuid = r.bukuid
    GROUP BY b.bukuid, b.judulbuku, b.cover
    ORDER BY CAST(SUBSTRING(b.bukuid FROM 3) AS INTEGER) ASC
    LIMIT 6
");

// Ambil 3 ulasan terbaru
$query_recent_reviews = pg_query($conn, "
    SELECT r.reviewid, r.isireview, wr.tanggal, b.judulbuku, m.namamember
    FROM review r
    LEFT JOIN weekly_reading wr ON r.weekreadid = wr.weekreadid
    LEFT JOIN buku b ON r.bukuid = b.bukuid
    LEFT JOIN member m ON r.memberid = m.memberid
    ORDER BY CAST(SUBSTRING(r.reviewid FROM 4) AS INTEGER) DESC
    LIMIT 3
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - Sistem Informasi IPB Book Party</title>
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

        /* Hero Banner Compact */
        .hero-box { background: white; border-radius: 12px; padding: 20px 24px; margin-bottom: 16px; box-shadow: 0 2px 10px rgba(0,0,0,0.04); border: 1px solid #e2e8e4; border-left: 5px solid #275635; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .hero-text h2 { margin: 0 0 4px 0; color: #163518; font-size: 19px; font-weight: 800; }
        .hero-text p { margin: 0; color: #555; font-size: 13.5px; }
        .hero-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-primary { background: #275635; color: white; padding: 9px 16px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13px; transition: 0.2s; }
        .btn-primary:hover { background: #163518; }
        .btn-outline { background: #e8f3ec; color: #163518; border: 1px solid #c3dfd0; padding: 9px 16px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13px; transition: 0.2s; }
        .btn-outline:hover { background: #d5eadc; }

        /* Banner Pengumuman Agenda Compact */
        .notice-banner { background: linear-gradient(135deg, #e5f2ea, #f5faf7); border: 1px solid #b7d9c4; border-radius: 12px; padding: 14px 20px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .notice-left { display: flex; align-items: center; gap: 12px; }
        .notice-badge { background: #163518; color: white; padding: 5px 10px; border-radius: 6px; font-weight: 700; font-size: 11.5px; letter-spacing: 0.4px; white-space: nowrap; }
        .notice-content h4 { margin: 0 0 2px 0; color: #163518; font-size: 14.5px; font-weight: 700; }
        .notice-content p { margin: 0; color: #444; font-size: 13px; }

        /* Stats Grid Compact */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 26px; }
        .stat-card { background: white; padding: 15px 18px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.03); border: 1px solid #e2e8e4; display: flex; align-items: center; gap: 14px; }
        .stat-icon { width: 44px; height: 44px; border-radius: 10px; background: #e8f3ec; color: #163518; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
        .stat-info h3 { margin: 0; font-size: 22px; font-weight: 800; color: #163518; }
        .stat-info p { margin: 1px 0 0 0; font-size: 12.5px; color: #636e72; font-weight: 600; }

        /* Section Header */
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
        .section-header h2 { margin: 0; font-size: 18px; font-weight: 800; color: #163518; }
        .link-more { color: #275635; text-decoration: none; font-weight: 700; font-size: 13.5px; }
        .link-more:hover { text-decoration: underline; }

        /* Book Grid Compact */
        .book-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(185px, 1fr)); gap: 18px; margin-bottom: 28px; }
        .book-card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.04); border: 1px solid #e2e8e4; display: flex; flex-direction: column; transition: transform 0.22s ease, box-shadow 0.22s ease; }
        .book-card:hover { transform: translateY(-5px); box-shadow: 0 12px 24px rgba(22, 53, 24, 0.13); }
        .book-cover-wrap { position: relative; width: 100%; aspect-ratio: 2 / 3; background: linear-gradient(145deg, #e8f3ec, #d3e4d8); overflow: hidden; }
        .book-cover-wrap img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.35s ease; }
        .book-card:hover .book-cover-wrap img { transform: scale(1.04); }
        .no-cover-placeholder { width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #275635; text-align: center; }
        .badge-id-float { position: absolute; top: 9px; left: 9px; background: rgba(22, 53, 24, 0.9); color: #fff; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; }
        .badge-review-float { position: absolute; bottom: 9px; right: 9px; background: rgba(255, 255, 255, 0.95); color: #163518; padding: 3px 9px; border-radius: 20px; font-size: 11px; font-weight: 700; box-shadow: 0 2px 6px rgba(0,0,0,0.12); }
        .book-info { padding: 13px; display: flex; flex-direction: column; flex-grow: 1; justify-content: space-between; }
        .book-title { font-size: 14px; font-weight: 700; color: #1e272e; line-height: 1.38; margin: 0 0 11px 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .btn-ulasan-full { display: block; text-align: center; background: #e8f3ec; color: #163518; border: 1px solid #c3dfd0; padding: 6px 8px; border-radius: 7px; text-decoration: none; font-weight: 700; font-size: 12px; transition: 0.2s; }
        .btn-ulasan-full:hover { background: #275635; color: white; border-color: #275635; }

        /* Recent Reviews Card */
        .review-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
        .review-card { background: white; padding: 16px 18px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.03); border: 1px solid #e2e8e4; display: flex; flex-direction: column; justify-content: space-between; }
        .review-meta { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 8px; }
        .review-book { font-weight: 700; color: #163518; font-size: 13.5px; }
        .review-date { background: #e8f3ec; color: #275635; padding: 2px 8px; border-radius: 10px; font-weight: 600; font-size: 11px; white-space: nowrap; }
        .review-text { font-size: 13px; color: #444; line-height: 1.5; margin: 0 0 10px 0; font-style: italic; }
        .review-author { font-size: 12px; color: #7f8c8d; font-weight: 600; border-top: 1px solid #f0f2f1; padding-top: 8px; }

        /* Footer */
        footer { background: #163518; color: #c8dcd0; padding: 18px 28px; font-size: 12.5px; margin-top: auto; }
        .footer-inner { max-width: 1440px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .footer-inner strong { color: white; }

        @media (max-width: 900px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .review-grid { grid-template-columns: 1fr; }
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
            <a href="index.php" class="active">Beranda</a>
            <a href="weekly_reading.php">Weekly Reading</a>
            <a href="buku.php">Koleksi Buku</a>
            <a href="member.php">Data Member</a>
            <a href="review.php">Review Buku</a>
            <a href="kolaborasi.php">Kolaborasi</a>
        </nav>
    </div>
</div>

<div class="main-wrap">
    <div class="hero-box">
        <div class="hero-text">
            <h2>Pusat Data & Katalog Literasi IPB Book Party</h2>
            <p>Kelola katalog bacaan komunitas, pantau jadwal diskusi Weekly Reading, catat partisipasi member, dan dokumentasikan ulasan buku.</p>
        </div>
        <div class="hero-actions">
            <a href="buku.php" class="btn-primary">+ Kelola Koleksi Buku</a>
            <a href="weekly_reading.php" class="btn-outline">Jadwal Weekly Reading</a>
        </div>
    </div>

    <div class="notice-banner">
        <div class="notice-left">
            <span class="notice-badge">📢 AGENDA TERDEKAT</span>
            <div class="notice-content">
                <?php if ($query_next_wr && pg_num_rows($query_next_wr) > 0) : ?>
                    <?php $next = pg_fetch_assoc($query_next_wr); ?>
                    <h4>Weekly Reading Berikutnya: <?= date('d M Y', strtotime($next['tanggal'])); ?></h4>
                    <p>Lokasi kumpul di <strong><?= htmlspecialchars($next['lokasi']); ?></strong> (Kode Sesi: <?= htmlspecialchars($next['weekreadid']); ?>) — terbuka untuk seluruh member!</p>
                <?php else : ?>
                    <h4>Jadwal Weekly Reading Berikutnya Segera Diumumkan</h4>
                    <p>Pantau halaman Weekly Reading secara berkala atau hubungi pengurus komunitas untuk jadwal kumpul pekan ini.</p>
                <?php endif; ?>
            </div>
        </div>
        <a href="weekly_reading.php" class="link-more">Lihat Semua Jadwal &rarr;</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📚</div>
            <div class="stat-info">
                <h3><?= $stat_buku; ?></h3>
                <p>Koleksi Buku</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-info">
                <h3><?= $stat_member; ?></h3>
                <p>Member Terdaftar</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💬</div>
            <div class="stat-info">
                <h3><?= $stat_review; ?></h3>
                <p>Ulasan Pembaca</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🤝</div>
            <div class="stat-info">
                <h3><?= $stat_kolab; ?></h3>
                <p>Program Kolaborasi</p>
            </div>
        </div>
    </div>

    <div class="section-header">
        <h2>Etalase Koleksi Buku Komunitas</h2>
        <a href="buku.php" class="link-more">Lihat Semua Koleksi &rarr;</a>
    </div>

    <div class="book-grid">
        <?php while ($b = pg_fetch_assoc($query_featured)) : ?>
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
                            <span style="font-size:32px;">📚</span>
                            <small style="font-weight:600; margin-top:6px;">Belum Ada Sampul</small>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="book-info">
                    <h3 class="book-title"><?= htmlspecialchars($b['judulbuku']); ?></h3>
                    <a class="btn-ulasan-full" href="review.php?cari=<?= urlencode($b['judulbuku']); ?>">Baca Ulasan</a>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <div class="section-header">
        <h2>Sorotan Ulasan Member Terbaru</h2>
        <a href="review.php" class="link-more">Semua Ulasan &rarr;</a>
    </div>

    <div class="review-grid">
        <?php if ($query_recent_reviews && pg_num_rows($query_recent_reviews) > 0) : ?>
            <?php while ($rev = pg_fetch_assoc($query_recent_reviews)) : ?>
                <div class="review-card">
                    <div>
                        <div class="review-meta">
                            <span class="review-book"><?= htmlspecialchars($rev['judulbuku'] ?? 'Buku'); ?></span>
                            <?php if (!empty($rev['tanggal'])) : ?>
                                <span class="review-date">Sesi <?= htmlspecialchars($rev['tanggal']); ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="review-text">"<?= htmlspecialchars($rev['isireview'] ?? ''); ?>"</p>
                    </div>
                    <div class="review-author">— <?= htmlspecialchars($rev['namamember'] ?? 'Member Komunitas'); ?></div>
                </div>
            <?php endwhile; ?>
        <?php else : ?>
            <div class="review-card" style="grid-column: 1 / -1; text-align:center; color:#7f8c8d;">
                Belum ada ulasan buku yang tercatat.
            </div>
        <?php endif; ?>
    </div>
</div>

<footer>
    <div class="footer-inner">
        <div><strong>IPB Book Party</strong> — Sistem Informasi Komunitas Literasi Kampus</div>
        <div>Dibangun dengan PHP & PostgreSQL</div>
    </div>
</footer>

</body>
</html>