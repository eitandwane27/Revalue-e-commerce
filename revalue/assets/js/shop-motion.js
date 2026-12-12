if (window.gsap) {
  gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', () => {
    const receipt = document.querySelector('.receipt');
    if (receipt) {
      gsap.from(receipt.querySelectorAll('.summary, .panel, .receipt-back'), {
        y: 14, opacity: 0, duration: .45, stagger: .07, ease: 'power3.out', clearProps: 'transform,opacity'
      });
    }

    const menu = document.querySelector('.mobile-nav');
    const panel = menu?.querySelector('.mobile-nav__panel');
    if (!panel) return;
    const reveal = () => {
      if (menu.open) {
        gsap.fromTo(panel, { y: -8, opacity: 0 }, {
          y: 0, opacity: 1, duration: .22, ease: 'power2.out', overwrite: true, clearProps: 'transform,opacity'
        });
      }
    };
    menu.addEventListener('toggle', reveal);
    return () => menu.removeEventListener('toggle', reveal);
  });
}
