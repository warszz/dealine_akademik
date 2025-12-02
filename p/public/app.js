// register service worker for web push
if('serviceWorker' in navigator){
  navigator.serviceWorker.register('/sw.js').then(()=> console.log('SW registered'));
}

// example fetch to load chart data and render Chart.js time-series
async function loadWorkload(){
  const res = await fetch('/?action=analytics_data');
  const data = await res.json();
  const ctx = document.getElementById('workloadChart').getContext('2d');
  new Chart(ctx, { type:'line', data: { labels: data.labels, datasets:[{ label:'Tugas per minggu', data: data.values }] }});
}
