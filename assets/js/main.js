document.addEventListener('DOMContentLoaded', () => {
    // Simple Fade In on Scroll Observer
    const observerOptions = {
        threshold: 0.1
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    document.querySelectorAll('.card, .hero-section').forEach(el => {
        el.style.opacity = '0'; // Hide initially
        observer.observe(el);
    });

    // Mobile Menu Toggle (Example)
    const menuToggle = document.querySelector('.mobile-menu-btn');
    const navMenu = document.querySelector('.nav-links');
    
    if(menuToggle) {
        menuToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
        });
    }
});