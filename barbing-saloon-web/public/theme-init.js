(function () {
  try {
    var stored = localStorage.getItem('theme') || localStorage.getItem('vueuse-color-scheme');
    var root = document.documentElement;
    var isDark = stored === 'dark';

    if (isDark) {
      root.setAttribute('data-theme', 'dark');
      root.classList.add('dark');
      root.classList.remove('light');
    } else {
      root.setAttribute('data-theme', 'light');
      root.classList.add('light');
      root.classList.remove('dark');
    }
  } catch {
    // Ignore restricted storage access
  }
})();
