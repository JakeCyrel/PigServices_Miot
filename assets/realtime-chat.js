const realtimeChat = document.getElementById('realtime-chat');

if (realtimeChat && window.Pusher) {
    const messageList = document.querySelector('.message-list');
    const currentUserId = Number(realtimeChat.dataset.currentUserId);
    const status = document.getElementById('realtime-status');
    const pusher = new Pusher(realtimeChat.dataset.key, {
        cluster: realtimeChat.dataset.cluster,
        channelAuthorization: {
            endpoint: realtimeChat.dataset.authEndpoint,
            transport: 'ajax',
        },
    });

    const addMessage = (message) => {
        const messageId = Number(message.id);
        if (!Number.isInteger(messageId) || messageId < 1 || messageList.querySelector(`[data-message-id="${messageId}"]`)) {
            return;
        }

        const wasAtBottom = messageList.scrollHeight - messageList.scrollTop - messageList.clientHeight < 120;
        messageList.querySelector('.empty-state')?.remove();

        const article = document.createElement('article');
        article.className = `message-bubble ${Number(message.sender_id) === currentUserId ? 'mine' : 'theirs'}`;
        article.dataset.messageId = String(messageId);

        const author = document.createElement('div');
        author.className = 'message-author';
        author.textContent = Number(message.sender_id) === currentUserId ? 'You' : message.sender_name;

        const content = document.createElement('p');
        content.textContent = message.message;

        const footer = document.createElement('div');
        footer.className = 'message-footer';

        const time = document.createElement('time');
        time.textContent = message.display_time;

        const reply = document.createElement('button');
        reply.className = 'reply-button';
        reply.type = 'button';
        reply.dataset.replyAuthor = message.sender_name;
        reply.dataset.replyText = message.message;
        reply.textContent = 'Reply';

        footer.append(time, reply);
        article.append(author, content, footer);

        const followingMessage = Array.from(messageList.querySelectorAll('[data-message-id]'))
            .find((item) => Number(item.dataset.messageId) > messageId);
        messageList.insertBefore(article, followingMessage || null);

        if (wasAtBottom) {
            messageList.scrollTop = messageList.scrollHeight;
        }

        if (Number(message.sender_id) !== currentUserId) {
            fetch(realtimeChat.dataset.updatesUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body: new URLSearchParams({
                    action: 'mark_read',
                    csrf_token: realtimeChat.dataset.csrfToken,
                }),
                credentials: 'same-origin',
            }).catch((error) => console.error('Unable to mark the live message as read.', error));
        }
    };

    const syncMessages = async () => {
        const messageIds = Array.from(messageList.querySelectorAll('[data-message-id]'))
            .map((item) => Number(item.dataset.messageId));
        const afterId = messageIds.reduce((latest, messageId) => Math.max(latest, messageId), 0);
        const updatesUrl = new URL(realtimeChat.dataset.updatesUrl, window.location.href);
        updatesUrl.searchParams.set('updates', '1');
        updatesUrl.searchParams.set('after_id', String(afterId));

        try {
            const response = await fetch(updatesUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) {
                throw new Error(`Message sync failed (${response.status}).`);
            }

            const result = await response.json();
            result.messages.forEach(addMessage);
            if (result.messages.length === 100) {
                await syncMessages();
            } else {
                messageList.scrollTop = messageList.scrollHeight;
            }
        } catch (error) {
            console.error('Unable to sync recent messages.', error);
        }
    };

    pusher.connection.bind('state_change', ({ current }) => {
        status.textContent = current === 'connected'
            ? 'Live'
            : current === 'connecting' || current === 'initialized'
                ? 'Connecting to live chat…'
                : 'Reconnecting…';
        status.classList.toggle('is-connected', current === 'connected');
    });

    const channel = pusher.subscribe(realtimeChat.dataset.channel);
    channel.bind('new-message', addMessage);
    channel.bind('pusher:subscription_succeeded', syncMessages);
    channel.bind('pusher:subscription_error', () => {
        status.textContent = 'Live chat unavailable';
        status.classList.remove('is-connected');
    });
} else if (realtimeChat) {
    document.getElementById('realtime-status').textContent = 'Live chat unavailable';
}
