<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    // toggle sidebar (geser kiri / kanan)
    sidebar.classList.toggle('-translate-x-full');

    // toggle overlay (show / hide)
    overlay.classList.toggle('hidden');
}
</script>

<?php
// footer.php - closing tags
?>
</body>
</html>
