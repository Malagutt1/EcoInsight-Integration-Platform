// Chamar para iniciar a transição
function startTransition(color, url) {
  const overlay = document.getElementById('transition-overlay');
  overlay.style.background = color;
  overlay.style.pointerEvents = 'auto'; // bloqueia interações durante a animação
  overlay.style.clipPath = 'circle(150% at 50% 50%)';

  setTimeout(() => {
    window.location.href = url;
  }, 1000); // aguarda animação terminar
}

// Para usar nos links, previna o comportamento padrão e chame startTransition
document.querySelectorAll('nav ul li a').forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault();
    const colorMap = {
      'HOME': '#009F54',   // verde
      'MABEL': '#FFC107',  // amarelo
      'PTQA': '#11a3cf',    // azul pastel
      'PTQA MOVEL': '#7C5CAE',
      'PTQA-MOVEL': '#7C5CAE',

      'ABELHAS': 'linear-gradient(135deg, #FFF4C2, #FFE082)',
      'HISTÓRIA': 'linear-gradient(135deg, #FFF6CC, #FFE8A3)',
      'MELIPONICULTURA': 'linear-gradient(135deg, #FFF8D6, #FFEFB8)',
      'MONITORAMENTO': 'linear-gradient(135deg, #FFF3B0, #FFE28A)'

    };
    const text = e.target.textContent.trim().toUpperCase();
    const color = colorMap[text] || '#009F54';
    const url = e.target.href;
    startTransition(color, url);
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