<style>
  #mta-modals .modal-dialog {
    max-width: 700px;
    margin: 1rem auto;
    width: calc(100% - 2rem);
    min-height: calc(100% - 2rem);
    max-height: calc(100% - 2rem);
  }

  #mta-modals .modal-content {
    --mta-gutter: 26px;
    --mta-line: #e4e7ec;
    --mta-muted: #647084;
    color: #202939;
    border-radius: 12px;
  }

  #mta-modals .modal-header { padding: 21px var(--mta-gutter) 17px; }
  #mta-modals .modal-title { font-size: 1rem; font-weight: 700; line-height: 1.3; }
  #mta-modals .modal-header small { display: block; margin-top: 4px; font-size: .8rem; }

  #mta-modals .btn-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 24px;
    height: 24px;
    margin-left: 8px;
    padding: 0;
    border: 0;
    border-radius: 4px;
    font-size: 11px;
  }

  #mta-modals .mta-cancel:hover { background: #eef0f4; color: #202939; }
  #mta-modals .modal-body { padding: 21px var(--mta-gutter) 24px; }

  #mta-modals .mta-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px 20px;
  }

  #mta-modals .mta-fields + .mta-fields {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid var(--mta-line);
  }

  #mta-modals .mta-fields > * { min-width: 0; }
  #mta-modals .mta-wide { grid-column: 1 / -1; }
  #mta-modals dl.mta-fields { margin-bottom: 0; padding-left: 0; }
  #mta-modals dt {
    margin-bottom: 4px;
    color: var(--mta-muted);
    font-size: .8125rem;
    font-weight: 600;
  }

  #mta-modals dd {
    margin: 0;
    font-size: .9375rem;
    line-height: 1.45;
    overflow-wrap: anywhere;
  }

  #mta-modals .mta-text { white-space: pre-wrap; }
  #mta-modals .mta-muted { color: var(--mta-muted); font-weight: 400; }
  #mta-modals .mta-receipt { display: flex; flex-direction: column; gap: 4px; }
  #mta-modals .mta-filename { overflow-wrap: anywhere; }
  #mta-modals .mta-receipt-links { display: flex; flex-wrap: wrap; gap: 4px 18px; }
  #mta-modals .mta-receipt-links a {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 30px;
    color: #4b49ac;
    font-size: .875rem;
    font-weight: 600;
  }

  #mta-modals label {
    display: block;
    margin: 0 0 6px;
    color: #354052;
    font-size: .875rem;
    font-weight: 600;
    line-height: 1.4;
  }

  #mta-modals .form-control, #mta-modals .custom-select, #mta-modals .select2-selection--single {
    min-width: 0;
    height: 42px;
    padding: 0 12px;
    border: 1px solid #cdd3dc;
    border-radius: 6px;
    font-size: .9rem;
    color: inherit;
  }

  #mta-modals .custom-select { padding-right: 30px; }
  #mta-modals .select2-selection__rendered { line-height: 40px; padding-left: 0; color: inherit; }
  #mta-modals .select2-selection__arrow { height: 40px; right: 7px; }
  #mta-modals .form-control::placeholder, #mta-modals .custom-select:invalid,
  #mta-modals .select2-selection__placeholder { color: var(--mta-muted); }

  #mta-modals textarea.form-control {
    height: auto;
    padding: 9px 12px;
    line-height: 1.5;
    resize: vertical;
  }

  #mta-modals .mta-request textarea { resize: none; }

  #mta-modals [name="liters_loaded"]:out-of-range { border-color: #c03940; }
  #mta-modals [name="liters_loaded"]:out-of-range + .invalid-feedback { display: block; }

  #mta-modals .form-control:focus, #mta-modals .custom-select:focus,
  #mta-modals .select2-selection--single:focus,
  #mta-modals button:focus-visible { outline: 2px solid #4b49ac; outline-offset: 1px; }

  #mta-modals .mta-price { position: relative; }
  #mta-modals .mta-price span {
    position: absolute;
    left: 12px;
    line-height: 42px;
    color: var(--mta-muted);
    pointer-events: none;
  }
  #mta-modals .mta-price input { padding-left: 30px; }

  #mta-modals input[type="file"] {
    padding: 0 10px 0 0;
    line-height: 40px;
    text-overflow: ellipsis;
    cursor: pointer;
  }
  #mta-modals input[type="file"]::file-selector-button {
    margin-right: 10px;
    padding: 0 12px;
    height: 100%;
    border: 0;
    border-right: 1px solid var(--mta-line);
    background: #f6f7f9;
    color: #354052;
    font: inherit;
    font-weight: 600;
    cursor: pointer;
  }

  #mta-modals .modal-footer {
    flex-direction: row;
    gap: 8px;
    padding: 16px var(--mta-gutter);
    border-top: 1px solid var(--mta-line);
    background: #fafbfc;
    border-radius: 0 0 12px 12px;
  }

  #mta-modals .mta-total { margin: 0 auto 0 0; }
  #mta-modals .mta-total > span, #mta-modals .mta-total label { margin: 0; color: var(--mta-muted); font-size: .8125rem; }
  #mta-modals .mta-total strong, #mta-modals output { display: block; font-size: 1.35rem; font-weight: 700; font-variant-numeric: tabular-nums; }
  #mta-modals .modal-footer .btn { margin: 0; padding: 12px 18px; border-radius: 6px; }
  #mta-modals .mta-cancel { color: #475467; }

  @media (max-width: 575.98px) {
    #mta-modals .modal-content { --mta-gutter: 16px; }
    #mta-modals .modal-title { font-size: 1.125rem; }
    #mta-modals .modal-header, #mta-modals .modal-body, #mta-modals .modal-footer { padding-block: 15px; }
    #mta-modals .mta-fields { grid-template-columns: minmax(0, 1fr); gap: 14px; }
    #mta-modals .form-control, #mta-modals .custom-select { font-size: 1rem; }
    #mta-modals .modal-footer { gap: 6px; }
    #mta-modals .modal-footer .btn { padding: 12px 9px; }
    #mta-modals .mta-total strong, #mta-modals output { font-size: 1.125rem; }
  }

  @media (max-width: 399.98px) {
    #mta-modals .mta-total { display: flex; justify-content: space-between; align-items: center; width: 100%; }
    #mta-modals .modal-footer .btn { flex: 1; white-space: normal; }
  }
