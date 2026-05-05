/**
 * Category Bestsellers Slider - vanilla JS
 */
(function () {
    'use strict';

    function init() {
        var wrappers = document.querySelectorAll('.cbs-slider-wrapper');
        wrappers.forEach(function (wrapper) {
            new CBSSlider(wrapper);
        });
    }

    function CBSSlider(wrapper) {
        var self = this;
        this.wrapper = wrapper;
        this.track = wrapper.querySelector('.cbs-slider-track');
        this.slides = Array.prototype.slice.call(wrapper.querySelectorAll('.cbs-slide'));
        this.prevBtn = wrapper.querySelector('.cbs-slider-prev');
        this.nextBtn = wrapper.querySelector('.cbs-slider-next');
        this.dotsContainer = wrapper.querySelector('.cbs-slider-dots');

        if (!this.track || this.slides.length === 0) return;

        this.visibleDesktop = parseInt(wrapper.dataset.visibleDesktop, 10) || 4;
        this.visibleTablet = parseInt(wrapper.dataset.visibleTablet, 10) || 2;
        this.visibleMobile = parseInt(wrapper.dataset.visibleMobile, 10) || 1;
        this.autoplay = wrapper.dataset.autoplay === '1';
        this.autoplaySpeed = parseInt(wrapper.dataset.autoplaySpeed, 10) || 5000;

        this.currentIndex = 0;
        this.gap = 16;
        this.autoplayTimer = null;

        this.calcVisible();
        this.applyLayout();
        this.buildDots();
        this.attachEvents();
        this.startAutoplay();

        // Recalculate on resize
        var resizeTimer;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                self.calcVisible();
                self.applyLayout();
                self.buildDots();
                self.update();
            }, 200);
        });
    }

    CBSSlider.prototype.calcVisible = function () {
        var w = window.innerWidth;
        if (w < 768) this.visible = this.visibleMobile;
        else if (w < 992) this.visible = this.visibleTablet;
        else this.visible = this.visibleDesktop;

        if (this.visible > this.slides.length) this.visible = this.slides.length;
        if (this.visible < 1) this.visible = 1;

        this.maxIndex = Math.max(0, this.slides.length - this.visible);
        if (this.currentIndex > this.maxIndex) this.currentIndex = this.maxIndex;
    };

    CBSSlider.prototype.applyLayout = function () {
        var wrapperWidth = this.wrapper.clientWidth;
        var totalGap = this.gap * (this.visible - 1);
        var slideWidth = (wrapperWidth - totalGap) / this.visible;

        this.slides.forEach(function (slide) {
            slide.style.width = slideWidth + 'px';
        });

        this.slideWidth = slideWidth;
        this.update();
    };

    CBSSlider.prototype.update = function () {
        var offset = this.currentIndex * (this.slideWidth + this.gap);
        this.track.style.transform = 'translateX(-' + offset + 'px)';

        if (this.prevBtn) this.prevBtn.disabled = (this.currentIndex <= 0);
        if (this.nextBtn) this.nextBtn.disabled = (this.currentIndex >= this.maxIndex);

        // Update active dot
        if (this.dotsContainer) {
            var dots = this.dotsContainer.querySelectorAll('.cbs-slider-dot');
            dots.forEach(function (dot, i) {
                dot.classList.toggle('is-active', i === this.currentIndex);
            }.bind(this));
        }
    };

    CBSSlider.prototype.buildDots = function () {
        if (!this.dotsContainer) return;
        this.dotsContainer.innerHTML = '';
        var totalDots = this.maxIndex + 1;
        if (totalDots <= 1) return;

        var self = this;
        for (var i = 0; i <= this.maxIndex; i++) {
            var dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'cbs-slider-dot' + (i === this.currentIndex ? ' is-active' : '');
            dot.setAttribute('data-index', i);
            dot.setAttribute('aria-label', 'Anar a pàgina ' + (i + 1));
            (function (idx) {
                dot.addEventListener('click', function () {
                    self.goTo(idx);
                });
            })(i);
            this.dotsContainer.appendChild(dot);
        }
    };

    CBSSlider.prototype.goTo = function (index) {
        if (index < 0) index = 0;
        if (index > this.maxIndex) index = this.maxIndex;
        this.currentIndex = index;
        this.update();
        this.restartAutoplay();
    };

    CBSSlider.prototype.next = function () {
        if (this.currentIndex >= this.maxIndex) {
            // Loop to start if autoplay
            if (this.autoplay) this.goTo(0);
        } else {
            this.goTo(this.currentIndex + 1);
        }
    };

    CBSSlider.prototype.prev = function () {
        if (this.currentIndex <= 0) {
            if (this.autoplay) this.goTo(this.maxIndex);
        } else {
            this.goTo(this.currentIndex - 1);
        }
    };

    CBSSlider.prototype.attachEvents = function () {
        var self = this;
        if (this.nextBtn) {
            this.nextBtn.addEventListener('click', function () { self.next(); });
        }
        if (this.prevBtn) {
            this.prevBtn.addEventListener('click', function () { self.prev(); });
        }

        // Pause autoplay on hover
        this.wrapper.addEventListener('mouseenter', function () {
            self.stopAutoplay();
        });
        this.wrapper.addEventListener('mouseleave', function () {
            self.startAutoplay();
        });

        // Touch swipe
        var touchStartX = null;
        this.track.addEventListener('touchstart', function (e) {
            touchStartX = e.touches[0].clientX;
            self.stopAutoplay();
        }, { passive: true });

        this.track.addEventListener('touchend', function (e) {
            if (touchStartX === null) return;
            var touchEndX = e.changedTouches[0].clientX;
            var diff = touchStartX - touchEndX;
            if (Math.abs(diff) > 40) {
                if (diff > 0) self.next();
                else self.prev();
            }
            touchStartX = null;
            self.startAutoplay();
        }, { passive: true });
    };

    CBSSlider.prototype.startAutoplay = function () {
        if (!this.autoplay) return;
        if (this.maxIndex < 1) return;
        var self = this;
        this.stopAutoplay();
        this.autoplayTimer = setInterval(function () {
            self.next();
        }, this.autoplaySpeed);
    };

    CBSSlider.prototype.stopAutoplay = function () {
        if (this.autoplayTimer) {
            clearInterval(this.autoplayTimer);
            this.autoplayTimer = null;
        }
    };

    CBSSlider.prototype.restartAutoplay = function () {
        this.stopAutoplay();
        this.startAutoplay();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
