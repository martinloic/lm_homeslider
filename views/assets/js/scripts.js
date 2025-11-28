document.addEventListener('DOMContentLoaded', function() {
    // Vérifie si l'élément du slider existe
    const swiperElement = document.querySelector('#lm-slider');

    if (swiperElement) {
        const swiper = new Swiper('#lm-slider', {
            // Options de base
            loop: true, // Boucle infinie
            speed: 1000, // Vitesse de transition
            lazy: true,
            // Pagination (les points)
            pagination: {
                el: ".swiper-pagination",
                dynamicBullets: true,
            },
            scrollbar: {
                el: ".swiper-scrollbar",
                hide: true,
            },
            mousewheel: false,
            spaceBetween: 20,
            // Navigation (les flèches)
            // navigation: {
            //     nextEl: '.swiper-button-next',
            //     prevEl: '.swiper-button-prev',
            // },

            // Autoplay (défilement automatique)
            // autoplay: {
            //     delay: 5000, // 5 secondes par slide
            //     disableOnInteraction: false, // Continue après une interaction utilisateur
            // },
        });
    }
});