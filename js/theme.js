// Theme toggle functionality
document.addEventListener('DOMContentLoaded', function() {
    const themeToggle = document.getElementById('theme-toggle');
    const html = document.documentElement;

    // Check for saved theme preference or default to light mode
    const currentTheme = localStorage.getItem('theme') || 'light';
    html.classList.toggle('dark', currentTheme === 'dark');

    if (themeToggle) {
        // Update toggle button icon based on current theme
        updateThemeIcon(currentTheme);

        themeToggle.addEventListener('click', function() {
            const isDark = html.classList.toggle('dark');
            const newTheme = isDark ? 'dark' : 'light';

            // Save theme preference
            localStorage.setItem('theme', newTheme);

            // Update icon
            updateThemeIcon(newTheme);
        });
    }

    function updateThemeIcon(theme) {
        const icon = themeToggle.querySelector('i');
        if (icon) {
            if (theme === 'dark') {
                icon.setAttribute('data-lucide', 'sun');
            } else {
                icon.setAttribute('data-lucide', 'moon');
            }
            // Re-initialize Lucide icons
            if (window.lucide) {
                lucide.createIcons();
            }
        }
    }
});
