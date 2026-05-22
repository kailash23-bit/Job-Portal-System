/* JobPulse — Client-Side Logic */

document.addEventListener('DOMContentLoaded', function() {
    // ─── Mobile Nav Toggle ─────────────────
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            navToggle.classList.toggle('active');
        });
        document.addEventListener('click', (e) => {
            if (!navToggle.contains(e.target) && !navMenu.contains(e.target)) {
                navMenu.classList.remove('active');
            }
        });
    }

    // ─── Navbar scroll effect ──────────────
    window.addEventListener('scroll', () => {
        const navbar = document.getElementById('navbar');
        if (navbar) navbar.classList.toggle('scrolled', window.scrollY > 50);
    });

    // ─── Auto-dismiss flash messages ───────
    const flash = document.getElementById('flashMessage');
    if (flash) {
        setTimeout(() => {
            flash.style.animation = 'slideDown 0.4s ease reverse';
            setTimeout(() => flash.remove(), 400);
        }, 4000);
    }

    // ─── Animated counters ─────────────────
    document.querySelectorAll('.stat-number').forEach(el => {
        const target = parseInt(el.textContent);
        if (isNaN(target)) return;
        let current = 0;
        const step = Math.max(1, Math.floor(target / 60));
        el.textContent = '0';
        const observer = new IntersectionObserver(entries => {
            if (entries[0].isIntersecting) {
                const timer = setInterval(() => {
                    current += step;
                    if (current >= target) { current = target; clearInterval(timer); }
                    el.textContent = current.toLocaleString();
                }, 20);
                observer.disconnect();
            }
        });
        observer.observe(el);
    });

    // ─── Form validation ───────────────────
    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', function(e) {
            let valid = true;
            form.querySelectorAll('[required]').forEach(input => {
                const val = input.value.trim();
                if (!val) {
                    valid = false;
                    input.style.borderColor = '#e74c3c';
                    input.addEventListener('input', () => { input.style.borderColor = ''; }, { once: true });
                }
            });
            const pw = form.querySelector('input[name="password"]');
            const cpw = form.querySelector('input[name="confirm_password"]');
            if (pw && cpw && pw.value !== cpw.value) {
                valid = false;
                cpw.style.borderColor = '#e74c3c';
                showToast('Passwords do not match', 'error');
            }
            if (!valid) e.preventDefault();
        });
    });

    // ─── Confirm actions ───────────────────
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm)) e.preventDefault();
        });
    });
});

// ─── Toast helper ──────────────────────────
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = 'flash-message flash-' + type;
    toast.innerHTML = '<div class="container"><i class="fas fa-info-circle"></i><span>' + message + '</span></div>';
    document.body.appendChild(toast);
    setTimeout(() => { toast.remove(); }, 3500);
}
