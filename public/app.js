(() => {
  const form = document.querySelector('[data-locate]');
  if (form && navigator.geolocation) {
    form.hidden = false;
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      const button = form.querySelector('button');
      button.disabled = true;
      navigator.geolocation.getCurrentPosition((position) => {
        form.latitude.value = position.coords.latitude.toFixed(4);
        form.longitude.value = position.coords.longitude.toFixed(4);
        form.submit();
      }, () => {
        button.disabled = false;
        form.querySelector('[data-locate-error]').hidden = false;
      }, { timeout: 10000, maximumAge: 60000 });
    });
    // Coming back with the Back button must not leave the button stuck.
    window.addEventListener('pageshow', () => { form.querySelector('button').disabled = false; });
  }
  if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js');
})();
