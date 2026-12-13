/* Percakapan konsultasi: polling pesan, pengelompokan gelembung, tanda dibaca, dan kolom tulis.
   Isi pesan selalu disisipkan sebagai textContent. */
document.addEventListener('DOMContentLoaded', () => {
  const container = document.querySelector('[data-chat-poll-url]');
  if (!container) {
    return;
  }

  const list = container.querySelector('.chat-list');
  const notice = container.querySelector('.chat-notice');
  const avatarTemplate = document.getElementById('chat-avatar-template');
  const groupGap = Number(container.dataset.groupGap) || 300;
  const NEAR_BOTTOM_PX = 80;
  let receiptId = Number(container.dataset.receiptId) || 0;
  let pinned = true;

  const isNearBottom = () => list.scrollHeight - list.scrollTop - list.clientHeight < NEAR_BOTTOM_PX;

  const element = (tag, className, text) => {
    const node = document.createElement(tag);
    if (className) {
      node.className = className;
    }
    if (text !== undefined) {
      node.textContent = text;
    }
    return node;
  };

  const multiline = (className, text) => {
    const node = element('p', className);
    String(text).split('\n').forEach((line, index) => {
      if (index > 0) {
        node.appendChild(document.createElement('br'));
      }
      node.appendChild(document.createTextNode(line));
    });
    return node;
  };

  const buildDocument = (attachment) => {
    const link = element('a', 'chat-file');
    link.href = attachment.url;
    link.title = attachment.name || '';
    if (attachment.opens_inline) {
      link.target = '_blank';
      link.rel = 'noopener';
    } else {
      link.setAttribute('download', '');
    }
    const extension = attachment.extension || 'FILE';
    link.appendChild(element('span', 'chat-file__icon' + (extension === 'PDF' ? ' chat-file__icon--pdf' : ''), extension));
    const info = element('span', 'chat-file__info');
    info.append(element('span', 'chat-file__name', attachment.name || 'Dokumen'), element('span', 'chat-file__meta', 'Dokumen ' + extension + ' · ' + (attachment.size_label || '')));
    link.append(info, element('span', 'chat-file__action', attachment.opens_inline ? 'Buka' : 'Unduh'));
    return link;
  };

  const buildAttachment = (attachment) => {
    if (attachment.type === 'document') {
      return buildDocument(attachment);
    }
    const label = (attachment.type === 'video' ? 'Video' : 'Gambar') + ' · ' + (attachment.size_label || '');
    const wrapper = element('div', 'chat-media');
    wrapper.title = label;
    if (attachment.type === 'video') {
      const video = element('video', 'chat-media__item');
      video.controls = true;
      video.preload = 'metadata';
      video.setAttribute('playsinline', '');
      video.src = attachment.url;
      wrapper.appendChild(video);
    } else {
      const link = element('a');
      link.href = attachment.url;
      link.target = '_blank';
      link.rel = 'noopener';
      const image = element('img', 'chat-media__item');
      image.src = attachment.url;
      image.alt = attachment.name || '';
      link.appendChild(image);
      wrapper.appendChild(link);
    }
    wrapper.appendChild(element('span', 'chat-media__tag', label));
    return wrapper;
  };

  const buildSystem = (message) => {
    const box = element('div', 'chat-system');
    const label = element('span', 'chat-system__label', (message.sender_name || '') + ' · ');
    label.appendChild(element('time', '', message.time_label || ''));
    box.appendChild(label);
    box.appendChild(multiline('chat-bubble__body', message.body));
    return box;
  };

  const buildAvatar = () => {
    const holder = element('span', 'chat-message__avatar');
    holder.setAttribute('aria-hidden', 'true');
    return holder;
  };

  const fillAvatar = (item) => {
    const holder = item.querySelector('.chat-message__avatar');
    if (holder && avatarTemplate && !holder.firstElementChild) {
      holder.appendChild(avatarTemplate.content.firstElementChild.cloneNode(true));
    }
  };

  const buildMessage = (message, position) => {
    const variant = message.sender_role === 'system' ? 'system' : (message.is_mine ? 'mine' : 'other');
    const item = element('li', 'chat-message chat-message--' + variant + ' chat-message--' + position);
    item.dataset.messageId = String(message.id);
    item.dataset.senderKey = message.sender_key || '';
    item.dataset.day = message.day || '';
    item.dataset.time = String(Math.floor(Date.parse(message.created_at) / 1000));

    if (variant === 'system') {
      item.appendChild(buildSystem(message));
      return item;
    }
    if (variant === 'other') {
      item.appendChild(buildAvatar());
    }

    const stack = element('div', 'chat-message__stack');
    stack.appendChild(element('span', 'sr-only', (message.is_mine ? 'Anda' : message.sender_name) + ', ' + (message.sent_label || '') + ':'));
    if (message.attachment) {
      stack.appendChild(buildAttachment(message.attachment));
    }
    if (message.body) {
      const bubble = element('div', 'chat-bubble');
      bubble.title = message.sent_label || '';
      bubble.appendChild(multiline('chat-bubble__body', message.body));
      stack.appendChild(bubble);
    }
    const time = element('time', 'chat-message__time', message.time_label || '');
    time.dateTime = message.created_at || '';
    stack.appendChild(time);
    item.appendChild(stack);
    if (variant === 'other') {
      fillAvatar(item);
    }
    return item;
  };

  const lastMessageItem = () => {
    const items = list.querySelectorAll('.chat-message');
    return items.length ? items[items.length - 1] : null;
  };

  const joins = (previous, message) => previous
    && !previous.classList.contains('chat-message--system')
    && message.sender_role !== 'system'
    && previous.dataset.senderKey === message.sender_key
    && previous.dataset.day === message.day
    && Math.floor(Date.parse(message.created_at) / 1000) - Number(previous.dataset.time) <= groupGap;

  /* Pesan sebelumnya tidak lagi menutup kelompok: waktu dan avatarnya pindah ke pesan baru. */
  const continueGroup = (previous) => {
    const wasSingle = previous.classList.contains('chat-message--single');
    previous.classList.remove('chat-message--single', 'chat-message--last');
    previous.classList.add(wasSingle ? 'chat-message--first' : 'chat-message--middle');
    previous.querySelector('.chat-message__time')?.remove();
    const avatar = previous.querySelector('.chat-message__avatar');
    if (avatar) {
      avatar.replaceChildren();
    }
  };

  const appendDayIfNeeded = (previous, message) => {
    if (previous && previous.dataset.day === message.day) {
      return;
    }
    const day = element('li', 'chat-day');
    day.dataset.day = message.day || '';
    day.appendChild(element('span', '', message.day_label || ''));
    list.appendChild(day);
  };

  const renderReceipt = (counterpartReadId) => {
    list.querySelectorAll('.chat-receipt').forEach((node) => node.remove());
    const target = receiptId ? list.querySelector('[data-message-id="' + receiptId + '"] .chat-message__stack') : null;
    if (!target) {
      return;
    }
    const seen = counterpartReadId >= receiptId;
    target.appendChild(element('span', 'chat-receipt' + (seen ? ' chat-receipt--seen' : ''), seen ? 'Dilihat' : 'Terkirim'));
  };

  const append = (messages) => {
    const stick = isNearBottom();
    list.querySelector('.chat-empty')?.remove();
    list.querySelector('#pesan-terakhir')?.removeAttribute('id');

    messages.forEach((message) => {
      const previous = lastMessageItem();
      appendDayIfNeeded(previous, message);
      const grouped = joins(previous, message) && list.lastElementChild === previous;
      if (grouped) {
        continueGroup(previous);
      }
      list.appendChild(buildMessage(message, grouped ? 'last' : 'single'));
      if (message.is_mine) {
        receiptId = message.id;
      }
    });

    lastMessageItem().id = 'pesan-terakhir';
    if (stick) {
      list.scrollTop = list.scrollHeight;
    }
  };

  /* Gambar/video selesai dimuat setelah halaman siap: tetap menempel di bawah bila pengguna belum menggulir ke atas. */
  list.addEventListener('scroll', () => {
    pinned = isNearBottom();
  });
  const keepPinned = () => {
    if (pinned) {
      list.scrollTop = list.scrollHeight;
    }
  };
  list.addEventListener('load', keepPinned, true);
  list.addEventListener('loadedmetadata', keepPinned, true);
  list.scrollTop = list.scrollHeight;

  setUpComposer(document.querySelector('.chat-composer'));

  // Halaman riwayat lama (?before=) tidak ikut polling.
  if (new URLSearchParams(window.location.search).has('before')) {
    return;
  }

  const url = container.dataset.chatPollUrl;
  const interval = Number(container.dataset.interval) || 10000;
  const initialStatus = container.dataset.status;
  let lastId = Number(container.dataset.lastId) || 0;
  let timer = null;
  let busy = false;

  const poll = async () => {
    if (busy || document.hidden) {
      return;
    }
    busy = true;
    try {
      const response = await fetch(url + '?after=' + lastId, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      if (!response.ok) {
        return;
      }
      const payload = await response.json();
      if (payload.data.length > 0) {
        append(payload.data);
      }
      lastId = payload.meta.last_id;
      renderReceipt(Number(payload.meta.counterpart_read_id) || 0);
      if (payload.meta.status !== initialStatus && notice) {
        notice.textContent = 'Status konsultasi berubah. Muat ulang halaman.';
        notice.hidden = false;
      }
    } catch (error) {
      // Jaringan terputus: coba lagi pada putaran berikutnya.
    } finally {
      busy = false;
    }
  };

  const start = () => {
    if (timer === null) {
      timer = window.setInterval(poll, interval);
    }
  };

  const stop = () => {
    window.clearInterval(timer);
    timer = null;
  };

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      stop();
    } else {
      poll();
      start();
    }
  });

  start();
});

