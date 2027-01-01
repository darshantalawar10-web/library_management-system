// Register Service Worker
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/library/service-worker.js')
      .then((registration) => {
        console.log('SW registered: ', registration);

        if ('Notification' in window) {
          Notification.requestPermission().then((permission) => {
            if (permission === 'granted') {
              console.log('Notification permission granted');
            }
          });
        }
      })
      .catch((registrationError) => {
        console.log('SW registration failed: ', registrationError);
      });
  });
}

// PWA Install Prompt
let deferredPrompt;

window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault();
  deferredPrompt = e;
  showInstallPromotion();
});

function showInstallPromotion() {
  const banner = document.createElement('div');
  banner.innerHTML = `
    <div style="position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); 
                background: linear-gradient(45deg, #667eea, #764ba2); color: white;
                padding: 15px 30px; border-radius: 50px; box-shadow: 0 5px 20px rgba(0,0,0,0.3);
                z-index: 9999; display: flex; align-items: center; gap: 15px;">
      <span>📱 Install Smart Library for offline access!</span>
      <button onclick="installPWA()" style="background: white; color: #667eea; border: none;
              padding: 8px 20px; border-radius: 20px; cursor: pointer; font-weight: bold;">
        Install App
      </button>
      <button onclick="this.parentElement.remove()" style="background: none; border: none;
              color: white; font-size: 1.2em; cursor: pointer;">×</button>
    </div>
  `;
  document.body.appendChild(banner);
}

function installPWA() {
  if (deferredPrompt) {
    deferredPrompt.prompt();
    deferredPrompt.userChoice.then((choiceResult) => {
      if (choiceResult.outcome === 'accepted') {
        console.log('User accepted the install prompt');
      }
      deferredPrompt = null;
    });
  }
}

window.addEventListener('appinstalled', (evt) => {
  console.log('Smart Library was installed.');
  document.querySelectorAll('[style*="position: fixed"]').forEach(el => el.remove());
});
