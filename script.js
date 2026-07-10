// Smooth scroll & micro-interactions
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('img').forEach(img => {
    img.addEventListener('error', () => {
      img.style.background = '#f3f4f6';
    });
  });
});
