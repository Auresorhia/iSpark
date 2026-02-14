document.addEventListener('DOMContentLoaded', () => {
  const menuToggle = document.querySelector('.menu-toggle');
  const navigation = document.getElementById('site-navigation');

  if (!menuToggle || !navigation) return;

  menuToggle.addEventListener('click', () => {
    const isOpen = navigation.classList.toggle('toggled');
    menuToggle.setAttribute('aria-expanded', isOpen);
  });
});
