<header class="header animate-slide-in-right">
  <div class="header-content">
    <h1 class="header-title"><?php echo htmlspecialchars($pageTitle ?? 'CashFlow Pro'); ?></h1>
    <?php if (isset($pageDescription) && $pageDescription): ?>
      <p class="header-subtitle"><?php echo htmlspecialchars($pageDescription); ?></p>
    <?php endif; ?>
  </div>

  <div class="header-actions d-flex align-items-center gap-2">
    <a href="profil.php" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.9rem;">
      <?php echo htmlspecialchars($_SESSION['username'] ?? 'Profil'); ?>
    </a>
    <button onclick="toggleTheme()" class="theme-toggle" title="Changer le thème">
      <svg id="themeIcon" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
      </svg>
    </button>
    
  
  </div>
</header>

<script>
function toggleTheme() {
  const html = document.documentElement;
  const themeIcon = document.getElementById('themeIcon');
  const currentTheme = html.getAttribute('data-theme');
  
  if (currentTheme === 'dark') {
    html.setAttribute('data-theme', 'light');
    themeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />';
    localStorage.setItem('theme', 'light');
  } else {
    html.setAttribute('data-theme', 'dark');
    themeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />';
    localStorage.setItem('theme', 'dark');
  }
}

// Charger le thème sauvegardé
document.addEventListener('DOMContentLoaded', function() {
  const savedTheme = localStorage.getItem('theme') || 'light';
  const html = document.documentElement;
  const themeIcon = document.getElementById('themeIcon');
  
  html.setAttribute('data-theme', savedTheme);
  
  if (savedTheme === 'dark') {
    themeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />';
  }
});
</script>
