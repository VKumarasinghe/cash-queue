// General UI behaviour
document.addEventListener('DOMContentLoaded', () => {
  // Mobile sidebar
  const sb = document.getElementById('sidebar'), bd = document.getElementById('sidebarBackdrop'), tg = document.getElementById('sidebarToggle');
  if (sb && tg) {
    const toggle = () => { sb.classList.toggle('open'); bd.classList.toggle('show'); };
    tg.addEventListener('click', toggle); bd.addEventListener('click', toggle);
  }
  // Confirm dialogs for dangerous actions: <form data-confirm="message">
  document.querySelectorAll('form[data-confirm]').forEach(f =>
    f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
  // Auto-hide success alerts
  setTimeout(() => document.querySelectorAll('.cq-alert.alert-success').forEach(a => bootstrap.Alert.getOrCreateInstance(a).close()), 5000);
});
