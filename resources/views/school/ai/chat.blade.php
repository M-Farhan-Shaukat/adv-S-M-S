@extends('school.layouts.app')

@section('title', 'AI Assistant')

@push('styles')
<style>
/* ═══════════════════════════════════════════
   RESET MAIN LAYOUT FOR FULL-HEIGHT CHAT
═══════════════════════════════════════════ */
.main-content > .p-3,
.main-content > .p-3.p-md-4 {
    padding: 0 !important;
    height: calc(100vh - 56px);
    display: flex;
    flex-direction: column;
}

/* ═══════════════════════════════════════════
   CHAT SHELL
═══════════════════════════════════════════ */
#chatShell {
    display: flex;
    height: 100%;
    overflow: hidden;
    background: #fff;
}

/* ═══════════════════════════════════════════
   LEFT SIDEBAR
═══════════════════════════════════════════ */
#chatSidebar {
    width: 260px;
    min-width: 260px;
    background: #0f172a;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    transition: width .2s ease;
}
#chatSidebar .sidebar-top {
    padding: 12px;
    border-bottom: 1px solid rgba(255,255,255,.08);
}
#newChatBtn {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    background: rgba(255,255,255,.07);
    border: 1px solid rgba(255,255,255,.12);
    color: #e2e8f0;
    border-radius: 8px;
    padding: 9px 12px;
    font-size: .85rem;
    cursor: pointer;
    transition: background .15s;
}
#newChatBtn:hover { background: rgba(255,255,255,.13); }
#convList {
    flex: 1;
    overflow-y: auto;
    padding: 8px 0;
}
#convList::-webkit-scrollbar { width: 4px; }
#convList::-webkit-scrollbar-thumb { background: rgba(255,255,255,.15); border-radius: 4px; }
.conv-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 12px;
    margin: 1px 6px;
    border-radius: 6px;
    cursor: pointer;
    color: #cbd5e1;
    font-size: .82rem;
    transition: background .12s;
    gap: 6px;
}
.conv-item:hover { background: rgba(255,255,255,.07); }
.conv-item.active { background: rgba(255,255,255,.12); color: #fff; }
.conv-item .conv-title {
    flex: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.conv-item .conv-del {
    opacity: 0;
    background: none;
    border: none;
    color: #94a3b8;
    padding: 2px 4px;
    font-size: .75rem;
    border-radius: 4px;
    cursor: pointer;
    flex-shrink: 0;
}
.conv-item:hover .conv-del { opacity: 1; }
.conv-item .conv-del:hover { color: #f87171; }
#convEmpty {
    padding: 20px 12px;
    color: #475569;
    font-size: .78rem;
    text-align: center;
}

/* ═══════════════════════════════════════════
   MAIN CHAT PANEL
═══════════════════════════════════════════ */
#chatMain {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background: #fff;
}

/* Top bar */
#chatTopbar {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 20px;
    border-bottom: 1px solid #e2e8f0;
    background: #fff;
    min-height: 52px;
}
#chatTopbar .model-badge {
    margin-left: auto;
    font-size: .72rem;
    background: #f0fdf4;
    color: #16a34a;
    border: 1px solid #bbf7d0;
    border-radius: 20px;
    padding: 2px 10px;
}

/* Messages scroll area */
#messagesScroll {
    flex: 1;
    overflow-y: auto;
    scroll-behavior: smooth;
}
#messagesScroll::-webkit-scrollbar { width: 5px; }
#messagesScroll::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 4px; }

/* Welcome screen */
#welcomeScreen {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 100%;
    padding: 40px 24px;
    text-align: center;
}
#welcomeScreen .welcome-icon { font-size: 3rem; margin-bottom: 16px; }
#welcomeScreen h2 { font-size: 1.3rem; font-weight: 600; color: #0f172a; margin-bottom: 6px; }
#welcomeScreen p { color: #64748b; font-size: .88rem; margin-bottom: 28px; }
.prompt-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    max-width: 540px;
    width: 100%;
}
.prompt-card {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 14px;
    text-align: left;
    font-size: .82rem;
    color: #334155;
    cursor: pointer;
    transition: all .15s;
    line-height: 1.4;
}
.prompt-card:hover {
    background: #eff6ff;
    border-color: #93c5fd;
    color: #1d4ed8;
}

