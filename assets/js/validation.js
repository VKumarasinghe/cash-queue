// Client-side validation (server-side validation is always performed too)
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form.needs-validation').forEach(form => {
    form.addEventListener('submit', e => {
      const pw = form.querySelector('[name="password"]'), cf = form.querySelector('[name="confirm_password"]');
      if (pw && cf) cf.setCustomValidity(pw.value !== cf.value ? 'Passwords do not match' : '');
      if (!form.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
      form.classList.add('was-validated');
    });
  });
  // Transaction form: category list depends on type; hide category for transfers
  const type = document.getElementById('txType'), cat = document.getElementById('txCategory'), wrap = document.getElementById('categoryWrap');
  if (type && cat) {
    const all = Array.from(cat.options).map(o => ({v: o.value, t: o.text, type: o.dataset.type}));
    const selected = cat.dataset.selected || '';
    const refresh = () => {
      const tv = type.value;
      wrap.style.display = tv === 'Transfer' ? 'none' : '';
      cat.innerHTML = '';
      all.filter(o => o.type === tv).forEach(o => {
        const op = new Option(o.t, o.v); op.dataset.type = o.type; if (o.v === selected) op.selected = true; cat.add(op);
      });
      cat.required = tv !== 'Transfer';
    };
    type.addEventListener('change', () => { cat.dataset.selected = ''; refresh(); });
    refresh();
  }
});
