/**
 * PlayZone Admin — interaksi sisi klien.
 * Semua fitur aktif lewat atribut data-*, jadi tidak ada ketergantungan
 * pada framework JS. Halaman tetap berfungsi (secara dasar) tanpa JS.
 */

const pad = (n) => String(n).padStart(2, '0');

/* 1. Jam di header (waktu toko, sesuai zona waktu server) --------------- */
function initClock() {
    document.querySelectorAll('[data-clock]').forEach((el) => {
        const timeZone = el.dataset.tz || 'Asia/Jakarta';
        const fmt = new Intl.DateTimeFormat('id-ID', {
            timeZone,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        });
        const tick = () => (el.textContent = fmt.format(new Date()));
        tick();
        setInterval(tick, 1000);
    });
}

/* 2. Hitung mundur sesi ------------------------------------------------- */
function formatRemaining(seconds) {
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = seconds % 60;
    return h > 0 ? `${h}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
}

function initCountdowns() {
    const nodes = document.querySelectorAll('[data-countdown]');
    if (!nodes.length) return;

    const update = () => {
        const now = Math.floor(Date.now() / 1000);
        nodes.forEach((el) => {
            const remaining = Number(el.dataset.countdown) - now;
            if (remaining <= 0) {
                el.textContent = 'HABIS';
                el.dataset.state = 'expired';
            } else {
                el.textContent = formatRemaining(remaining);
                el.dataset.state = remaining <= 300 ? 'warning' : 'running';
            }
        });
    };

    update();
    setInterval(update, 1000);
}

/* 3. Form Jam Operasional ----------------------------------------------- */
function initScheduleForm() {
    const form = document.querySelector('[data-schedule-form]');
    if (!form) return;

    const saveBtn = form.querySelector('[data-save]');
    const cancelBtn = form.querySelector('[data-cancel]');
    const rows = [...form.querySelectorAll('[data-day-row]')];

    const snapshot = () =>
        JSON.stringify(
            rows.map((row) => [
                row.querySelector('[data-closed]').checked,
                row.querySelector('[data-open]').value,
                row.querySelector('[data-close]').value,
            ]),
        );

    let initial = snapshot();

    const sync = () => {
        rows.forEach((row) => {
            const closed = row.querySelector('[data-closed]').checked;
            row.querySelectorAll('[data-open], [data-close]').forEach((input) => {
                input.disabled = closed;
            });
        });
        const dirty = snapshot() !== initial;
        saveBtn.disabled = !dirty;
        cancelBtn.disabled = !dirty;
    };

    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    cancelBtn.addEventListener('click', () => {
        form.reset();
        sync();
    });

    // Setelah validasi gagal, nilai lama dikembalikan Laravel (old()) —
    // anggap form "kotor" agar tombol Simpan tetap bisa ditekan.
    if (form.dataset.hasErrors === '1') initial = '';
    sync();
}

/* 4. Halaman login: pilihan peran + tampil/sembunyikan password ---------- */
function initLogin() {
    const tabs = [...document.querySelectorAll('[data-role-tab]')];
    const roleInput = document.querySelector('[data-role-input]');
    const label = document.querySelector('[data-submit-label]');

    const ACTIVE = ['bg-card', 'text-foreground', 'shadow-sm'];
    const IDLE = ['text-muted-foreground', 'hover:text-foreground'];

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            roleInput.value = tab.dataset.roleTab;
            label.textContent = tab.dataset.roleLabel;
            tabs.forEach((t) => {
                const on = t === tab;
                t.setAttribute('aria-checked', on ? 'true' : 'false');
                t.classList.remove(...(on ? IDLE : ACTIVE));
                t.classList.add(...(on ? ACTIVE : IDLE));
            });
        });
    });

    const toggle = document.querySelector('[data-toggle-password]');
    if (toggle) {
        const input = document.getElementById('password');
        toggle.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            toggle.querySelector('[data-eye]').classList.toggle('hidden', show);
            toggle.querySelector('[data-eye-off]').classList.toggle('hidden', !show);
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initClock();
    initCountdowns();
    initScheduleForm();
    initLogin();
});
