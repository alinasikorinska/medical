document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('patient-chat-root');
    if (!root) return;

    const chatContainer = document.getElementById('chat-messages');
    const chatForm = document.getElementById('chat-form');
    const chatInput = document.getElementById('chat-input');
    const ticketAgentInfo = document.getElementById('ticket-agent-info');
    const closeChatBtn = document.getElementById('patient-close-chat-btn');
    const newTicketBtn = document.getElementById('patient-new-ticket-btn');
    const chatStatusNotice = document.getElementById('chat-status-notice');

    if (!chatContainer || !chatForm || !chatInput) return;

    const authId = Number(root.dataset.authId || 0);
    const messageStoreUrl = root.dataset.messageStoreUrl || '';
    const threadUrlTemplate = root.dataset.ticketThreadUrlTemplate || '';
    const closeUrlTemplate = root.dataset.ticketCloseUrlTemplate || '';
    const csrfToken = root.dataset.csrfToken || '';

    let currentTicketId = root.dataset.activeTicketId ? Number(root.dataset.activeTicketId) : null;
    let currentTicketStatus = root.dataset.activeTicketStatus || null;
    let pollingId = null;

    function resolveTicketUrl(template, ticketId) {
        return template.replace('__ID__', String(ticketId));
    }

    function escapeHtml(unsafe) {
        return String(unsafe)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function senderInitials(sender) {
        const initials = `${String(sender?.name || '').charAt(0)}${String(sender?.surname || '').charAt(0)}`.toUpperCase();
        return initials || 'U';
    }

    function senderAvatarUrl(sender) {
        if (!sender) return null;
        if (sender.profile_picture_url) return String(sender.profile_picture_url);
        if (!sender.profile_picture) return null;
        const normalizedPath = String(sender.profile_picture).replaceAll('\\', '/').replace(/^\/+/, '').replace(/^storage\//, '');
        return `/storage/${normalizedPath}`;
    }

    const scrollToBottom = () => {
        chatContainer.scrollTop = chatContainer.scrollHeight;
    };

    const setStatusNotice = (text) => {
        if (!chatStatusNotice) return;
        if (!text) {
            chatStatusNotice.classList.add('hidden');
            chatStatusNotice.textContent = '';
            return;
        }
        chatStatusNotice.textContent = text;
        chatStatusNotice.classList.remove('hidden');
    };

    const renderHeaderActions = () => {
        if (!closeChatBtn || !newTicketBtn) return;
        const hasTicket = !!currentTicketId;
        const isResolved = currentTicketStatus === 'resolved';
        closeChatBtn.classList.toggle('hidden', !hasTicket || isResolved);
        newTicketBtn.classList.toggle('hidden', hasTicket && !isResolved);
    };

    const renderMessages = (messages) => {
        if (!currentTicketId) {
            chatContainer.innerHTML = `
                <div class="flex flex-col items-center justify-center h-full text-center p-6">
                    <p class="text-gray-500 font-medium">How can we help you today?</p>
                    <p class="text-gray-400 text-xs">Send a message to start a new support ticket.</p>
                </div>`;
            return;
        }

        if (!messages || messages.length === 0) {
            chatContainer.innerHTML = `
                <div class="flex flex-col items-center justify-center h-full text-center">
                    <p class="text-gray-400 text-xs">No messages in this ticket yet.</p>
                </div>`;
            return;
        }

        let html = '';
        messages.forEach((msg) => {
            const isMe = Number(msg.sender_id) === authId;
            const sender = msg.sender || null;
            const fullName = `${sender?.name || ''} ${sender?.surname || ''}`.trim() || (isMe ? 'You' : 'Support Agent');
            const avatarUrl = senderAvatarUrl(sender);
            const initials = senderInitials(sender);
            html += `
                <div class="flex ${isMe ? 'justify-end' : 'justify-start'} mb-4">
                    <div class="max-w-[90%] flex items-end gap-2 ${isMe ? 'flex-row-reverse' : ''}">
                        ${avatarUrl
                            ? `<div class="relative w-8 h-8">
                                    <img src="${avatarUrl}" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');" class="w-8 h-8 rounded-full object-cover border border-gray-200" alt="${escapeHtml(fullName)}">
                                    <div class="hidden w-8 h-8 rounded-full bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-[10px] font-bold">${escapeHtml(initials)}</div>
                               </div>`
                            : `<div class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-[10px] font-bold">${escapeHtml(initials)}</div>`
                        }
                        <div class="max-w-[85%] rounded-2xl px-4 py-2 text-sm shadow-sm ${isMe ? 'bg-blue-600 text-white' : 'bg-white text-gray-700'}">
                            <p class="text-[10px] mb-1 ${isMe ? 'text-blue-100' : 'text-gray-400'}">${escapeHtml(fullName)}</p>
                            <p>${escapeHtml(msg.body)}</p>
                        </div>
                    </div>
                </div>`;
        });
        chatContainer.innerHTML = html;
        scrollToBottom();
    };

    const renderAssignedAgent = (ticket) => {
        if (!ticketAgentInfo) return;
        if (!ticket || !ticket.admin) {
            ticketAgentInfo.innerHTML = 'No agent assigned yet.';
            return;
        }

        const admin = ticket.admin;
        const fullName = `${admin.name ?? ''} ${admin.surname ?? ''}`.trim() || 'Support Agent';
        const initials = (String(admin.name || '').charAt(0) + String(admin.surname || '').charAt(0)).toUpperCase() || 'A';
        const normalizedAvatarPath = admin.profile_picture ? String(admin.profile_picture).replaceAll('\\', '/').replace(/^\/+/, '').replace(/^storage\//, '') : '';
        const avatarUrl = admin.profile_picture_url ? String(admin.profile_picture_url) : (normalizedAvatarPath ? `/storage/${normalizedAvatarPath}` : null);

        ticketAgentInfo.innerHTML = `
            <div class="flex items-center gap-2">
                ${avatarUrl
                    ? `<div class="relative w-6 h-6">
                            <img src="${avatarUrl}" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');" class="w-6 h-6 rounded-full object-cover border border-blue-200" alt="Agent avatar">
                            <div class="hidden w-6 h-6 rounded-full bg-white/20 text-white text-[10px] font-bold flex items-center justify-center border border-blue-200">${escapeHtml(initials)}</div>
                       </div>`
                    : `<div class="w-6 h-6 rounded-full bg-white/20 text-white text-[10px] font-bold flex items-center justify-center border border-blue-200">${escapeHtml(initials)}</div>`
                }
                <span>Assigned to: <strong>${escapeHtml(fullName)}</strong></span>
            </div>`;
    };

    function updateTicketStatusInSidebar(ticket) {
        if (!ticket || !ticket.id) return;
        const item = document.querySelector(`#tickets-list [data-ticket-id="${ticket.id}"]`);
        if (!item) return;
        const badge = item.querySelector('span');
        if (!badge) return;
        const status = String(ticket.status || '').toLowerCase();
        badge.textContent = status || 'open';
        badge.className = `px-2 py-1 rounded-md text-[10px] font-bold uppercase ${status === 'resolved' ? 'bg-gray-100 text-gray-500' : 'bg-green-50 text-green-600'}`;
    }

    const fetchMessages = () => {
        if (!currentTicketId) return;
        fetch(resolveTicketUrl(threadUrlTemplate, currentTicketId), { cache: 'no-cache' })
            .then((res) => res.json())
            .then((data) => {
                currentTicketStatus = data.ticket?.status || null;
                renderMessages(data.messages || []);
                renderAssignedAgent(data.ticket || null);
                updateTicketStatusInSidebar(data.ticket || null);
                renderHeaderActions();
                if (currentTicketStatus === 'resolved') {
                    setStatusNotice('Chat has been closed. You can open a new chat for a new question.');
                } else {
                    setStatusNotice('');
                }
            })
            .catch(() => {});
    };

    function startPolling() {
        if (pollingId) return;
        pollingId = setInterval(fetchMessages, 4000);
    }

    function stopPolling() {
        if (!pollingId) return;
        clearInterval(pollingId);
        pollingId = null;
    }

    function addTicketToSidebar(ticket) {
        if (!ticket || !ticket.id) return;
        const existing = document.querySelector(`#tickets-list [data-ticket-id="${ticket.id}"]`);
        if (existing) return;

        const list = document.getElementById('tickets-list');
        if (!list) return;

        const item = document.createElement('div');
        item.setAttribute('data-ticket-id', ticket.id);
        item.setAttribute('onclick', `loadTicket(${ticket.id})`);
        item.className = 'bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:border-blue-300 cursor-pointer transition-all flex items-center justify-between group mb-3';

        const subject = ticket.subject ? escapeHtml(ticket.subject) : 'Support Request';
        const status = ticket.status || 'open';
        const createdText = ticket.created_at ? new Date(ticket.created_at).toLocaleString() : 'just now';

        item.innerHTML = `
            <div class="flex items-center gap-4">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-blue-50 text-blue-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                </div>
                <div>
                    <h4 class="font-bold text-gray-900 group-hover:text-blue-600 transition-colors">${subject}</h4>
                    <p class="text-[10px] text-gray-400">ID: #${ticket.id} • ${createdText}</p>
                </div>
            </div>
            <span class="px-2 py-1 rounded-md text-[10px] font-bold uppercase ${status === 'resolved' ? 'bg-gray-100 text-gray-500' : 'bg-green-50 text-green-600'}">
                ${status}
            </span>`;
        list.insertAdjacentElement('afterbegin', item);

        const placeholder = document.getElementById('no-tickets-placeholder');
        if (placeholder) placeholder.remove();
    }

    const loadTicket = (ticketId) => {
        currentTicketId = ticketId;
        currentTicketStatus = null;
        renderHeaderActions();
        setStatusNotice('');
        chatContainer.innerHTML = '<p class="text-center text-gray-400 text-xs">Loading history...</p>';
        fetchMessages();
        startPolling();
        try {
            const alpineRoot = document.querySelector('[x-data]');
            if (alpineRoot && alpineRoot.__x) alpineRoot.__x.$data.tab = 'tickets';
        } catch (_) {}
    };
    window.loadTicket = loadTicket;

    const startNewTicket = () => {
        currentTicketId = null;
        currentTicketStatus = null;
        chatInput.placeholder = 'Describe your new issue...';
        chatInput.focus();
        renderMessages([]);
        renderAssignedAgent(null);
        renderHeaderActions();
        setStatusNotice('');
        stopPolling();
        try {
            const alpineRoot = document.querySelector('[x-data]');
            if (alpineRoot && alpineRoot.__x) alpineRoot.__x.$data.tab = 'tickets';
        } catch (_) {}
    };
    window.startNewTicket = startNewTicket;

    if (closeChatBtn) {
        closeChatBtn.addEventListener('click', function () {
            if (!currentTicketId) return;
            if (!confirm('Close this ticket?')) return;

            fetch(resolveTicketUrl(closeUrlTemplate, currentTicketId), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then((res) => {
                    if (!res.ok) throw new Error('Failed to close ticket');
                    return res.json();
                })
                .then((data) => {
                    currentTicketStatus = data.ticket?.status || 'resolved';
                    renderHeaderActions();
                    setStatusNotice(data.message || 'Chat has been closed. You can open a new chat for a new question.');
                    fetchMessages();
                })
                .catch(() => {});
        });
    }

    chatForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const body = chatInput.value.trim();
        if (!body) return;

        chatInput.value = '';
        const shouldForceNew = !currentTicketId;

        fetch(messageStoreUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: JSON.stringify({ body, force_new: shouldForceNew, ticket_id: currentTicketId }),
        })
            .then((res) => res.json())
            .then((data) => {
                if (!currentTicketId) {
                    currentTicketId = data.ticket_id;
                    if (data.ticket) addTicketToSidebar(data.ticket);
                    try {
                        const alpineRoot = document.querySelector('[x-data]');
                        if (alpineRoot && alpineRoot.__x) alpineRoot.__x.$data.tab = 'tickets';
                    } catch (_) {}
                    fetchMessages();
                    startPolling();
                } else {
                    setStatusNotice('');
                    fetchMessages();
                }
            })
            .catch(() => {});
    });

    if (!currentTicketId) {
        renderMessages([]);
        renderAssignedAgent(null);
        renderHeaderActions();
        stopPolling();
    } else {
        renderHeaderActions();
        fetchMessages();
        startPolling();
    }
});
