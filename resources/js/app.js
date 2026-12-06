import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

// Menampilkan atau menyembunyikan pesan kesalahan <p data-error="...">.
function showError(name, message) {
    const target = $(`[data-error="${name}"]`);
    if (!target) return;
    target.textContent = message;
    target.hidden = !message;
}

/* ---------- Peta ---------- */
// Batas wilayah Kabupaten Pidie (selatan, barat, utara, timur). Samakan dengan config/jalankita.php.
const PIDIE_BOUNDS = L.latLngBounds([4.7, 95.5], [5.6, 96.5]);
const insidePidie = (lat, lng) => PIDIE_BOUNDS.contains([lat, lng]);
const OUTSIDE_MESSAGE = 'Titik berada di luar wilayah Kabupaten Pidie. Pilih titik di dalam Pidie.';

function createMap(element) {
    const { lat, lng, zoom } = element.dataset;
    const map = L.map(element, { maxBounds: PIDIE_BOUNDS, maxBoundsViscosity: 1.0, minZoom: 9 })
        .setView([Number(lat), Number(lng)], Number(zoom));

    // Menghilangkan bendera dan tulisan "Leaflet". Kredit OpenStreetMap tetap ditampilkan (wajib).
    map.attributionControl.setPrefix(false);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    return map;
}

function circle(position, color) {
    return L.circleMarker(position, { radius: 9, color: '#ffffff', weight: 2, fillColor: color, fillOpacity: 1 });
}

// Isi popup dibuat dengan textContent agar judul dari pengguna tidak dijalankan sebagai HTML.
function popup(marker) {
    const box = document.createElement('div');

    [marker.code, marker.title, marker.status].forEach((text, index) => {
        const line = document.createElement(index === 1 ? 'strong' : 'div');
        line.textContent = text;
        line.style.display = 'block';
        box.appendChild(line);
    });

    const link = document.createElement('a');
    link.href = marker.url;
    link.textContent = 'Lihat detail';
    box.appendChild(link);

    return box;
}

$$('[data-map-markers]').forEach((element) => {
    const map = createMap(element);
    const markers = JSON.parse(element.dataset.mapMarkers);

    markers.forEach((marker) => {
        circle([marker.lat, marker.lng], marker.color).bindPopup(popup(marker)).addTo(map);
    });

    if (markers.length) {
        map.fitBounds(markers.map((m) => [m.lat, m.lng]), { padding: [30, 30], maxZoom: 15 });
    }
});

/* ---------- Peta pemilih titik (form laporan) ---------- */
$$('[data-map-picker]').forEach((element) => {
    const map = createMap(element);
    const latInput = $('#latitude');
    const lngInput = $('#longitude');
    const pinTemplate = $('template[data-pin]');
    const status = $('[data-map-status]');
    const gpsButton = $('[data-gps]');
    let pin = null;

    // Kotak petunjuk ada di bawah peta, jadi atribusi OpenStreetMap dipindah ke atas.
    map.attributionControl.setPosition('topright');
    new ResizeObserver(() => map.invalidateSize()).observe(element);

    const place = (lat, lng, recenter = false) => {
        if (pin) {
            pin.setLatLng([lat, lng]);
        } else {
            const icon = L.divIcon({ html: pinTemplate.innerHTML, className: '', iconSize: [0, 0] });
            pin = L.marker([lat, lng], { icon, interactive: false, keyboard: false }).addTo(map);
        }

        if (recenter) map.setView([lat, lng], 16);
    };

    const write = (lat, lng, message) => {
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        status.textContent = message;
        showError('lokasi', '');
        latInput.dispatchEvent(new Event('input', { bubbles: true }));
    };

    map.on('click', (event) => {
        const { lat, lng } = event.latlng.wrap();
        if (!insidePidie(lat, lng)) {
            showError('lokasi', OUTSIDE_MESSAGE);
            return;
        }
        place(lat, lng);
        write(lat, lng, 'Titik Diperbarui');
    });

    const savedLat = parseFloat(latInput.value);
    const savedLng = parseFloat(lngInput.value);

    if (Number.isFinite(savedLat) && Number.isFinite(savedLng)) {
        place(savedLat, savedLng, true);
        status.textContent = 'Koordinat Terkunci';
    }

    gpsButton?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            showError('lokasi', 'Perangkat ini tidak mendukung GPS. Klik titik pada peta.');
            return;
        }

        const text = $('[data-gps-text]', gpsButton);
        const done = () => {
            gpsButton.disabled = false;
            text.textContent = 'Gunakan Lokasi GPS Saya';
        };

        gpsButton.disabled = true;
        text.textContent = 'Mencari lokasi...';

        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                if (!insidePidie(coords.latitude, coords.longitude)) {
                    showError('lokasi', OUTSIDE_MESSAGE);
                    done();
                    return;
                }
                place(coords.latitude, coords.longitude, true);
                write(coords.latitude, coords.longitude, 'Lokasi GPS Terkunci');
                done();
            },
            () => {
                showError('lokasi', 'Lokasi tidak dapat diambil. Izinkan akses lokasi atau klik titik pada peta.');
                done();
            },
            { enableHighAccuracy: true, timeout: 10000 },
        );
    });
});

