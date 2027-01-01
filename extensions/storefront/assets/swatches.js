(() => {
  if (window.extLabSwatches) return;
  window.extLabSwatches = true;

  // The variant pickers of Dawn (new and old) and Horizon.
  const PICKERS = 'variant-selects, variant-radios, variant-picker';

  // Listening on the document keeps this working after the theme re-renders the section.
  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;

    const swatch = event.target.closest('.ext-lab-swatch');
    const wrapper = swatch?.closest('[data-ext-lab-swatches]');
    if (!wrapper) return;

    const variant = variantFor(wrapper, swatch.dataset.colour);
    if (!variant) return;

    if (wrapper.dataset.pageProduct === 'true' && selectInPicker(wrapper, variant)) {
      markSelected(wrapper, variant);
    } else {
      const url = new URL(wrapper.dataset.productUrl, window.location.origin);
      url.searchParams.set('variant', variant.id);
      window.location.assign(url);
    }
  });

  // The customer used the theme's own picker: move the selected mark to match.
  document.addEventListener('change', (event) => {
    if (!(event.target instanceof Element) || !event.target.closest(PICKERS)) return;

    document.querySelectorAll('[data-ext-lab-swatches][data-page-product="true"]').forEach((wrapper) => {
      const chosen = optionGroups(wrapper)?.map(chosenValue);
      const variant = chosen && variants(wrapper).find(({ options }) => options.every((value, i) => value === chosen[i]));
      if (variant) markSelected(wrapper, variant);
    });
  });

  // The theme replaces its picker after each choice, so hide the colours again whenever the page changes.
  hideThemeColours();
  if (document.querySelector('[data-hide-theme-colours="true"]') || window.Shopify?.designMode) {
    new MutationObserver(hideThemeColours).observe(document.body, { childList: true, subtree: true });
  }

  function hideThemeColours() {
    document.querySelectorAll('[data-hide-theme-colours="true"][data-page-product="true"]').forEach((wrapper) => {
      if (!everyColourHasASwatch(wrapper)) return;

      const group = optionGroups(wrapper)?.[wrapper.dataset.colourIndex];
      // A dropdown's label sits outside it, so hide the box around both, if it's one we know.
      const row = group?.matches('select') ? group.closest('.product-form__input, .variant-option') : group;
      row?.classList.add('ext-lab-hidden');
    });
  }

  /** False when a colour has no swatch or shares one: hiding the theme's options would make it impossible to choose. */
  function everyColourHasASwatch(wrapper) {
    const index = Number(wrapper.dataset.colourIndex);
    if (index < 0) return false;

    const all = variants(wrapper);
    const count = (values) => new Set(values).size;
    const pairs = count(all.map(({ colour, options }) => `${colour}|${options[index]}`));

    return all.every(({ colour }) => colour)
      && pairs === count(all.map(({ colour }) => colour))
      && pairs === count(all.map(({ options }) => options[index]));
  }

  function variants(wrapper) {
    return JSON.parse(wrapper.querySelector('[data-ext-lab-variants]').textContent);
  }

  /** The variant with this colour that keeps the most of the other chosen options, such as the size. */
  function variantFor(wrapper, colour) {
    const chosen = optionGroups(wrapper)?.map(chosenValue) ?? [];
    const score = ({ options }) => options.filter((value, i) => value === chosen[i]).length;

    return variants(wrapper)
      .filter((variant) => variant.colour === colour)
      .reduce((best, variant) => (best && score(best) >= score(variant) ? best : variant), null);
  }

  /** The theme's controls, one per product option in order, or null when they aren't recognised. */
  function optionGroups(wrapper) {
    const scope = wrapper.closest('.shopify-section') ?? document;
    const picker = scope.querySelector(PICKERS) ?? document.querySelector(PICKERS);
    if (!picker) return null;

    const groups = [...picker.querySelectorAll('fieldset, select')]
      .filter((group) => group.matches('select') || group.querySelector('input[type="radio"]'));

    return groups.length === variants(wrapper)[0].options.length ? groups : null;
  }

  function chosenValue(group) {
    return group.matches('select')
      ? group.selectedOptions[0]?.value
      : group.querySelector('input[type="radio"]:checked')?.value;
  }

  /** Use the theme's own controls, so its price, image and buy button update too. */
  function selectInPicker(wrapper, variant) {
    const groups = optionGroups(wrapper);
    if (!groups) return false;

    const controls = groups.map((group, i) =>
      [...group.querySelectorAll('option, input[type="radio"]')].find(({ value }) => value === variant.options[i]));
    if (controls.includes(undefined)) return false;

    groups.forEach((group, i) => {
      if (chosenValue(group) === variant.options[i]) return;

      if (group.matches('select')) {
        group.value = variant.options[i];
        group.dispatchEvent(new Event('change', { bubbles: true }));
      } else {
        controls[i].click();
      }
    });

    return true;
  }

  function markSelected(wrapper, { colour, options }) {
    const name = wrapper.querySelector('[data-ext-lab-swatch-name]');
    if (name) name.textContent = options[wrapper.dataset.colourIndex];

    wrapper.querySelectorAll('.ext-lab-swatch').forEach((swatch) => {
      swatch.setAttribute('aria-pressed', String(swatch.dataset.colour === colour));
    });
  }
})();