</style>

<script>
$(function () {
  const modals = $('#mta-modals');
  const pesos = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });

  function computeMtaAmount(form) {
    const fields = form.elements;
    const liters = fields.liters_loaded;
    const price = fields.petron_price;
    let amount = null;
    if (liters.validity.valid && price.validity.valid) {
      // Remove floating-point noise at half-cent boundaries before rounding as in PHP.
      const cents = Number((liters.valueAsNumber * price.valueAsNumber * 100).toPrecision(14));
      amount = Math.sign(cents) * Math.round(Math.abs(cents)) / 100;
    }
    form.querySelector('output').value = pesos.format(amount || 0);
    if (fields.mta_amount) {
      fields.mta_amount.value = amount === null ? '' : amount.toFixed(2);
    }
  }

  modals.on('show.bs.modal', '.mta-request', function () {
    const form = this.querySelector('form');
    const location = $(form.elements.work_location);

    if (this.id === 'mtac') {
      form.reset();
      location.trigger('change');
    }
    computeMtaAmount(form);

    if ($.fn.select2 && !location.data('select2') && window.matchMedia('(pointer: fine)').matches) {
      location.select2({ dropdownParent: $(this), width: '100%', placeholder: 'Select work location' });
    }
  });

  modals.on('input change', '.mta-request [name="liters_loaded"], .mta-request [name="petron_price"]', function () {
    computeMtaAmount(this.form);
  });

  modals.on('submit', '#mtac form', function () {
    computeMtaAmount(this);
  });
});
</script>
