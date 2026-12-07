const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
})[char]);

function markdownLite(value) {
  let html = escapeHtml(value);
  html = html.replace(/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
  html = html.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
  html = html.replace(/(^|\n)[-*]\s+(.+)/g, '$1<span class="chat-list-item">• $2</span>');
  return html.replace(/\n/g, '<br>');
}

export function mountJugnu({ request, addToCart, navigate, user, toast }) {
  const launcher = document.querySelector('#jugnu-launcher');
  const panel = document.querySelector('#jugnu-panel');
  const messages = document.querySelector('#jugnu-messages');
  const form = document.querySelector('#jugnu-form');
  const input = document.querySelector('#jugnu-input');
  const counter = document.querySelector('#jugnu-counter');
  const send = document.querySelector('#jugnu-send');
  const dragHandle = document.querySelector('.jugnu-drag-handle');
  let busy = false;
  let lastMessage = '';
  let conversationLoaded = false;

  const addMessage = (role, text, productList = [], options = {}) => {
    const node = document.createElement('article');
    node.className = `chat-message chat-${role}`;
    const label = role === 'assistant' ? '<span class="chat-spark" aria-hidden="true">✦</span>' : '';
    const retry = options.retry ? '<button class="chat-retry" type="button">Try again</button>' : '';
    node.innerHTML = `${label}<div class="chat-bubble">${markdownLite(text)}${retry}</div>`;
    if (productList.length) {
      const cards = document.createElement('div');
      cards.className = 'chat-product-list';
      cards.innerHTML = productList.map(product => `<article class="chat-product"><img src="${escapeHtml(product.image_url)}" alt="${escapeHtml(product.name)}" loading="lazy"><div><strong>${escapeHtml(product.name)}</strong><span>${escapeHtml(product.brand || '')}</span><b>Rs ${Number(product.price).toLocaleString('en-PK')}</b><div class="chat-product-actions"><button type="button" class="chat-view" data-id="${Number(product.id)}">View</button><button type="button" class="chat-add" data-id="${Number(product.id)}" ${Number(product.stock) < 1 ? 'disabled' : ''}>Add</button></div></div></article>`).join('');
      node.append(cards);
    }
    messages.append(node);
    messages.scrollTop = messages.scrollHeight;
    return node;
  };

  function setOpen(open, focus = false) {
    panel.classList.toggle('jugnu-open', open);
    panel.setAttribute('aria-hidden', String(!open));
    launcher.setAttribute('aria-expanded', String(open));
    launcher.classList.toggle('launcher-hidden', open);
    sessionStorage.setItem('jugnuOpen', open ? '1' : '0');
    if (open && focus) input.focus();
    if (open) loadConversation();
  }

  async function loadConversation() {
    if (conversationLoaded) return;
    conversationLoaded = true;
    try {
      const result = await request('/api/jugnu/history');
      if (result.data.length) {
        result.data.forEach(row => addMessage(row.role === 'user' ? 'user' : 'assistant', row.content));
        return;
      }
    } catch {
      // The welcome state still works when the service is offline; a send will show its own error.
    }
    const currentUser = user();
    addMessage('assistant', currentUser
      ? `Assalamu alaikum, ${currentUser.name.split(' ')[0]}! I’m Jugnu. Need a hand finding something or checking an order?`
      : 'Hi there! I’m Jugnu. Ask me about products, prices, your cart, or store policies.');
  }

  async function sendMessage(text) {
    if (busy || !text.trim()) return;
    busy = true;
    lastMessage = text.trim();
    addMessage('user', lastMessage);
    input.value = '';
    input.rows = 1;
    counter.textContent = '0/1200';
    send.disabled = true;
    input.disabled = true;
    const typing = document.createElement('div');
    typing.className = 'chat-message chat-assistant typing-message';
    typing.innerHTML = '<span class="chat-spark" aria-hidden="true">✦</span><div class="chat-bubble typing-dots" aria-label="Jugnu is typing"><i></i><i></i><i></i></div>';
    messages.append(typing);
    messages.scrollTop = messages.scrollHeight;
    try {
      const result = await request('/api/jugnu/message', { method: 'POST', body: { message: lastMessage } });
      typing.remove();
      await reveal(result.reply, result.products || [], result.retryable === true);
    } catch (error) {
      typing.remove();
      addMessage('assistant', error.message || 'I couldn’t send that just now. Please try again.', [], { retry: true });
    } finally {
      busy = false;
      send.disabled = false;
      input.disabled = false;
      input.focus();
      messages.scrollTop = messages.scrollHeight;
    }
  }

  async function reveal(text, products, retryable = false) {
    const node = addMessage('assistant', '');
    const bubble = node.querySelector('.chat-bubble');
    let position = 0;
    const step = Math.max(2, Math.ceil(text.length / 80));
    await new Promise(resolve => {
      const tick = () => {
        position = Math.min(text.length, position + step);
        bubble.innerHTML = markdownLite(text.slice(0, position));
        messages.scrollTop = messages.scrollHeight;
        if (position < text.length) window.setTimeout(tick, 16);
        else resolve();
      };
      tick();
    });
    if (retryable) {
      const retry = document.createElement('button');
      retry.className = 'chat-retry';
      retry.type = 'button';
      retry.textContent = 'Try again';
      bubble.append(document.createElement('br'), retry);
    }
    if (products.length) {
      const cards = document.createElement('div');
      cards.className = 'chat-product-list';
      cards.innerHTML = products.map(product => `<article class="chat-product"><img src="${escapeHtml(product.image_url)}" alt="${escapeHtml(product.name)}" loading="lazy"><div><strong>${escapeHtml(product.name)}</strong><span>${escapeHtml(product.brand)}</span><b>Rs ${Number(product.price).toLocaleString('en-PK')}</b><div class="chat-product-actions"><button type="button" class="chat-view" data-id="${Number(product.id)}">View</button><button type="button" class="chat-add" data-id="${Number(product.id)}" ${Number(product.stock) < 1 ? 'disabled' : ''}>Add</button></div></div></article>`).join('');
      node.append(cards);
    }
  }

  launcher.addEventListener('click', () => setOpen(true, true));
  document.querySelector('#jugnu-minimize').addEventListener('click', () => setOpen(false));
  document.querySelector('#jugnu-clear').addEventListener('click', async () => {
    try {
      await request('/api/jugnu/clear', { method: 'POST', body: {} });
      messages.replaceChildren();
      conversationLoaded = false;
      await loadConversation();
      toast('Chat cleared.');
    } catch (error) { toast(error.message, 'error'); }
  });
  document.querySelector('#jugnu-suggestions').addEventListener('click', event => {
    const button = event.target.closest('button');
    if (button) sendMessage(button.textContent);
  });
  form.addEventListener('submit', event => {
    event.preventDefault();
    sendMessage(input.value);
  });
  input.addEventListener('input', () => {
    input.rows = Math.max(1, Math.min(5, input.value.split('\n').length));
    counter.textContent = `${input.value.length}/1200`;
    send.disabled = busy || input.value.trim() === '';
  });
  input.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault();
      form.requestSubmit();
    }
  });
  panel.addEventListener('click', async event => {
    const retry = event.target.closest('.chat-retry');
    if (retry) return sendMessage(lastMessage);
    const view = event.target.closest('.chat-view');
    if (view) return navigate(`/product/${Number(view.dataset.id)}`);
    const add = event.target.closest('.chat-add');
    if (add) await addToCart(Number(add.dataset.id));
  });
  let dragStartY = null;
  dragHandle.addEventListener('pointerdown', event => {
    if (window.matchMedia('(max-width: 760px)').matches) {
      dragStartY = event.clientY;
      dragHandle.setPointerCapture(event.pointerId);
    }
  });
  dragHandle.addEventListener('pointerup', event => {
    if (dragStartY !== null && event.clientY - dragStartY > 72) setOpen(false);
    dragStartY = null;
  });
  dragHandle.addEventListener('pointercancel', () => { dragStartY = null; });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && panel.classList.contains('jugnu-open')) {
      setOpen(false);
      launcher.focus();
    }
    if (event.key === 'Tab' && panel.classList.contains('jugnu-open')) {
      const focusable = [...panel.querySelectorAll('button:not(:disabled), textarea:not(:disabled), a[href]')];
      if (!focusable.length) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });
  if (sessionStorage.getItem('jugnuOpen') === '1') setOpen(true);
}
