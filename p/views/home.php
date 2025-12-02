<?php
?>
<div class="home-container">
    <section class="hero">
        <h1>Pengingat Deadline Akademik</h1>
        <p>Kelola dan pantau semua deadline akademik Anda dengan mudah</p>
    </section>

    <?php if(\Auth::check()): ?>
        <section class="welcome-section">
            <h2>Selamat datang kembali!</h2>
            <div class="quick-stats">
                <div class="stat-card">
                    <h3>Deadline Mendatang</h3>
                    <p class="stat-number">5</p>
                </div>
                <div class="stat-card">
                    <h3>Tugas Selesai</h3>
                    <p class="stat-number">12</p>
                </div>
                <div class="stat-card">
                    <h3>Persentase Penyelesaian</h3>
                    <p class="stat-number">70%</p>
                </div>
            </div>
        </section>

        <section class="action-section">
            <h2>Menu Utama</h2>
            <div class="action-buttons">
                <a href="/?action=deadlines" class="button">Lihat Semua Deadline</a>
                <a href="/?action=analytics" class="button">Lihat Analitik</a>
                <a href="/?action=add-deadline" class="button primary">+ Tambah Deadline Baru</a>
            </div>
        </section>

        <section class="recent-deadlines">
            <h2>Deadline Terbaru</h2>
            <table>
                <thead>
                    <tr>
                        <th>Mata Kuliah</th>
                        <th>Judul Tugas</th>
                        <th>Deadline</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Pemrograman Web</td>
                        <td>Project UAS</td>
                        <td>30 Desember 2025</td>
                        <td><span class="badge warning">Mendatang</span></td>
                    </tr>
                    <tr>
                        <td>Algoritma</td>
                        <td>Tugas 5</td>
                        <td>29 November 2025</td>
                        <td><span class="badge danger">Urgent</span></td>
                    </tr>
                    <tr>
                        <td>Database</td>
                        <td>Quiz Chapter 8</td>
                        <td>28 November 2025</td>
                        <td><span class="badge success">Selesai</span></td>
                    </tr>
                </tbody>
            </table>
        </section>

    <?php else: ?>
        <section class="login-prompt">
            <h2>Silakan Login untuk Melanjutkan</h2>
            <p>Buat akun atau login untuk menggunakan fitur lengkap aplikasi ini.</p>
            <a href="/?action=login" class="button primary">Login Sekarang</a>
        </section>

        <section class="features">
            <h2>Fitur Utama</h2>
            <div class="feature-list">
                <div class="feature-item">
                    <h3>📅 Kelola Deadline</h3>
                    <p>Tambahkan, edit, dan pantau semua deadline akademik Anda.</p>
                </div>
                <div class="feature-item">
                    <h3>📊 Analitik</h3>
                    <p>Lihat statistik dan grafik penyelesaian tugas Anda.</p>
                </div>
                <div class="feature-item">
                    <h3>⏰ Pengingat</h3>
                    <p>Dapatkan notifikasi untuk deadline yang akan datang.</p>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>