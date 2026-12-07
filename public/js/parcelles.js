(() => {
  const normalize = value => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
  document.querySelectorAll('[data-collection]').forEach(collection => {
    const search = collection.querySelector('[data-card-search]');
    const filter = collection.querySelector('[data-card-filter]');
    const cards = [...collection.querySelectorAll('[data-card]')];
    const count = collection.querySelector('[data-card-count]');
    const empty = collection.querySelector('[data-no-results]');
    const update = () => {
      const terms = normalize(search.value);
      let visible = 0;
      cards.forEach(card => {
        card.hidden = !normalize(card.dataset.search).includes(terms) || (filter.value !== '' && card.dataset.status !== filter.value);
        if (!card.hidden) visible++;
      });
      count.textContent = visible + (visible === 1 ? ' résultat' : ' résultats');
      empty.hidden = visible !== 0;
    };
    search.addEventListener('input', update);
    filter.addEventListener('change', update);
  });

  const form = document.querySelector('[data-fiche-form]');
  if (form) {
    const cropChoice = form.querySelector('[data-crop-choice]');
    if (cropChoice) {
      const custom = form.querySelector('[data-crop-custom]');
      const customName = custom.querySelector('input');
      const parcel = form.querySelector('[data-crop-parcel]');
      const available = form.querySelector('[data-crop-available]');
      const planting = form.querySelector('[data-crop-start]');
      const harvest = form.querySelector('[data-crop-harvest]');
      const updateChoice = () => {
        const showCustom = cropChoice.value === 'autre';
        custom.hidden = !showCustom;
        customName.disabled = !showCustom;
        customName.required = showCustom;
      };
      const updateParcel = () => {
        const area = parcel.selectedOptions[0]?.dataset.available;
        available.textContent = area ? 'Surface disponible : ' + area + ' ha' : '';
      };
      const updateHarvest = () => { harvest.min = planting.value; };
      cropChoice.addEventListener('change', updateChoice);
      parcel.addEventListener('change', updateParcel);
      planting.addEventListener('change', updateHarvest);
      form.querySelector('[data-pick-photo]').addEventListener('click', () => form.elements.namedItem('photo').click());
      updateChoice();
      updateParcel();
      updateHarvest();
    }
    const fields = [...form.querySelectorAll('[data-preview-field]')];
    const update = () => fields.forEach(target => {
      const name = target.dataset.previewField;
      const input = form.elements.namedItem(name);
      let value = input.value.trim();
      if (name === 'statut') {
        value = form.querySelector('input[name="statut"]:checked')?.closest('label')?.lastChild.textContent.trim() || '';
      } else if (name === 'superficie' && value) {
        value += ' ha';
      }
      target.textContent = value || '—';
    });
    form.addEventListener('input', update);
    update();

    const MAX_MYSQL_SAFE_BYTES = 750 * 1024;
    const compressImageIfNeeded = file => new Promise(resolve => {
      if (!file || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size <= MAX_MYSQL_SAFE_BYTES) {
        resolve(file);
        return;
      }
      const img = new Image();
      const srcUrl = URL.createObjectURL(file);
      img.onload = () => {
        URL.revokeObjectURL(srcUrl);
        const maxSide = 1400;
        let { width, height } = img;
        if (width > maxSide || height > maxSide) {
          const ratio = Math.min(maxSide / width, maxSide / height);
          width = Math.max(1, Math.round(width * ratio));
          height = Math.max(1, Math.round(height * ratio));
        }
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) { resolve(file); return; }
        ctx.drawImage(img, 0, 0, width, height);
        const tryExport = (quality, scale) => {
          if (scale < 1) {
            canvas.width = Math.max(1, Math.round(width * scale));
            canvas.height = Math.max(1, Math.round(height * scale));
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
          }
          canvas.toBlob(blob => {
            if (!blob) { resolve(file); return; }
            if (blob.size > MAX_MYSQL_SAFE_BYTES && quality > 0.45) {
              tryExport(quality - 0.12, scale);
              return;
            }
            if (blob.size > MAX_MYSQL_SAFE_BYTES && scale > 0.5) {
              tryExport(0.75, scale * 0.75);
              return;
            }
            const baseName = file.name.replace(/\.[^.]+$/, '') || 'image';
            resolve(new File([blob], baseName + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
          }, 'image/jpeg', quality);
        };
        tryExport(0.84, 1);
      };
      img.onerror = () => { URL.revokeObjectURL(srcUrl); resolve(file); };
      img.src = srcUrl;
    });

    let pendingCompression = Promise.resolve();
    form.addEventListener('submit', event => {
      if (form.dataset.compressReady === '1') return;
      const inputs = [...form.querySelectorAll('[data-image-input]')];
      const hasLarge = inputs.some(i => i.files[0] && i.files[0].size > MAX_MYSQL_SAFE_BYTES);
      if (!hasLarge) return;
      event.preventDefault();
      pendingCompression.then(() => {
        form.dataset.compressReady = '1';
        form.requestSubmit ? form.requestSubmit() : form.submit();
      });
    });

    form.querySelectorAll('[data-image-input]').forEach(input => {
      const zone = input.closest('[data-upload]');
      const fileName = zone.querySelector('[data-file-name]');
      const previews = [...form.querySelectorAll('[data-image-preview="' + input.dataset.imageInput + '"]')];
      const originals = previews.map(image => image.getAttribute('src'));
      let previewUrl;
      const showPreview = file => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = file && ['image/jpeg','image/png','image/webp'].includes(file.type) ? URL.createObjectURL(file) : null;
        fileName.textContent = file?.name || '';
        previews.forEach((image, index) => {
          const src = previewUrl || originals[index];
          image.hidden = !src;
          if (src) image.src = src;
        });
      };
      const refresh = () => {
        const file = input.files[0];
        showPreview(file);
        if (file && file.size > MAX_MYSQL_SAFE_BYTES && typeof DataTransfer !== 'undefined') {
          pendingCompression = pendingCompression.then(() => compressImageIfNeeded(file).then(optimized => {
            if (!optimized || optimized === file) return;
            const dt = new DataTransfer();
            dt.items.add(optimized);
            input.files = dt.files;
            showPreview(optimized);
          }));
        }
      };
      input.addEventListener('change', refresh);
      zone.addEventListener('dragover', event => {
        event.preventDefault();
        zone.classList.add('is-dragging');
      });
      zone.addEventListener('dragleave', () => zone.classList.remove('is-dragging'));
      zone.addEventListener('drop', event => {
        event.preventDefault();
        zone.classList.remove('is-dragging');
        if (!event.dataTransfer?.files.length) return;
        const files = new DataTransfer();
        files.items.add(event.dataTransfer.files[0]);
        input.files = files.files;
        refresh();
      });
    });
  }

  document.querySelectorAll('[data-map]').forEach(map => {
    const image = map.querySelector('img');
    const scroll = map.querySelector('.ma-map-scroll');
    const larger = map.querySelector('[data-map-zoom="in"]');
    const smaller = map.querySelector('[data-map-zoom="out"]');
    const steps = [1, 1.4, 1.8, 2.3];
    let level = 0;
    const update = change => {
      level = Math.max(0, Math.min(steps.length - 1, level + change));
      image.style.width = steps[level] * 100 + '%';
      image.style.minHeight = level ? 'auto' : '100%';
      larger.disabled = level === steps.length - 1;
      smaller.disabled = level === 0;
      if (level === 0) scroll.scrollTo(0, 0);
    };
    larger.addEventListener('click', () => update(1));
    smaller.addEventListener('click', () => update(-1));
    update(0);
  });
})();