/* Messages */
#messagesList {
    display: none;
    flex-direction: column;
    padding: 24px 0;
    max-width: 760px;
    margin: 0 auto;
    width: 100%;
    padding-left: 20px;
    padding-right: 20px;
}
#messagesList.visible { display: flex; }

.msg-block {
    display: flex;
    gap: 12px;
    margin-bottom: 24px;
    align-items: flex-start;
}
.msg-block.user { flex-direction: row-reverse; }

.msg-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .8rem;
    font-weight: 700;
    flex-shrink: 0;
    margin-top: 2px;
}
.msg-block.user .msg-avatar  { background: #2563eb; color: #fff; }
.msg-block.bot  .msg-avatar  { background: #10b981; color: #fff; }

.msg-content { flex: 1; min-width: 0; }
.msg-block.user .msg-content { display: flex; justify-content: flex-end; }

.msg-bubble {
    max-width: 80%;
    padding: 10px 14px;
    border-radius: 16px;
    font-size: .88rem;
    line-height: 1.6;
    word-break: break-word;
}
.msg-block.user .msg-bubble {
    background: #2563eb;
    color: #fff;
    border-bottom-right-radius: 4px;
}
.msg-block.bot .msg-bubble {
    background: #f8fafc;
    color: #0f172a;
    border: 1px solid #e2e8f0;
    border-bottom-left-radius: 4px;
    max-width: 100%;
}
.msg-bubble p { margin: 0 0 8px; }
.msg-bubble p:last-child { margin-bottom: 0; }
.msg-bubble strong { font-weight: 600; }
.msg-bubble code {
    background: rgba(0,0,0,.07);
    border-radius: 4px;
    padding: 1px 5px;
    font-size: .82rem;
    font-family: monospace;
}
.msg-block.bot .msg-bubble ul,
.msg-block.bot .msg-bubble ol {
    margin: 6px 0 6px 18px;
    padding: 0;
}
.msg-block.bot .msg-bubble li { margin-bottom: 3px; }

/* Typing dots */
#typingRow {
    display: none;
    gap: 12px;
    margin-bottom: 24px;
    align-items: flex-start;
    padding-left: 20px;
    padding-right: 20px;
    max-width: 760px;
    margin-left: auto;
    margin-right: auto;
    width: 100%;
}
#typingRow.show { display: flex; }
.typing-bubble {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    border-bottom-left-radius: 4px;
    padding: 12px 16px;
    display: flex;
    gap: 5px;
    align-items: center;
}
.dot {
    width: 8px; height: 8px;
    background: #94a3b8;
    border-radius: 50%;
    animation: pulse 1.2s infinite;
}
.dot:nth-child(2) { animation-delay: .2s; }
.dot:nth-child(3) { animation-delay: .4s; }
@keyframes pulse {
    0%, 60%, 100% { transform: scale(1); opacity: .5; }
    30% { transform: scale(1.3); opacity: 1; }
}

/* ═══════════════════════════════════════════
   INPUT BAR
═══════════════════════════════════════════ */
#inputArea {
    padding: 14px 20px 16px;
    background: #fff;
    border-top: 1px solid #e2e8f0;
}
#inputBox {
    max-width: 760px;
    margin: 0 auto;
    display: flex;
    align-items: flex-end;
    gap: 10px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 14px;
    padding: 10px 14px;
    transition: border-color .15s;
}
#inputBox:focus-within {
    border-color: #2563eb;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(37,99,235,.08);
}
#msgInput {
    flex: 1;
    border: none;
    background: transparent;
    outline: none;
    resize: none;
    font-size: .9rem;
    line-height: 1.5;
    color: #0f172a;
    max-height: 160px;
    overflow-y: auto;
    padding: 0;
    font-family: inherit;
}
#msgInput::placeholder { color: #94a3b8; }
#msgInput::-webkit-scrollbar { width: 3px; }
#msgInput::-webkit-scrollbar-thumb { background: #e2e8f0; }
#sendBtn {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: #2563eb;
    border: none;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: all .15s;
    font-size: .9rem;
}
#sendBtn:hover { background: #1d4ed8; }
#sendBtn:disabled { background: #cbd5e1; cursor: not-allowed; }
.input-hint {
    max-width: 760px;
    margin: 6px auto 0;
    text-align: center;
    font-size: .72rem;
    color: #94a3b8;
}

