/**
 * SkillSwap Theme Switcher
 * Handles Light/Dark mode transitions dynamically across all pages
 */

// Immediate execution to prevent flash of light theme
(function() {
    const theme = localStorage.getItem('theme') || 'light';
    if (theme === 'dark') {
        document.documentElement.classList.add('dark-theme');
    }
})();

document.addEventListener('DOMContentLoaded', function() {
    const navLinks = document.querySelector('.nav-links');
    if (navLinks && !document.getElementById('theme-toggle')) {
        const toggleBtn = document.createElement('button');
        toggleBtn.id = 'theme-toggle';
        toggleBtn.type = 'button';
        toggleBtn.style.width = 'auto';
        toggleBtn.style.marginTop = '0';
        toggleBtn.style.padding = '8px 12px';
        toggleBtn.style.background = 'none';
        toggleBtn.style.border = '1px solid var(--border)';
        toggleBtn.style.borderRadius = '8px';
        toggleBtn.style.cursor = 'pointer';
        toggleBtn.style.fontSize = '14px';
        toggleBtn.style.transition = 'all 0.2s';
        
        // Initial state
        const currentTheme = localStorage.getItem('theme') || 'light';
        if (currentTheme === 'dark') {
            toggleBtn.textContent = '☀️ Light';
            toggleBtn.title = 'Switch to Light Theme';
            toggleBtn.style.color = '#f8fafc';
        } else {
            toggleBtn.textContent = '🌙 Dark';
            toggleBtn.title = 'Switch to Dark Theme';
            toggleBtn.style.color = '#334155';
        }
        
        toggleBtn.addEventListener('click', function() {
            if (document.documentElement.classList.contains('dark-theme')) {
                document.documentElement.classList.remove('dark-theme');
                localStorage.setItem('theme', 'light');
                toggleBtn.textContent = '🌙 Dark';
                toggleBtn.title = 'Switch to Dark Theme';
                toggleBtn.style.color = '#334155';
            } else {
                document.documentElement.classList.add('dark-theme');
                localStorage.setItem('theme', 'dark');
                toggleBtn.textContent = '☀️ Light';
                toggleBtn.title = 'Switch to Light Theme';
                toggleBtn.style.color = '#f8fafc';
            }
        });
        
        // Insert as the last link in navbar links
        navLinks.appendChild(toggleBtn);
    }
});
