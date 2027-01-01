(() => {
  if (window.extLabQuote) return;
  window.extLabQuote = true;

  document.addEventListener('submit', (event) => {
    if (!event.target.matches('[data-ext-lab-quote]')) return;
    event.preventDefault();
    submitQuote(event.target);
  });

  async function submitQuote(form) {
    const button = form.querySelector('[type="submit"]');
    button.disabled = true;
    showMessage(form, '', false);

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: new URLSearchParams(formData(form)),
      });

      if (response.ok) {
        // The theme or Shopify can answer 200 with an HTML page, so check that it is our JSON.
        await response.json();
        form.reset();
        showMessage(form, form.dataset.success, false);
      } else if (response.status === 422) {
        const { errors } = await response.json();
        showMessage(form, Object.values(errors).flat().join('\n'), true);
      } else {
        showMessage(form, response.status === 429 ? form.dataset.tooMany : form.dataset.error, true);
      }
    } catch {
      showMessage(form, form.dataset.error, true);
    } finally {
      button.disabled = false;
    }
  }

  /** The fields, with the variant and product the customer has chosen since the page loaded. */
  function formData(form) {
    const data = new FormData(form);

    // Themes keep the chosen variant in the product page's address.
    const variantId = new URLSearchParams(window.location.search).get('variant');
    if (form.dataset.pageProduct === 'true' && variantId) data.set('variantId', variantId);

    // On the quote page the product is a list, and each choice carries its variant and title.
    const choice = form.querySelector('select[name="productId"]')?.selectedOptions[0];
    if (choice) {
      data.set('variantId', choice.dataset.variantId ?? '');
      data.set('productTitle', choice.dataset.title ?? '');
    }

    return data;
  }

  /** textContent, never innerHTML: the message can contain text from the server. */
  function showMessage(form, message, isError) {
    const status = form.querySelector('[data-ext-lab-status]');
    status.textContent = message;
    status.classList.toggle('ext-lab-status--error', isError);
  }
})();
