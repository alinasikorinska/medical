document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('admin-messages-root');
    if (!root) return;

    const activeTicketId = Number(root.dataset.activeTicketId || 0);
    if (!activeTicketId) return;

    const authId = Number(root.dataset.authId || 0);
    const threadUrlTemplate = root.dataset.ticketThreadUrlTemplate || '';
    const assignUrlTemplate = root.dataset.ticketAssignUrlTemplate || '';
    const unassignUrlTemplate = root.dataset.ticketUnassignUrlTemplate || '';

    const container = document.getElementById('admin-chat-messages');
    const replyForm = document.getElementById('admin-reply-form');
    const replyBody = document.getElementById('admin-reply-body');
    const replySubmit = document.getElementById('admin-reply-submit');
    const closeForm = document.getElementById('admin-close-form');
    const closeButton = document.getElementById('admin-close-button');
    const assignForm = document.getElementById('admin-assign-form');
    const assignButton = document.getElementById('admin-assign-button');
    const unassignForm = document.getElementById('admin-unassign-form');
    const unassignButton = document.getElementById('admin-unassign-button');
    const statusBadge = document.getElementById('admin-ticket-status-badge');
    const statusNotice = document.getElementById('admin-chat-status-notice');
    let currentStatus = root.dataset.activeStatus || null;
    let currentAdminId = null;

    if (!container) return;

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

    function renderMessages(messages) {
        if (!Array.isArray(messages) || messages.length === 0) {
            container.innerHTML = '<p class="text-sm text-gray-500">No messages yet in this ticket.</p>';
            return;
        }

        let html = '';
        messages.forEach((message) => {
            const isMe = Number(message.sender_id) === authId;
            const senderName = message.sender ? `${message.sender.name || ''} ${message.sender.surname || ''}`.trim() : 'User';
            const createdAt = message.created_at ? new Date(message.created_at).toLocaleString() : '';
            html += `
                <div class="flex ${isMe ? 'justify-end' : 'justify-start'}">
                    <div class="max-w-[80%] rounded-2xl px-4 py-3 text-sm shadow-sm ${isMe ? 'bg-blue-600 text-white' : 'bg-white text-gray-800 border border-gray-100'}">
                        <p class="text-[10px] mb-1 ${isMe ? 'text-blue-100' : 'text-gray-400'}">
                            ${escapeHtml(senderName)} • ${escapeHtml(createdAt)}
                        </p>
                        <p>${escapeHtml(message.body || '')}</p>
                    </div>
                </div>
            `;
        });
        container.innerHTML = html;
        container.scrollTop = container.scrollHeight;
    }

    function setStatusNotice(text) {
        if (!statusNotice) return;
        if (!text) {
            statusNotice.classList.add('hidden');
            statusNotice.textContent = '';
            return;
        }
        statusNotice.textContent = text;
        statusNotice.classList.remove('hidden');
    }

    function renderStatusControls(status) {
        currentStatus = status || null;
        if (statusBadge) {
            statusBadge.textContent = currentStatus || '';
            statusBadge.className = `text-[10px] px-2 py-1 rounded-full uppercase font-bold ${
                currentStatus === 'resolved'
                    ? 'bg-gray-100 text-gray-500'
                    : (currentStatus === 'ongoing' ? 'bg-yellow-50 text-yellow-700' : 'bg-green-50 text-green-700')
            }`;
        }
        if (closeForm) {
            closeForm.classList.toggle('hidden', currentStatus === 'resolved');
        }
        if (currentStatus === 'resolved') {
            setStatusNotice('Chat has been closed. You can open a new chat for a new question.');
        } else {
            setStatusNotice('');
        }
    }

    function renderAssignControls(adminId) {
        currentAdminId = adminId ? Number(adminId) : null;
        const isMine = !!currentAdminId && currentAdminId === authId;
        if (assignForm) {
            // Show assign button for anyone except current assignee.
            assignForm.classList.toggle('hidden', isMine);
        }
        if (unassignForm) {
            // Show unassign button only for current assignee.
            unassignForm.classList.toggle('hidden', !isMine);
        }
    }

    function fetchThread() {
        fetch(resolveTicketUrl(threadUrlTemplate, activeTicketId), { cache: 'no-cache' })
            .then((res) => res.json())
            .then((data) => {
                renderMessages(data.messages || []);
                renderStatusControls(data.ticket?.status || null);
                renderAssignControls(data.ticket?.admin_id || null);
            })
            .catch(() => {});
    }

    if (replyForm) {
        replyForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const body = (replyBody?.value || '').trim();
            if (!body) return;

            if (replySubmit) {
                replySubmit.disabled = true;
                replySubmit.textContent = 'Sending...';
            }

            fetch(replyForm.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
                body: new FormData(replyForm),
            })
                .then((res) => {
                    if (!res.ok) throw new Error('Failed to send message');
                    return res.json();
                })
                .then(() => {
                    if (replyBody) replyBody.value = '';
                    setStatusNotice('');
                    fetchThread();
                })
                .catch(() => {})
                .finally(() => {
                    if (replySubmit) {
                        replySubmit.disabled = false;
                        replySubmit.textContent = 'Send Reply';
                    }
                });
        });
    }

    if (assignForm) {
        assignForm.addEventListener('submit', function (e) {
            e.preventDefault();

            if (assignButton) {
                assignButton.disabled = true;
                assignButton.textContent = 'Assigning...';
            }

            fetch(resolveTicketUrl(assignUrlTemplate, activeTicketId), {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
                body: new FormData(assignForm),
            })
                .then((res) => {
                    if (!res.ok) throw new Error('Failed to assign ticket');
                    return res.json().catch(() => ({}));
                })
                .then(() => {
                    renderAssignControls(authId);
                    fetchThread();
                })
                .catch(() => {})
                .finally(() => {
                    if (assignButton) {
                        assignButton.disabled = false;
                        assignButton.textContent = 'Assign to me';
                    }
                });
        });
    }

    if (unassignForm) {
        unassignForm.addEventListener('submit', function (e) {
            e.preventDefault();

            if (unassignButton) {
                unassignButton.disabled = true;
                unassignButton.textContent = 'Unassigning...';
            }

            fetch(resolveTicketUrl(unassignUrlTemplate, activeTicketId), {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
                body: new FormData(unassignForm),
            })
                .then((res) => {
                    if (!res.ok) throw new Error('Failed to unassign ticket');
                    return res.json().catch(() => ({}));
                })
                .then(() => {
                    renderAssignControls(null);
                    fetchThread();
                })
                .catch(() => {})
                .finally(() => {
                    if (unassignButton) {
                        unassignButton.disabled = false;
                        unassignButton.textContent = 'Unassign';
                    }
                });
        });
    }

    if (closeForm) {
        closeForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!confirm('Close this ticket?')) return;

            if (closeButton) {
                closeButton.disabled = true;
                closeButton.textContent = 'Closing...';
            }

            fetch(closeForm.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
                body: new FormData(closeForm),
            })
                .then((res) => {
                    if (!res.ok) throw new Error('Failed to close ticket');
                    return res.json();
                })
                .then((data) => {
                    renderStatusControls(data.ticket?.status || 'resolved');
                    setStatusNotice(data.message || 'Chat has been closed. You can open a new chat for a new question.');
                })
                .catch(() => {})
                .finally(() => {
                    if (closeButton) {
                        closeButton.disabled = false;
                        closeButton.textContent = 'Close Chat';
                    }
                });
        });
    }

    renderStatusControls(currentStatus);
    renderAssignControls(null);
    fetchThread();
    setInterval(fetchThread, 4000);
});
