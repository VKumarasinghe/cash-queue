// Chart.js visualisations. Data is provided by PHP in window.CQ_CHARTS.
const CQ = {navy:'#102C35', green:'#16A36A', gold:'#D5A64A', red:'#e53935'};
const PALETTE = ['#16A36A','#D5A64A','#102C35','#e53935','#5c6bc0','#26a69a','#ff7043','#8d6e63','#78909c','#ab47bc'];
Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
const fmt = v => 'Rs. ' + Number(v).toLocaleString();

document.addEventListener('DOMContentLoaded', () => {
  const d = window.CQ_CHARTS || {};
  const bar = (id, cfg) => { const el = document.getElementById(id); if (el && cfg) new Chart(el, cfg); };
  const incomeExpense = (labels, inc, exp, type='bar') => ({
    type, data: {labels, datasets: [
      {label:'Income', data:inc, backgroundColor:CQ.green, borderColor:CQ.green, borderRadius:6, tension:.3},
      {label:'Expenses', data:exp, backgroundColor:CQ.red, borderColor:CQ.red, borderRadius:6, tension:.3}]},
    options: {responsive:true, maintainAspectRatio:false, plugins:{legend:{position:'bottom'}, tooltip:{callbacks:{label:c => c.dataset.label+': '+fmt(c.raw)}}}, scales:{y:{beginAtZero:true}}}
  });
  const doughnut = (labels, data) => ({
    type:'doughnut', data:{labels, datasets:[{data, backgroundColor:PALETTE, borderWidth:2}]},
    options:{responsive:true, maintainAspectRatio:false, cutout:'62%', plugins:{legend:{position:'bottom'}, tooltip:{callbacks:{label:c => c.label+': '+fmt(c.raw)}}}}
  });

  if (d.monthly)  bar('monthlyChart',  incomeExpense(d.monthly.labels, d.monthly.income, d.monthly.expense));
  if (d.category && d.category.labels.length) bar('categoryChart', doughnut(d.category.labels, d.category.data));
  if (d.daily)    bar('dailyChart',    incomeExpense(d.daily.labels, d.daily.income, d.daily.expense, 'line'));
  if (d.yearly)   bar('yearlyChart',   incomeExpense(d.yearly.labels, d.yearly.income, d.yearly.expense));
  if (d.reportCategory && d.reportCategory.labels.length) bar('reportCategoryChart', doughnut(d.reportCategory.labels, d.reportCategory.data));
});
