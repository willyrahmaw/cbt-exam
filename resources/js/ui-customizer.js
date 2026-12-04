// Layout Customizer Handler (Sidebar & Navbar Floating/Docked + Collapse Persistence)
export function applyCbtLayoutPreferences() {
    const sidebarMode = localStorage.getItem('cbt_sidebar_mode') || 'floating';
    const navbarMode = localStorage.getItem('cbt_navbar_mode') || 'floating';
    const bgMode = localStorage.getItem('cbt_bg_mode') || 'education';
    const radiusMode = localStorage.getItem('cbt_radius_mode') || 'sharp';

    document.documentElement.setAttribute('data-sidebar-mode', sidebarMode);
    document.documentElement.setAttribute('data-navbar-mode', navbarMode);
    document.documentElement.setAttribute('data-bg-mode', bgMode);
    document.documentElement.setAttribute('data-radius-mode', radiusMode);
}

applyCbtLayoutPreferences();

document.addEventListener('livewire:navigated', () => {
    applyCbtLayoutPreferences();
});

window.cbtSetSidebarMode = function (mode) {
    const valid = mode === 'docked' ? 'docked' : 'floating';
    localStorage.setItem('cbt_sidebar_mode', valid);
    document.documentElement.setAttribute('data-sidebar-mode', valid);
    window.dispatchEvent(new CustomEvent('cbt-layout-changed', { detail: { sidebarMode: valid } }));
    return valid;
};

window.cbtSetNavbarMode = function (mode) {
    const valid = mode === 'docked' ? 'docked' : 'floating';
    localStorage.setItem('cbt_navbar_mode', valid);
    document.documentElement.setAttribute('data-navbar-mode', valid);
    window.dispatchEvent(new CustomEvent('cbt-layout-changed', { detail: { navbarMode: valid } }));
    return valid;
};

window.cbtSetRadiusMode = function (mode) {
    const valid = ['sharp', 'subtle', 'smooth', 'pill'].includes(mode) ? mode : 'sharp';
    localStorage.setItem('cbt_radius_mode', valid);
    document.documentElement.setAttribute('data-radius-mode', valid);
    window.dispatchEvent(new CustomEvent('cbt-layout-changed', { detail: { radiusMode: valid } }));
    return valid;
};
