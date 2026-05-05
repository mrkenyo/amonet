/**
 * Product Tabs Slider — vanilla JS
 * Manages tab switching + a slider inside each tab
 */
(function () {
    'use strict';

    function init() {
        var sections = document.querySelectorAll('.pts-section');
        sections.forEach(function (section) {
            initTabs(section);
            // Init sliders for ALL tabs (so they're ready when shown)
            section.querySelectorAll('.pts-slider-wrapper').forEach(function (wrapper) {
                if (!wrapper.ptsSliderInstance) {
                    wrapper.ptsSliderInstance = new PTSSlider(wrapper);
                }
            });
        });
    }

    function initTabs(section) {
        var buttons = section.querySelectorAll('.pts-tab-button');
        var panes = section.querySelectorAll('.pts-tab-pane');

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = btn.getAttribute('data-tab-target');

                // Toggle buttons
                buttons.forEach(function (b) {
                    b.classList.remove('is-active');
                    b.setAttribute('aria-selected', 'false');
                });
                btn.classList.add('is-active');
                btn.setAttribute('aria-selected', 'true');

                // Toggle panes
                panes.forEach(function (pane) {
                    if (pane.id === target) {
                        pane.classList.add('is-active');
                        pane.setAttribute('aria-hidden', 'false');
                        // Recalc slider layout in case it was hidden when initialized
                        var wrapper = pane.querySelector('.pts-slider-wrapper');
                        if (wrapper && wrapper.ptsSliderInstance) {
                            wrapper.ptsSliderInstance.recalc();
                        }
                    } else {
                        pane.classList.remove('is-active');
                        pane.setAttribute('aria-hidden', 'true');
                    }
                });
            });
        });
    }

    function PTSSlider(wrapper) {
        var self = this;
        this.wrapper = wrapper;
        this.track = wrapper.querySelector('.pts-slider-track');
        this.slides = Array.prototype.slice.call(wrapper.querySelectorAll('.pts-slide'));
        this.prevBtn = wrapper.querySelector('.pts-slider-prev');
        this.nextBtn = wrapper.querySelector('.pts-slider-next');
        this.dotsContainer = wrapper.querySelector('.pts-slider-dots');

        if (!this.track || this.slides.length === 0) return;

        this.visibleDesktop = parseInt(wrapper.dataset.visibleDesktop, 10) || 4;
        this.visibleTablet = parseInt(wrapper.dataset.visibleTablet, 10) || 2;
        this.visibleMobile = parseInt(wrapper.dataset.visibleMobile, 10) || 1;
        this.autoplay = wrapper.dataset.autoplay === '1';
        this.autoplaySpeed = parseInt(wrapper.dataset.autoplaySpeed, 10) || 5000;

        this.currentIndex = 0;
        this.gap = 16;
        this.autoplayTimer = null;

        this.recalc();
        this.attachEvents();
        this.startAutoplay();

        var resizeTimer;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () { self.recalc(); }, 200);
        });
    }

    PTSSlider.prototype.recalc = function () {
        this.calcVisible();
        this.applyLayout();
        this.buildDots();
        this.update();
    };

    PTSSlider.prototype.calcVisible = function () {
        var w = window.innerWidth;
        if (w < 768) this.visible = this.visibleMobile;
        else if (w < 992) this.visible = this.visibleTablet;
        else this.visible = this.visibleDesktop;

        if (this.visible > this.slides.length) this.visible = this.slides.length;
        if (this.visible < 1) this.visible = 1;

        this.maxIndex = Math.max(0, this.slides.length - this.visible);
        if (this.currentIndex > this.maxIndex) this.currentIndex = this.maxIndex;
    };

    PTSSlider.prototype.applyLayout = function () {
        var wrapperWidth = this.wrapper.clientWidth;
        if (wrapperWidth === 0) return; // wrapper hidden — skip
        var totalGap = this.gap * (this.visible - 1);
        var slideWidth = (wrapperWidth - totalGap) / this.visible;

        this.slides.forEach(function (slide) {
            slide.style.width = slideWidth + 'px';
        });
        this.slideWidth = slideWidth;
    };

    PTSSlider.prototype.update = function () {
        if (!this.slideWidth) return;
        var offset = this.currentIndex * (this.slideWidth + this.gap);
        this.track.style.transform = 'translateX(-' + offset + 'px)';

        if (this.prevBtn) this.prevBtn.disabled = (this.currentIndex <= 0);
        if (this.nextBtn) this.nextBtn.disabled = (this.currentIndex >= this.maxIndex);

        if (this.dotsContainer) {
            var dots = this.dotsContainer.querySelectorAll('.pts-slider-dot');
            var self = this;
            dots.forEach(function (dot, i) {
                dot.classList.toggle('is-active', i === self.currentIndex);
            });
        }
    };

    PTSSlider.prototype.buildDots = function () {
        if (!this.dotsContainer) return;
        this.dotsContainer.innerHTML = '';
        var totalDots = this.maxIndex + 1;
        if (totalDots <= 1) return;

        var self = this;
        for (var i = 0; i <= this.maxIndex; i++) {
            var dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'pts-slider-dot' + (i === this.currentIndex ? ' is-active' : '');
            dot.setAttribute('aria-label', 'Anar a pàgina ' + (i + 1));
            (function (idx) {
                dot.addEventListener('click', function () { self.goTo(idx); });
            })(i);
            this.dotsContainer.appendChild(dot);
        }
    };

    PTSSlider.prototype.goTo = function (index) {
        if (index < 0) index = 0;
        if (index > this.maxIndex) index = this.maxIndex;
        this.currentIndex = index;
        this.update();
        this.restartAutoplay();
    };

    PTSSlider.prototype.next = function () {
        if (this.currentIndex >= this.maxIndex) {
            if (this.autoplay) this.goTo(0);
        } else this.goTo(this.currentIndex + 1);
    };

    PTSSlider.prototype.prev = function () {
        if (this.currentIndex <= 0) {
            if (this.autoplay) this.goTo(this.maxIndex);
        } else this.goTo(this.currentIndex - 1);
    };

    PTSSlider.prototype.attachEvents = function () {
        var self = this;
        if (this.nextBtn) this.nextBtn.addEventListener('click', function () { self.next(); });
        if (this.prevBtn) this.prevBtn.addEventListener('click', function () { self.prev(); });

        this.wrapper.addEventListener('mouseenter', function () { self.stopAutoplay(); });
        this.wrapper.addEventListener('mouseleave', function () { self.startAutoplay(); });

        var touchStartX = null;
        this.track.addEventListener('touchstart', function (e) {
            touchStartX = e.touches[0].clientX;
            self.stopAutoplay();
        }, { passive: true });
        this.track.addEventListener('touchend', function (e) {
            if (touchStartX === null) return;
            var diff = touchStartX - e.changedTouches[0].clientX;
            if (Math.abs(diff) > 40) {
                if (diff > 0) self.next();
                else self.prev();
            }
            touchStartX = null;
            self.startAutoplay();
        }, { passive: true });
    };

    PTSSlider.prototype.startAutoplay = function () {
        if (!this.autoplay || this.maxIndex < 1) return;
        var self = this;
        this.stopAutoplay();
        this.autoplayTimer = setInterval(function () { self.next(); }, this.autoplaySpeed);
    };

    PTSSlider.prototype.stopAutoplay = function () {
        if (this.autoplayTimer) {
            clearInterval(this.autoplayTimer);
            this.autoplayTimer = null;
        }
    };

    PTSSlider.prototype.restartAutoplay = function () {
        this.stopAutoplay();
        this.startAutoplay();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
