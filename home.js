const banner = document.getElementById('banner');
const slides = Array.from(banner.querySelectorAll('.banner-slide'));
const dots = Array.from(banner.querySelectorAll('.banner-dot'));
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
let selected = 0;
let timer;

function showBanner(index) {
    selected = (index + slides.length) % slides.length;
    slides.forEach((slide, position) => {
        slide.classList.toggle('active', position === selected);
        dots[position].classList.toggle('active', position === selected);
        dots[position].setAttribute('aria-pressed', position === selected ? 'true' : 'false');
    });
}

function pauseBanners() {
    clearInterval(timer);
}

function startBanners() {
    pauseBanners();
    if (!reduceMotion.matches && !banner.matches(':hover, :focus-within')) {
        timer = setInterval(() => showBanner(selected + 1), 2000);
    }
}

document.getElementById('bannerPrev').onclick = () => showBanner(selected - 1);
document.getElementById('bannerNext').onclick = () => showBanner(selected + 1);
dots.forEach((dot, position) => {
    dot.onclick = () => showBanner(position);
});
banner.addEventListener('mouseenter', pauseBanners);
banner.addEventListener('mouseleave', startBanners);
banner.addEventListener('focusin', pauseBanners);
banner.addEventListener('focusout', () => setTimeout(startBanners, 0));
reduceMotion.addEventListener('change', startBanners);
showBanner(0);
startBanners();
