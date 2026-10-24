// ================= TRANSIÇÃO =================
function startTransition(color, url) {
  const overlay = document.getElementById('transition-overlay');
  overlay.style.background = color;
  overlay.style.pointerEvents = 'auto';
  overlay.style.clipPath = 'circle(150% at 50% 50%)';

  setTimeout(() => {
    window.location.href = url;
  }, 1000);
}

// ================= CORES POR ROTA =================
function getTransitionColor(url, text) {
  text = text?.trim().toUpperCase();

  const colorMap = {
    'HOME': '#009F54',
    'MABEL': '#FFC107',
    'PTQA': '#11a3cf',
    'PTQA MOVEL': '#7C5CAE',
    'PTQA-MOVEL': '#7C5CAE',

    'PROJETO': 'linear-gradient(135deg, #a8d8ea, #134e5e)',
    'PROJETOS': 'linear-gradient(135deg, #a8d8ea, #134e5e)',
    'OFICINA': 'linear-gradient(135deg, #bde0fe, #89c2d9)',
    'AUTORES': 'linear-gradient(135deg, #caffbf, #9bf6ff)'
  };

  // tenta pelo texto primeiro
  if (colorMap[text]) return colorMap[text];

  // fallback pela URL (mais robusto)
  if (url.includes('OFICINA')) return colorMap['OFICINA'];
  if (url.includes('PROJETOS') || url.includes('PROJETO')) return colorMap['PROJETO'];
  if (url.includes('AUTORES')) return colorMap['AUTORES'];
  if (url.includes('MABEL')) return colorMap['MABEL'];
  if (url.includes('PTQA')) return colorMap['PTQA'];
  if (url.includes('PTQA-MOVEL')) return colorMap['PTQA-MOVEL'];

  return colorMap['HOME'];
}

// ================= NAV MENU =================
document.querySelectorAll('nav ul li a').forEach(link => {
  link.addEventListener('click', e => {
    e.preventDefault();

    const el = e.currentTarget;
    const url = el.href;
    const text = el.textContent;

    const color = getTransitionColor(url, text);
    startTransition(color, url);
  });
});

// ================= CARDS =================
document.querySelectorAll('.card-nav').forEach(card => {
  card.addEventListener('click', e => {
    e.preventDefault();

    const el = e.currentTarget;
    const url = el.href;
    const text = el.textContent;

    const color = getTransitionColor(url, text);
    startTransition(color, url);
  });
});

// ================= FADE-IN =================
const items = document.querySelectorAll('.fade-in');

const observer = new IntersectionObserver(entries => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('visible');
    }
  });
});

items.forEach(item => observer.observe(item));