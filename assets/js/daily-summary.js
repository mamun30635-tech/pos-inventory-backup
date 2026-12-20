(function () {
  function lock(on) {
    document.body.classList.toggle('ds-modal-on', !!on);
    document.documentElement.classList.toggle('ds-modal-on', !!on);
  }

  function boxes() {
    return document.querySelectorAll('.ds-modal');
  }

  function closeAll() {
    var any = false;
    boxes().forEach(function (el) {
      if (el.classList.contains('open')) {
        any = true;
      }
      el.classList.remove('open');
      el.setAttribute('aria-hidden', 'true');
    });
    lock(false);
    return any;
  }

  window.ameDsClose = closeAll;

  function openModal(id) {
    var box = document.getElementById(id);
    if (!box) {
      return;
    }
    boxes().forEach(function (el) {
      if (el !== box) {
        el.classList.remove('open');
        el.setAttribute('aria-hidden', 'true');
      }
    });
    if (box.parentNode !== document.body) {
      document.body.appendChild(box);
    }
    box.classList.add('open');
    box.setAttribute('aria-hidden', 'false');
    lock(true);
  }

  window.ameDsOpen = openModal;

  document.querySelectorAll('[data-ds-open]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      openModal(btn.getAttribute('data-ds-open'));
    });
  });

  document.querySelectorAll('[data-ds-close]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      closeAll();
    });
  });

  boxes().forEach(function (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target === modal) {
        closeAll();
      }
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeAll();
    }
  });

  var date = document.getElementById('ds-date');
  if (date) {
    date.addEventListener('change', function () {
      if (date.form) {
        date.form.submit();
      }
    });
  }
})();
