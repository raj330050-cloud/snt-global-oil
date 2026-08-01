// Theme Switcher Logic for Food Oil Co. (Light / Dark Mode)
(function () {
    const savedTheme = localStorage.getItem('foodoil_theme') || 'light';
    if (savedTheme === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
    } else {
        document.documentElement.setAttribute('data-theme', 'light');
    }
})();

function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('foodoil_theme', newTheme);
    updateThemeUI(newTheme);
}

function updateThemeUI(theme) {
    const icon = document.getElementById('theme-icon');
    const text = document.getElementById('theme-text');
    const btn = document.getElementById('theme-toggle-btn');

    if (icon) {
        if (theme === 'dark') {
            icon.className = 'fas fa-sun me-1 text-warning';
        } else {
            icon.className = 'fas fa-moon me-1';
        }
    }

    if (text) {
        text.textContent = theme === 'dark' ? 'Light Mode' : 'Dark Mode';
    }

    if (btn) {
        if (theme === 'dark') {
            btn.title = "Switch to Light Mode";
        } else {
            btn.title = "Switch to Dark Mode";
        }
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const currentTheme = localStorage.getItem('foodoil_theme') || 'light';
    updateThemeUI(currentTheme);
});
