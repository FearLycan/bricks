/* Set page gallery (view: modules/lego/views/lego/_gallery.php). */
(() => {
    'use strict';

    const root = document.querySelector('.set-gallery');
    if (!root) {
        return;
    }

    const labels = JSON.parse(root.dataset.labels);
    const stage = root.querySelector('.set-gallery-stage');
    const mainImage = root.querySelector('.set-gallery-image');
    const rail = root.querySelector('.set-gallery-rail');
    const railThumbs = rail ? Array.from(rail.children) : [];
    const photos = railThumbs.length > 0
        ? railThumbs.map((link) => ({full: link.href, thumb: link.querySelector('img').src, group: link.dataset.group}))
        : [{full: mainImage.src, thumb: mainImage.src, group: 'product'}];
    const isPhoto = (photo) => photo.group === 'lifestyle';
    const photoLabel = (n, total) => labels.photo.replace('{n}', n).replace('{total}', total);
    const loaded = new Set([photos[0].full]);

    /* Small versions are only a shortcut: if one is missing, load the full photo instead. */
    const useFull = (img) => {
        const full = img.dataset.full;
        if (full && img.src !== full) {
            img.src = full;
        }
    };
    const guard = (img) => {
        img.addEventListener('error', () => useFull(img));
        // May have failed before this script ran: ask again, so that the error is caught.
        if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) {
            img.src = img.getAttribute('src');
        }
    };
    railThumbs.forEach((link) => guard(link.querySelector('img')));

    /* Shows the small version at once and swaps in the full photo when it is ready. */
    const showPhoto = (img, photo) => {
        img.dataset.full = photo.full;
        if (loaded.has(photo.full)) {
            img.src = photo.full;
            return;
        }
        img.src = photo.thumb;
        const full = new Image();
        full.onload = () => {
            loaded.add(photo.full);
            if (img.dataset.full === photo.full) {
                img.src = photo.full;
            }
        };
        full.src = photo.full;
    };
    const preload = (photo) => {
        if (photo && !loaded.has(photo.full)) {
            const image = new Image();
            image.onload = () => loaded.add(photo.full);
            image.src = photo.full;
        }
    };

    /* Scrolls only the strip, never the page. */
    const keepVisible = (box, item) => {
        if (!box || !item) {
            return;
        }
        const b = box.getBoundingClientRect();
        const i = item.getBoundingClientRect();
        box.scrollBy({
            top: box.scrollHeight > box.clientHeight + 1 ? i.top - b.top - (b.height - i.height) / 2 : 0,
            left: box.scrollWidth > box.clientWidth + 1 ? i.left - b.left - (b.width - i.width) / 2 : 0,
            behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
    };
    const mark = (items, index) => items.forEach((item, i) => {
        item.classList.toggle('is-active', i === index);
        if (i === index) {
            item.setAttribute('aria-current', 'true');
        } else {
            item.removeAttribute('aria-current');
        }
    });

    let swiped = false;
    const onSwipe = (element, move) => {
        let start = null;
        element.addEventListener('touchstart', (event) => {
            swiped = false;
            start = event.touches.length === 1 ? event.touches[0] : null;
        }, {passive: true});
        element.addEventListener('touchend', (event) => {
            const end = event.changedTouches[0];
            if (!start || !end) {
                return;
            }
            const x = end.clientX - start.clientX;
            if (Math.abs(x) > 40 && Math.abs(x) > Math.abs(end.clientY - start.clientY)) {
                swiped = true;
                move(x < 0 ? 1 : -1);
            }
            start = null;
        }, {passive: true});
    };

    let current = 0;
    const count = root.querySelector('.set-gallery-count');
    const go = (index) => {
        current = (index + photos.length) % photos.length;
        showPhoto(mainImage, photos[current]);
        stage.classList.toggle('is-photo', isPhoto(photos[current]));
        count.textContent = `${current + 1} / ${photos.length}`;
        mark(railThumbs, current);
        keepVisible(rail, railThumbs[current]);
        preload(photos[(current + 1) % photos.length]);
    };

    guard(mainImage);
    if (photos.length > 1) {
        railThumbs.forEach((link, index) => link.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey) {
                return;
            }
            event.preventDefault();
            go(index);
        }));
        root.querySelectorAll('.set-gallery-nav').forEach((button) => button.addEventListener('click', (event) => {
            event.stopPropagation();
            go(current + (button.classList.contains('is-next') ? 1 : -1));
        }));
        root.querySelector('.set-gallery-all').addEventListener('click', (event) => {
            event.stopPropagation();
            openGrid();
        });
        onSwipe(stage, (step) => go(current + step));
    }
    stage.addEventListener('click', () => {
        if (!swiped) {
            openSingle(current);
        }
        swiped = false;
    });

    /* ---- Full-screen view ---- */
    const icon = (name) => `<i class="ph ph-${name}" aria-hidden="true"></i>`;
    const order = Object.keys(labels.groups).flatMap((group) => photos.map((p, i) => i).filter((i) => photos[i].group === group));
    const viewer = document.createElement('dialog');
    viewer.className = 'set-viewer';
    viewer.setAttribute('aria-label', `${root.dataset.name}: ${labels.photos}`);
    viewer.innerHTML = `
        <div class="set-viewer-top">
            <button type="button" class="set-viewer-button set-viewer-back">${icon('squares-four')}<span></span></button>
            <div class="set-viewer-name"></div>
            <div class="set-viewer-chips"></div>
            <span class="set-viewer-count" aria-live="polite"></span>
            <button type="button" class="set-viewer-button set-viewer-close">${icon('x')}</button>
        </div>
        <div class="set-viewer-grid"><div class="set-viewer-tiles"></div></div>
        <div class="set-viewer-single">
            <div class="set-viewer-stage">
                <img alt="">
                <button type="button" class="set-gallery-nav is-prev">${icon('caret-left')}</button>
                <button type="button" class="set-gallery-nav is-next">${icon('caret-right')}</button>
            </div>
            <div class="set-viewer-strip"></div>
        </div>`;
    document.body.append(viewer);

    const $ = (selector) => viewer.querySelector(selector);
    const viewerStage = $('.set-viewer-stage');
    const viewerImage = $('.set-viewer-stage img');
    const strip = $('.set-viewer-strip');
    const tiles = $('.set-viewer-tiles');
    const chips = $('.set-viewer-chips');
    $('.set-viewer-name').append(root.dataset.name, Object.assign(document.createElement('small'), {textContent: root.dataset.number}));
    $('.set-viewer-back span').textContent = labels.photos;
    $('.set-viewer-back').setAttribute('aria-label', labels.photos);
    $('.set-viewer-close').setAttribute('aria-label', labels.close);
    $('.set-gallery-nav.is-prev').setAttribute('aria-label', labels.previous);
    $('.set-gallery-nav.is-next').setAttribute('aria-label', labels.next);
    viewerImage.alt = root.dataset.name;
    guard(viewerImage);

    let filter = '';
    let shown = order;
    let position = 0;
    const applyFilter = (value) => {
        filter = value;
        shown = filter === '' ? order : order.filter((i) => photos[i].group === filter);
        Array.from(chips.children).forEach((chip) => chip.setAttribute('aria-pressed', String(chip.dataset.group === filter)));
    };

    // Groups are worth showing only when there is something to choose from.
    const groups = Object.keys(labels.groups).filter((group) => photos.some((photo) => photo.group === group));
    if (groups.length > 1 && photos.length > 4) {
        [''].concat(groups).forEach((group) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'set-viewer-chip';
            chip.dataset.group = group;
            chip.append(group === '' ? labels.all : labels.groups[group], Object.assign(document.createElement('span'), {
                textContent: group === '' ? photos.length : photos.filter((photo) => photo.group === group).length,
            }));
            chip.addEventListener('click', () => {
                applyFilter(group);
                renderGrid();
            });
            chips.append(chip);
        });
    }

    const makeImage = (photo) => {
        const img = new Image();
        img.alt = '';
        img.dataset.full = photo.full;
        guard(img);
        img.src = photo.thumb;
        return img;
    };

    // Tiles start with the small version and get the full photo when they come into view.
    const sharpen = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (entry.isIntersecting) {
            sharpen.unobserve(entry.target);
            showPhoto(entry.target, photos[entry.target.dataset.index]);
        }
    }), {root: $('.set-viewer-grid'), rootMargin: '200px'});

    const renderGrid = () => {
        viewer.classList.remove('is-single');
        sharpen.disconnect();
        tiles.replaceChildren(...shown.map((index, n) => {
            const tile = document.createElement('button');
            const img = makeImage(photos[index]);
            tile.type = 'button';
            tile.className = `set-viewer-tile${isPhoto(photos[index]) ? ' is-photo' : ''}`;
            tile.setAttribute('aria-label', photoLabel(n + 1, shown.length));
            img.dataset.index = index;
            img.addEventListener('load', () => {
                tile.style.setProperty('--ratio', Math.min(2.1, Math.max(.72, img.naturalWidth / img.naturalHeight)).toFixed(3));
                sharpen.observe(img);
            }, {once: true});
            tile.append(img);
            tile.addEventListener('click', () => renderSingle(n));
            return tile;
        }));
        $('.set-viewer-grid').scrollTop = 0;
    };

    const show = (n) => {
        position = (n + shown.length) % shown.length;
        viewerStage.classList.remove('is-zoomed');
        showPhoto(viewerImage, photos[shown[position]]);
        $('.set-viewer-count').textContent = `${position + 1} / ${shown.length}`;
        mark(Array.from(strip.children), position);
        keepVisible(strip, strip.children[position]);
        preload(photos[shown[(position + 1) % shown.length]]);
    };

    const renderSingle = (n) => {
        viewer.classList.add('is-single');
        strip.replaceChildren(...shown.map((index, i) => {
            const thumb = document.createElement('button');
            thumb.type = 'button';
            thumb.className = `set-gallery-thumb${isPhoto(photos[index]) ? ' is-photo' : ''}`;
            thumb.setAttribute('aria-label', photoLabel(i + 1, shown.length));
            thumb.append(makeImage(photos[index]));
            thumb.addEventListener('click', () => show(i));
            return thumb;
        }));
        show(n);
    };

    // The Back button (phones above all) closes the viewer instead of leaving the page.
    const open = () => {
        if (viewer.open) {
            return;
        }
        viewer.showModal();
        document.documentElement.classList.add('set-viewer-lock');
        history.pushState({setViewer: true}, '');
    };
    function openGrid() {
        applyFilter('');
        open();
        renderGrid();
    }
    function openSingle(index) {
        applyFilter('');
        shown = photos.map((photo, i) => i); // same order and number as on the page
        open();
        renderSingle(index);
    }

    viewer.addEventListener('close', () => {
        document.documentElement.classList.remove('set-viewer-lock');
        if (history.state && history.state.setViewer) {
            history.back();
        }
    });
    window.addEventListener('popstate', () => {
        if (viewer.open) {
            viewer.close();
        }
    });
    viewer.classList.toggle('has-one', photos.length < 2);

    $('.set-viewer-close').addEventListener('click', () => viewer.close());
    $('.set-viewer-back').addEventListener('click', () => {
        applyFilter(filter);
        renderGrid();
    });
    viewerStage.querySelectorAll('.set-gallery-nav').forEach((button) => button.addEventListener('click', (event) => {
        event.stopPropagation();
        show(position + (button.classList.contains('is-next') ? 1 : -1));
    }));

    const zoomAt = (event) => {
        const box = viewerStage.getBoundingClientRect();
        viewerImage.style.transformOrigin = `${(event.clientX - box.left) / box.width * 100}% ${(event.clientY - box.top) / box.height * 100}%`;
    };
    viewerStage.addEventListener('click', (event) => {
        if (!swiped) {
            zoomAt(event);
            viewerStage.classList.toggle('is-zoomed');
        }
        swiped = false;
    });
    viewerStage.addEventListener('mousemove', (event) => {
        if (viewerStage.classList.contains('is-zoomed')) {
            zoomAt(event);
        }
    });
    onSwipe(viewerStage, (step) => show(position + step));

    viewer.addEventListener('keydown', (event) => {
        const step = {ArrowLeft: -1, ArrowRight: 1}[event.key];
        if (step && viewer.classList.contains('is-single')) {
            event.preventDefault();
            show(position + step);
        }
    });
})();
