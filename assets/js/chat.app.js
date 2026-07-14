(() => {
  const API = window.CHAT_API_BASE;
  const ME = window.CURRENT_USER || { user_id: null, username: '', full_name: '' };

  // ---------- State ----------
  const state = {
    conversations: [],
    current: null,        // {id, type, name, ...}
    messages: [],         // current conversation messages
    members: [],
    searchTimer: null,
    typingTimer: null,
    isTyping: false,
    offlineQueue: [],
    connected: false,
    ws: null,
    wsBackoff: 1000,
    chatThemeAccent: '#7f1d1d',
  };

  // ---------- DOM ----------
  const $list = id => document.getElementById(id);
  const elConvoList = $list('conversationList');
  const elMsgList   = $list('messageList');
  const elThreadName= $list('threadName');
  const elThreadSub = $list('threadSub');
  const elComposer  = $list('composerInput');
  const elSend      = $list('sendBtn');
  const elTyping    = $list('typingIndicator');
  const elQueued    = $list('queuedBanner');
  const elSearch    = $list('globalSearch');
  const elDetails   = $list('detailsDrawer');
  const elOpenDet   = $list('openDetailsBtn');
  const elCloseDet  = $list('closeDetailsBtn');
  const elChatName  = $list('chatNameInput');
  const elSaveName  = $list('saveNameBtn');
  const elMemberList= $list('memberList');
  const elNewDM     = $list('newDMBtn');
  const elNewGroup  = $list('newGroupBtn');
  const elFileInput = $list('fileInput');
  const elAccent    = $list('accentPicker');
  const elApplyTheme= $list('applyThemeBtn');
  const elChatAccent= $list('chatAccentPicker');
  const elSaveChatTheme = $list('saveChatThemeBtn');

  // ---------- Helpers ----------
  const qs = o => new URLSearchParams(o).toString();
  const sleep = ms => new Promise(r => setTimeout(r, ms));
  const setAccent = hex => {
    document.documentElement.style.setProperty('--chat-accent', hex);
    state.chatThemeAccent = hex;
  };

  // ---------- API ----------
  async function apiGET(path, params={}) {
    const url = `${API}${path}${Object.keys(params).length ? `?${qs(params)}` : ''}`;
    const r = await fetch(url, { credentials: 'include' });
    if (!r.ok) throw new Error(`GET ${path} ${r.status}`);
    return r.json();
  }
  async function apiJSON(method, path, body) {
    const r = await fetch(`${API}${path}`, {
      method,
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(body || {}),
      credentials: 'include'
    });
    if (!r.ok) throw new Error(`${method} ${path} ${r.status}`);
    return r.json();
  }

  // ---------- Conversations ----------
  async function loadConversations(query='') {
    const res = await apiGET('/conversations', { query, page: 1, limit: 50 });
    state.conversations = res.items || [];
    renderConversations();
  }
  function renderConversations() {
    elConvoList.innerHTML = '';
    state.conversations.forEach(c => {
      const li = document.createElement('div');
      li.className = 'convo-item';
      li.setAttribute('role','option');
      li.setAttribute('data-id', c.id);
      if (state.current && state.current.id === c.id) li.setAttribute('aria-selected', 'true');
      li.innerHTML = `
        <div class="convo-main">
          <div class="convo-title">${escapeHtml(c.name || (c.type==='DM' ? 'Direct Message' : 'Group'))}</div>
          <div class="convo-sub">${c.type}</div>
        </div>`;
      li.onclick = () => openConversation(c.id);
      elConvoList.appendChild(li);
    });
  }

  async function openConversation(id) {
    const conv = state.conversations.find(c => c.id === id);
    if (!conv) return;
    state.current = conv;
    elThreadName.textContent = conv.name || (conv.type==='DM' ? 'Direct Message' : 'Group');
    elThreadSub.textContent = conv.type;
    elChatName.value = conv.name || '';
    // load members + messages
    const [membersRes, msgsRes] = await Promise.all([
      apiGET(`/conversations/${id}/members`),
      apiGET(`/conversations/${id}/messages`, { limit: 50 })
    ]);
    state.members = membersRes.members || [];
    state.messages = msgsRes.items || [];
    renderMembers();
    renderMessages(true);
    // if convo has theme accent, apply it
    try {
      const theme = conv.theme ? JSON.parse(conv.theme) : null;
      if (theme && theme.accent) { setAccent(theme.accent); elChatAccent.value = theme.accent; }
    } catch {}
  }

  // ---------- Messages ----------
  function renderMessages(scrollBottom=false) {
    elMsgList.innerHTML = '';
    state.messages.forEach(m => {
      const isMe = m.sender_user_id === ME.user_id;
      const wrap = document.createElement('div');
      wrap.className = `msg ${isMe ? 'me' : ''}`;
      const bubble = document.createElement('div');
      bubble.className = 'bubble';
      const body = safeDecodeCiphertext(m.ciphertext); // just show ciphertext for demo; replace after E2EE decrypt
      bubble.textContent = body;
      const meta = document.createElement('div');
      meta.className = 'meta';
      meta.textContent = new Date(m.created_at + 'Z').toLocaleString();
      wrap.appendChild(bubble);
      wrap.appendChild(meta);
      elMsgList.appendChild(wrap);
    });
    if (scrollBottom) elMsgList.scrollTop = elMsgList.scrollHeight;
  }

  function safeDecodeCiphertext(c) {
    // Placeholder: show as-is. When E2EE is wired, decrypt on client.
    return c;
  }

  async function sendMessage() {
    if (!state.current) return;
    const text = elComposer.value.trim();
    if (!text) return;
    const msgPayload = {
      ciphertext: text,     // replace with encrypted text
      nonce: crypto.getRandomValues(new Uint8Array(24)), // placeholder; real E2EE derives properly
      alg: 'xchacha20poly1305',
      signed_by: new Uint8Array(64) // placeholder; real E2EE sign
    };

    // Optimistic append
    const temp = {
      id: `tmp_${Date.now()}`,
      conversation_id: state.current.id,
      sender_user_id: ME.user_id,
      ciphertext: msgPayload.ciphertext,
      nonce: '', alg: msgPayload.alg, signed_by: '',
      created_at: new Date().toISOString().slice(0,19),
    };
    state.messages.push(temp);
    renderMessages(true);
    elComposer.value = '';

    try {
      const res = await apiJSON('POST', `/conversations/${state.current.id}/messages`, msgPayload);
      // replace temp with real
      const idx = state.messages.findIndex(m => m.id === temp.id);
      if (idx !== -1) state.messages[idx] = res.message;
      renderMessages(true);
    } catch (e) {
      // queue offline
      state.offlineQueue.push({ type:'send', convId: state.current.id, payload: msgPayload });
      elQueued.hidden = false;
      console.error(e);
    }
  }

  // ---------- Members / details ----------
  function renderMembers() {
    elMemberList.innerHTML = '';
    state.members.forEach(m => {
      const li = document.createElement('li');
      li.className = 'member-item';
      li.innerHTML = `
        <span class="member-name">${escapeHtml(m.full_name || m.username)}</span>
        <span class="member-role">${m.role}</span>`;
      elMemberList.appendChild(li);
    });
  }

  async function saveName() {
    if (!state.current) return;
    const name = elChatName.value.trim();
    await apiJSON('PATCH', `/conversations/${state.current.id}`, { name });
    await refreshCurrentConversation();
  }

  async function saveChatTheme() {
    if (!state.current) return;
    const accent = elChatAccent.value;
    await apiJSON('PATCH', `/conversations/${state.current.id}`, { theme: { accent } });
    setAccent(accent);
    await refreshCurrentConversation();
  }

  async function refreshCurrentConversation() {
    // refresh list and keep current selected
    const currId = state.current?.id;
    await loadConversations(elSearch.value.trim());
    if (currId) await openConversation(currId);
  }

  // ---------- Search (debounced) ----------
  elSearch.addEventListener('input', () => {
    clearTimeout(state.searchTimer);
    state.searchTimer = setTimeout(() => loadConversations(elSearch.value.trim()), 250);
  });

  // ---------- New DM / Group ----------
  $list('newDMBtn').addEventListener('click', async () => {
    const q = prompt('Search username/full name to start DM:');
    if (!q) return;
    const res = await apiGET('/search', { q, limit: 5 });
    const u = (res.users || [])[0];
    if (!u) return alert('No match');
    const dm = await apiJSON('POST', '/conversations/dm', { peer_user_id: u.user_id });
    await loadConversations();
    await openConversation(dm.conversation.id);
  });

  $list('newGroupBtn').addEventListener('click', async () => {
    const name = prompt('Group name:');
    if (!name) return;
    // For demo, group with just me; you can add a modal to pick members
    const grp = await apiJSON('POST', '/conversations/group', { name, members: [ME.user_id] });
    await loadConversations();
    await openConversation(grp.conversation.id);
  });

  // ---------- Typing indicator ----------
  elComposer.addEventListener('input', () => {
    if (!state.current) return;
    if (!state.isTyping) {
      state.isTyping = true;
      pingTyping(true);
    }
    clearTimeout(state.typingTimer);
    state.typingTimer = setTimeout(() => {
      state.isTyping = false; pingTyping(false);
    }, 1500);
  });

  async function pingTyping(is_typing) {
    try {
      await apiJSON('POST', '/typing', { conversation_id: state.current.id, is_typing });
    } catch {}
  }

  // ---------- Keyboard shortcuts ----------
  document.addEventListener('keydown', e => {
    if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
      e.preventDefault(); elSearch.focus(); elSearch.select();
    }
  });
  elComposer.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault(); sendMessage();
    }
  });

  // ---------- Details drawer ----------
  elOpenDet.addEventListener('click', () => { elDetails.setAttribute('aria-hidden','false'); });
  elCloseDet.addEventListener('click', () => { elDetails.setAttribute('aria-hidden','true'); });
  elSaveName.addEventListener('click', saveName);
  elSaveChatTheme.addEventListener('click', saveChatTheme);

  // ---------- Theme (user prefs) ----------
  elApplyTheme.addEventListener('click', async () => {
    const accent = elAccent.value;
    setAccent(accent);
    try { await apiJSON('PATCH', '/me/prefs', { theme: { accent } }); } catch {}
  });

  // ---------- WS (optional) ----------
  async function connectWS() {
    const shell = document.getElementById('chatShell');
    const token = shell.dataset.wsToken;
    if (!token) return; // skip WS if you don’t provide token

    try {
      const proto = location.protocol === 'https:' ? 'wss' : 'ws';
      const ws = new WebSocket(`${proto}://${location.host}/api/chat/ws?token=${encodeURIComponent(token)}`);
      state.ws = ws;
      ws.onopen = () => { state.connected = true; state.wsBackoff = 1000; flushQueue(); };
      ws.onclose = async () => {
        state.connected = false;
        await sleep(state.wsBackoff);
        state.wsBackoff = Math.min(state.wsBackoff * 2, 15000);
        connectWS();
      };
      ws.onmessage = (ev) => handleWSEvent(JSON.parse(ev.data || '{}'));
    } catch (e) {
      console.warn('WS disabled', e);
    }
  }

  function handleWSEvent(evt) {
    switch (evt.type) {
      case 'message:new':
        if (state.current && evt.data.conversation_id === state.current.id) {
          state.messages.push(evt.data);
          renderMessages(true);
        }
        break;
      case 'message:edit':
      case 'message:delete':
      case 'conversation:updated':
      case 'members:updated':
      case 'typing':
        // Extend as needed
        break;
    }
  }

  async function flushQueue() {
    if (!state.connected || !state.offlineQueue.length) return;
    const queue = [...state.offlineQueue];
    state.offlineQueue = [];
    for (const item of queue) {
      if (item.type === 'send') {
        try {
          await apiJSON('POST', `/conversations/${item.convId}/messages`, item.payload);
        } catch (e) {
          console.error('Resend failed, requeue', e);
          state.offlineQueue.push(item);
        }
      }
    }
    elQueued.hidden = state.offlineQueue.length === 0;
  }

  // ---------- Utilities ----------
  function escapeHtml(s){ return (s ?? '').toString().replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

  // ---------- Init ----------
  (async function init(){
    // Apply saved user theme if available
    try {
      const prefs = await apiGET('/me/prefs');
      const accent = prefs?.prefs?.theme?.accent;
      if (accent) { setAccent(accent); elAccent.value = accent; }
    } catch {}

    await loadConversations();
    connectWS();
  })();

  // Expose send on button
  elSend.addEventListener('click', sendMessage);

  // File upload hook (call your own upload endpoint then attach storage_url)
  elFileInput.addEventListener('change', async (e) => {
    const files = [...e.target.files];
    if (!files.length) return;
    alert('File upload stub: wire uploadAttachment(file) -> storage_url, then include in POST payload.');
  });
})();
