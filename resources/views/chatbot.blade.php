<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Trợ lý ảo AI - {{ config('app.name', 'TIỂU ĐỘI 2P') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background: #f2f4f7; margin: 0; }
        .chat { max-width: 560px; height: 88vh; margin: 24px auto; background: #fff;
                border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,.08);
                display: flex; flex-direction: column; overflow: hidden; border: 1px solid #e2e8f0; }
        .chat-header { padding: 14px 18px; background: #4f46e5; color: #fff;
                       display: flex; justify-content: space-between; align-items: center; }
        .chat-header strong { font-size: 16px; letter-spacing: 0.3px; }
        .chat-header button { background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.4); color: #fff;
                              border-radius: 8px; padding: 6px 12px; cursor: pointer; font-size: 12px; font-weight: 600; transition: background .2s; }
        .chat-header button:hover { background: rgba(255,255,255,0.25); }
        #messages { flex: 1; overflow-y: auto; padding: 16px; scroll-behavior: smooth; }
        .msg { max-width: 88%; padding: 12px 15px; border-radius: 14px; margin-bottom: 12px;
               line-height: 1.55; word-wrap: break-word; font-size: 13.5px; }
        .user { background: #4f46e5; color: #fff; margin-left: auto; border-bottom-right-radius: 2px; white-space: pre-wrap; }
        .bot  { background: #f8fafc; color: #0f172a; border-bottom-left-radius: 2px; border: 1px solid #e2e8f0; }
        .bot strong { font-weight: 700; color: #0f172a; }
        .bot ul { list-style-type: disc; padding-left: 18px; margin: 4px 0; }
        .guest-warning { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; font-weight: bold; margin: 8px auto; text-align: center; }
        .guest-bar { background: #fef2f2; border-top: 1px solid #fecaca; color: #dc2626; padding: 8px 14px; font-size: 12px; font-weight: 600; display: flex; justify-content: space-between; align-items: center; }
        .guest-bar a { color: #fff; background: #dc2626; padding: 4px 10px; border-radius: 6px; text-decoration: none; font-size: 11px; font-weight: bold; }
        .chat-input { display: flex; gap: 8px; padding: 12px 14px; border-top: 1px solid #e5e7eb; background: #fff; }
        .chat-input input { flex: 1; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 10px; outline: none; font-size: 13.5px; }
        .chat-input input:focus { border-color: #4f46e5; }
        .chat-input button { padding: 10px 18px; background: #4f46e5; color: #fff;
                             border: none; border-radius: 10px; cursor: pointer; font-weight: 600; font-size: 13.5px; transition: opacity .2s; }
        .chat-input button:disabled { background: #a5b4fc; cursor: not-allowed; }
    </style>
</head>
<body>

<div class="chat">
    <div class="chat-header">
        <div class="flex items-center gap-2.5">
            <img src="{{ asset('images/ai-logo.jpg') }}" alt="Tiểu Đội 2P AI" class="w-8 h-8 rounded-lg object-cover bg-white border border-white/30">
            <strong>Trợ lý ảo Tiểu Đội 2P</strong>
        </div>
        <button type="button" id="reset">Cuộc trò chuyện mới</button>
    </div>
    
    <div id="messages">
        <div class="msg bot">Xin chào! Tôi là Trợ lý ảo thư viện. Tôi có thể giúp gì cho bạn hôm nay?</div>
    </div>

    @guest
        <div class="guest-bar">
            <span>⚠️ Bạn chỉ có thể sài khi đăng nhập</span>
            <a href="{{ route('login') }}">Đăng nhập</a>
        </div>
    @endguest

    <form id="chat-form" class="chat-input">
        <input id="input" 
               type="text" 
               @auth
                   placeholder="Nhập câu hỏi về sách, tác giả hoặc cảm xúc..." 
               @else
                   placeholder="Đăng nhập để trò chuyện..." 
               @endauth
               maxlength="1000" 
               autocomplete="off">
        <button id="send" type="submit">Gửi</button>
    </form>
</div>

<!-- CỬA SỔ NHỎ XEM NHANH KHI RÊ CHUỘT VÀO ẢNH SÁCH -->
<div id="standalone-hover-preview" 
     class="fixed hidden z-[999999] w-72 sm:w-80 bg-white/98 backdrop-blur-md border border-indigo-200/90 rounded-2xl shadow-2xl p-3.5 pointer-events-none transition-all duration-150 transform scale-95 opacity-0 text-slate-700">
    <div class="flex gap-3 items-start">
        <div class="w-16 h-24 rounded-lg border border-slate-200 overflow-hidden bg-slate-100 shrink-0 shadow-sm flex items-center justify-center">
            <img id="standalone-preview-cover" src="" alt="" class="w-full h-full object-cover">
        </div>
        <div class="min-w-0 flex-1">
            <span id="standalone-preview-category" class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100 mb-1">
                Thể loại
            </span>
            <h4 id="standalone-preview-title" class="font-bold text-xs text-slate-900 leading-snug line-clamp-2">
                Tên sách
            </h4>
            <div id="standalone-preview-author" class="text-[11px] text-slate-600 mt-1 font-medium truncate">
                ✍️ Tác giả: ...
            </div>
            <div id="standalone-preview-publisher" class="text-[10px] text-slate-500 mt-0.5 truncate">
                🏢 NXB: ...
            </div>
            <div id="standalone-preview-year" class="text-[10px] text-slate-500 truncate">
                📅 Năm XB: ...
            </div>
        </div>
    </div>
    <div class="mt-2.5 pt-2 border-t border-slate-100 space-y-1.5">
        <div class="flex items-center justify-between text-[11px]">
            <span class="text-slate-500 font-medium">Tình trạng lưu kho:</span>
            <span id="standalone-preview-stock" class="font-bold text-emerald-600">Còn ... cuốn</span>
        </div>
        <div class="text-[10.5px] text-slate-600 leading-relaxed bg-slate-50 p-2 rounded-lg border border-slate-100">
            <span class="font-bold text-slate-700 block mb-0.5">📖 Thông tin & Tóm tắt sách:</span>
            <p id="standalone-preview-desc" class="line-clamp-4 text-slate-600 m-0">...</p>
        </div>
    </div>
</div>

<script>
    const box   = document.getElementById('messages');
    const input = document.getElementById('input');
    const btn   = document.getElementById('send');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const isLoggedIn = {{ auth()->check() ? 'true' : 'false' }};
    const AUTH_REQUIRED_MSG = 'Bạn chỉ có thể sài khi đăng nhập';
    const SESSION_STORAGE_KEY = 'cyber_oracle_standalone_history';
    const MAX_USER_QUESTIONS = 25;

    sessionStorage.removeItem(SESSION_STORAGE_KEY);
    let conversationHistory = [];

    function resetSessionHistory() {
        conversationHistory = [];
        sessionStorage.removeItem(SESSION_STORAGE_KEY);
    }

    function pushToHistory(role, content, books = []) {
        if (role === 'user') {
            const userCount = conversationHistory.filter(item => item.role === 'user').length;
            if (userCount >= MAX_USER_QUESTIONS) {
                // Tự động xóa 4 mục cũ nhất (2 cặp hỏi-đáp) để giữ bộ nhớ gọn nhẹ
                conversationHistory.splice(0, 4);
            }
        }

        const entry = { role, content };
        if (Array.isArray(books) && books.length > 0) {
            entry.books = books.map(b => ({
                id: b.id,
                title: b.title,
                author: b.author,
                available_copies: b.available_copies ?? 0,
                stock_status: b.stock_status || '',
                stock_display: b.stock_display || ''
            }));
        }

        conversationHistory.push(entry);
        try {
            sessionStorage.setItem(SESSION_STORAGE_KEY, JSON.stringify(conversationHistory));
        } catch (e) {
            // Bỏ qua nếu trình duyệt chặn sessionStorage
        }
    }

    window.addEventListener('beforeunload', resetSessionHistory);
    window.addEventListener('pagehide', resetSessionHistory);

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatMarkdown(text) {
        let html = escapeHtml(text);
        html = html.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/\*([^*]+)\*/g, '<em>$1</em>');
        html = html.replace(/`([^`]+)`/g, '<code class="bg-slate-100 px-1 py-0.5 rounded text-indigo-700 text-xs">$1</code>');
        html = html.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" class="text-indigo-600 font-semibold underline">$1</a>');
        html = html.replace(/^[\-\*]\s+(.+)$/gm, '<li>$1</li>');
        html = html.replace(/(<li>.*<\/li>)/gs, '<ul>$1</ul>');
        html = html.replace(/\n/g, '<br>');
        return html;
    }

    function attachBookHoverPreview(rootEl) {
        const previewEl = document.getElementById('standalone-hover-preview');
        if (!previewEl) return;

        const triggers = rootEl.querySelectorAll('.book-hover-trigger');
        triggers.forEach(trigger => {
            trigger.addEventListener('mouseenter', () => {
                const title = trigger.getAttribute('data-title') || '';
                const author = trigger.getAttribute('data-author') || 'Chưa cập nhật';
                const cover = trigger.getAttribute('data-cover') || '';
                const category = trigger.getAttribute('data-category') || 'Tổng hợp';
                const publisher = trigger.getAttribute('data-publisher') || 'NXB Thư viện';
                const year = trigger.getAttribute('data-year') || 'Đang cập nhật';
                const copies = parseInt(trigger.getAttribute('data-copies') || '0', 10);
                const desc = trigger.getAttribute('data-desc') || 'Chưa có thông tin giới thiệu chi tiết.';

                const coverImg = document.getElementById('standalone-preview-cover');
                if (cover) {
                    coverImg.src = cover;
                    coverImg.style.display = 'block';
                } else {
                    coverImg.style.display = 'none';
                }

                document.getElementById('standalone-preview-title').textContent = title;
                document.getElementById('standalone-preview-author').textContent = '✍️ Tác giả: ' + author;
                document.getElementById('standalone-preview-category').textContent = category;
                document.getElementById('standalone-preview-publisher').textContent = '🏢 NXB: ' + publisher;
                document.getElementById('standalone-preview-year').textContent = '📅 Năm XB: ' + year;
                document.getElementById('standalone-preview-stock').innerHTML = copies > 0
                    ? `<span class="text-emerald-600 font-bold">Còn ${copies} cuốn khả dụng</span>`
                    : `<span class="text-rose-600 font-bold">Tạm hết trong kho</span>`;
                document.getElementById('standalone-preview-desc').textContent = desc;

                const rect = trigger.getBoundingClientRect();
                const previewWidth = 315;
                const previewHeight = 270;

                let left = rect.right + 14;
                if (left + previewWidth > window.innerWidth - 10) {
                    left = rect.left - previewWidth - 14;
                    if (left < 10) {
                        left = Math.max(10, (window.innerWidth - previewWidth) / 2);
                    }
                }

                let top = rect.top - 20;
                if (top + previewHeight > window.innerHeight - 10) {
                    top = window.innerHeight - previewHeight - 10;
                }
                if (top < 10) {
                    top = 10;
                }

                previewEl.style.left = `${left}px`;
                previewEl.style.top = `${top}px`;
                previewEl.classList.remove('hidden');
                requestAnimationFrame(() => {
                    previewEl.classList.remove('scale-95', 'opacity-0');
                    previewEl.classList.add('scale-100', 'opacity-100');
                });
            });

            trigger.addEventListener('mouseleave', () => {
                previewEl.classList.add('scale-95', 'opacity-0');
                previewEl.classList.remove('scale-100', 'opacity-100');
                setTimeout(() => {
                    if (previewEl.classList.contains('opacity-0')) {
                        previewEl.classList.add('hidden');
                    }
                }, 150);
            });
        });
    }

    function showGuestNotice() {
        const div = document.createElement('div');
        div.className = 'msg guest-warning';
        div.textContent = AUTH_REQUIRED_MSG;
        box.appendChild(div);
        box.scrollTop = box.scrollHeight;
        if (typeof alert === 'function') {
            alert(AUTH_REQUIRED_MSG);
        }
    }

    if (!isLoggedIn) {
        input.addEventListener('focus', () => {
            input.blur();
            showGuestNotice();
        });
        input.addEventListener('keydown', (e) => {
            e.preventDefault();
            input.blur();
            showGuestNotice();
        });
    }

    // Thêm một tin nhắn vào khung chat
    function addMsg(text, who) {
        const div = document.createElement('div');
        div.className = 'msg ' + who;
        div.textContent = text;
        box.appendChild(div);
        box.scrollTop = box.scrollHeight;
        return div;
    }

    function renderBotResponse(targetDiv, rawText, suggestedBooks = []) {
        let booksHtml = '';
        if (Array.isArray(suggestedBooks) && suggestedBooks.length > 0) {
            booksHtml = `
                <div class="mt-3 pt-3 border-t border-slate-200/80 space-y-2">
                    <div class="text-[11px] font-bold text-indigo-700 uppercase tracking-wider flex items-center gap-1">
                        <span>📚 Sách gợi ý (Rê chuột vào ảnh để xem chi tiết):</span>
                    </div>
                    <div class="grid grid-cols-1 gap-2">
                        ${suggestedBooks.map(b => `
                            <div class="p-2.5 rounded-xl bg-white border border-slate-200/80 hover:border-indigo-300 transition flex items-center justify-between gap-3 shadow-2xs">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="relative shrink-0 cursor-pointer book-hover-trigger"
                                         data-title="${escapeHtml(b.title)}"
                                         data-author="${escapeHtml(b.author || 'Chưa rõ')}"
                                         data-cover="${escapeHtml(b.cover_url || '')}"
                                         data-category="${escapeHtml(b.category || 'Tổng hợp')}"
                                         data-publisher="${escapeHtml(b.publisher || 'NXB Thư viện')}"
                                         data-year="${escapeHtml(b.publish_year || 'Đang cập nhật')}"
                                         data-copies="${b.available_copies ?? 0}"
                                         data-desc="${escapeHtml(b.description || 'Chưa có thông tin giới thiệu chi tiết.')}">
                                        <div class="w-11 h-14 rounded-md border border-slate-200 overflow-hidden bg-slate-100 flex items-center justify-center transition-transform hover:scale-105 hover:shadow-md">
                                            ${b.cover_url ? `<img src="${b.cover_url}" alt="${escapeHtml(b.title)}" class="w-full h-full object-cover">` : `<span class="text-[9px] font-bold text-slate-400">SÁCH</span>`}
                                        </div>
                                        <span class="absolute -bottom-1 -right-1 w-3.5 h-3.5 rounded-full bg-indigo-600 text-white flex items-center justify-center text-[8px] shadow-xs" title="Rê chuột xem thông tin nhanh">🔍</span>
                                    </div>
                                    <div class="min-w-0 leading-tight">
                                        <a href="${b.detail_url || ('/books/' + b.id)}" class="font-bold text-xs text-slate-900 hover:text-indigo-600 transition truncate block" title="${escapeHtml(b.title)}">${escapeHtml(b.title)}</a>
                                        <div class="text-[10.5px] text-slate-500 truncate mt-0.5 font-medium">✍️ Tác giả: ${escapeHtml(b.author || 'Chưa rõ')}</div>
                                        <div class="text-[10px] text-indigo-600 font-semibold mt-0.5 truncate">📂 ${escapeHtml(b.category || 'Tổng hợp')} ${b.publish_year ? '• ' + b.publish_year : ''}</div>
                                    </div>
                                </div>
                                <a href="${b.detail_url || ('/books/' + b.id)}" 
                                   class="shrink-0 px-2.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-[11px] rounded-lg shadow-2xs transition flex items-center gap-1 cursor-pointer no-underline"
                                   title="Chuyển đến trang chi tiết sách để thuê sách">
                                    <span>Thuê sách</span>
                                </a>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        }
        targetDiv.innerHTML = formatMarkdown(rawText) + booksHtml;
        attachBookHoverPreview(targetDiv);
        box.scrollTop = box.scrollHeight;
    }

    // Gửi POST kèm CSRF token, nhận JSON
    async function postJson(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify(body)
        });
        const data = await res.json().catch(() => ({}));
        return { status: res.status, data };
    }

    document.getElementById('chat-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!isLoggedIn) {
            showGuestNotice();
            return;
        }

        const text = input.value.trim();
        if (!text) return;

        addMsg(text, 'user');
        input.value = '';
        btn.disabled = true;
        const waiting = addMsg('Đang trả lời...', 'bot');
        const historyPayload = conversationHistory.slice(-12);

        try {
            const { status, data } = await postJson('{{ route('chatbot.send') }}', {
                message: text,
                history: historyPayload
            });
            if (status === 401) {
                waiting.textContent = data.reply || AUTH_REQUIRED_MSG;
                waiting.className = 'msg guest-warning';
            } else if (status === 429) {
                waiting.textContent = 'Bạn gửi hơi nhanh, đợi một chút rồi hỏi tiếp nhé.';
            } else if (status === 419) {
                waiting.textContent = 'Phiên làm việc đã hết hạn, bạn tải lại trang nhé.';
            } else {
                const replyText = data.reply || data.message || 'Có lỗi xảy ra, bạn thử lại nhé.';
                const suggestedBooks = data.suggested_books || [];
                pushToHistory('user', text);
                pushToHistory('assistant', replyText, suggestedBooks);
                renderBotResponse(waiting, replyText, suggestedBooks);
            }
        } catch (err) {
            waiting.textContent = 'Không kết nối được máy chủ.';
        } finally {
            btn.disabled = false;
            input.focus();
        }
    });

    document.getElementById('reset').addEventListener('click', async () => {
        if (!isLoggedIn) {
            showGuestNotice();
            return;
        }
        await postJson('{{ route('chatbot.reset') }}', {});
        resetSessionHistory();
        box.innerHTML = '';
        addMsg('Xin chào! Tôi là Trợ lý ảo thư viện. Tôi có thể giúp gì cho bạn hôm nay?', 'bot');
    });
</script>
</body>
</html>

