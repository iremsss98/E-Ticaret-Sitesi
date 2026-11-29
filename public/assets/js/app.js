// KİDGO — küçük arayüz yardımcıları (site JavaScript olmadan da çalışır).
document.addEventListener('DOMContentLoaded', () => {
    // Mobil menü aç/kapa
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.getElementById('site-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(open));
        });
    }

    // Seçim değişince formu gönder (sıralama)
    document.querySelectorAll('[data-autosubmit]').forEach((el) => {
        el.addEventListener('change', () => el.form.submit());
    });

    // Silme gibi geri alınamaz işlemlerden önce onay iste
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    // Filtre panelini küçük ekranlarda kapalı başlat
    const filters = document.querySelector('[data-filters]');
    if (filters && window.matchMedia('(max-width: 960px)').matches) {
        filters.removeAttribute('open');
    }

});

document.addEventListener('DOMContentLoaded', () => {
    // Mega menü: dışarı tıklayınca veya Esc ile kapat
    const mega = document.querySelector('[data-mega]');
    if (mega) {
        document.addEventListener('click', (e) => {
            if (mega.open && !mega.contains(e.target)) mega.open = false;
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && mega.open) {
                mega.open = false;
                mega.querySelector('summary').focus();
            }
        });
    }

    // Markalar sayfası: yazdıkça listeyi süz
    const brandFilter = document.querySelector('[data-brand-filter]');
    if (brandFilter) {
        const groups = document.querySelectorAll('[data-letter-group]');
        const empty = document.querySelector('[data-brand-empty]');
        brandFilter.addEventListener('input', () => {
            const q = brandFilter.value.trim().toLowerCase();
            let any = false;
            groups.forEach((group) => {
                let visible = 0;
                group.querySelectorAll('[data-brand-name]').forEach((li) => {
                    const match = li.dataset.brandName.includes(q);
                    li.hidden = !match;
                    if (match) visible++;
                });
                group.hidden = visible === 0;
                if (visible) any = true;
            });
            empty.hidden = any;
        });
    }
});

// --- İlan formu: çoklu fotoğraf seçimi ------------------------------------
document.addEventListener('DOMContentLoaded', () => {
    const box = document.querySelector('[data-photos]');
    if (!box) return;

    const form = box.closest('form');
    const input = box.querySelector('input[type=file]');
    const list = box.querySelector('[data-new-photos]');
    const errorEl = box.querySelector('[data-photo-error]');
    const max = Number(box.dataset.max);
    const maxFile = Number(box.dataset.maxFile);
    const maxTotal = Number(box.dataset.maxTotal);
    const mb = (bytes) => (bytes / 1048576).toLocaleString('tr-TR', { maximumFractionDigits: 1 }) + ' MB';
    const canEditFiles = typeof DataTransfer === 'function';
    let urls = [];

    const keptExisting = () => box.querySelectorAll('[data-existing-photo]').length
        - box.querySelectorAll('[data-delete-photo]:checked').length;

    // Sorun varsa mesajı döndürür, yoksa boş metin.
    const problem = () => {
        const files = Array.from(input.files);
        const total = keptExisting() + files.length;
        if (total > max) return `En fazla ${max} fotoğraf olabilir; şu an ${total} seçili.`;
        const big = files.find((f) => f.size > maxFile);
        if (big) return `“${big.name}” çok büyük (${mb(big.size)}). Fotoğraf başına sınır ${mb(maxFile)}.`;
        const sum = files.reduce((n, f) => n + f.size, 0);
        if (maxTotal && sum > maxTotal * 0.95) return `Seçilen fotoğrafların toplamı ${mb(sum)}; tek seferde en fazla ${mb(maxTotal)} yüklenebilir.`;
        return '';
    };

    const showProblem = () => {
        const msg = problem();
        errorEl.textContent = msg;
        errorEl.hidden = !msg;
        return msg;
    };

    const removeAt = (index) => {
        const dt = new DataTransfer();
        Array.from(input.files).forEach((f, i) => { if (i !== index) dt.items.add(f); });
        input.files = dt.files;
        render();
    };

    const render = () => {
        urls.forEach(URL.revokeObjectURL);
        urls = [];
        list.innerHTML = '';
        const noExisting = keptExisting() === 0;
        Array.from(input.files).forEach((file, i) => {
            const url = URL.createObjectURL(file);
            urls.push(url);
            const li = document.createElement('li');
            li.className = 'photo-item is-new';
            const img = document.createElement('img');
            img.src = url;
            img.alt = file.name;
            li.append(img);
            const bar = document.createElement('div');
            bar.className = 'photo-actions';
            const tag = document.createElement('span');
            tag.textContent = noExisting && i === 0 ? 'Kapak' : 'Yeni';
            bar.append(tag);
            if (canEditFiles) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'link-button photo-delete';
                btn.textContent = 'Kaldır';
                btn.setAttribute('aria-label', `${file.name} fotoğrafını kaldır`);
                btn.addEventListener('click', () => removeAt(i));
                bar.append(btn);
            }
            li.append(bar);
            list.append(li);
        });
        showProblem();
    };

    input.addEventListener('change', render);
    box.querySelectorAll('[data-delete-photo]').forEach((cb) => cb.addEventListener('change', () => {
        cb.closest('[data-existing-photo]').classList.toggle('is-deleted', cb.checked);
        render();
    }));
    form.addEventListener('submit', (e) => {
        if (showProblem()) {
            e.preventDefault();
            errorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
});

// --- İlan detayı: fotoğraf galerisi ---------------------------------------
document.addEventListener('DOMContentLoaded', () => {
    const gallery = document.querySelector('[data-gallery]');
    if (!gallery) return;
    const main = gallery.querySelector('[data-gallery-main]');
    const thumbs = Array.from(gallery.querySelectorAll('[data-gallery-thumb]'));
    const counter = gallery.querySelector('[data-gallery-counter]');
    if (!main || thumbs.length < 2) return;
    const baseAlt = main.alt.replace(/ — \d+\. fotoğraf$/, '');
    let current = 0;

    const show = (i) => {
        current = (i + thumbs.length) % thumbs.length;
        main.src = thumbs[current].href;
        main.alt = `${baseAlt} — ${current + 1}. fotoğraf`;
        thumbs.forEach((t, k) => t.toggleAttribute('aria-current', k === current));
        if (counter) counter.textContent = `${current + 1} / ${thumbs.length}`;
        thumbs[current].scrollIntoView({ block: 'nearest', inline: 'nearest' });
    };

    thumbs.forEach((t, i) => t.addEventListener('click', (e) => { e.preventDefault(); show(i); }));
    gallery.querySelector('[data-gallery-prev]')?.addEventListener('click', () => show(current - 1));
    gallery.querySelector('[data-gallery-next]')?.addEventListener('click', () => show(current + 1));
    document.addEventListener('keydown', (e) => {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) return;
        if (e.key === 'ArrowLeft') show(current - 1);
        if (e.key === 'ArrowRight') show(current + 1);
    });

    // Dokunmatik ekranda kaydırarak geçiş
    let startX = null;
    main.parentElement.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    main.parentElement.addEventListener('touchend', (e) => {
        if (startX === null) return;
        const dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 40) show(current + (dx < 0 ? 1 : -1));
        startX = null;
    });
});