/* ═══════════════════════════════════════════
   MOBILE
═══════════════════════════════════════════ */
@media (max-width: 768px) {
    #chatSidebar { display: none; }
    #chatSidebar.open {
        display: flex;
        position: fixed;
        top: 0; left: 0;
        height: 100vh;
        z-index: 1050;
    }
    .prompt-grid { grid-template-columns: 1fr; }
}
</style>
@endpush

@section('content')
<div id="chatShell">

    {{-- ══ SIDEBAR ══ --}}
    <div id="chatSidebar">
        <div class="sidebar-top">
            <button id="newChatBtn">
                <i class="bi bi-plus-lg"></i>
                New Chat
            </button>
        </div>
        <div id="convList">
            <div id="convEmpty">No conversations yet.<br>Start one below.</div>
        </div>
    </div>

    {{-- ══ MAIN ══ --}}
    <div id="chatMain">

        {{-- Top bar --}}
        <div id="chatTopbar">
            <button class="btn btn-sm btn-outline-secondary d-md-none" id="sidebarToggle">
                <i class="bi bi-layout-sidebar-reverse"></i>
            </button>
            <i class="bi bi-stars" style="color:#f59e0b; font-size:1.1rem;"></i>
            <span id="chatTitle" class="fw-semibold" style="font-size:.92rem; color:#0f172a;">AI School Assistant</span>
            <span class="model-badge">Read-only</span>
        </div>

        {{-- Scroll container --}}
        <div id="messagesScroll">

            {{-- Welcome --}}
            <div id="welcomeScreen">
                <div class="welcome-icon">🤖</div>
                <h2>Hi! I'm your School Assistant</h2>
                <p>Ask me about students, attendance, fees, results, teachers and more.<br>
                I'll pull live data from your school's records.</p>
                <div class="prompt-grid">
                    @foreach([
                        ["bi-calendar-check", "Show today's attendance summary"],
                        ["bi-person-x",       "Show absent students today"],
                        ["bi-receipt",        "List unpaid fees this month"],
                        ["bi-graph-up",       "Show class 5 performance"],
                        ["bi-people",         "How many active students?"],
                        ["bi-person-badge",   "Which teachers are absent today?"],
                        ["bi-wallet2",        "Show pending staff salaries"],
                        ["bi-clock-history",  "Show late students this week"],
                    ] as [$icon, $text])
                    <div class="prompt-card" onclick="sendPrompt({{ json_encode($text) }})">
                        <i class="bi {{ $icon }} me-1" style="color:#6366f1;"></i>
                        {{ $text }}
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Messages --}}
            <div id="messagesList"></div>

            {{-- Typing indicator --}}
            <div id="typingRow">
                <div class="msg-avatar" style="background:#10b981;color:#fff;width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="bi bi-robot"></i>
                </div>
                <div class="typing-bubble">
                    <div class="dot"></div>
                    <div class="dot"></div>
                    <div class="dot"></div>
                </div>
            </div>

        </div>{{-- /messagesScroll --}}

        {{-- Input --}}
        <div id="inputArea">
            <div id="inputBox">
                <textarea
                    id="msgInput"
                    rows="1"
                    placeholder="Message your school assistant…"
                ></textarea>
                <button id="sendBtn" title="Send (Enter)">
                    <i class="bi bi-arrow-up-short" style="font-size:1.2rem;"></i>
                </button>
            </div>
            <div class="input-hint">Enter to send &nbsp;·&nbsp; Shift+Enter for new line</div>
        </div>

    </div>{{-- /chatMain --}}
</div>{{-- /chatShell --}}
@endsection

