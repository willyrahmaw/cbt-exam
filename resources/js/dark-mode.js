// Dark Mode Handler with LocalStorage Persistence
function applyTheme(isDark) {
    if (isDark) {
        document.documentElement.classList.add('dark');
        if (document.body) {
            document.body.classList.add('dark');
        }
        localStorage.setItem('cbt_theme', 'dark');
    } else {
        document.documentElement.classList.remove('dark');
        if (document.body) {
            document.body.classList.remove('dark');
        }
        localStorage.setItem('cbt_theme', 'light');
    }
}

// Initial theme setup
const savedTheme = localStorage.getItem('cbt_theme');
const isDarkInit = savedTheme === 'dark';
applyTheme(isDarkInit);

// Ensure body has the class once DOM finishes loading
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        applyTheme(localStorage.getItem('cbt_theme') === 'dark');
    });
} else {
    applyTheme(isDarkInit);
}

// Livewire navigation lifecycle hook
document.addEventListener('livewire:navigated', () => {
    applyTheme(localStorage.getItem('cbt_theme') === 'dark');
});

window.toggleCbtTheme = function () {
    const isCurrentlyDark = document.documentElement.classList.contains('dark');
    const newDark = !isCurrentlyDark;
    applyTheme(newDark);
    window.dispatchEvent(new CustomEvent('cbt-theme-changed', { detail: { isDark: newDark } }));
    return newDark;
};

window.isCbtDark = function () {
    return document.documentElement.classList.contains('dark');
};