/* Kolom tulis: tinggi otomatis, Enter untuk kirim (Shift+Enter baris baru), pratinjau dan pemeriksaan lampiran. */
function setUpComposer(form) {
  if (!form) {
    return;
  }

  const input = form.querySelector('.chat-composer__input');
  const fileInput = form.querySelector('.chat-composer__file');
  const preview = form.querySelector('.chat-composer__preview');
  const error = form.querySelector('.chat-composer__error');
  const send = form.querySelector('.chat-composer__send');
  const imageMax = Number(form.dataset.imageMaxKb) * 1024;
  const videoMax = Number(form.dataset.videoMaxKb) * 1024;
  const documentMax = Number(form.dataset.documentMaxKb) * 1024;
  const imageTypes = ['image/jpeg', 'image/png'];
  const videoTypes = ['video/mp4', 'video/webm', 'video/quicktime'];
  const documentTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
  const isDocument = (file) => documentTypes.includes(file.type) || /\.(pdf|docx?)$/i.test(file.name);
  const kindLabel = (file) => (isDocument(file) ? 'Dokumen' : (file.type.startsWith('video/') ? 'Video' : 'Gambar'));
  const touch = window.matchMedia('(pointer: coarse)').matches;
  let previewUrl = null;

  const showError = (text) => {
    error.textContent = text;
    error.hidden = !text;
  };

  const sizeLabel = (bytes) => (bytes >= 1048576
    ? (bytes / 1048576).toFixed(1).replace('.', ',').replace(',0', '') + ' MB'
    : Math.ceil(bytes / 1024) + ' KB');

  const autosize = () => {
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight + 2, 140) + 'px';
  };

  const resetPreview = () => {
    if (previewUrl) {
      URL.revokeObjectURL(previewUrl);
      previewUrl = null;
    }
    preview.replaceChildren();
    preview.hidden = true;
  };

  const clearFile = () => {
    fileInput.value = '';
    resetPreview();
  };

  const validate = (file) => {
    if (imageTypes.includes(file.type)) {
      return file.size > imageMax ? 'Gambar maksimal ' + (imageMax / 1048576) + ' MB.' : '';
    }
    if (videoTypes.includes(file.type)) {
      return file.size > videoMax ? 'Video maksimal ' + (videoMax / 1048576) + ' MB.' : '';
    }
    if (isDocument(file)) {
      return file.size > documentMax ? 'Dokumen maksimal ' + (documentMax / 1048576) + ' MB.' : '';
    }
    return 'Lampiran harus gambar (JPG, PNG), video (MP4, WEBM, MOV), atau dokumen (PDF, DOC, DOCX).';
  };

  const renderPreview = (file) => {
    const thumb = document.createElement('span');
    thumb.className = 'chat-composer__thumb';
    if (isDocument(file)) {
      thumb.classList.add('chat-composer__thumb--file');
      thumb.textContent = (file.name.split('.').pop() || 'FILE').toUpperCase().slice(0, 4);
    } else {
      previewUrl = URL.createObjectURL(file);
      const media = document.createElement(file.type.startsWith('video/') ? 'video' : 'img');
      media.src = previewUrl;
      if (media.tagName === 'VIDEO') {
        media.muted = true;
        media.preload = 'metadata';
      } else {
        media.alt = '';
      }
      thumb.appendChild(media);
    }

    const info = document.createElement('span');
    info.className = 'chat-composer__file-info';
    const name = document.createElement('span');
    name.className = 'chat-composer__file-name';
    name.textContent = file.name;
    const size = document.createElement('span');
    size.className = 'chat-composer__file-size';
    size.textContent = kindLabel(file) + ' · ' + sizeLabel(file.size);
    info.append(name, size);

    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'chat-composer__remove';
    remove.setAttribute('aria-label', 'Hapus lampiran');
    remove.textContent = '×';
    remove.addEventListener('click', () => {
      clearFile();
      input.focus();
    });

    preview.replaceChildren(thumb, info, remove);
    preview.hidden = false;
  };

  fileInput.addEventListener('change', () => {
    const file = fileInput.files[0];
    resetPreview();
    if (!file) {
      return;
    }
    const problem = validate(file);
    showError(problem);
    if (problem) {
      fileInput.value = '';
      return;
    }
    renderPreview(file);
  });

  input.addEventListener('input', autosize);
  input.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing && !touch) {
      event.preventDefault();
      form.requestSubmit();
    }
  });

  form.addEventListener('submit', (event) => {
    if (input.value.trim() === '' && fileInput.files.length === 0) {
      event.preventDefault();
      showError('Tulis pesan atau pilih gambar/video terlebih dahulu.');
      return;
    }
    showError('');
    send.disabled = true;
    form.setAttribute('aria-busy', 'true');
  });

  autosize();
}
