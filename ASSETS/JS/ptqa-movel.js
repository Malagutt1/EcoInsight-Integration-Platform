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
    'ESPECIFICACOES': 'linear-gradient(135deg, #7C5CAE, #6B9BD1)',
    'GALERIA': 'linear-gradient(135deg, #9B7FB5, #7C5CAE)',
    'AUTORES': 'linear-gradient(135deg, #6B9BD1, #7C5CAE)'
  };

  if (colorMap[text]) return colorMap[text];

  if (url.includes('ESPECIFICACOES')) return colorMap['ESPECIFICACOES'];
  if (url.includes('GALERIA')) return colorMap['GALERIA'];
  if (url.includes('AUTORES')) return colorMap['AUTORES'];
  if (url.includes('PTQA-MOVEL')) return colorMap['PTQA-MOVEL'];
  if (url.includes('MABEL')) return colorMap['MABEL'];
  if (url.includes('PTQA')) return colorMap['PTQA'];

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


const selects = document.querySelectorAll(".filter-input");

selects.forEach(select => {
  select.addEventListener("change", () => {
    if (select.value !== "") {
      select.classList.add("active");
    } else {
      select.classList.remove("active");
    }
  });
});