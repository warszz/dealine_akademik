<h2>Daftar Deadline</h2>

<a href="/deadlines/form">+ Tambah Deadline</a>
<br><br>

<table border="1" cellpadding="10" cellspacing="0">
    <tr>
        <th>ID</th>
        <th>Judul</th>
        <th>Jatuh Tempo</th>
        <th>Status</th>
        <th>Aksi</th>
    </tr>

    <?php foreach ($deadlines as $d): ?>
    <tr>
        <td><?= $d['id'] ?></td>
        <td><?= $d['judul'] ?></td>
        <td><?= $d['tanggal'] ?></td>
        <td><?= $d['status'] ?></td>
        <td>
            <a href="/deadlines/form?id=<?= $d['id'] ?>">Edit</a> |
            <a href="/deadlines/delete?id=<?= $d['id'] ?>" onclick="return confirm('Hapus?')">Hapus</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
