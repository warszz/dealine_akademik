document.addEventListener('DOMContentLoaded', function () {

    /* =========================
       SIDEBAR HANDLER
       ========================= */
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    const openBtn = document.getElementById('openSidebar') || document.getElementById('menuBtn');
    const closeBtn = document.getElementById('closeSidebar');

    const safe = el => el !== null && el !== undefined;

    function openSidebar() {
        if (!safe(sidebar) || !safe(overlay)) return;
        sidebar.classList.add('show');
        overlay.classList.add('show');
    }

    function closeSidebar() {
        if (!safe(sidebar) || !safe(overlay)) return;
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
    }

    if (safe(openBtn)) {
        openBtn.addEventListener('click', function (e) {
            e.preventDefault();
            openSidebar();
        });
    }

    if (safe(closeBtn)) {
        closeBtn.addEventListener('click', function (e) {
            e.preventDefault();
            closeSidebar();
        });
    }

    if (safe(overlay)) {
        overlay.addEventListener('click', closeSidebar);
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeSidebar();
    });

    /* =========================
       ADD MODAL
       ========================= */
    const addModal = document.getElementById('addModal');
    const openAddBtn = document.getElementById('openAddModal');
    const closeAddBtn = document.getElementById('closeAdd');
    const cancelAddBtn = document.getElementById('cancelAdd');

    if (safe(openAddBtn)) openAddBtn.addEventListener('click', () => {
        addModal.classList.remove('hidden');
        addModal.classList.add('modal-flex');
    });

    if (safe(closeAddBtn)) closeAddBtn.addEventListener('click', () => {
        addModal.classList.add('hidden');
        addModal.classList.remove('modal-flex');
    });

    if (safe(cancelAddBtn)) cancelAddBtn.addEventListener('click', () => {
        addModal.classList.add('hidden');
        addModal.classList.remove('modal-flex');
    });

    /* =========================
       EDIT MODAL
       ========================= */
    const editModal = document.getElementById('editModal');
    const closeEditBtn = document.getElementById('closeEdit');
    const cancelEditBtn = document.getElementById('cancelEdit');

    if (safe(closeEditBtn)) closeEditBtn.addEventListener('click', () => {
        editModal.classList.add('hidden');
        editModal.classList.remove('modal-flex');
    });

    if (safe(cancelEditBtn)) cancelEditBtn.addEventListener('click', () => {
        editModal.classList.add('hidden');
        editModal.classList.remove('modal-flex');
    });

    window.openEditModal = function (id, data) {
        try {
            if (typeof data === 'string') data = JSON.parse(data);
        } catch (e) { }

        const byId = id => document.getElementById(id);

        if (byId('edit-id')) byId('edit-id').value = id;
        if (byId('edit-title')) byId('edit-title').value = data.title || '';
        if (byId('edit-description')) byId('edit-description').value = data.description || '';
        if (byId('edit-due_date')) byId('edit-due_date').value = data.due_date || '';
        if (byId('edit-priority')) byId('edit-priority').value = data.priority || 'sedang';
        if (byId('edit-category')) byId('edit-category').value = data.category || '';

        if (safe(editModal)) {
            editModal.classList.remove('hidden');
            editModal.classList.add('modal-flex');
        }
    };
});

