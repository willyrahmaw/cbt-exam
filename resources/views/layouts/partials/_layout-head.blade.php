<script>
    (function () {
        if (localStorage.getItem('cbt_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        const sidebarMode = localStorage.getItem('cbt_sidebar_mode') || 'floating';
        const navbarMode = localStorage.getItem('cbt_navbar_mode') || 'floating';
        const bgMode = localStorage.getItem('cbt_bg_mode') || 'education';
        const radiusMode = localStorage.getItem('cbt_radius_mode') || 'sharp';
        document.documentElement.setAttribute('data-sidebar-mode', sidebarMode);
        document.documentElement.setAttribute('data-navbar-mode', navbarMode);
        document.documentElement.setAttribute('data-bg-mode', bgMode);
        document.documentElement.setAttribute('data-radius-mode', radiusMode);

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        window.cbtLayoutShell = function () {
            return {
                sidebarCollapsed: localStorage.getItem('cbt_sidebar_collapsed') === 'true',
                sidebarMode: localStorage.getItem('cbt_sidebar_mode') || 'floating',
                navbarMode: localStorage.getItem('cbt_navbar_mode') || 'floating',
                bgMode: localStorage.getItem('cbt_bg_mode') || 'education',
                radiusMode: localStorage.getItem('cbt_radius_mode') || 'sharp',
                customizerOpen: false,
                mobileSidebarOpen: false,
                toggleSidebar() {
                    this.sidebarCollapsed = !this.sidebarCollapsed;
                    localStorage.setItem('cbt_sidebar_collapsed', this.sidebarCollapsed);
                },
                setSidebarMode(mode) {
                    this.sidebarMode = mode === 'docked' ? 'docked' : 'floating';
                    localStorage.setItem('cbt_sidebar_mode', this.sidebarMode);
                    document.documentElement.setAttribute('data-sidebar-mode', this.sidebarMode);
                },
                setNavbarMode(mode) {
                    this.navbarMode = mode === 'docked' ? 'docked' : 'floating';
                    localStorage.setItem('cbt_navbar_mode', this.navbarMode);
                    document.documentElement.setAttribute('data-navbar-mode', this.navbarMode);
                },
                setBgMode(mode) {
                    this.bgMode = ['education', 'grid', 'clean'].includes(mode) ? mode : 'education';
                    localStorage.setItem('cbt_bg_mode', this.bgMode);
                    document.documentElement.setAttribute('data-bg-mode', this.bgMode);
                },
                setRadiusMode(mode) {
                    this.radiusMode = ['sharp', 'subtle', 'smooth', 'pill'].includes(mode) ? mode : 'sharp';
                    localStorage.setItem('cbt_radius_mode', this.radiusMode);
                    document.documentElement.setAttribute('data-radius-mode', this.radiusMode);
                },
                resetLayoutPreferences() {
                    this.setSidebarMode('floating');
                    this.setNavbarMode('floating');
                    this.setBgMode('education');
                    this.setRadiusMode('sharp');
                    this.sidebarCollapsed = false;
                    localStorage.setItem('cbt_sidebar_collapsed', 'false');
                },
            };
        };
    })();
</script>
