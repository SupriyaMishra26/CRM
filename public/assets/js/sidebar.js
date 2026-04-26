document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('[data-sidebar]');
    if (!sidebar) {
        return;
    }

    const logoContainer = document.getElementById('sidebar-logo-container');
    const scrollContainer = document.getElementById('sidebar-scroll-container');
    const toggleUrl = sidebar.dataset.toggleUrl;
    const collapseToggleButtons = document.querySelectorAll('[data-sidebar-toggle]');

    const applyCollapsedState = (collapsed) => {
        sidebar.dataset.collapsed = collapsed ? '1' : '0';
        sidebar.classList.toggle('w-[50px]', collapsed);
        sidebar.classList.toggle('w-[210px]', !collapsed);
        if (logoContainer) {
            logoContainer.classList.toggle('hidden', collapsed);
        }

        sidebar.querySelectorAll('.nav-collapsed').forEach((el) => {
            el.classList.toggle('hidden', !collapsed);
        });
        sidebar.querySelectorAll('.nav-expanded').forEach((el) => {
            el.classList.toggle('hidden', collapsed);
        });
        sidebar.querySelectorAll('.profile-collapsed').forEach((el) => {
            el.classList.toggle('hidden', !collapsed);
        });
        sidebar.querySelectorAll('.profile-expanded').forEach((el) => {
            el.classList.toggle('hidden', collapsed);
        });
    };

    const persistCollapsedState = () => {
        if (!toggleUrl) return;
        fetch(toggleUrl, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        }).catch(() => {});
    };

    const scrollActiveItemIntoView = () => {
        if (!scrollContainer) return;
        const activeLink = scrollContainer.querySelector('a.active');
        if (!activeLink) return;
        requestAnimationFrame(() => {
            const containerRect = scrollContainer.getBoundingClientRect();
            const linkRect = activeLink.getBoundingClientRect();
            const isVisible = linkRect.top >= containerRect.top && linkRect.bottom <= containerRect.bottom;
            if (!isVisible) {
                scrollContainer.scrollTo({
                    top: Math.max(0, activeLink.offsetTop - scrollContainer.offsetTop - 40),
                    behavior: 'smooth',
                });
            }
        });
    };

    const toggleModule = (button) => {
        const wrapper = button.closest('[data-sidebar-module]');
        const submenu = wrapper?.querySelector('.submenu-container');
        const chevron = button.querySelector('[data-sidebar-chevron]');
        if (!submenu) return;

        const isOpen = submenu.classList.contains('max-h-[500px]');
        submenu.classList.toggle('max-h-[500px]', !isOpen);
        submenu.classList.toggle('opacity-100', !isOpen);
        submenu.classList.toggle('max-h-0', isOpen);
        submenu.classList.toggle('opacity-0', isOpen);
        button.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        if (chevron) chevron.classList.toggle('rotate-90', !isOpen);
        setTimeout(scrollActiveItemIntoView, 250);
    };

    /* Desktop collapse toggle */
    collapseToggleButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const collapsed = sidebar.dataset.collapsed === '1';
            applyCollapsedState(!collapsed);
            persistCollapsedState();
        });
    });

    sidebar.querySelectorAll('[data-module-toggle]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            toggleModule(button);
        });
    });

    applyCollapsedState(sidebar.dataset.collapsed === '1');
    setTimeout(scrollActiveItemIntoView, 120);

    if (window.lucide) window.lucide.createIcons();
});
