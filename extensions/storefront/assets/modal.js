(() => {
  // Several blocks load this file, but the listeners must be added only once.
  if (window.extLabModal) return;
  window.extLabModal = true;

  const openers = new WeakMap();

  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const opener = event.target.closest('[data-ext-lab-open]');
    if (opener) {
      const dialog = document.getElementById(opener.dataset.extLabOpen);
      if (dialog && !dialog.open) {
        openers.set(dialog, opener);
        dialog.showModal();
      }
      return;
    }

    const dialog = event.target.closest('dialog.ext-lab-modal');
    if (dialog && (event.target.closest('[data-ext-lab-close]') || isOnBackdrop(dialog, event))) {
      dialog.close();
    }
  });

  // Runs however the dialog was closed, Escape included. "close" doesn't bubble, so listen while capturing.
  document.addEventListener('close', (event) => openers.get(event.target)?.focus(), true);

  /** A click on the backdrop targets the dialog itself, outside its box. */
  function isOnBackdrop(dialog, event) {
    if (event.target !== dialog) return false;
    const box = dialog.getBoundingClientRect();
    return event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;
  }
})();
