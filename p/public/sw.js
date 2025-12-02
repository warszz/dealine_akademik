self.addEventListener('push', function(event){
  const data = event.data ? event.data.json() : {};
  const title = data.title || 'Pengingat';
  const options = { body: data.body || '', icon: '/icon.png' };
  event.waitUntil(self.registration.showNotification(title, options));
});
