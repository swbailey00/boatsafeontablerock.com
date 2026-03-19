/**
 * Mobile Navigation Menu Handler
 * Boat Safe on Table Rock Lake
 */

(function() {
  'use strict';

  // Wait for DOM to be fully loaded
  document.addEventListener('DOMContentLoaded', function() {

    // Get elements
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    const navLinks = document.querySelectorAll('.nav-menu a');

    // Check if elements exist
    if (!mobileMenuToggle || !navMenu) {
      console.warn('Mobile menu elements not found');
      return;
    }

    // Toggle mobile menu
    function toggleMobileMenu() {
      const isActive = mobileMenuToggle.classList.contains('active');

      if (isActive) {
        closeMobileMenu();
      } else {
        openMobileMenu();
      }
    }

    // Open mobile menu
    function openMobileMenu() {
      mobileMenuToggle.classList.add('active');
      navMenu.classList.add('active');
      mobileMenuToggle.setAttribute('aria-expanded', 'true');

      // Prevent body scroll when menu is open
      document.body.style.overflow = 'hidden';

      // Focus first menu item for accessibility
      const firstLink = navMenu.querySelector('a');
      if (firstLink) {
        firstLink.focus();
      }
    }

    // Close mobile menu
    function closeMobileMenu() {
      mobileMenuToggle.classList.remove('active');
      navMenu.classList.remove('active');
      mobileMenuToggle.setAttribute('aria-expanded', 'false');

      // Restore body scroll
      document.body.style.overflow = '';
    }

    // Event listeners
    mobileMenuToggle.addEventListener('click', function(e) {
      e.preventDefault();
      toggleMobileMenu();
    });

    // Close menu when clicking on nav links
    navLinks.forEach(function(link) {
      link.addEventListener('click', function() {
        closeMobileMenu();
      });
    });

    // Close menu when clicking outside
    document.addEventListener('click', function(e) {
      if (!mobileMenuToggle.contains(e.target) && !navMenu.contains(e.target)) {
        if (navMenu.classList.contains('active')) {
          closeMobileMenu();
        }
      }
    });

    // Handle escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape' && navMenu.classList.contains('active')) {
        closeMobileMenu();
        mobileMenuToggle.focus(); // Return focus to toggle button
      }
    });

    // Handle window resize
    window.addEventListener('resize', function() {
      // Close mobile menu if window becomes wide enough
      if (window.innerWidth > 768 && navMenu.classList.contains('active')) {
        closeMobileMenu();
      }
    });

    // Keyboard navigation for menu toggle
    mobileMenuToggle.addEventListener('keydown', function(e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        toggleMobileMenu();
      }
    });

    // Trap focus within menu when open
    navMenu.addEventListener('keydown', function(e) {
      if (e.key === 'Tab') {
        const focusableElements = navMenu.querySelectorAll('a[href]:not([disabled])');
        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];

        if (e.shiftKey) {
          // Shift + Tab
          if (document.activeElement === firstElement) {
            e.preventDefault();
            lastElement.focus();
          }
        } else {
          // Tab
          if (document.activeElement === lastElement) {
            e.preventDefault();
            firstElement.focus();
          }
        }
      }
    });

  });

})();