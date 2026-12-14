// Lawsubel Enterprise - Main JavaScript
// Features: mobile nav, sticky nav shadow, scroll animations, gallery lightbox,
// FAQ accordion enhancement, smooth scroll, form validation, flash auto-dismiss

(function() {
  'use strict';

  // ── Mobile Navigation ──────────────────────────────────────────────────────
  const navToggle = document.querySelector('.nav__toggle');
  const navMenu   = document.querySelector('.nav__menu');
  const navOverlay = document.querySelector('.nav__overlay');

  if (navToggle && navMenu) {
    navToggle.addEventListener('click', () => {
      const isOpen = navMenu.classList.toggle('nav__menu--open');
      navToggle.setAttribute('aria-expanded', isOpen);
      navToggle.classList.toggle('nav__toggle--active', isOpen);
      if (navOverlay) navOverlay.classList.toggle('nav__overlay--visible', isOpen);
      document.body.style.overflow = isOpen ? 'hidden' : '';
    });
  }

  if (navOverlay) {
    navOverlay.addEventListener('click', () => {
      navMenu.classList.remove('nav__menu--open');
      navToggle.setAttribute('aria-expanded', 'false');
      navToggle.classList.remove('nav__toggle--active');
      navOverlay.classList.remove('nav__overlay--visible');
      document.body.style.overflow = '';
    });
  }

  // Close nav on ESC
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && navMenu && navMenu.classList.contains('nav__menu--open')) {
      navMenu.classList.remove('nav__menu--open');
      navToggle.setAttribute('aria-expanded', 'false');
      navToggle.classList.remove('nav__toggle--active');
      if (navOverlay) navOverlay.classList.remove('nav__overlay--visible');
      document.body.style.overflow = '';
    }
  });

  // ── Sticky Nav Shadow ──────────────────────────────────────────────────────
  const header = document.querySelector('.site-header');
  if (header) {
    const onScroll = () => {
      header.classList.toggle('site-header--scrolled', window.scrollY > 10);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  // ── Dropdown menus on mobile tap ──────────────────────────────────────────
  document.querySelectorAll('.nav__dropdown-toggle').forEach(btn => {
    btn.addEventListener('click', (e) => {
      if (window.innerWidth < 768) {
        e.preventDefault();
        const parent = btn.closest('.nav__item--dropdown');
        parent.classList.toggle('nav__item--dropdown-open');
      }
    });
  });

  // ── Scroll-triggered fade-in animations ───────────────────────────────────
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

    document.querySelectorAll('.animate-on-scroll').forEach(el => observer.observe(el));
  } else {
    document.querySelectorAll('.animate-on-scroll').forEach(el => el.classList.add('is-visible'));
  }

  // ── Gallery Lightbox ───────────────────────────────────────────────────────
  const galleryItems = document.querySelectorAll('.gallery-item[data-lightbox]');
  if (galleryItems.length) {
    const lb = document.createElement('div');
    lb.id = 'lightbox';
    lb.setAttribute('role', 'dialog');
    lb.setAttribute('aria-modal', 'true');
    lb.setAttribute('aria-label', 'Image viewer');
    lb.innerHTML = `
      <button class="lightbox__close" aria-label="Close image viewer">&times;</button>
      <button class="lightbox__prev" aria-label="Previous image">&#8249;</button>
      <button class="lightbox__next" aria-label="Next image">&#8250;</button>
      <div class="lightbox__content">
        <img class="lightbox__img" src="" alt="">
        <p class="lightbox__caption"></p>
      </div>`;
    document.body.appendChild(lb);

    let currentIndex = 0;
    const images = Array.from(galleryItems);

    function openLightbox(index) {
      currentIndex = index;
      const item = images[index];
      lb.querySelector('.lightbox__img').src = item.dataset.src || item.querySelector('img')?.src || '';
      lb.querySelector('.lightbox__img').alt = item.dataset.alt || '';
      lb.querySelector('.lightbox__caption').textContent = item.dataset.caption || '';
      lb.classList.add('lightbox--open');
      document.body.style.overflow = 'hidden';
      lb.querySelector('.lightbox__close').focus();
    }

    function closeLightbox() {
      lb.classList.remove('lightbox--open');
      document.body.style.overflow = '';
    }

    images.forEach((item, i) => {
      item.addEventListener('click', () => openLightbox(i));
      item.setAttribute('tabindex', '0');
      item.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') openLightbox(i); });
    });

    lb.querySelector('.lightbox__close').addEventListener('click', closeLightbox);
    lb.querySelector('.lightbox__prev').addEventListener('click', () => openLightbox((currentIndex - 1 + images.length) % images.length));
    lb.querySelector('.lightbox__next').addEventListener('click', () => openLightbox((currentIndex + 1) % images.length));

    lb.addEventListener('click', e => { if (e.target === lb) closeLightbox(); });
    document.addEventListener('keydown', e => {
      if (!lb.classList.contains('lightbox--open')) return;
      if (e.key === 'Escape') closeLightbox();
      if (e.key === 'ArrowLeft') openLightbox((currentIndex - 1 + images.length) % images.length);
      if (e.key === 'ArrowRight') openLightbox((currentIndex + 1) % images.length);
    });
  }

  // ── Auto-dismiss flash messages ───────────────────────────────────────────
  document.querySelectorAll('.alert').forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity 0.5s';
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 500);
    }, 5000);
  });

  // ── Contact Form client-side validation ───────────────────────────────────
  const contactForm = document.getElementById('contact-form');
  if (contactForm) {
    contactForm.addEventListener('submit', function(e) {
      let valid = true;
      const name    = contactForm.querySelector('[name="name"]');
      const subject = contactForm.querySelector('[name="subject"]');
      const message = contactForm.querySelector('[name="message"]');

      [name, subject, message].forEach(field => {
        if (field && field.value.trim().length < 2) {
          field.classList.add('input--error');
          valid = false;
        } else if (field) {
          field.classList.remove('input--error');
        }
      });

      if (!valid) {
        e.preventDefault();
        const errDiv = contactForm.querySelector('.form-error-summary') || (() => {
          const d = document.createElement('p');
          d.className = 'alert alert--error form-error-summary';
          d.textContent = 'Please fill in all required fields.';
          contactForm.prepend(d);
          return d;
        })();
        errDiv.textContent = 'Please fill in all required fields.';
        errDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  }

  // ── Smooth scroll for anchor links ───────────────────────────────────────
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', function(e) {
      const target = document.querySelector(this.getAttribute('href'));
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });

  // ── Lazy loading images ───────────────────────────────────────────────────
  if ('loading' in HTMLImageElement.prototype) {
    document.querySelectorAll('img[data-src]').forEach(img => {
      img.src = img.dataset.src;
    });
  } else if ('IntersectionObserver' in window) {
    const imgObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const img = entry.target;
          img.src = img.dataset.src;
          imgObserver.unobserve(img);
        }
      });
    });
    document.querySelectorAll('img[data-src]').forEach(img => imgObserver.observe(img));
  }

})();
