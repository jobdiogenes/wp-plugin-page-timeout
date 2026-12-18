(function () {
  'use strict';

  function closeBranch(item) {
    item.classList.remove('wrdm-submenu-open');
    var button = item.querySelector(':scope > .wrdm-submenu-toggle');
    if (button) button.setAttribute('aria-expanded', 'false');
    item.querySelectorAll('.wrdm-submenu-open').forEach(function (child) {
      child.classList.remove('wrdm-submenu-open');
      var childButton = child.querySelector(':scope > .wrdm-submenu-toggle');
      if (childButton) childButton.setAttribute('aria-expanded', 'false');
    });
  }

  document.addEventListener('click', function (event) {
    var mainToggle = event.target.closest('.wrdm-menu-toggle');
    if (mainToggle) {
      var nav = mainToggle.closest('.wrdm-nav');
      var expanded = mainToggle.getAttribute('aria-expanded') === 'true';
      mainToggle.setAttribute('aria-expanded', String(!expanded));
      nav.classList.toggle('is-open', !expanded);
      if (expanded) {
        nav.querySelectorAll('.wrdm-submenu-open').forEach(closeBranch);
      }
      return;
    }

    var submenuToggle = event.target.closest('.wrdm-submenu-toggle');
    if (submenuToggle) {
      var item = submenuToggle.closest('.menu-item');
      var isOpen = item.classList.contains('wrdm-submenu-open');
      var siblings = item.parentElement ? item.parentElement.children : [];
      Array.prototype.forEach.call(siblings, function (sibling) {
        if (sibling !== item && sibling.classList.contains('wrdm-submenu-open')) closeBranch(sibling);
      });
      item.classList.toggle('wrdm-submenu-open', !isOpen);
      submenuToggle.setAttribute('aria-expanded', String(!isOpen));
      return;
    }

    document.querySelectorAll('.wrdm-nav').forEach(function (nav) {
      if (!nav.contains(event.target)) {
        nav.querySelectorAll('.wrdm-submenu-open').forEach(closeBranch);
        nav.classList.remove('is-open');
        var toggle = nav.querySelector('.wrdm-menu-toggle');
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
      }
    });
  });

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.wrdm-nav').forEach(function (nav) {
      nav.querySelectorAll('.wrdm-submenu-open').forEach(closeBranch);
      nav.classList.remove('is-open');
      var toggle = nav.querySelector('.wrdm-menu-toggle');
      if (toggle) {
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
      }
    });
  });
})();
