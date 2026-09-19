export function toast(title, message, type = 'info') {
  const host = document.querySelector('#toastHost');
  const item = document.createElement('div');
  item.className = `unlock-toast ${type}`;
  item.innerHTML = `<strong>${title}</strong><span>${message}</span>`;
  host.append(item);
  setTimeout(() => item.classList.add('leaving'), 3600);
  setTimeout(() => item.remove(), 4000);
}
