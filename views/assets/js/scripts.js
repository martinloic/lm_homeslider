document.addEventListener('DOMContentLoaded', function() {
    const swiperElement = document.querySelector('#lm-slider');

    if (swiperElement) {
        const slideCount = swiperElement.querySelectorAll('.swiper-slide').length;

        const swiperOptions = {
            speed: 1000,
            lazy: true,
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
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
            },
            loop: slideCount > 2
        };

        new Swiper('#lm-slider', swiperOptions);
    }
});