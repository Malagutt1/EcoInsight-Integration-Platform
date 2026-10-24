/* ============================================================
   ANIMAÇÃO DE TRANSIÇÃO ENTRE PÁGINAS
============================================================ */
document.addEventListener('DOMContentLoaded', () => {
  const overlay = document.getElementById('transition-overlay');

  function startTransition(color, url) {
    overlay.style.setProperty('--transition-color', color);
    overlay.style.pointerEvents = 'auto';
    overlay.style.clipPath = 'circle(150% at 50% 50%)';

    setTimeout(() => {
      window.location.href = url;
    }, 1000);
  }

  // Links que EXCLUEM o scroll-sobre
  document.querySelectorAll('nav ul li a:not(#scroll-sobre)').forEach(link => {
    link.addEventListener('click', e => {
      e.preventDefault();

      const colorMap = {
        'HOME': '#009F54',
        'MABEL': '#FFC107',
        'PTQA': '#11a3cf',
        'PTQA MOVEL': '#7C5CAE',
        'PTQA-MOVEL': '#7C5CAE'
      };

      const text = e.target.textContent.trim().toUpperCase();
      const color = colorMap[text] || '#009F54';
      const url = e.target.href;

      startTransition(color, url);
    });
  });

  // Animação ao entrar na página
  setTimeout(() => {
    overlay.style.clipPath = 'circle(0% at 50% 50%)';
    overlay.style.pointerEvents = 'none';
  }, 100);


  /* ============================================================
     SCROLL SUAVE (LENTO) PARA A SEÇÃO SOBRE
  ============================================================ */

  function smoothScrollTo(target, duration = 1000) {
    const start = window.scrollY;
    const end = target.getBoundingClientRect().top + window.scrollY - 80;
    const distance = end - start;
    const startTime = performance.now();

    function animate(currentTime) {
      const elapsed = currentTime - startTime;
      const progress = Math.min(elapsed / duration, 1);

      // Ease-out suave
      const ease = 1 - Math.pow(1 - progress, 3);

      window.scrollTo(0, start + distance * ease);

      if (progress < 1) requestAnimationFrame(animate);
    }

    requestAnimationFrame(animate);
  }

  // Clique no SOBRE → scroll suave
  document.getElementById('scroll-sobre').addEventListener('click', () => {
    const section = document.getElementById('grupo');
    smoothScrollTo(section, 1400);
  });


  /* ============================================================
     ANIMAÇÃO FADE-IN (APARECER AO ROLAR A PÁGINA)
  ============================================================ */

  const items = document.querySelectorAll('.fade-in');

  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
      }
    });
  });

  items.forEach(item => observer.observe(item));
});
