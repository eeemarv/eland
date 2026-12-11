import { Controller } from '@hotwired/stimulus';

let fetchQueueChain = Promise.resolve();
export default class extends Controller {
  static values = {
    url: String,
    ignoreValue: String
  };
  static targets = ['input', 'helpText'];

  async connect() {
    // Disable browser native autocomplete to prevent overlapping suggestions
    this.inputTarget.setAttribute('autocomplete', 'off');

    this.existingValues = null;

    // Defer fetch
    if (document.readyState !== 'complete') {
      await new Promise(resolve => window.addEventListener('load', resolve, { once: true }));
    }

    fetchQueueChain = fetchQueueChain.then(async () => {

      try {
        const response = await fetch(this.urlValue, {
          headers: { 'Accept': 'application/json' },
          method: "GET",
        });
        if (!response.ok){
          throw new Error(`HTTP ${response.status} for ${this.urlValue}`); 
        } 
        const data = await response.json();
        const dataAry = Array.isArray(data) ? data : [];
        const ignore = this.ignoreValueValue.toLowerCase();
        this.existingValues = dataAry.filter(v => v.toLowerCase() !== ignore);
      } catch (e) {
        console.error('unique-check: fetch failed', e);
        this.existingValues = [];   // fail closed: no suggestions, no false errors
      }
    });

    await fetchQueueChain;
  }

  check() {
    if (!this.existingValues){
      return;
    }
    const value = this.inputTarget.value.trim().toLowerCase();
    const parent = this.inputTarget.closest('.form-group');

    if (value === '') {
      this.reset();
      return;
    }

    // 1. Exact match control
    const isDuplicate = this.existingValues.some(v => v.toLowerCase() === value);
    parent.classList.toggle('has-error', isDuplicate);

    // 2. Filter suggestions (prefix match)
    const matches = this.existingValues
      .filter(v => v.toLowerCase().startsWith(value));

    this.renderHelpText(matches);
  }

  renderHelpText(matches) {
    if (matches.length === 0) {
      this.helpTextTarget.classList.add('hidden');
      return;
    }

    let displayTags = matches.slice(0, 10).join(', ');
    if (matches.length > 10) {
      displayTags += ', ...';
    }

    // Show helpTextTarget; the translation string is already in the HTML
    this.helpTextTarget.classList.remove('hidden');
    // We fill a span within the help-text with the results
    const listElement = this.helpTextTarget.querySelector('[data-list]');
    if (listElement) listElement.textContent = displayTags;
  }

  reset() {
    this.inputTarget.closest('.form-group').classList.remove('has-error');
    this.helpTextTarget.classList.add('hidden');
  }
}