@push('scripts')
<script>
(function () {
'use strict';

/* ── config ───────────────────────────────── */
const BASE = '/{{ $school->slug }}/ai';

/* ── state ────────────────────────────────── */
let convId    = null;
let busy      = false;

/* ── DOM refs ─────────────────────────────── */
const msgInput      = document.getElementById('msgInput');
const sendBtn       = document.getElementById('sendBtn');
const messagesList  = document.getElementById('messagesList');
const welcomeScreen = document.getElementById('welcomeScreen');
const typingRow     = document.getElementById('typingRow');
const chatTitle     = document.getElementById('chatTitle');
const convList      = document.getElementById('convList');
const convEmpty     = document.getElementById('convEmpty');
const scroll        = document.getElementById('messagesScroll');

/* ── boot ─────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
    loadHistory();

    sendBtn.addEventListener('click', handleSend);

    msgInput.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            handleSend();
        }
    });

    msgInput.addEventListener('input', () => {
        msgInput.style.height = 'auto';
        msgInput.style.height = Math.min(msgInput.scrollHeight, 160) + 'px';
    });

    document.getElementById('newChatBtn').addEventListener('click', newChat);

    document.getElementById('sidebarToggle')?.addEventListener('click', () => {
        document.getElementById('chatSidebar').classList.toggle('open');
    });
});

/* ── new chat ─────────────────────────────── */
function newChat() {
    convId = null;
    chatTitle.textContent = 'AI School Assistant';
    messagesList.innerHTML = '';
    messagesList.classList.remove('visible');
    welcomeScreen.style.display = 'flex';
    setActive(null);
    msgInput.focus();
}

/* ── send ─────────────────────────────────── */
async function handleSend() {
    if (busy) return;
    const text = msgInput.value.trim();
    if (!text) return;

    msgInput.value = '';
    msgInput.style.height = 'auto';

    // Show messages area, hide welcome
    welcomeScreen.style.display = 'none';
    messagesList.classList.add('visible');

    addBubble('user', text);
    scrollBottom();
    setBusy(true);

    try {
        // Single request: sends message, auto-creates conversation if needed
        const payload = { message: text };
        if (convId) payload.conversation_id = convId;

        const r = await api('POST', '/messages', payload);
        setBusy(false);

        // Track conversation ID from response
        if (r.conversation_id) {
            convId = r.conversation_id;
            chatTitle.textContent = r.conversation_title || 'New Chat';
            setActive(convId);
        }

        addBubble('bot', r.message ?? 'No response received.');
        scrollBottom();
        loadHistory(); // refresh sidebar title/timestamp

    } catch (err) {
        setBusy(false);
        addBubble('bot', 'Something went wrong: ' + (err.message ?? 'Unknown error. Please try again.'));
        scrollBottom();
    }
}

/* ── prompt chips ─────────────────────────── */
window.sendPrompt = function(text) {
    msgInput.value = text;
    handleSend();
};

/* ── conversation history ─────────────────── */
async function loadHistory() {
    try {
        const r = await api('GET', '/conversations');
        renderHistory(r.data ?? []);
    } catch (_) {}
}

function renderHistory(list) {
    // Remove old items
    convList.querySelectorAll('.conv-item').forEach(el => el.remove());

    if (!list.length) {
        convEmpty.style.display = 'block';
        return;
    }
    convEmpty.style.display = 'none';

    list.forEach(c => {
        const el = document.createElement('div');
        el.className = 'conv-item' + (c.id === convId ? ' active' : '');
        el.dataset.id = c.id;
        el.innerHTML =
            `<span class="conv-title">${esc(c.title)}</span>` +
            `<button class="conv-del" data-id="${c.id}" title="Delete"><i class="bi bi-trash3"></i></button>`;

        el.addEventListener('click', e => {
            if (e.target.closest('.conv-del')) return;
            openConv(c.id, c.title);
        });
        el.querySelector('.conv-del').addEventListener('click', e => {
            e.stopPropagation();
            deleteConv(c.id);
        });

        convList.appendChild(el);
    });
}

async function openConv(id, title) {
    convId = id;
    chatTitle.textContent = title;
    messagesList.innerHTML = '';
    setActive(id);

    try {
        const r = await api('GET', `/conversations/${id}/messages`);
        const msgs = r.data ?? [];

        if (!msgs.length) {
            messagesList.classList.remove('visible');
            welcomeScreen.style.display = 'flex';
            return;
        }

        welcomeScreen.style.display = 'none';
        messagesList.classList.add('visible');
        msgs.forEach(m => addBubble(m.role === 'user' ? 'user' : 'bot', m.content, false));
        scrollBottom();
    } catch (_) {
        addBubble('bot', 'Failed to load messages.');
    }
}

async function deleteConv(id) {
    if (!confirm('Delete this conversation?')) return;
    try {
        await api('DELETE', `/conversations/${id}`);
        if (convId === id) newChat();
        loadHistory();
    } catch (_) {}
}

/* ── bubble renderer ──────────────────────── */
function addBubble(role, text, animate = true) {
    const isUser = role === 'user';
    const block  = document.createElement('div');
    block.className = 'msg-block ' + (isUser ? 'user' : 'bot');
    if (animate) block.style.animation = 'fadeIn .2s ease';

    const initials = isUser
        ? '<i class="bi bi-person-fill"></i>'
        : '<i class="bi bi-robot"></i>';

    const bubble = document.createElement('div');
    bubble.className = 'msg-bubble';
    bubble.innerHTML = isUser ? esc(text) : renderMd(text);

    block.innerHTML = `<div class="msg-avatar">${initials}</div>`;
    const content = document.createElement('div');
    content.className = 'msg-content';
    content.appendChild(bubble);
    block.appendChild(content);

    messagesList.appendChild(block);
}

/* ── markdown-lite renderer ───────────────── */
function renderMd(raw) {
    if (!raw) return '';
    // Split into lines and process
    const lines = raw.split('\n');
    let html = '';
    let inUl = false, inOl = false;

    for (let i = 0; i < lines.length; i++) {
        let line = lines[i];

        // Headings
        if (/^### (.+)/.test(line)) {
            closeLists();
            html += `<p><strong>${esc(line.replace(/^### /, ''))}</strong></p>`;
            continue;
        }
        if (/^## (.+)/.test(line)) {
            closeLists();
            html += `<p><strong>${esc(line.replace(/^## /, ''))}</strong></p>`;
            continue;
        }

        // Unordered list
        if (/^[-*] (.+)/.test(line)) {
            if (!inUl) { html += '<ul>'; inUl = true; }
            html += `<li>${inlineMd(line.replace(/^[-*] /, ''))}</li>`;
            continue;
        }
        // Ordered list
        if (/^\d+\. (.+)/.test(line)) {
            if (!inOl) { html += '<ol>'; inOl = true; }
            html += `<li>${inlineMd(line.replace(/^\d+\. /, ''))}</li>`;
            continue;
        }

        // Close open lists
        if (inUl) { html += '</ul>'; inUl = false; }
        if (inOl) { html += '</ol>'; inOl = false; }

        // Blank line = paragraph break
        if (!line.trim()) {
            html += '<br>';
            continue;
        }

        html += `<p>${inlineMd(line)}</p>`;
    }

    if (inUl) html += '</ul>';
    if (inOl) html += '</ol>';

    return html;

    function closeLists() {
        if (inUl) { html += '</ul>'; inUl = false; }
        if (inOl) { html += '</ol>'; inOl = false; }
    }
}

function inlineMd(text) {
    return esc(text)
        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
        .replace(/\*(.+?)\*/g,     '<em>$1</em>')
        .replace(/`(.+?)`/g,       '<code>$1</code>');
}

/* ── helpers ──────────────────────────────── */
function scrollBottom() {
    scroll.scrollTop = scroll.scrollHeight;
}

function setBusy(state) {
    busy = state;
    typingRow.classList.toggle('show', state);
    sendBtn.disabled = state;
    if (state) scrollBottom();
}

function setActive(id) {
    document.querySelectorAll('.conv-item').forEach(el => {
        el.classList.toggle('active', parseInt(el.dataset.id) === id);
    });
}

function esc(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function csrf() {
    return document.querySelector('meta[name="csrf-token"]').content;
}

async function api(method, path, body = null) {
    const opts = {
        method,
        headers: {
            'X-CSRF-TOKEN': csrf(),
            'Accept': 'application/json',
        },
    };
    if (body) {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(body);
    }
    const res = await fetch(BASE + path, opts);
    if (!res.ok) {
        const err = await res.json().catch(() => ({}));
        throw new Error(err.message ?? `HTTP ${res.status}`);
    }
    return res.json();
}

/* ── fade-in keyframe ─────────────────────── */
const style = document.createElement('style');
style.textContent = '@keyframes fadeIn { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:none; } }';
document.head.appendChild(style);

})();
</script>
@endpush
