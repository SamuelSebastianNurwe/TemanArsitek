/* Bubble chat mengambang Teman Arsitek.
   Kepala obrolan (avatar bulat) melayang di tepi layar, bisa digeser dan menempel ke kiri/kanan,
   menampilkan jumlah pesan belum dibaca, dan membuka jendela obrolan kecil tanpa meninggalkan halaman.
   Semua teks dari server disisipkan lewat textContent. */
(() => {
  const root = document.getElementById('ta-bubble');
  if (!root) {
    return;
  }

  const cfg = {
    indexUrl: root.dataset.indexUrl,
    csrf: root.dataset.csrf,
    poll: Number(root.dataset.poll) || 10000,
    openPoll: Number(root.dataset.openPoll) || 4000,
    groupGap: Number(root.dataset.groupGap) || 300,
    imageMax: Number(root.dataset.imageMaxKb) * 1024,
    videoMax: Number(root.dataset.videoMaxKb) * 1024,
    documentMax: Number(root.dataset.documentMaxKb) * 1024,
    messageMax: Number(root.dataset.messageMax) || 2000,
  };
  const STORE_POS = 'ta-bubble-position';
  const STORE_HIDDEN = 'ta-bubble-hidden';
  const HEAD = 60;
  const EDGE = 20;
  const DRAG_THRESHOLD = 6;
  const IMAGE_TYPES = ['image/jpeg', 'image/png'];
  const VIDEO_TYPES = ['video/mp4', 'video/webm', 'video/quicktime'];
  const DOCUMENT_TYPES = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
  const isDocument = (file) => DOCUMENT_TYPES.includes(file.type) || /\.(pdf|docx?)$/i.test(file.name);
  const ICONS = {
    chat: '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
    expand: '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
    minus: '<path d="M5 12h14"/>',
    close: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    clip: '<path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/>',
    send: '<path d="M14.54 21.69a.5.5 0 0 0 .94-.03l6.5-19a.5.5 0 0 0-.64-.64l-19 6.5a.5.5 0 0 0-.03.94l7.93 3.18a2 2 0 0 1 1.11 1.11z"/><path d="m21.85 2.15-10.94 10.94"/>',
  };

  const state = {
    conversations: new Map(),
    order: [],
    open: null,
    hidden: readJson(sessionStorage, STORE_HIDDEN, {}),
    position: readJson(localStorage, STORE_POS, { side: 'right', bottom: 24 }),
    indexTimer: null,
    openTimer: null,
  };

  /* ---------- Utilitas ---------- */

  function readJson(storage, key, fallback) {
    try {
      return JSON.parse(storage.getItem(key)) || fallback;
    } catch (error) {
      return fallback;
    }
  }

  function writeJson(storage, key, value) {
    try {
      storage.setItem(key, JSON.stringify(value));
    } catch (error) {
      // Penyimpanan peramban penuh atau dimatikan: posisi tidak diingat.
    }
  }

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) {
      node.className = className;
    }
    if (text !== undefined && text !== null) {
      node.textContent = text;
    }
    return node;
  }

  function icon(name) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    svg.innerHTML = ICONS[name];
    return svg;
  }

  function iconButton(name, label, className) {
    const button = el('button', 'tab-icon-btn' + (className ? ' ' + className : ''));
    button.type = 'button';
    button.title = label;
    button.setAttribute('aria-label', label);
    button.appendChild(icon(name));
    return button;
  }

  function avatar(person) {
    const node = el('span', 'avatar avatar--tone-' + (person.tone || 0));
    if (person.photo_url) {
      const image = el('img');
      image.src = person.photo_url;
      image.alt = '';
      image.addEventListener('error', () => image.replaceWith(el('span', '', person.initials)));
      node.appendChild(image);
    } else {
      node.appendChild(el('span', '', person.initials));
    }
    return node;
  }

  function multiline(className, text) {
    const node = el('p', className);
    String(text).split('\n').forEach((line, index) => {
      if (index > 0) {
        node.appendChild(document.createElement('br'));
      }
      node.appendChild(document.createTextNode(line));
    });
    return node;
  }

  async function getJson(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    if (!response.ok) {
      throw new Error('HTTP ' + response.status);
    }
    return response.json();
  }

  /* ---------- Kepala obrolan ---------- */

  const heads = el('div', 'tab-heads');
  heads.setAttribute('role', 'toolbar');
  heads.setAttribute('aria-label', 'Obrolan konsultasi');
  root.appendChild(heads);

  function placeHeads() {
    const count = Math.max(heads.children.length, 1);
    const height = count * HEAD + (count - 1) * 12;
    const maxBottom = Math.max(EDGE, window.innerHeight - height - EDGE);
    state.position.bottom = Math.min(Math.max(EDGE, state.position.bottom), maxBottom);
    heads.style.top = (window.innerHeight - state.position.bottom - height) + 'px';
    heads.style.left = (state.position.side === 'left' ? EDGE : window.innerWidth - HEAD - EDGE) + 'px';
    heads.classList.toggle('tab-heads--left', state.position.side === 'left');
    if (state.open) {
      placeWindow();
    }
  }

  function headLabel(conversation) {
    const unread = conversation.unread_count > 0 ? ', ' + conversation.unread_count + ' pesan belum dibaca' : '';
    return 'Buka obrolan dengan ' + conversation.counterpart.name + unread;
  }

  function buildHead(conversation) {
    const button = el('button', 'tab-head');
    button.type = 'button';
    button.dataset.id = String(conversation.id);
    button.appendChild(avatar(conversation.counterpart));
    const tip = el('span', 'tab-head__tip', conversation.counterpart.name);
    tip.appendChild(el('small', '', conversation.last_message ? conversation.last_message.preview : conversation.topic));
    button.appendChild(tip);
    return button;
  }

  function updateHead(button, conversation, previousUnread) {
    button.setAttribute('aria-label', headLabel(conversation));
    button.classList.toggle('tab-head--active', state.open === conversation.id);
    button.querySelector('.tab-head__tip small').textContent = conversation.last_message ? conversation.last_message.preview : conversation.topic;
    let badge = button.querySelector('.tab-head__badge');
    if (conversation.unread_count > 0) {
      if (!badge) {
        badge = el('span', 'tab-head__badge');
        button.appendChild(badge);
      }
      badge.textContent = conversation.unread_count > 9 ? '9+' : String(conversation.unread_count);
    } else if (badge) {
      badge.remove();
    }
    if (previousUnread !== undefined && conversation.unread_count > previousUnread) {
      button.classList.remove('tab-head--ping');
      void button.offsetWidth;
      button.classList.add('tab-head--ping');
    }
  }

  function isHidden(conversation) {
    const hiddenAt = state.hidden[conversation.id];
    const latest = conversation.last_message ? conversation.last_message.id : 0;
    return hiddenAt !== undefined && hiddenAt >= latest;
  }

  function renderHeads(previous) {
    const visible = state.order.filter((id) => !isHidden(state.conversations.get(id)));
    const existing = new Map([...heads.children].map((node) => [Number(node.dataset.id), node]));
    existing.forEach((node, id) => {
      if (!visible.includes(id)) {
        node.remove();
      }
    });
    visible.forEach((id, index) => {
      const conversation = state.conversations.get(id);
      const node = existing.get(id) || buildHead(conversation);
      updateHead(node, conversation, previous.has(id) ? previous.get(id) : undefined);
      if (heads.children[index] !== node) {
        heads.insertBefore(node, heads.children[index] || null);
      }
    });
    root.hidden = visible.length === 0 && state.open === null;
    placeHeads();
  }

  /* Geser kepala obrolan; setelah dilepas menempel ke tepi terdekat. */
  let drag = null;
  heads.addEventListener('pointerdown', (event) => {
    if (event.button !== 0) {
      return;
    }
    const rect = heads.getBoundingClientRect();
    drag = { x: event.clientX, y: event.clientY, dx: event.clientX - rect.left, dy: event.clientY - rect.top, moved: false, id: event.pointerId };
  });
  window.addEventListener('pointermove', (event) => {
    if (!drag || event.pointerId !== drag.id) {
      return;
    }
    if (!drag.moved && Math.hypot(event.clientX - drag.x, event.clientY - drag.y) < DRAG_THRESHOLD) {
      return;
    }
    if (!drag.moved) {
      drag.moved = true;
      heads.classList.add('tab-heads--dragging');
      heads.classList.remove('tab-heads--snapping');
    }
    heads.style.left = (event.clientX - drag.dx) + 'px';
    heads.style.top = (event.clientY - drag.dy) + 'px';
  });
  const endDrag = (event) => {
    if (!drag || event.pointerId !== drag.id) {
      return;
    }
    const moved = drag.moved;
    drag = null;
    if (!moved) {
      return;
    }
    heads.classList.remove('tab-heads--dragging');
    heads.classList.add('tab-heads--snapping');
    const rect = heads.getBoundingClientRect();
    state.position = {
      side: rect.left + rect.width / 2 < window.innerWidth / 2 ? 'left' : 'right',
      bottom: window.innerHeight - rect.bottom,
    };
    writeJson(localStorage, STORE_POS, state.position);
    placeHeads();
    heads.dataset.justDragged = '1';
    window.setTimeout(() => {
      delete heads.dataset.justDragged;
      heads.classList.remove('tab-heads--snapping');
    }, 300);
  };
  window.addEventListener('pointerup', endDrag);
  window.addEventListener('pointercancel', endDrag);

  heads.addEventListener('click', (event) => {
    const head = event.target.closest('.tab-head');
    if (!head || heads.dataset.justDragged) {
      return;
    }
    const id = Number(head.dataset.id);
    if (state.open === id) {
      closeWindow();
    } else {
      openWindow(id);
    }
  });

  window.addEventListener('resize', placeHeads);

  /* ---------- Daftar obrolan (polling) ---------- */

  async function refreshIndex() {
    if (document.hidden) {
      return;
    }
    try {
      const payload = await getJson(cfg.indexUrl);
      const previous = new Map([...state.conversations].map(([id, conversation]) => [id, conversation.unread_count]));
      state.conversations = new Map(payload.data.map((conversation) => [conversation.id, conversation]));
      state.order = payload.data.map((conversation) => conversation.id);
      if (state.open !== null && state.conversations.has(state.open)) {
        state.conversations.get(state.open).unread_count = 0;
      }
      renderHeads(previous);
    } catch (error) {
      // Jaringan terputus: coba lagi pada putaran berikutnya.
    }
  }

  /* ---------- Jendela obrolan ---------- */

  let win = null;

  function placeWindow() {
    if (!win) {
      return;
    }
    const left = state.position.side === 'left';
    const gap = EDGE + HEAD + 16;
    win.style.left = left ? gap + 'px' : 'auto';
    win.style.right = left ? 'auto' : gap + 'px';
    const maxBottom = Math.max(EDGE, window.innerHeight - win.offsetHeight - EDGE);
    win.style.bottom = Math.min(Math.max(EDGE, state.position.bottom), maxBottom) + 'px';
    win.classList.toggle('tab-window--from-left', left);
    win.classList.toggle('tab-window--from-right', !left);
  }

  function closeWindow() {
    window.clearInterval(state.openTimer);
    state.openTimer = null;
    state.open = null;
    if (win) {
      win.remove();
      win = null;
    }
    root.classList.remove('ta-bubble--open-mobile');
    [...heads.children].forEach((node) => node.classList.remove('tab-head--active'));
    renderHeads(new Map());
  }

  function hideConversation(id) {
    const conversation = state.conversations.get(id);
    state.hidden[id] = conversation && conversation.last_message ? conversation.last_message.id : 0;
    writeJson(sessionStorage, STORE_HIDDEN, state.hidden);
    closeWindow();
  }

  function openWindow(id) {
    const conversation = state.conversations.get(id);
    if (!conversation) {
      return;
    }
    closeWindow();
    state.open = id;
    conversation.unread_count = 0;
    win = buildWindow(conversation);
    root.appendChild(win);
    root.classList.add('ta-bubble--open-mobile');
    renderHeads(new Map());
    placeWindow();
    loadMessages(conversation);
  }

  function buildWindow(conversation) {
    const node = el('section', 'tab-window');
    node.setAttribute('role', 'dialog');
    node.setAttribute('aria-label', 'Obrolan dengan ' + conversation.counterpart.name);

    const header = el('header', 'tab-window__header');
    header.appendChild(avatar(conversation.counterpart));
    const who = el('div', 'tab-window__who');
    who.appendChild(el('p', 'tab-window__name', conversation.counterpart.name));
    who.appendChild(el('p', 'tab-window__topic', conversation.counterpart.role_label + ' · ' + conversation.topic));
    header.appendChild(who);
    const full = el('a', 'tab-icon-btn');
    full.href = conversation.urls.show;
    full.title = 'Buka halaman percakapan';
    full.setAttribute('aria-label', 'Buka halaman percakapan');
    full.appendChild(icon('expand'));
    const minimize = iconButton('minus', 'Perkecil');
    minimize.addEventListener('click', closeWindow);
    const close = iconButton('close', 'Tutup obrolan');
    close.addEventListener('click', () => hideConversation(conversation.id));
    header.append(full, minimize, close);
    node.appendChild(header);

    const body = el('div', 'tab-window__body');
    const list = el('ul', 'tab-list');
    list.setAttribute('aria-live', 'polite');
    list.appendChild(el('li', 'tab-loading', 'Memuat pesan...'));
    body.appendChild(list);
    node.appendChild(body);

    if (conversation.accepts_messages) {
      node.appendChild(buildComposer(conversation));
    } else {
      node.appendChild(el('p', 'tab-note', conversation.status_note || 'Percakapan tidak menerima pesan baru.'));
    }
    return node;
  }

  /* ---------- Pesan di jendela ---------- */

  const thread = { lastId: 0, receiptId: 0, counterpart: null };

  function listNode() {
    return win ? win.querySelector('.tab-list') : null;
  }

  function nearBottom(list) {
    return list.scrollHeight - list.scrollTop - list.clientHeight < 60;
  }

  function lastItem(list) {
    const items = list.querySelectorAll('.tab-msg');
    return items.length ? items[items.length - 1] : null;
  }

  function joins(previous, message) {
    return previous
      && !previous.classList.contains('tab-msg--system')
      && message.sender_role !== 'system'
      && previous.dataset.senderKey === message.sender_key
      && previous.dataset.day === message.day
      && Math.floor(Date.parse(message.created_at) / 1000) - Number(previous.dataset.time) <= cfg.groupGap;
  }

  function buildDocument(attachment) {
    const link = el('a', 'tab-file');
    link.href = attachment.url;
    link.title = attachment.name || '';
    if (attachment.opens_inline) {
      link.target = '_blank';
      link.rel = 'noopener';
    } else {
      link.setAttribute('download', '');
    }
    const extension = attachment.extension || 'FILE';
    link.appendChild(el('span', 'tab-file__icon' + (extension === 'PDF' ? ' tab-file__icon--pdf' : ''), extension));
    const info = el('span', 'tab-file__info');
    info.append(el('span', 'tab-file__name', attachment.name || 'Dokumen'), el('span', 'tab-file__meta', (attachment.size_label || '') + ' · ' + (attachment.opens_inline ? 'Buka' : 'Unduh')));
    link.appendChild(info);
    return link;
  }

  function buildMedia(attachment) {
    if (attachment.type === 'document') {
      return buildDocument(attachment);
    }
    const box = el('div', 'tab-msg__media');
    box.title = (attachment.type === 'video' ? 'Video' : 'Gambar') + ' · ' + (attachment.size_label || '');
    if (attachment.type === 'video') {
      const video = el('video');
      video.controls = true;
      video.preload = 'metadata';
      video.setAttribute('playsinline', '');
      video.src = attachment.url;
      box.appendChild(video);
    } else {
      const link = el('a');
      link.href = attachment.url;
      link.target = '_blank';
      link.rel = 'noopener';
      const image = el('img');
      image.src = attachment.url;
      image.alt = attachment.name || '';
      link.appendChild(image);
      box.appendChild(link);
    }
    return box;
  }

  function buildMessage(message, position) {
    const variant = message.sender_role === 'system' ? 'system' : (message.is_mine ? 'mine' : 'other');
    const item = el('li', 'tab-msg tab-msg--' + variant + ' tab-msg--' + position);
    item.dataset.id = String(message.id);
    item.dataset.senderKey = message.sender_key || '';
    item.dataset.day = message.day || '';
    item.dataset.time = String(Math.floor(Date.parse(message.created_at) / 1000));

    if (variant === 'system') {
      const bubble = multiline('tab-msg__bubble', message.body);
      bubble.title = message.sent_label || '';
      item.appendChild(bubble);
      return item;
    }
    if (variant === 'other') {
      const holder = el('span', 'tab-msg__avatar');
      holder.setAttribute('aria-hidden', 'true');
      holder.appendChild(avatar(thread.counterpart));
      item.appendChild(holder);
    }
    const stack = el('div', 'tab-msg__stack');
    if (message.attachment) {
      stack.appendChild(buildMedia(message.attachment));
    }
    if (message.body) {
      const bubble = multiline('tab-msg__bubble', message.body);
      bubble.title = message.sent_label || '';
      stack.appendChild(bubble);
    }
    stack.appendChild(el('span', 'tab-msg__time', message.time_label || ''));
    item.appendChild(stack);
    return item;
  }

  function continueGroup(previous) {
    const wasSingle = previous.classList.contains('tab-msg--single');
    previous.classList.remove('tab-msg--single', 'tab-msg--last');
    previous.classList.add(wasSingle ? 'tab-msg--first' : 'tab-msg--middle');
    previous.querySelector('.tab-msg__time')?.remove();
    previous.querySelector('.tab-msg__avatar')?.replaceChildren();
  }

  function appendMessages(messages) {
    const list = listNode();
    if (!list) {
      return;
    }
    const stick = nearBottom(list);
    list.querySelector('.tab-loading, .tab-empty')?.remove();
    messages.forEach((message) => {
      if (list.querySelector('[data-id="' + message.id + '"]')) {
        return;
      }
      const previous = lastItem(list);
      if (!previous || previous.dataset.day !== message.day) {
        list.appendChild(el('li', 'tab-day', message.day_label || ''));
      }
      const grouped = joins(previous, message) && list.lastElementChild === previous;
      if (grouped) {
        continueGroup(previous);
      }
      list.appendChild(buildMessage(message, grouped ? 'last' : 'single'));
      thread.lastId = Math.max(thread.lastId, message.id);
      if (message.is_mine) {
        thread.receiptId = message.id;
      }
    });
    if (!list.querySelector('.tab-msg')) {
      list.appendChild(el('li', 'tab-empty', 'Belum ada pesan. Sapa duluan!'));
    }
    if (stick) {
      list.scrollTop = list.scrollHeight;
    }
  }

  function renderReceipt(readId) {
    const list = listNode();
    if (!list) {
      return;
    }
    list.querySelectorAll('.tab-msg__receipt').forEach((node) => node.remove());
    const target = thread.receiptId ? list.querySelector('[data-id="' + thread.receiptId + '"] .tab-msg__stack') : null;
    if (target) {
      const seen = readId >= thread.receiptId;
      target.appendChild(el('span', 'tab-msg__receipt' + (seen ? ' tab-msg__receipt--seen' : ''), seen ? '✓✓ Dilihat' : '✓ Terkirim'));
    }
  }

  async function loadMessages(conversation) {
    thread.lastId = 0;
    thread.receiptId = 0;
    thread.counterpart = conversation.counterpart;
    try {
      const payload = await getJson(conversation.urls.messages);
      if (state.open !== conversation.id) {
        return;
      }
      appendMessages(payload.data);
      renderReceipt(payload.meta.counterpart_read_id);
      const list = listNode();
      list.scrollTop = list.scrollHeight;
      list.addEventListener('load', () => {
        if (nearBottom(list) || list.dataset.pinned !== '0') {
          list.scrollTop = list.scrollHeight;
        }
      }, true);
      list.addEventListener('scroll', () => {
        list.dataset.pinned = nearBottom(list) ? '1' : '0';
      });
      win.querySelector('.tab-composer__input')?.focus();
      state.openTimer = window.setInterval(() => pollOpen(conversation), cfg.openPoll);
    } catch (error) {
      const list = listNode();
      if (list) {
        list.replaceChildren(el('li', 'tab-empty', 'Pesan gagal dimuat. Coba buka lagi.'));
      }
    }
  }

  async function pollOpen(conversation) {
    if (document.hidden || state.open !== conversation.id) {
      return;
    }
    try {
      const payload = await getJson(conversation.urls.messages + '?after=' + thread.lastId);
      if (state.open !== conversation.id) {
        return;
      }
      appendMessages(payload.data);
      renderReceipt(payload.meta.counterpart_read_id);
      if (payload.meta.status !== conversation.status) {
        refreshIndex();
      }
    } catch (error) {
      // Coba lagi pada putaran berikutnya.
    }
  }

  /* ---------- Kolom tulis ---------- */

  function buildComposer(conversation) {
    const form = el('form', 'tab-composer');
    form.noValidate = true;
    const preview = el('div', 'tab-composer__preview');
    preview.hidden = true;
    const error = el('p', 'tab-composer__error');
    error.hidden = true;
    error.setAttribute('role', 'alert');

    const bar = el('div', 'tab-composer__bar');
    const fileId = 'tab-file-' + conversation.id;
    const attach = el('label', 'tab-icon-btn tab-composer__attach');
    attach.htmlFor = fileId;
    attach.title = 'Lampirkan gambar, video, atau dokumen';
    attach.appendChild(icon('clip'));
    attach.appendChild(el('span', 'sr-only', 'Lampirkan gambar, video, atau dokumen'));
    const file = el('input', 'tab-composer__file');
    file.type = 'file';
    file.id = fileId;
    file.accept = IMAGE_TYPES.concat(VIDEO_TYPES, DOCUMENT_TYPES, ['.pdf', '.doc', '.docx']).join(',');
    const input = el('textarea', 'tab-composer__input');
    input.rows = 1;
    input.maxLength = cfg.messageMax;
    input.placeholder = 'Aa';
    input.setAttribute('aria-label', 'Tulis pesan untuk ' + conversation.counterpart.name);
    const send = iconButton('send', 'Kirim', 'tab-composer__send');
    send.type = 'submit';
    bar.append(attach, file, input, send);
    form.append(preview, error, bar);

    let previewUrl = null;
    const showError = (text) => {
      error.textContent = text;
      error.hidden = !text;
    };
    const clearFile = () => {
      file.value = '';
      if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
      }
      preview.replaceChildren();
      preview.hidden = true;
    };
    const autosize = () => {
      input.style.height = 'auto';
      input.style.height = Math.min(input.scrollHeight + 2, 110) + 'px';
    };
    const problemWith = (chosen) => {
      if (IMAGE_TYPES.includes(chosen.type)) {
        return chosen.size > cfg.imageMax ? 'Gambar maksimal ' + (cfg.imageMax / 1048576) + ' MB.' : '';
      }
      if (VIDEO_TYPES.includes(chosen.type)) {
        return chosen.size > cfg.videoMax ? 'Video maksimal ' + (cfg.videoMax / 1048576) + ' MB.' : '';
      }
      if (isDocument(chosen)) {
        return chosen.size > cfg.documentMax ? 'Dokumen maksimal ' + (cfg.documentMax / 1048576) + ' MB.' : '';
      }
      return 'Lampiran harus gambar (JPG, PNG), video (MP4, WEBM, MOV), atau dokumen (PDF, DOC, DOCX).';
    };

    file.addEventListener('change', () => {
      const chosen = file.files[0];
      if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
      }
      preview.replaceChildren();
      preview.hidden = true;
      if (!chosen) {
        return;
      }
      const problem = problemWith(chosen);
      showError(problem);
      if (problem) {
        file.value = '';
        return;
      }
      const thumb = el('span', 'tab-composer__thumb');
      if (isDocument(chosen)) {
        thumb.classList.add('tab-composer__thumb--file');
        thumb.textContent = (chosen.name.split('.').pop() || 'FILE').toUpperCase().slice(0, 4);
      } else {
        previewUrl = URL.createObjectURL(chosen);
        const media = el(chosen.type.startsWith('video/') ? 'video' : 'img');
        media.src = previewUrl;
        media.muted = true;
        thumb.appendChild(media);
      }
      const remove = iconButton('close', 'Hapus lampiran', 'tab-composer__remove');
      remove.addEventListener('click', () => {
        clearFile();
        input.focus();
      });
      preview.append(thumb, el('span', 'tab-composer__file-name', chosen.name), remove);
      preview.hidden = false;
    });

    input.addEventListener('input', autosize);
    input.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && !window.matchMedia('(pointer: coarse)').matches) {
        event.preventDefault();
        form.requestSubmit();
      }
    });

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (input.value.trim() === '' && file.files.length === 0) {
        showError('Tulis pesan atau pilih gambar/video.');
        return;
      }
      const data = new FormData();
      data.append('body', input.value);
      if (file.files.length) {
        data.append('attachment', file.files[0]);
      }
      send.disabled = true;
      showError('');
      try {
        const response = await fetch(conversation.urls.store, {
          method: 'POST',
          headers: { Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
          credentials: 'same-origin',
          body: data,
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
          const errors = payload.errors ? Object.values(payload.errors).flat() : [];
          showError(errors[0] || payload.message || 'Pesan gagal dikirim. Coba lagi.');
          return;
        }
        input.value = '';
        autosize();
        clearFile();
        appendMessages([payload]);
        renderReceipt(0);
        const list = listNode();
        if (list) {
          list.dataset.pinned = '1';
          list.scrollTop = list.scrollHeight;
        }
      } catch (error) {
        showError('Pesan gagal dikirim. Periksa koneksi lalu coba lagi.');
      } finally {
        send.disabled = false;
        input.focus();
      }
    });

    return form;
  }

  /* ---------- Mulai ---------- */

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && state.open !== null) {
      closeWindow();
    }
  });

  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
      refreshIndex();
    }
  });

  refreshIndex();
  state.indexTimer = window.setInterval(refreshIndex, cfg.poll);
})();
