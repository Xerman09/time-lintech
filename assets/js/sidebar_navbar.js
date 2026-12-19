    // Sidebar expand/collapse
    const toggleSidebar = document.getElementById('toggleSidebar');
    const sidebar = document.getElementById('sidebar');
    const labels = () => Array.from(sidebar.querySelectorAll('.sidebar-text'));
    let collapsed = false;

    toggleSidebar.addEventListener('click', () => {
      collapsed = !collapsed;
      sidebar.style.width = collapsed ? '80px' : '20rem';
      labels().forEach(el => el.classList.toggle('hidden', collapsed));
      document.body.classList.toggle('collapsed', collapsed);

      document.querySelectorAll('.js-submenu').forEach(s => {
        if (collapsed) s.classList.add('hidden');
      });
      document.querySelectorAll('.js-accordion').forEach(btn => {
        if (collapsed) btn.setAttribute('aria-expanded', 'false');
        const caret = btn.querySelector('.js-caret');
        if (caret && collapsed) caret.classList.remove('rotate-180');
      });
    });

    // Accordion
    document.querySelectorAll('.js-accordion').forEach(btn => {
      const panel = document.querySelector(btn.dataset.target);
      const caret = btn.querySelector('.js-caret');
      const expanded = btn.getAttribute('aria-expanded') === 'true';
      panel.classList.toggle('hidden', !expanded);
      if (caret) caret.classList.toggle('rotate-180', expanded);

      btn.addEventListener('click', () => {
        if (document.body.classList.contains('collapsed')) return;
        const open = btn.getAttribute('aria-expanded') === 'true';
        btn.setAttribute('aria-expanded', String(!open));
        panel.classList.toggle('hidden', open);
        if (caret) caret.classList.toggle('rotate-180', !open);
      });
    });

    // Profile dropdown (only bind if nav_bar.php did not already bind it)
    const userBtn = document.getElementById('userBtn');
    const userMenu = document.getElementById('userMenu');
    if (userBtn && userMenu && !userBtn.dataset.dropdownBound) {
      userBtn.dataset.dropdownBound = '1';
      const items = () => Array.from(userMenu.querySelectorAll('.menu-item'));
      const isOpen = () => !userMenu.classList.contains('invisible');

      function openMenu() {
        userMenu.classList.remove('invisible', 'opacity-0', 'scale-95');
        userMenu.classList.add('opacity-100', 'scale-100');
        userBtn.setAttribute('aria-expanded', 'true');
        const first = items()[0];
        if (first) first.focus();
      }

      function closeMenu() {
        userMenu.classList.add('invisible', 'opacity-0', 'scale-95');
        userMenu.classList.remove('opacity-100', 'scale-100');
        userBtn.setAttribute('aria-expanded', 'false');
      }

      userBtn.addEventListener('click', e => {
        e.stopPropagation();
        const nm = document.getElementById('notifMenu');
        const nb = document.getElementById('notifBtn');
        if (nm && nb) {
          nm.classList.add('invisible', 'opacity-0', 'scale-95');
          nm.classList.remove('opacity-100', 'scale-100');
          nb.setAttribute('aria-expanded', 'false');
        }
        isOpen() ? closeMenu() : openMenu();
      });
      document.addEventListener('click', e => {
        if (isOpen() && !userMenu.contains(e.target) && !userBtn.contains(e.target)) closeMenu();
      });
      document.addEventListener('keydown', e => {
        if (!isOpen()) return;
        const list = items();
        const idx = list.indexOf(document.activeElement);
        if (e.key === 'Escape') {
          closeMenu();
          userBtn.focus();
        }
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          (list[idx + 1] || list[0]).focus();
        }
        if (e.key === 'ArrowUp') {
          e.preventDefault();
          (list[idx - 1] || list[list.length - 1]).focus();
        }
      });
    }