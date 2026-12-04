/* Polling pesan konsultasi. Isi pesan selalu disisipkan sebagai textContent. */
document.addEventListener('DOMContentLoaded', () => {
  const container = document.querySelector('[data-chat-poll-url]');
  // Halaman riwayat lama (?before=) tidak ikut polling.
  if (!container || new URLSearchParams(window.location.search).has('before')) {
    return;
  }

  const list = container.querySelector('.chat-list');
  const notice = container.querySelector('.chat-notice');
  const url = container.dataset.chatPollUrl;
  const interval = Number(container.dataset.interval) || 10000;
  const initialStatus = container.dataset.status;
  const NEAR_BOTTOM_PX = 80;
  let lastId = Number(container.dataset.lastId) || 0;
  let timer = null;
  let busy = false;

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

  const buildMessage = (message) => {
    const variant = message.sender_role === 'system' ? 'system' : (message.is_mine ? 'mine' : 'other');
    const item = element('li', 'chat-message chat-message--' + variant);
    item.dataset.messageId = String(message.id);

    const bubble = element('div', 'chat-bubble');
    const meta = element('p', 'chat-bubble__meta');
    meta.appendChild(element('span', 'chat-bubble__name', message.sender_name || ''));
    meta.appendChild(element('time', '', message.sent_label || ''));
    const body = element('p', 'chat-bubble__body');

    String(message.body).split('\n').forEach((line, index) => {
      if (index > 0) {
        body.appendChild(document.createElement('br'));
      }
      body.appendChild(document.createTextNode(line));
    });

    bubble.appendChild(meta);
    bubble.appendChild(body);
    item.appendChild(bubble);
    return item;
  };

  const append = (messages) => {
    const stick = isNearBottom();
    const empty = list.querySelector('.chat-empty');
    if (empty) {
      empty.remove();
    }
    const previousLast = list.querySelector('#pesan-terakhir');
    if (previousLast) {
      previousLast.removeAttribute('id');
    }
    messages.forEach((message) => {
      list.appendChild(buildMessage(message));
    });
    list.lastElementChild.id = 'pesan-terakhir';
    if (stick) {
      list.scrollTop = list.scrollHeight;
    }
  };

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

  list.scrollTop = list.scrollHeight;
  start();
});
