@extends('layouts.dashboard')
@section('title', 'Chat')
@section('page-title', 'Chat')
@section('page-subtitle', 'Chat with your connections')

@section('styles')
<style>
    .chat-sidebar { max-height: calc(100vh - 200px); overflow-y: auto; }
    .message-list { max-height: calc(100vh - 340px); overflow-y: auto; scroll-behavior: smooth; }
    .message-bubble-mine { background: linear-gradient(135deg, #8d1329, #b5193a); color: white; border-radius: 1rem 1rem 0.25rem 1rem; }
    .message-bubble-other { background: white; color: #2f2f2f; border-radius: 1rem 1rem 1rem 0.25rem; border: 1px solid rgba(200,155,60,0.1); }
    .conv-item { transition: background 0.15s ease; }
    .conv-item:hover { background: #faf7f2; }
    .conv-item.active { background: rgba(141,19,41,0.05); border-left: 3px solid #8d1329; }
</style>
@endsection

@section('content')
<div class="animate-fadeIn h-full">
    @if($conversations->isEmpty())
    <div class="bg-white rounded-2xl border border-gold/10 p-16 text-center">
        <div class="w-16 h-16 mx-auto mb-4 bg-cream rounded-full flex items-center justify-center">
            <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
        </div>
        <h3 class="font-serif text-xl font-bold text-darkgray mb-2">No Conversations Yet</h3>
        <p class="text-gray-500 text-sm mb-4">Accept or receive an interest to start chatting.</p>
        <a href="{{ route('interests.received') }}" class="inline-block bg-maroon text-white px-6 py-2.5 rounded-full text-sm font-semibold hover:bg-gold transition-colors">View Interests</a>
    </div>
    @else
    <div class="bg-white rounded-2xl border border-gold/10 overflow-hidden" style="height: calc(100vh - 200px); min-height: 500px;">
        <div class="flex h-full">
            {{-- Conversation List --}}
            <div class="w-72 flex-shrink-0 border-r border-gold/10 flex flex-col h-full">
                <div class="p-4 border-b border-cream">
                    <h3 class="font-serif font-bold text-darkgray text-sm">Conversations</h3>
                </div>
                <div class="chat-sidebar flex-1">
                    @foreach($conversations as $conv)
                    @php $other = $conv->otherUser(auth()->id()); $unread = $conv->unreadCountFor(auth()->id()); @endphp
                    <a href="{{ route('chat.conversation', $conv->id) }}"
                       data-conv-id="{{ $conv->id }}"
                       class="conv-item flex items-center gap-3 p-4 border-b border-cream {{ isset($conversation) && $conversation->id === $conv->id ? 'active' : '' }}">
                        <div class="relative flex-shrink-0">
                            <img src="{{ $other->photo_url }}" alt="{{ $other->name }}" class="w-10 h-10 rounded-full object-cover border border-gold/20" onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl($other->gender) }}';">
                            <div id="sidebarOnlineDot_{{ $other->id }}" class="sidebar-online-dot {{ $other->isOnline() ? '' : 'hidden' }} absolute bottom-0 right-0 w-3 h-3 bg-green-500 rounded-full border-2 border-white"></div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-center gap-2">
                                <p class="text-sm font-semibold text-darkgray truncate">{{ $other->name }}</p>
                                <span id="unreadBadge_{{ $conv->id }}" class="unread-badge flex-shrink-0 bg-maroon text-white text-xs font-bold px-2 py-0.5 rounded-full min-w-[22px] h-5 inline-flex items-center justify-center shadow-sm {{ $unread > 0 ? '' : 'hidden' }}">{{ $unread }}</span>
                            </div>
                            <div class="flex justify-between items-center mt-0.5">
                                @if($conv->latestMessage)
                                <p class="conv-preview text-xs text-gray-400 truncate flex-1">{{ $conv->latestMessage->body ?? ($conv->latestMessage->attachment ? '📎 Attachment' : 'No messages yet') }}</p>
                                @else
                                <p class="conv-preview text-xs text-gray-400 truncate flex-1">No messages yet</p>
                                @endif
                            </div>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>

            {{-- Message Area --}}
            <div class="flex-1 flex flex-col h-full">
                @if(isset($conversation) && $conversation)
                @php $other = $conversation->otherUser(auth()->id()); @endphp

                {{-- Chat Header --}}
                <div class="flex items-center gap-3 p-4 border-b border-cream bg-white">
                    <img src="{{ $other->photo_url }}" alt="{{ $other->name }}" class="w-10 h-10 rounded-full object-cover border border-gold/20" onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl($other->gender) }}';">
                    <div>
                        <h3 class="font-semibold text-darkgray text-sm">{{ $other->name }}</h3>
                        <p id="otherUserStatusText" class="text-xs {{ $other->isOnline() ? 'text-green-500 font-medium' : 'text-gray-400' }}">
                            {{ $other->isOnline() ? '● Online now' : 'Last seen ' . ($other->last_seen_at ? $other->last_seen_at->diffForHumans() : 'recently') }}
                        </p>
                    </div>
                    <div class="ml-auto flex gap-2">
                        <a href="{{ route('profile.show', $other->public_id ?? $other->id) }}" class="text-sm text-maroon font-semibold hover:text-gold transition-colors">View Profile</a>
                    </div>
                </div>

                {{-- Messages --}}
                <div id="messageList" class="message-list flex-1 p-4 space-y-3 bg-cream/30">
                    @forelse($messages as $msg)
                    @php $isMine = $msg->sender_id === auth()->id(); @endphp
                    <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }} gap-2" data-message-id="{{ $msg->id }}">
                        @if(!$isMine)
                        <img src="{{ $msg->sender->photo_url }}" class="w-7 h-7 rounded-full flex-shrink-0 object-cover border border-gold/20" onerror="this.onerror=null; this.src='{{ \App\Models\User::defaultPhotoUrl($msg->sender->gender) }}';">
                        @endif
                        <div class="max-w-xs lg:max-w-md">
                            @if($msg->body)
                            <div class="{{ $isMine ? 'message-bubble-mine' : 'message-bubble-other' }} px-4 py-2.5 text-sm shadow-sm">{{ $msg->body }}</div>
                            @endif
                            @if($msg->attachment)
                            <div class="{{ $isMine ? 'message-bubble-mine' : 'message-bubble-other' }} p-2 mt-1 shadow-sm">
                                @if($msg->attachment_type === 'image')
                                <img src="{{ $msg->attachment_url }}" class="max-w-xs rounded-lg">
                                @else
                                <a href="{{ $msg->attachment_url }}" target="_blank" class="text-xs underline">📎 View Attachment</a>
                                @endif
                            </div>
                            @endif
                            <p class="text-xs text-gray-400 mt-1 {{ $isMine ? 'text-right flex items-center justify-end gap-1' : 'text-left' }}">
                                <span>{{ $msg->created_at->timezone('Asia/Kolkata')->format('h:i A') }}</span>
                                @if($isMine)
                                <span class="tick-icon inline-flex items-center">
                                    @if($msg->read_at)
                                    <svg class="w-4 h-4 text-sky-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" title="Seen">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2 13l4 4L15 4M8 13l4 4L21 4"/>
                                    </svg>
                                    @else
                                    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" title="Sent">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    @endif
                                </span>
                                @endif
                            </p>
                        </div>
                    </div>
                    @empty
                    <div id="noMessagesPlaceholder" class="flex items-center justify-center h-full py-12">
                        <div class="text-center">
                            <div class="text-4xl mb-2">💬</div>
                            <p class="text-gray-400 text-sm">Start the conversation!</p>
                        </div>
                    </div>
                    @endforelse
                </div>

                {{-- Message Input --}}
                <div class="p-4 border-t border-cream bg-white relative">
                    <form id="chatForm" method="POST" action="{{ route('chat.send', $conversation->id) }}" enctype="multipart/form-data" class="flex gap-2 items-center">
                        @csrf
                        <label for="attachmentInput" class="p-3 text-gray-400 hover:text-maroon cursor-pointer transition-colors rounded-xl hover:bg-cream/50 flex-shrink-0" title="Attach file or image">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                            </svg>
                            <input type="file" id="attachmentInput" name="attachment" class="hidden">
                        </label>
                        <div class="flex-1 relative">
                            <input type="text" id="chatBodyInput" name="body" placeholder="Type a message..." autocomplete="off"
                                   class="w-full px-4 py-3 rounded-xl border border-gold/20 focus:border-maroon focus:outline-none focus:ring-2 focus:ring-maroon/10 text-sm bg-cream/50">
                            <div id="filePreviewBadge" class="hidden absolute left-3 -top-8 bg-maroon text-white text-xs px-2.5 py-1 rounded-md flex items-center gap-1 shadow-md">
                                <span id="fileNameSpan"></span>
                                <button type="button" id="clearFileBtn" class="font-bold text-white hover:text-gold ml-1">&times;</button>
                            </div>
                        </div>
                        <button type="submit" id="sendBtn" class="bg-maroon hover:bg-gold text-white p-3 rounded-xl transition-colors flex-shrink-0 flex items-center justify-center min-w-[44px]">
                            <svg id="sendIcon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                            </svg>
                            <svg id="spinnerIcon" class="hidden animate-spin w-5 h-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </button>
                    </form>
                </div>
                @else
                <div class="flex-1 flex items-center justify-center bg-cream/20">
                    <div class="text-center">
                        <div class="text-5xl mb-4">💬</div>
                        <h3 class="font-serif text-lg font-bold text-darkgray mb-1">Select a Conversation</h3>
                        <p class="text-gray-400 text-sm">Choose a conversation from the left to start chatting</p>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
    const currentUserId = {{ auth()->id() }};
    const conversationId = {{ isset($conversation) && $conversation ? $conversation->id : 'null' }};
    const defaultGroomPhoto = "{{ \App\Models\User::defaultPhotoUrl('male') }}";
    const defaultBridePhoto = "{{ \App\Models\User::defaultPhotoUrl('female') }}";

    const messageList = document.getElementById('messageList');
    const chatForm = document.getElementById('chatForm');
    const chatBodyInput = document.getElementById('chatBodyInput');
    const attachmentInput = document.getElementById('attachmentInput');
    const filePreviewBadge = document.getElementById('filePreviewBadge');
    const fileNameSpan = document.getElementById('fileNameSpan');
    const clearFileBtn = document.getElementById('clearFileBtn');
    const sendBtn = document.getElementById('sendBtn');
    const sendIcon = document.getElementById('sendIcon');
    const spinnerIcon = document.getElementById('spinnerIcon');

    function scrollToBottom() {
        if (messageList) {
            messageList.scrollTop = messageList.scrollHeight;
        }
    }

    // Scroll to bottom on initial load
    scrollToBottom();

    // Attachment Preview
    if (attachmentInput) {
        attachmentInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                fileNameSpan.textContent = '📎 ' + this.files[0].name;
                filePreviewBadge.classList.remove('hidden');
            } else {
                filePreviewBadge.classList.add('hidden');
            }
        });
    }

    if (clearFileBtn) {
        clearFileBtn.addEventListener('click', function() {
            if (attachmentInput) attachmentInput.value = '';
            filePreviewBadge.classList.add('hidden');
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatTime(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return '';
        return d.toLocaleTimeString('en-IN', {
            timeZone: 'Asia/Kolkata',
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });
    }

    function renderMessage(msg) {
        const isMine = (msg.sender_id === currentUserId);
        const div = document.createElement('div');
        div.className = `flex ${isMine ? 'justify-end' : 'justify-start'} gap-2`;
        div.setAttribute('data-message-id', msg.id);

        const fallbackPhoto = (msg.sender && (msg.sender.gender === 'male' || msg.sender.gender === 'man'))
            ? defaultGroomPhoto
            : defaultBridePhoto;
        const photoUrl = (msg.sender && msg.sender.photo_url) ? msg.sender.photo_url : fallbackPhoto;

        let html = '';
        if (!isMine) {
            html += `<img src="${photoUrl}" class="w-7 h-7 rounded-full flex-shrink-0 object-cover border border-gold/20" onerror="this.onerror=null; this.src='${fallbackPhoto}';">`;
        }

        html += `<div class="max-w-xs lg:max-w-md">`;
        if (msg.body) {
            html += `<div class="${isMine ? 'message-bubble-mine' : 'message-bubble-other'} px-4 py-2.5 text-sm shadow-sm">${escapeHtml(msg.body)}</div>`;
        }
        const attUrl = msg.attachment_url || (msg.attachment ? ('/storage/' + msg.attachment) : null);
        if (attUrl) {
            html += `<div class="${isMine ? 'message-bubble-mine' : 'message-bubble-other'} p-2 mt-1 shadow-sm">`;
            if (msg.attachment_type === 'image') {
                html += `<img src="${attUrl}" class="max-w-xs rounded-lg">`;
            } else {
                html += `<a href="${attUrl}" target="_blank" class="text-xs underline">📎 View Attachment</a>`;
            }
            html += `</div>`;
        }
        const timeFormatted = formatTime(msg.created_at);

        // Ticks for user's own sent messages
        let tickHtml = '';
        if (isMine) {
            const isRead = !!msg.read_at || !!msg.is_read;
            tickHtml = `<span class="tick-icon inline-flex items-center">
                ${isRead
                    ? `<svg class="w-4 h-4 text-sky-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" title="Seen"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2 13l4 4L15 4M8 13l4 4L21 4"/></svg>`
                    : `<svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" title="Sent"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>`}
            </span>`;
        }

        html += `<p class="text-xs text-gray-400 mt-1 ${isMine ? 'text-right flex items-center justify-end gap-1' : 'text-left'}">
            <span>${timeFormatted}</span>
            ${tickHtml}
        </p>`;
        html += `</div>`;

        div.innerHTML = html;
        return div;
    }

    function appendMessage(msg) {
        if (!messageList) return;
        const placeholder = document.getElementById('noMessagesPlaceholder');
        if (placeholder) {
            placeholder.remove();
        }
        if (!document.querySelector(`[data-message-id="${msg.id}"]`)) {
            const msgEl = renderMessage(msg);
            messageList.appendChild(msgEl);
        }
    }

    function updateSidebarPreview(convId, text) {
        const item = document.querySelector(`[data-conv-id="${convId}"] .conv-preview`);
        if (item) {
            item.textContent = text;
        }
    }

    // Handle AJAX Message Submission
    if (chatForm && conversationId) {
        chatForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const bodyVal = chatBodyInput ? chatBodyInput.value.trim() : '';
            const hasFile = attachmentInput && attachmentInput.files && attachmentInput.files.length > 0;

            if (!bodyVal && !hasFile) return;

            const formData = new FormData(chatForm);

            // Toggle Loading State
            sendBtn.disabled = true;
            sendIcon.classList.add('hidden');
            spinnerIcon.classList.remove('hidden');

            try {
                const response = await fetch(chatForm.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: formData
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    if (chatBodyInput) chatBodyInput.value = '';
                    if (attachmentInput) attachmentInput.value = '';
                    if (filePreviewBadge) filePreviewBadge.classList.add('hidden');

                    appendMessage(data.message);
                    scrollToBottom();
                    updateSidebarPreview(conversationId, data.message.body || '📎 Attachment');
                } else {
                    alert(data.message || 'Error sending message.');
                }
            } catch (err) {
                console.error('Failed to send message:', err);
            } finally {
                sendBtn.disabled = false;
                sendIcon.classList.remove('hidden');
                spinnerIcon.classList.add('hidden');
                if (chatBodyInput) chatBodyInput.focus();
            }
        });
    }

    // Real-Time Polling for New Messages and Read Ticks
    let isPolling = false;
    async function fetchNewMessages() {
        if (!conversationId || isPolling) return;
        isPolling = true;

        try {
            const response = await fetch(`/chat/${conversationId}/messages`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                }
            });

            if (response.ok) {
                const data = await response.json();

                // Live Update Online Status Header & Sidebar
                if (data.other_user) {
                    const statusTextEl = document.getElementById('otherUserStatusText');
                    if (statusTextEl) {
                        if (data.other_user.is_online) {
                            statusTextEl.textContent = '● Online now';
                            statusTextEl.className = 'text-xs text-green-500 font-medium';
                        } else {
                            statusTextEl.textContent = data.other_user.last_seen || 'Offline';
                            statusTextEl.className = 'text-xs text-gray-400';
                        }
                    }
                    const sidebarDot = document.getElementById(`sidebarOnlineDot_${data.other_user.id}`);
                    if (sidebarDot) {
                        if (data.other_user.is_online) {
                            sidebarDot.classList.remove('hidden');
                        } else {
                            sidebarDot.classList.add('hidden');
                        }
                    }
                }

                // Live Update Unread Badges & Previews across all conversations
                if (data.conversations && Array.isArray(data.conversations)) {
                    data.conversations.forEach(c => {
                        const badgeEl = document.getElementById(`unreadBadge_${c.id}`);
                        if (badgeEl) {
                            if (c.unread > 0) {
                                badgeEl.textContent = c.unread;
                                badgeEl.classList.remove('hidden');
                            } else {
                                badgeEl.classList.add('hidden');
                            }
                        }
                        if (typeof c.other_id !== 'undefined') {
                            const sidebarDot = document.getElementById(`sidebarOnlineDot_${c.other_id}`);
                            if (sidebarDot) {
                                if (c.is_online) {
                                    sidebarDot.classList.remove('hidden');
                                } else {
                                    sidebarDot.classList.add('hidden');
                                }
                            }
                        }
                        updateSidebarPreview(c.id, c.latest_message);
                    });
                }

                // Live Update Sidebar Main Messages Menu Item Badge
                if (typeof data.unread_total !== 'undefined') {
                    const mainNavBadge = document.getElementById('sidebarChatUnreadBadge');
                    if (mainNavBadge) {
                        if (data.unread_total > 0) {
                            mainNavBadge.textContent = data.unread_total;
                            mainNavBadge.classList.remove('hidden');
                        } else {
                            mainNavBadge.classList.add('hidden');
                        }
                    }
                }

                if (data.messages && Array.isArray(data.messages)) {
                    let hasNew = false;
                    let lastMsg = null;

                    // Check if scroll is near bottom before appending
                    const isNearBottom = messageList
                        ? (messageList.scrollHeight - messageList.scrollTop - messageList.clientHeight < 120)
                        : true;

                    data.messages.forEach(msg => {
                        const existingEl = document.querySelector(`[data-message-id="${msg.id}"]`);
                        if (!existingEl) {
                            appendMessage(msg);
                            hasNew = true;
                            lastMsg = msg;
                        } else {
                            // Real-time tick update when other user reads message
                            if (msg.sender_id === currentUserId) {
                                const tickContainer = existingEl.querySelector('.tick-icon');
                                const isRead = !!msg.read_at || !!msg.is_read;
                                if (tickContainer) {
                                    tickContainer.innerHTML = isRead
                                        ? `<svg class="w-4 h-4 text-sky-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" title="Seen"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2 13l4 4L15 4M8 13l4 4L21 4"/></svg>`
                                        : `<svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" title="Sent"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>`;
                                }
                            }
                        }
                    });

                    if (hasNew) {
                        if (isNearBottom) scrollToBottom();
                        if (lastMsg) {
                            updateSidebarPreview(conversationId, lastMsg.body || '📎 Attachment');
                        }
                    }
                }
            }
        } catch (err) {
            console.error('Polling error:', err);
        } finally {
            isPolling = false;
        }
    }

    if (conversationId) {
        // Poll every 2.5 seconds for instant real-time updates & tick changes
        setInterval(fetchNewMessages, 2500);
    }
</script>
@endsection
