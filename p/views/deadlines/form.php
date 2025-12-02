<h2><?= isset($data) ? "Edit Deadline" : "Tambah Deadline" ?></h2>

<form action="/deadlines/save" method="POST">
    
    <?php if (isset($data)): ?>
        <input type="hidden" name="id" value="<?= $data['id'] ?>">
    <?php endif; ?>

    <label>Judul</label><br>
    <input type="text" name="judul" value="<?= $data['judul'] ?? '' ?>" required><br><br>

    <label>Tanggal Deadline</label><br>
    <input type="date" name="tanggal" value="<?= $data['tanggal'] ?? '' ?>" required><br><br>

    <label>Status</label><br>
    <select name="status" required>
        <option value="Pending"   <?= isset($data) && $data['status']=="Pending" ? "selected" : "" ?>>Pending</option>
        <option value="Selesai"   <?= isset($data) && $data['status']=="Selesai" ? "selected" : "" ?>>Selesai</option>
    </select><br><br>

    <button type="submit">Simpan</button>
</form>

<p><a href="/deadlines/list">Kembali</a></p>
