document.addEventListener('DOMContentLoaded', () => {
    // 1. Pindah Tab Posts & Reposts
    const profileTabs = document.querySelectorAll('.profile-tab');
    const postsPanel = document.getElementById('profilePostsPanel');
    const repostsPanel = document.getElementById('profileRepostsPanel');

    profileTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.getAttribute('data-profile-tab');
            profileTabs.forEach((t) => {
                const isSelected = t === tab;
                t.classList.toggle('border-[#F0D79A]', isSelected);
                t.classList.toggle('text-[#FFFFFF]', isSelected);
                t.classList.toggle('border-transparent', !isSelected);
                t.classList.toggle('text-[#C7D2E0]/70', !isSelected);
            });
            postsPanel?.classList.toggle('hidden', target !== 'posts');
            repostsPanel?.classList.toggle('hidden', target !== 'reposts');
        });
    });

    // 2. Menu Titik Tiga pada Postingan di Profile
    document.querySelectorAll('.profile-post-more').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const menu = btn.nextElementSibling;
            document.querySelectorAll('.profile-post-menu').forEach((m) => {
                if (m !== menu) m.classList.add('hidden');
            });
            menu?.classList.toggle('hidden');
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('.profile-post-menu').forEach((m) => m.classList.add('hidden'));
    });

    // 3. Modal Edit Profile (Preview langsung di UI Profile)
    const editModal = document.getElementById('editProfileModal');
    const openBtn = document.getElementById('openEditProfileModalBtn');
    const closeBtn = document.getElementById('closeEditProfileModalBtn');
    const cancelBtn = document.getElementById('cancelEditProfileModalBtn');
    const profileModalForm = document.getElementById('profileModalForm');

    const modalAvatarInput = document.getElementById('modalAvatarInput');
    const modalAvatarPreview = document.getElementById('modalAvatarPreview');
    const modalDisplayName = document.getElementById('modalDisplayName');
    const modalUsername = document.getElementById('modalUsername');
    const modalBio = document.getElementById('modalBio');
    const bioCharCount = document.getElementById('bioCharCount');

    const pageAvatar = document.getElementById('profilePageAvatar');
    const pageName = document.getElementById('profilePageName');
    const pageUsername = document.getElementById('profilePageUsername');
    const pageBio = document.getElementById('profilePageBio');

    let tempAvatarDataUrl = '';

    function updateBioCounter() {
        if (bioCharCount && modalBio) {
            bioCharCount.textContent = `${modalBio.value.length} / 150`;
        }
    }

    openBtn?.addEventListener('click', () => {
        updateBioCounter();
        editModal?.classList.remove('hidden');
    });

    function closeEditModal() {
        editModal?.classList.add('hidden');
    }

    closeBtn?.addEventListener('click', closeEditModal);
    cancelBtn?.addEventListener('click', closeEditModal);
    editModal?.addEventListener('click', (e) => {
        if (e.target === editModal) closeEditModal();
    });

    modalBio?.addEventListener('input', updateBioCounter);

    modalAvatarInput?.addEventListener('change', () => {
        const file = modalAvatarInput.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            tempAvatarDataUrl = String(ev.target?.result || '');
            if (modalAvatarPreview && tempAvatarDataUrl) {
                modalAvatarPreview.src = tempAvatarDataUrl;
            }
        };
        reader.readAsDataURL(file);
    });

    profileModalForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const newName = modalDisplayName?.value.trim() || '';
        const newUser = (modalUsername?.value.trim() || '').replace(/^@/, '');
        const newBio = modalBio?.value.trim() || '';

        if (newName && pageName) pageName.textContent = newName;
        if (newUser && pageUsername) pageUsername.textContent = `@${newUser}`;
        if (pageBio) pageBio.textContent = newBio || 'No bio yet.';
        if (tempAvatarDataUrl && pageAvatar) pageAvatar.src = tempAvatarDataUrl;

        closeEditModal();
    });
});