$$('[data-map-point]').forEach((element) => {
    const map = createMap(element);
    const position = [Number(element.dataset.lat), Number(element.dataset.lng)];
    circle(position, element.dataset.color).addTo(map);
});

/* ---------- Sidebar ponsel, kata sandi, konfirmasi, cetak ---------- */
$$('[data-sidebar-toggle]').forEach((button) => button.addEventListener('click', () => {
    $('#sidebar')?.classList.toggle('-translate-x-full');
    $('#backdrop')?.classList.toggle('hidden');
}));

$$('[data-toggle-password]').forEach((button) => button.addEventListener('click', () => {
    const input = $(button.dataset.togglePassword);
    input.type = input.type === 'password' ? 'text' : 'password';
}));

$$('form[data-confirm]').forEach((form) => form.addEventListener('submit', (event) => {
    if (!confirm(form.dataset.confirm)) event.preventDefault();
}));

$$('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));

/* ---------- Pratinjau foto tindak lanjut (admin) ---------- */
$$('[data-photo-input]').forEach((input) => input.addEventListener('change', () => {
    const preview = $(input.dataset.photoInput);
    const maxCount = Number(input.dataset.maxCount);
    const maxBytes = Number(input.dataset.maxKb) * 1024;
    const files = [...input.files];

    preview.replaceChildren();

    if (files.length > maxCount || files.some((file) => file.size > maxBytes)) {
        alert(`Maksimal ${maxCount} foto, masing-masing ${maxBytes / 1024 / 1024} MB.`);
        input.value = '';
        return;
    }

    files.forEach((file) => {
        const figure = document.createElement('figure');
        const image = document.createElement('img');
        const caption = document.createElement('figcaption');

        image.src = URL.createObjectURL(file);
        image.alt = file.name;
        image.className = 'h-28 w-full rounded-lg object-cover';
        caption.textContent = file.name;
        caption.className = 'mt-1 truncate text-xs text-muted';

        figure.append(image, caption);
        preview.appendChild(figure);
    });
}));

/* ---------- Unggah foto: seret & lepas, pratinjau, hapus ---------- */
const formatSize = (bytes) => (bytes < 1048576
    ? `${Math.max(1, Math.round(bytes / 1024))} KB`
    : `${(bytes / 1048576).toFixed(1)} MB`);

$$('[data-photos]').forEach((root) => {
    const input = $('input[type="file"]', root);
    const zone = $('[data-dropzone]', root);
    const grid = $('[data-photo-grid]', root);
    const template = $('template[data-photo-card]', root);
    const maxCount = Number(root.dataset.maxCount);
    const maxBytes = Number(root.dataset.maxKb) * 1024;
    let files = [];

    const keptOld = () => $$('[data-old-photo] input:not(:checked)', grid).length;

    const render = () => {
        $$('[data-new-photo]', grid).forEach((card) => {
            URL.revokeObjectURL($('img', card).src);
            card.remove();
        });

        files.forEach((file) => {
            const card = template.content.firstElementChild.cloneNode(true);

            $('img', card).src = URL.createObjectURL(file);
            $('img', card).alt = file.name;
            $('[data-name]', card).textContent = file.name;
            $('[data-size]', card).textContent = formatSize(file.size);
            $('[data-remove]', card).addEventListener('click', () => {
                files = files.filter((item) => item !== file);
                showError('foto', '');
                render();
            });

            grid.appendChild(card);
        });

        $$('[data-old-photo]', grid).forEach((card) => {
            const removed = $('input', card).checked;
            const button = $('[data-toggle-old]', card);

            $('[data-old-note]', card).textContent = removed ? 'Akan dihapus saat disimpan' : 'Foto tersimpan';
            $('.material-symbols-outlined', button).textContent = removed ? 'undo' : 'delete';
            button.title = removed ? 'Batalkan penghapusan' : 'Hapus Foto';
        });

        // Daftar berkas pada input disamakan dengan kartu yang tampil.
        const transfer = new DataTransfer();
        files.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;

        $('[data-photo-count]', root).textContent = keptOld() + files.length;
        $('[data-photo-empty]', root).hidden = grid.children.length > 0;
        root.dispatchEvent(new CustomEvent('photos:updated', { bubbles: true }));
    };

    const add = (list) => {
        const rejected = [];

        [...list].forEach((file) => {
            const duplicate = files.some((item) => item.name === file.name
                && item.size === file.size && item.lastModified === file.lastModified);

            if (duplicate) return;

            if (!['image/jpeg', 'image/png'].includes(file.type)) {
                rejected.push(`${file.name}: harus berformat JPG atau PNG.`);
            } else if (file.size > maxBytes) {
                rejected.push(`${file.name}: ukurannya lebih dari ${maxBytes / 1048576} MB.`);
            } else if (keptOld() + files.length >= maxCount) {
                rejected.push(`${file.name}: maksimal ${maxCount} foto per laporan.`);
            } else {
                files.push(file);
            }
        });

        showError('foto', rejected.join('\n'));
        render();
    };

    input.addEventListener('change', () => add(input.files));

    $$('[data-toggle-old]', grid).forEach((button) => button.addEventListener('click', () => {
        const checkbox = $('input', button.closest('[data-old-photo]'));

        if (checkbox.checked && keptOld() + files.length >= maxCount) {
            showError('foto', `Maksimal ${maxCount} foto per laporan.`);
            return;
        }

        checkbox.checked = !checkbox.checked;
        showError('foto', '');
        render();
    }));

    ['dragenter', 'dragover'].forEach((type) => zone.addEventListener(type, (event) => {
        event.preventDefault();
        zone.setAttribute('data-dragging', '');
    }));

    zone.addEventListener('dragleave', (event) => {
        if (!zone.contains(event.relatedTarget)) zone.removeAttribute('data-dragging');
    });

    zone.addEventListener('drop', (event) => {
        event.preventDefault();
        zone.removeAttribute('data-dragging');
        add(event.dataTransfer.files);
    });

    // Foto yang jatuh di luar kotak tidak boleh membuat browser pindah halaman.
    ['dragover', 'drop'].forEach((type) => window.addEventListener(type, (event) => {
        if (event.dataTransfer?.types.includes('Files')) event.preventDefault();
    }));

    render();
});

/* ---------- Form laporan: langkah, jenis objek, ringkasan, kirim ---------- */
const reportForm = $('[data-report-form]');

if (reportForm) {
    const select = $('#category_id', reportForm);
    const radios = $$('[data-object-type]', reportForm);
    const steps = $$('[data-step]', reportForm);
    const submit = $('[data-submit]', reportForm);
    const value = (id) => $(id, reportForm).value.trim();

    const setStep = (number) => steps.forEach((step) => {
        if (step.dataset.step === number) step.setAttribute('aria-current', 'step');
        else step.removeAttribute('aria-current');
    });

    const goToStep = (number) => {
        setStep(number);
        $(`#langkah-${number}`).scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    // Pilihan jenis kerusakan mengikuti kategori infrastruktur (jalan atau jembatan).
    const filterCategories = () => {
        const type = radios.find((radio) => radio.checked)?.value;

        [...select.options].filter((option) => option.value).forEach((option) => {
            const hidden = Boolean(type) && option.dataset.type !== type;
            option.hidden = hidden;
            option.disabled = hidden;
            if (hidden && option.selected) select.value = '';
        });
    };

    const summarize = () => {
        const set = (key, text) => {
            $(`[data-summary="${key}"]`, reportForm).textContent = text;
        };
        const district = value('#district');
        const lat = value('#latitude');
        const lng = value('#longitude');

        set('type', radios.find((radio) => radio.checked)?.dataset.label || '-');
        set('category', select.value ? select.selectedOptions[0].textContent.trim() : 'Jenis belum dipilih');
        set('location', value('#location_name') || 'Belum diisi');
        set('area', [value('#village'), district && `Kec. ${district}`].filter(Boolean).join(', ') || 'Gampong dan kecamatan belum diisi');
        set('coordinates', lat && lng ? `${lat}, ${lng}` : 'Belum ada titik');
        set('photos', $('[data-photo-count]', reportForm).textContent);
    };

    steps.forEach((step) => step.addEventListener('click', () => goToStep(step.dataset.step)));
    radios.forEach((radio) => radio.addEventListener('change', filterCategories));
    ['input', 'change', 'photos:updated'].forEach((type) => reportForm.addEventListener(type, summarize));

    reportForm.addEventListener('focusin', (event) => {
        const section = event.target.closest('[data-section]');
        if (section) setStep(section.dataset.section);
    });

    // Titik peta dan foto tidak bisa diperiksa otomatis oleh browser, jadi diperiksa di sini.
    reportForm.addEventListener('submit', (event) => {
        if (!value('#latitude') || !value('#longitude')) {
            event.preventDefault();
            showError('lokasi', 'Tentukan titik lokasi: klik pada peta atau gunakan lokasi GPS.');
            goToStep('2');
        } else if (Number($('[data-photo-count]', reportForm).textContent) === 0) {
            event.preventDefault();
            showError('foto', 'Lampirkan minimal 1 foto kerusakan.');
            goToStep('3');
        } else {
            submit.disabled = true; // mencegah laporan terkirim dua kali
        }
    });

    window.addEventListener('pageshow', () => { submit.disabled = false; });

    filterCategories();
    summarize();
}

/* ---------- Daftar laporan: filter otomatis dan cetak tanda terima ---------- */
$$('[data-autosubmit]').forEach((select) => select.addEventListener('change', () => select.form.requestSubmit()));

if ($('[data-print]') && new URLSearchParams(window.location.search).has('cetak')) {
    // Beri waktu sebentar agar foto dan peta tampil sebelum dialog cetak dibuka.
    window.addEventListener('load', () => setTimeout(() => window.print(), 800));
}

/* ---------- Dashboard admin: peta dengan filter ---------- */
$$('[data-admin-map]').forEach((element) => {
    const section = element.closest('[data-map-section]');
    const map = createMap(element);
    const items = JSON.parse(element.dataset.items);
    const layer = L.layerGroup().addTo(map);
    const template = $('template[data-popup]', section);
    const district = $('[data-map-district]', section);
    const typeButtons = $$('[data-map-type]', section);
    const home = [[Number(element.dataset.lat), Number(element.dataset.lng)], Number(element.dataset.zoom)];
    let type = '';

    // Tombol zoom memakai desain sendiri di bagian bawah peta.
    map.zoomControl.remove();
    map.attributionControl.setPosition('topright');

    // Isi popup dipasang dengan textContent agar teks dari pengguna tidak dijalankan sebagai HTML.
    const card = (item) => {
        const node = template.content.firstElementChild.cloneNode(true);
        $$('[data-field]', node).forEach((field) => { field.textContent = item[field.dataset.field]; });
        $('[data-link]', node).href = item.url;
        return node;
    };

    const draw = () => {
        const shown = items.filter((item) => (!district.value || item.district === district.value) && (!type || item.type === type));

        layer.clearLayers();
        shown.forEach((item) => {
            circle([item.lat, item.lng], item.color)
                .bindPopup(card(item), { minWidth: 240, autoPanPaddingTopLeft: [20, 20], autoPanPaddingBottomRight: [20, 90] })
                .addTo(layer);
        });
        $('[data-map-empty]', section).hidden = shown.length > 0;

        if (shown.length) {
            map.fitBounds(shown.map((item) => [item.lat, item.lng]), { padding: [60, 60], maxZoom: 15 });
        } else {
            map.setView(...home);
        }
    };

    district.addEventListener('change', draw);
    typeButtons.forEach((button) => button.addEventListener('click', () => {
        type = button.dataset.mapType;
        typeButtons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        draw();
    }));
    $$('[data-map-zoom]', section).forEach((button) => button.addEventListener('click', () => map.setZoom(map.getZoom() + Number(button.dataset.mapZoom))));
    $('[data-map-home]', section).addEventListener('click', () => map.setView(...home));

    draw();
});

/* ---------- Saring baris tabel di halaman yang sedang tampil ---------- */
$$('[data-table-filter]').forEach((input) => input.addEventListener('input', () => {
    const section = input.closest('[data-table-section]');
    const keyword = input.value.trim().toLowerCase();
    const rows = $$('[data-row]', section);
    let visible = 0;

    rows.forEach((row) => {
        row.hidden = !row.textContent.toLowerCase().includes(keyword);
        if (!row.hidden) visible += 1;
    });

    $('[data-table-empty]', section).hidden = !rows.length || visible > 0;
}));

/* ---------- Halaman verifikasi laporan (admin) ---------- */
$$('[data-map-pin]').forEach((element) => {
    const map = createMap(element);
    const html = $('template', element.parentElement).innerHTML;
    const icon = L.divIcon({ html, className: '', iconSize: [0, 0] });

    L.marker([Number(element.dataset.lat), Number(element.dataset.lng)], { icon, interactive: false, keyboard: false }).addTo(map);
});

$$('[data-copy-url]').forEach((button) => button.addEventListener('click', async () => {
    const symbol = $('.material-symbols-outlined', button);

    try {
        await navigator.clipboard.writeText(window.location.href);
        symbol.textContent = 'check';
        setTimeout(() => { symbol.textContent = 'share'; }, 1500);
    } catch {
        prompt('Salin tautan laporan:', window.location.href);
    }
}));

$$('[data-note-preset]').forEach((button) => button.addEventListener('click', () => {
    const notes = $('#notes', button.form);
    notes.value = button.dataset.notePreset;
    notes.focus();
}));

$$('[data-reject]').forEach((root) => {
    const toggle = $('[data-reject-toggle]', root);
    const panel = $('[data-reject-panel]', root);
    const show = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
    };

    toggle.addEventListener('click', () => show(panel.hidden));
    $('[data-reject-close]', root).addEventListener('click', () => show(false));
    root.addEventListener('change', () => showError('reject', ''));
    document.addEventListener('click', (event) => { if (!root.contains(event.target)) show(false); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') show(false); });

    // Alasan yang dipilih digabung dengan catatan, lalu disimpan sebagai alasan penolakan.
    $('[data-reject-confirm]', root).addEventListener('click', (event) => {
        const notes = $('#notes', event.currentTarget.form);
        const reason = $('input[name="reject_reason"]:checked', root)?.value;
        const extra = notes.value.trim();

        if (!reason && !extra) {
            event.preventDefault();
            showError('reject', 'Pilih alasan atau tulis catatan penolakan.');
            return;
        }

        if (reason && !extra.startsWith(reason)) notes.value = extra ? `${reason}. ${extra}` : reason;
    });
});

$$('[data-open-dialog]').forEach((button) => button.addEventListener('click', () => $(button.dataset.openDialog).showModal()));
$$('[data-close-dialog]').forEach((button) => button.addEventListener('click', () => button.closest('dialog').close()));

/* ---------- Halaman Data Laporan (admin) ---------- */
$$('[data-map-overview]').forEach((element) => {
    const map = createMap(element);
    const markers = JSON.parse(element.dataset.mapOverview);

    // Bagian bawah peta dipakai untuk keterangan, jadi atribusi dipindah ke atas.
    map.attributionControl.setPosition('topright');

    markers.forEach((marker) => {
        circle([marker.lat, marker.lng], marker.color).bindPopup(popup(marker)).addTo(map);
    });

    if (markers.length) {
        map.fitBounds(markers.map((m) => [m.lat, m.lng]), { padding: [40, 40], maxZoom: 14 });
    }
});

$$('[data-toggle]').forEach((button) => button.addEventListener('click', () => {
    const target = $(button.dataset.toggle);
    target.hidden = !target.hidden;
}));

// Menu tarik-turun <details> ditutup saat mengklik di luar atau memilih salah satu isinya.
document.addEventListener('click', (event) => {
    $$('details[data-dropdown][open]').forEach((menu) => {
        if (!menu.contains(event.target) || event.target.closest('a')) menu.open = false;
    });
});

/* ---------- Halaman Peta Kerusakan (admin) ---------- */
$$('[data-gis]').forEach((root) => {
    const element = $('[data-gis-map]', root);
    const points = JSON.parse(element.dataset.points);
    const map = createMap(element);
    const drawer = $('[data-gis-drawer]', root);
    const reopen = $('[data-gis-reopen]', root);
    const badges = JSON.parse(drawer.dataset.badges);
    const layer = L.layerGroup().addTo(map);
    let selected = null;

    map.zoomControl.remove(); // diganti tombol sesuai desain

    const clone = (name) => $(`template[data-gis-template="${name}"]`, root).content.firstElementChild.cloneNode(true);

    const addMarker = (position, node, title, onClick, zIndexOffset = 0) => {
        const icon = L.divIcon({ html: node.outerHTML, className: '', iconSize: [0, 0] });
        L.marker(position, { icon, title, zIndexOffset }).on('click', onClick).addTo(layer);
    };

    const pin = (point, active) => {
        const node = clone(active ? 'selected' : 'pin');
        const { color, icon } = $(`template[data-gis-status="${point.status}"]`, root).dataset;

        $('[data-pin-body]', node).classList.add(...color.split(' '));
        $('[data-pin-icon]', node).textContent = icon;
        if (active) $('[data-pin-label]', node).textContent = `${point.code} (${point.district})`;

        return node;
    };

    // Titik yang berjarak dekat di layar digabung menjadi satu kluster.
    const distance = (a, b) => map.project([a.lat, a.lng]).distanceTo(map.project([b.lat, b.lng]));

    const draw = () => {
        const highlighted = drawer.hidden ? null : selected;
        const groups = [];

        layer.clearLayers();

        points.filter((point) => point !== highlighted).forEach((point) => {
            const group = groups.find((items) => distance(items[0], point) < 44);
            if (group) group.push(point);
            else groups.push([point]);
        });

        groups.forEach((items) => {
            const position = [items[0].lat, items[0].lng];

            if (items.length === 1) {
                addMarker(position, pin(items[0], false), `${items[0].code} - ${items[0].title}`, () => select(items[0]));
                return;
            }

            const node = clone('cluster');
            const districts = items.map((item) => item.district);
            const times = (name) => districts.filter((district) => district === name).length;
            const main = [...districts].sort((a, b) => times(b) - times(a))[0];

            $('[data-cluster-count]', node).textContent = items.length;
            $('[data-cluster-label]', node).textContent = `Kluster ${main}`;
            $('[data-cluster-alert]', node).hidden = !items.some((item) => item.status === 'menunggu_verifikasi');

            addMarker(position, node, `${items.length} laporan`, () => {
                if (map.getZoom() >= 17) select(items[0]);
                else map.setView(L.latLngBounds(items.map((item) => [item.lat, item.lng])).getCenter(), Math.min(17, map.getZoom() + 2));
            });
        });

        if (highlighted) {
            // Klik ulang titik terpilih berpindah ke laporan lain yang berada di tempat yang sama.
            addMarker([highlighted.lat, highlighted.lng], pin(highlighted, true), highlighted.title, () => {
                const near = points.filter((point) => distance(point, highlighted) < 44);
                select(near[(near.indexOf(highlighted) + 1) % near.length]);
            }, 1000);
        }
    };

    const show = (open) => {
        drawer.hidden = !open;
        reopen.hidden = open || !selected;
        root.toggleAttribute('data-drawer', open);
        draw();
    };

    // Isi panel dipasang dengan textContent agar teks dari pengguna tidak dijalankan sebagai HTML.
    function select(point) {
        selected = point;

        $$('[data-f]', drawer).forEach((field) => { field.textContent = point[field.dataset.f] ?? ''; });

        const badge = $('[data-f="statusLabel"]', drawer);
        badge.className = `${badge.dataset.base} ${badges[point.status]}`;

        const image = $('[data-f-image]', drawer);
        if (point.photo) image.src = point.photo;
        else image.removeAttribute('src');
        image.hidden = !point.photo;
        $('[data-f-caption]', drawer).hidden = !point.photo;
        $('[data-f-nophoto]', drawer).hidden = Boolean(point.photo);

        $('[data-f-timeline]', drawer).replaceChildren(...point.timeline.map((item, index) => {
            const step = clone('step');
            const title = $('[data-step-title]', step);
            const dot = $('[data-step-dot]', step);

            title.textContent = item.title;
            $('[data-step-date]', step).textContent = item.date;

            // Langkah terakhir disorot selama laporan belum selesai atau ditolak.
            if (point.updateUrl && index === point.timeline.length - 1) {
                title.classList.add(...title.dataset.stepTitle.split(' '));
                dot.classList.add(...dot.dataset.stepDot.split(' '));
            }

            return step;
        }));

        $('[data-f-detail]', drawer).href = point.url;
        $('[data-f-osm]', drawer).href = point.osm;
        const update = $('[data-f-update]', drawer);
        update.href = point.updateUrl || '#';
        update.hidden = !point.updateUrl;
        $('[data-gis-body]', drawer).scrollTop = 0;

        show(true);
    }

    const home = () => map.setView([Number(element.dataset.lat), Number(element.dataset.lng)], Number(element.dataset.zoom));

    const fit = () => {
        if (!points.length) return;
        const wide = element.clientWidth >= 900;

        // Ruang kosong disisakan agar titik tidak tertutup filter dan panel.
        map.fitBounds(points.map((point) => [point.lat, point.lng]), {
            paddingTopLeft: [50, wide ? 180 : 50],
            paddingBottomRight: [wide && !drawer.hidden ? 440 : 80, 50],
            maxZoom: 15,
        });
    };

    // Lapisan kepadatan: lingkaran samar pada laporan yang belum selesai, lalu diburamkan.
    const pane = map.createPane('heat');
    pane.style.zIndex = 350;
    pane.style.filter = 'blur(14px)';
    pane.style.pointerEvents = 'none';

    const heat = L.layerGroup(points
        .filter((point) => !['selesai', 'ditolak'].includes(point.status))
        .map((point) => L.circleMarker([point.lat, point.lng], {
            pane: 'heat', radius: 36, stroke: false, fillColor: '#ba1a1a', fillOpacity: 0.28, interactive: false,
        })));
    heat.addTo(map);

    const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        maxNativeZoom: 17,
        attribution: 'Citra &copy; Esri, Maxar, Earthstar Geographics',
    });

    [['[data-gis-heat]', heat], ['[data-gis-satellite]', satellite]].forEach(([selector, overlay]) => {
        const button = $(selector, root);

        button.addEventListener('click', () => {
            const active = button.getAttribute('aria-pressed') !== 'true';
            button.setAttribute('aria-pressed', String(active));
            if (active) overlay.addTo(map);
            else overlay.remove();
        });
    });

    $$('[data-gis-zoom]', root).forEach((button) => button.addEventListener('click', () => {
        map.setZoom(map.getZoom() + Number(button.dataset.gisZoom));
    }));
    $('[data-gis-home]', root).addEventListener('click', home);
    $('[data-gis-fit]', root).addEventListener('click', fit);
    $('[data-gis-fullscreen]', root).addEventListener('click', () => {
        if (document.fullscreenElement) document.exitFullscreen();
        else root.requestFullscreen?.();
    });
    $('[data-gis-close]', root).addEventListener('click', () => show(false));
    reopen.addEventListener('click', () => show(true));

    new ResizeObserver(() => map.invalidateSize()).observe(element);
    map.on('zoomend', draw);

    // Di layar lebar, panel langsung menampilkan laporan yang sedang diproses atau yang terbaru.
    if (points.length) {
        const first = points.find((point) => point.status === 'dalam_proses') ?? points[0];

        if (element.clientWidth >= 900) {
            select(first);
        } else {
            selected = first;
            show(false);
        }

        fit();
        draw();
    }
});

/* ---------- Halaman Kategori Kerusakan (admin) ---------- */
$$('[data-category-dialog]').forEach((dialog) => {
    const form = $('form', dialog);
    const field = (name) => form.elements.namedItem(name);

    // Satu jendela dipakai untuk menambah (data kosong) maupun mengubah kategori.
    const fill = (data) => {
        const editing = Boolean(data);
        const locked = editing && data.used > 0;

        form.action = editing ? data.action : form.dataset.store;
        field('_method').disabled = !editing;
        field('_form').value = editing ? data.id : 'baru';
        field('name').value = data?.name ?? '';
        field('object_type').value = data?.object_type ?? 'jalan';
        field('description').value = data?.description ?? '';
        field('is_active').checked = data?.is_active ?? true;

        [...field('object_type').options].forEach((option) => {
            option.disabled = locked && !option.selected;
        });

        $('[data-category-title]', dialog).textContent = editing ? 'Ubah Kategori' : 'Tambah Kategori';
        $('[data-category-lock]', dialog).hidden = !locked;
        $('[data-category-active]', dialog).hidden = !editing;
        $('[data-category-errors]', dialog)?.remove();
    };

    $$('[data-category-open]').forEach((button) => button.addEventListener('click', () => {
        const { categoryOpen } = button.dataset;

        fill(categoryOpen ? JSON.parse(categoryOpen) : null);
        dialog.showModal();
        field('name').focus();
    }));

    if (dialog.hasAttribute('data-open-on-load')) dialog.showModal();
});

/* ---------- Halaman Data Pengguna (admin) ---------- */
$$('[data-user-dialog]').forEach((dialog) => {
    $$('[data-user-open]').forEach((button) => button.addEventListener('click', () => {
        const data = JSON.parse(button.dataset.userOpen);

        // textContent dipakai agar isian dari pengguna tidak dijalankan sebagai HTML.
        $$('[data-u]', dialog).forEach((field) => { field.textContent = data[field.dataset.u]; });
        $('[data-user-reports]', dialog).href = data.url;
        dialog.showModal();
    }));
});

/* ---------- Peta Laporan Saya (warga) ---------- */
$$('[data-my-map]').forEach((root) => {
    const element = $('[data-my-map-canvas]', root);
    const map = createMap(element);
    const layer = L.layerGroup().addTo(map);
    const list = $('[data-my-list]', root);
    const search = $('[data-my-search]', root);
    const filters = $$('[data-my-status]', root);
    let status = '';

    map.zoomControl.remove(); // diganti tombol sesuai desain

    // Warna dan ikon penanda diambil dari <template> sesuai status laporan.
    const items = $$('[data-my-item]', root).map((card) => {
        const icon = L.divIcon({
            html: $(`template[data-my-pin="${card.dataset.status}"]`, root).innerHTML,
            className: '',
            iconSize: [0, 0],
            popupAnchor: [0, -38],
        });
        const marker = L.marker([Number(card.dataset.lat), Number(card.dataset.lng)], { icon, title: card.dataset.title });
        let content = null;

        marker.bindPopup(
            () => (content ??= $('template[data-my-popup]', card).content.firstElementChild.cloneNode(true)),
            { minWidth: 224, autoPanPadding: [16, 16] },
        );

        marker.on('popupopen', () => {
            card.setAttribute('aria-current', 'true');
            marker.setZIndexOffset(1000);

            // Hanya daftarnya yang digulir, halaman tidak ikut bergeser.
            const hiddenAbove = card.offsetTop < list.scrollTop;
            const hiddenBelow = card.offsetTop + card.offsetHeight > list.scrollTop + list.clientHeight;
            if (hiddenAbove || hiddenBelow) list.scrollTo({ top: card.offsetTop - 2, behavior: 'smooth' });
        });
        marker.on('popupclose', () => {
            card.removeAttribute('aria-current');
            marker.setZIndexOffset(0);
        });

        return { card, marker };
    });

    const fit = () => {
        const shown = items.filter((item) => !item.card.hidden);

        if (shown.length) {
            map.fitBounds(shown.map((item) => item.marker.getLatLng()), { padding: [60, 60], maxZoom: 15 });
        } else {
            map.setView([Number(element.dataset.lat), Number(element.dataset.lng)], Number(element.dataset.zoom));
        }
    };

    const draw = () => {
        const keyword = search?.value.trim().toLowerCase() ?? '';
        let visible = 0;

        map.closePopup();
        layer.clearLayers();

        items.forEach(({ card, marker }) => {
            card.hidden = (status !== '' && card.dataset.status !== status) || !card.dataset.search.includes(keyword);
            if (card.hidden) return;

            marker.addTo(layer);
            visible += 1;
        });

        $('[data-my-count]', root).textContent = visible;
        $('[data-my-empty]', root).hidden = !items.length || visible > 0;
        fit();
    };

    items.forEach(({ card, marker }) => $('[data-my-focus]', card).addEventListener('click', () => {
        // Di layar kecil peta berada di atas daftar, jadi halaman digulir ke peta.
        if (window.innerWidth < 1024) element.scrollIntoView({ block: 'center' });

        map.setView(marker.getLatLng(), Math.max(map.getZoom(), 16), { animate: false });
        marker.openPopup();
    }));

    search?.addEventListener('input', draw);
    filters.forEach((button) => button.addEventListener('click', () => {
        status = button.dataset.myStatus;
        filters.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        draw();
    }));
    $$('[data-my-zoom]', root).forEach((button) => button.addEventListener('click', () => map.setZoom(map.getZoom() + Number(button.dataset.myZoom))));
    $('[data-my-fit]', root).addEventListener('click', fit);

    draw();
});

// Lupa kata sandi (halaman masuk): tampilkan petunjuk menghubungi admin.
$$('[data-lupa-sandi]').forEach((button) => button.addEventListener('click', () => {
    const info = $('[data-lupa-info]');
    info.hidden = !info.hidden;
    button.setAttribute('aria-expanded', String(!info.hidden));
}));

/* ---------- Animasi muncul saat di-scroll ---------- */
(() => {
    const items = $$('[data-reveal]');
    if (!items.length) return;

    const show = (el) => el.classList.add('is-visible');
    if (!('IntersectionObserver' in window)) { items.forEach(show); return; }

    const start = () => {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                show(entry.target);
                io.unobserve(entry.target);
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -8% 0px' });
        items.forEach((el) => io.observe(el));
    };

    // Mulai setelah layar loading selesai, supaya animasinya terlihat.
    const root = document.documentElement;
    if (root.classList.contains('jk-enter') || !document.getElementById('page-loader')) {
        start();
    } else {
        const watcher = new MutationObserver(() => {
            if (root.classList.contains('jk-enter')) { watcher.disconnect(); start(); }
        });
        watcher.observe(root, { attributes: true, attributeFilter: ['class'] });
    }
})();