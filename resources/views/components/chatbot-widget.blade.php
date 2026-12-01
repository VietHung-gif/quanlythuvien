<!-- WIDGET CHATBOT AI (TIỂU ĐỘI 2P - MODERN MINIMALIST LIGHT) -->
<div id="ai-chatbot-widget" 
     class="fixed bottom-6 right-6 z-50 font-sans" 
     style="font-family: 'Be Vietnam Pro', system-ui, sans-serif;"
     x-data="{ isLoggedIn: {{ auth()->check() ? 'true' : 'false' }} }">
    
    <style>
        /* Tùy biến thanh cuộn mỏng đẹp theo phong cách Light Mode Minimalist */
        .custom-chatbot-scrollbar {
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, 0.4) transparent;
        }
        .custom-chatbot-scrollbar::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        .custom-chatbot-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-chatbot-scrollbar::-webkit-scrollbar-thumb {
            background-color: rgba(148, 163, 184, 0.35);
            border-radius: 9999px;
        }
        .custom-chatbot-scrollbar::-webkit-scrollbar-thumb:hover {
            background-color: rgba(100, 116, 139, 0.6);
        }

        /* Thanh cuộn ngang danh sách câu hỏi nhanh */
        #quick-prompts-container {
            scrollbar-width: thin;
            scrollbar-color: rgba(203, 213, 225, 0.6) transparent;
        }
        #quick-prompts-container::-webkit-scrollbar {
            height: 4px;
        }
        #quick-prompts-container::-webkit-scrollbar-track {
            background: transparent;
        }
        #quick-prompts-container::-webkit-scrollbar-thumb {
            background-color: rgba(203, 213, 225, 0.8);
            border-radius: 9999px;
        }
        #quick-prompts-container::-webkit-scrollbar-thumb:hover {
            background-color: rgba(148, 163, 184, 0.8);
        }

        /* Định dạng nội dung tin nhắn bot */
        .bot-markdown-content pre {
            background: #0f172a;
            border: 1px solid #1e293b;
            border-radius: 8px;
            padding: 8px 12px;
            overflow-x: auto;
            margin: 6px 0;
            font-family: 'Fira Code', monospace;
            font-size: 11px;
            color: #38bdf8;
        }
        .bot-markdown-content code:not(pre code) {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            color: #4f46e5;
            padding: 1px 5px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 11px;
            font-weight: 600;
        }
        .bot-markdown-content blockquote {
            border-left: 3px solid #6366f1;
            padding-left: 8px;
            color: #64748b;
            font-style: italic;
            margin: 6px 0;
        }
        .bot-markdown-content strong {
            color: #0f172a;
            font-weight: 700;
        }
        .bot-markdown-content ul {
            list-style-type: disc;
            padding-left: 18px;
            margin: 4px 0;
        }
        .bot-markdown-content li {
            margin-bottom: 2px;
        }
    </style>

    <!-- CỬA SỔ HỘP THOẠI CHAT (CHAT WINDOW) -->
    <div id="chatbot-window" 
         class="hidden flex-col w-[360px] sm:w-[440px] h-[580px] max-h-[85vh] bg-white/95 border border-slate-200/90 shadow-2xl rounded-2xl backdrop-blur-md overflow-hidden transition-all duration-300 transform scale-95 opacity-0 origin-bottom-right mb-4">
        
        <!-- Header hộp thoại -->
        <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200/80 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <div class="relative">
                    <div class="w-10 h-10 rounded-xl bg-white border border-indigo-200 overflow-hidden flex items-center justify-center shadow-xs">
                        <!-- AI Logo -->
                        <img src="{{ asset('images/ai-logo.jpg') }}" alt="TIỂU ĐỘI 2P AI" class="w-full h-full object-cover">
                    </div>
                    <!-- Chấm trạng thái Online -->
                    <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-emerald-500 border-2 border-white shadow-xs"></span>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900 tracking-wide flex items-center gap-1.5 font-['Orbitron']">
                        <span>TIỂU ĐỘI 2P</span>
                        <span class="text-[9px] font-mono font-bold px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">AI 2.0</span>
                    </h3>
                    <p class="text-[10px] text-slate-500 flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                        <span>Trợ lý Sách & Thư viện</span>
                    </p>
                </div>
            </div>

            <!-- Nút điều khiển -->
            <div class="flex items-center gap-1">
                <button type="button" 
                        id="chatbot-clear-btn" 
                        title="Xóa đoạn chat & Reset bộ nhớ AI" 
                        class="p-1.5 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-slate-100 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                </button>
                <button type="button" 
                        id="chatbot-close-btn" 
                        title="Thu nhỏ cửa sổ chat" 
                        class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- KHUNG DANH SÁCH TIN NHẮN (LIGHT MODE) -->
        <div id="chatbot-messages" 
             class="flex-1 min-h-0 overflow-y-auto p-3.5 space-y-3 text-xs sm:text-sm text-slate-700 bg-slate-50/50 scroll-smooth custom-chatbot-scrollbar">
            
            <!-- Tin nhắn chào mừng ban đầu từ TIỂU ĐỘI 2P -->
            <div class="flex items-start gap-2.5 message-bot">
                <div class="w-7 h-7 rounded-lg bg-white border border-indigo-200 overflow-hidden flex items-center justify-center shrink-0 mt-0.5">
                    <img src="{{ asset('images/ai-logo.jpg') }}" alt="TIỂU ĐỘI 2P AI" class="w-full h-full object-cover">
                </div>
                <div class="max-w-[88%] bg-white border border-slate-200/90 rounded-2xl rounded-tl-sm px-3.5 py-2.5 leading-relaxed shadow-xs text-slate-700 bot-markdown-content">
                    Xin chào bạn! Tôi là <strong>Trợ lý ảo của thư viện TIỂU ĐỘI 2P</strong>.<br><br>
                    Tôi chuyên trách hỗ trợ bạn các vấn đề về:<br>
                    • <strong>Sách, Tài liệu & Tác giả</strong>: Tìm kiếm và gợi ý đầu sách có trong thư viện.<br>
                    • <strong>Mượn / Trả sách</strong>: Hướng dẫn đăng ký mượn, xem lịch sử mượn trả và phí phạt quá hạn.<br>
                    • <strong>Tính năng Website</strong>: Đăng nhập/đăng ký tài khoản, tích EXP độc giả và liên hệ thủ thư.<br><br>
                    <span class="text-indigo-600 font-semibold">Bạn muốn tìm cuốn sách hay cần hỗ trợ tính năng nào của thư viện?</span>
                </div>
            </div>

        </div>

        <!-- Thanh câu hỏi nhanh (Quick Prompt Chips) -->
        <div id="quick-prompts-container" 
             class="bg-white border-t border-slate-200/80 shrink-0 text-[11px] flex items-center gap-2 overflow-x-auto overflow-y-hidden whitespace-nowrap py-2 px-2.5 select-none">
            <button type="button" class="quick-chip flex-shrink-0 px-2.5 py-1 rounded-full bg-slate-50 hover:bg-indigo-50 hover:text-indigo-600 text-slate-600 border border-slate-200 hover:border-indigo-200 transition shadow-2xs font-medium" data-prompt="Hôm nay tôi thấy mệt mỏi và nhiều áp lực, nên đọc sách gì để chữa lành và thư giãn?">
                🌿 Chữa lành tâm trạng
            </button>
            <button type="button" class="quick-chip flex-shrink-0 px-2.5 py-1 rounded-full bg-slate-50 hover:bg-indigo-50 hover:text-indigo-600 text-slate-600 border border-slate-200 hover:border-indigo-200 transition shadow-2xs font-medium" data-prompt="Tôi đang thiếu động lực và cảm thấy bế tắc, gợi ý giúp tôi sách truyền cảm hứng bứt phá nhé!">
                🔥 Tiếp thêm động lực
            </button>
            <button type="button" class="quick-chip flex-shrink-0 px-2.5 py-1 rounded-full bg-slate-50 hover:bg-indigo-50 hover:text-indigo-600 text-slate-600 border border-slate-200 hover:border-indigo-200 transition shadow-2xs font-medium" data-prompt="Thư viện hiện có những cuốn sách nào hay đáng đọc nhất?">
                📚 Gợi ý sách hay
            </button>
            <button type="button" class="quick-chip flex-shrink-0 px-2.5 py-1 rounded-full bg-slate-50 hover:bg-indigo-50 hover:text-indigo-600 text-slate-600 border border-slate-200 hover:border-indigo-200 transition shadow-2xs font-medium" data-prompt="Quy định mượn sách, thời hạn và tiền phạt quá hạn như thế nào?">
                📋 Quy định & Phí phạt
            </button>
            <button type="button" class="quick-chip flex-shrink-0 px-2.5 py-1 rounded-full bg-slate-50 hover:bg-indigo-50 hover:text-indigo-600 text-slate-600 border border-slate-200 hover:border-indigo-200 transition shadow-2xs font-medium" data-prompt="Làm sao để tìm kiếm, mượn sách và xem lịch sử mượn sách trên website?">
                📖 Hướng dẫn mượn/trả
            </button>
            <button type="button" class="quick-chip flex-shrink-0 px-2.5 py-1 rounded-full bg-slate-50 hover:bg-indigo-50 hover:text-indigo-600 text-slate-600 border border-slate-200 hover:border-indigo-200 transition shadow-2xs font-medium" data-prompt="Thư viện có sách hay tài liệu nào về Công nghệ thông tin hoặc Kỹ năng không?">
                💻 Sách theo chủ đề
            </button>
        </div>

        @guest
            <!-- Dòng thông báo màu đỏ hiển thị khi người dùng chưa đăng nhập -->
            <div id="chatbot-auth-alert-bar" class="px-3.5 py-2 bg-rose-50 border-t border-rose-200 text-rose-700 text-xs font-bold flex items-center justify-between shrink-0 transition-all">
                <div class="flex items-center gap-1.5 text-rose-600">
                    <svg class="w-4 h-4 shrink-0 text-rose-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <span>Bạn chỉ có thể sài khi đăng nhập</span>
                </div>
                <a href="{{ route('login') }}" class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px] transition shadow-xs flex items-center gap-1 shrink-0">
                    <span>Đăng nhập</span>
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        @endguest

        <!-- Khung nhập tin nhắn & nút gửi -->
        <form id="chatbot-form" class="p-3 bg-white border-t border-slate-200/80 shrink-0">
            <div class="flex items-center gap-2">
                <input type="text" 
                       id="chatbot-input" 
                       @auth
                           placeholder="Hỏi về sách, tác giả, mượn/trả hoặc chức năng web..." 
                       @else
                           placeholder="Đăng nhập để chat cùng TIỂU ĐỘI 2P..."
                       @endauth
                       autocomplete="off"
                       class="flex-1 bg-slate-50 border border-slate-200 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 outline-none transition">
                <button type="submit" 
                        id="chatbot-send-btn" 
                        title="Gửi câu hỏi"
                        class="p-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold transition shadow-xs hover:shadow disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </div>
            <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1.5 px-1 font-mono">
                <span>Nhấn Enter để gửi</span>
                <span class="text-indigo-600 font-semibold">TIỂU ĐỘI 2P AI</span>
            </div>
        </form>

    </div>

    <!-- NÚT BẤM MỞ CHAT TRÒN DẠNG FLOATING BUTTON -->
    <button type="button" 
            id="chatbot-toggle-btn" 
            aria-label="Mở Trợ lý AI Tiểu Đội 2P"
            class="group relative flex items-center justify-center w-14 h-14 rounded-full bg-white ring-2 ring-indigo-500/80 shadow-lg shadow-indigo-600/25 hover:shadow-indigo-600/40 transition-all duration-300 hover:scale-105 active:scale-95 cursor-pointer">
        
        <!-- Chấm Online xanh lá góc -->
        <span class="absolute top-0 right-0 z-10 w-3.5 h-3.5 rounded-full bg-emerald-500 border-2 border-white shadow-xs"></span>

        <!-- Logo AI -->
        <div class="w-full h-full rounded-full overflow-hidden">
            <img src="{{ asset('images/ai-logo.jpg') }}" alt="Tiểu Đội 2P AI" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110">
        </div>

        <!-- Tooltip gợi ý (tự ẩn sau tương tác) -->
        <span id="chatbot-tooltip" class="absolute right-16 top-1/2 -translate-y-1/2 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold whitespace-nowrap shadow-lg pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-200 flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
            </svg>
            <span>Hỏi Trợ lý AI Tiểu Đội 2P</span>
        </span>
    </button>

    <!-- CỬA SỔ NHỎ XEM NHANH KHI RÊ CHUỘT VÀO ẢNH SÁCH (HOVER PREVIEW WINDOW) -->
    <div id="chatbot-hover-preview" 
         class="fixed hidden z-[999999] w-72 sm:w-80 bg-white/98 backdrop-blur-md border border-indigo-200/90 rounded-2xl shadow-2xl p-3.5 pointer-events-none transition-all duration-150 transform scale-95 opacity-0 text-slate-700">
        <div class="flex gap-3 items-start">
            <div class="w-16 h-24 rounded-lg border border-slate-200 overflow-hidden bg-slate-100 shrink-0 shadow-sm flex items-center justify-center">
                <img id="hover-preview-cover" src="" alt="" class="w-full h-full object-cover">
            </div>
            <div class="min-w-0 flex-1">
                <span id="hover-preview-category" class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100 mb-1">
                    Thể loại
                </span>
                <h4 id="hover-preview-title" class="font-bold text-xs text-slate-900 leading-snug line-clamp-2">
                    Tên sách
                </h4>
                <div id="hover-preview-author" class="text-[11px] text-slate-600 mt-1 font-medium truncate">
                    ✍️ Tác giả: ...
                </div>
                <div id="hover-preview-publisher" class="text-[10px] text-slate-500 mt-0.5 truncate">
                    🏢 NXB: ...
                </div>
                <div id="hover-preview-year" class="text-[10px] text-slate-500 truncate">
                    📅 Năm XB: ...
                </div>
            </div>
        </div>
        <div class="mt-2.5 pt-2 border-t border-slate-100 space-y-1.5">
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-slate-500 font-medium">Tình trạng lưu kho:</span>
                <span id="hover-preview-stock" class="font-bold text-emerald-600">Còn ... cuốn</span>
            </div>
            <div class="text-[10.5px] text-slate-600 leading-relaxed bg-slate-50 p-2 rounded-lg border border-slate-100">
                <span class="font-bold text-slate-700 block mb-0.5">📖 Thông tin & Tóm tắt sách:</span>
                <p id="hover-preview-desc" class="line-clamp-4 text-slate-600 m-0">...</p>
            </div>
        </div>
    </div>
</div>

<script>
function initChatbot() {
    const toggleBtn = document.getElementById('chatbot-toggle-btn');
    const closeBtn = document.getElementById('chatbot-close-btn');
    const clearBtn = document.getElementById('chatbot-clear-btn');
    const windowEl = document.getElementById('chatbot-window');
    const messagesEl = document.getElementById('chatbot-messages');
    const formEl = document.getElementById('chatbot-form');
    const inputEl = document.getElementById('chatbot-input');
    const sendBtn = document.getElementById('chatbot-send-btn');
    const chips = document.querySelectorAll('.quick-chip');
    const tooltipEl = document.getElementById('chatbot-tooltip');

    if (!toggleBtn || !windowEl) return;

    const isLoggedIn = {{ auth()->check() ? 'true' : 'false' }};
    const AUTH_REQUIRED_MSG = 'Bạn chỉ có thể sài khi đăng nhập';
    const STORAGE_KEY = 'tieu_doi_2p_ai_history_v4_{{ auth()->id() ?? 'guest' }}';
    const OPEN_STATE_KEY = 'tieu_doi_2p_ai_open_{{ auth()->id() ?? 'guest' }}';
    const MAX_USER_QUESTIONS = 25;

    try { localStorage.removeItem('tieu_doi_2p_ai_history_v3_{{ auth()->id() ?? 'guest' }}'); } catch (e) {}

    let conversationHistory = [];
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved) {
            const parsed = JSON.parse(saved);
            if (Array.isArray(parsed)) {
                conversationHistory = parsed;
            }
        }
    } catch (e) {
        conversationHistory = [];
    }

    function resetSessionHistory() {
        conversationHistory = [];
        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch (e) {}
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
                available_copies: b.available_copies ?? null,
                stock_status: b.stock_status || '',
                stock_display: b.stock_display || '',
                can_borrow: Boolean(b.can_borrow),
                cover_url: b.cover_url || '',
                category: b.category || '',
                publisher: b.publisher || '',
                publish_year: b.publish_year || '',
                detail_url: b.detail_url || '',
                description: b.description || ''
            }));
        }

        conversationHistory.push(entry);
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(conversationHistory));
        } catch (e) {
            // Bỏ qua nếu trình duyệt chặn localStorage
        }
    }

    // Hiển thị thông báo khi người dùng chưa đăng nhập cố gắng tương tác
    function showGuestNotice() {
        // 1. In trực tiếp dòng chữ đỏ vào khu vực chat
        if (messagesEl) {
            const warningDiv = document.createElement('div');
            warningDiv.className = 'flex justify-center my-2 transition-all duration-300';
            warningDiv.innerHTML = `
                <div class="max-w-[92%] bg-rose-50 border-2 border-rose-300 text-rose-700 px-3.5 py-2.5 rounded-xl text-xs font-bold shadow-sm flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <span>${AUTH_REQUIRED_MSG}</span>
                </div>
            `;
            messagesEl.appendChild(warningDiv);
            scrollToBottom();
        }

        // 2. Làm nổi bật thanh cảnh báo bên dưới
        const bar = document.getElementById('chatbot-auth-alert-bar');
        if (bar) {
            bar.classList.add('ring-2', 'ring-rose-500', 'bg-rose-100');
            setTimeout(() => {
                bar.classList.remove('ring-2', 'ring-rose-500', 'bg-rose-100');
            }, 800);
        }

        // 3. Hiển thị Toast thông báo nổi trên góc phải
        showChatToast(AUTH_REQUIRED_MSG);
    }

    function showChatToast(msg) {
        const existing = document.getElementById('chatbot-guest-toast');
        if (existing) existing.remove();

        const toast = document.createElement('div');
        toast.id = 'chatbot-guest-toast';
        toast.className = 'fixed bottom-24 right-6 z-[99999] bg-rose-600 text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl shadow-2xl flex items-center gap-2 transition-all duration-300 transform translate-y-2 opacity-0';
        toast.innerHTML = `
            <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span>${msg}</span>
        `;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.classList.remove('translate-y-2', 'opacity-0');
        }, 10);
        setTimeout(() => {
            toast.classList.add('translate-y-2', 'opacity-0');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    // Chặn người dùng chưa đăng nhập khi cố gắng gõ hoặc focus vào ô input
    if (inputEl) {
        inputEl.addEventListener('focus', () => {
            if (!isLoggedIn) {
                inputEl.blur();
                showGuestNotice();
            }
        });

        inputEl.addEventListener('keydown', (e) => {
            if (!isLoggedIn) {
                e.preventDefault();
                inputEl.blur();
                showGuestNotice();
            }
        });
    }

    let isOpen = false;
    let isSending = false;

    // Lấy CSRF token an toàn
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Trình phân tích Markdown toàn diện (Headers, Bold, Italic, Code blocks, Lists, Blockquotes)
    function formatMarkdown(text) {
        if (!text) return '';
        
        let html = text
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');

        // Code blocks: ```lang ... ```
        html = html.replace(/```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/g, (match, lang, code) => {
            return `<pre><div class="text-[9px] uppercase tracking-wider text-slate-400 font-bold mb-1">${lang || 'code'}</div><code>${code.trim()}</code></pre>`;
        });

        // Inline code: `code`
        html = html.replace(/`([^`]+)`/g, '<code>$1</code>');

        // Markdown links: [label](url) -> ẩn hoàn toàn đường dẫn http
        html = html.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/[^\s)]+)\)/g, '<a href="$2" class="font-bold text-indigo-700 hover:text-indigo-900 underline decoration-indigo-300 hover:decoration-indigo-600 underline-offset-2 transition">$1</a>');

        // Bold: **text** hoặc __text__
        html = html.replace(/(\*\*|__)(.*?)\1/g, '<strong>$2</strong>');

        // Italic: *text* hoặc _text_
        html = html.replace(/(\*|_)(.*?)\1/g, '<em>$2</em>');

        // Headers: ###, ##, #
        html = html.replace(/^### (.*$)/gim, '<h4 class="font-bold text-slate-900 mt-2 mb-1">$1</h4>');
        html = html.replace(/^## (.*$)/gim, '<h3 class="font-bold text-slate-900 text-sm mt-2 mb-1">$1</h3>');
        html = html.replace(/^# (.*$)/gim, '<h2 class="font-extrabold text-slate-900 text-base mt-2 mb-1">$1</h2>');

        // Blockquotes: > quote
        html = html.replace(/^\> (.*$)/gim, '<blockquote>$1</blockquote>');

        // Unordered lists: * item hoặc - item
        html = html.replace(/^\s*[\-\*]\s+(.*$)/gim, '<li>$1</li>');
        html = html.replace(/(<li>.*?<\/li>)/gs, '<ul>$1</ul>');

        // Xuống dòng đôi thành đoạn mới, xuống dòng đơn thành <br>
        html = html.replace(/\n\n/g, '<br><br>');
        html = html.replace(/\n/g, '<br>');

        // Ẩn URL http(s) trần nếu AI lỡ in ra ngoài thẻ <a>
        html = html.replace(/(?<!href=["'])(https?:\/\/[^\s<)]+)/gi, '');

        return html;
    }

    function scrollToBottom() {
        if (messagesEl) {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }
    }

    function openChat(skipFocus = false) {
        isOpen = true;
        try { localStorage.setItem(OPEN_STATE_KEY, 'true'); } catch (e) {}
        windowEl.classList.remove('hidden');
        windowEl.classList.add('flex');
        // trigger animation
        setTimeout(() => {
            windowEl.classList.remove('scale-95', 'opacity-0');
            windowEl.classList.add('scale-100', 'opacity-100');
            scrollToBottom();
            if (!skipFocus) inputEl.focus();
        }, 10);
        if (tooltipEl) tooltipEl.style.display = 'none';
    }

    function closeChat() {
        isOpen = false;
        try { localStorage.setItem(OPEN_STATE_KEY, 'false'); } catch (e) {}
        windowEl.classList.remove('scale-100', 'opacity-100');
        windowEl.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            windowEl.classList.add('hidden');
            windowEl.classList.remove('flex');
        }, 300);
    }

    toggleBtn.addEventListener('click', () => {
        if (isOpen) {
            closeChat();
        } else {
            openChat();
        }
    });

    closeBtn.addEventListener('click', closeChat);

    // Reset lịch sử tin nhắn
    clearBtn.addEventListener('click', async () => {
        resetSessionHistory();
        try {
            fetch('{{ route('chatbot.clear') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });
        } catch (e) {}

        messagesEl.innerHTML = `
            <div class="flex items-start gap-2.5 message-bot">
                <div class="w-7 h-7 rounded-lg bg-white border border-indigo-200 overflow-hidden flex items-center justify-center shrink-0 mt-0.5">
                    <img src="{{ asset('images/ai-logo.jpg') }}" alt="TIỂU ĐỘI 2P AI" class="w-full h-full object-cover">
                </div>
                <div class="max-w-[88%] bg-white border border-slate-200/90 rounded-2xl rounded-tl-sm px-3.5 py-2.5 leading-relaxed shadow-xs text-slate-700 bot-markdown-content">
                    Đoạn hội thoại đã được làm mới! Tôi đã sẵn sàng tiếp nhận câu hỏi tiếp theo của bạn.
                </div>
            </div>
        `;
        scrollToBottom();
    });

    // Thêm tin nhắn của User
    function appendUserMessage(text) {
        const div = document.createElement('div');
        div.className = 'flex justify-end';
        div.innerHTML = `
            <div class="max-w-[85%] bg-indigo-600 text-white rounded-2xl rounded-tr-sm px-3.5 py-2.5 leading-relaxed shadow-sm font-medium">
                ${text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')}
            </div>
        `;
        messagesEl.appendChild(div);
        scrollToBottom();
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function attachBookHoverPreview(rootEl) {
        const previewEl = document.getElementById('chatbot-hover-preview');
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
                const stockLabel = trigger.getAttribute('data-stock') || (copies > 0 ? `Còn ${copies} cuốn khả dụng` : 'Tạm hết trong kho');
                const canBorrow = trigger.getAttribute('data-can-borrow') !== '0';
                const desc = trigger.getAttribute('data-desc') || 'Chưa có thông tin giới thiệu chi tiết.';

                const coverImg = document.getElementById('hover-preview-cover');
                if (cover) {
                    coverImg.src = cover;
                    coverImg.style.display = 'block';
                } else {
                    coverImg.style.display = 'none';
                }

                document.getElementById('hover-preview-title').textContent = title;
                document.getElementById('hover-preview-author').textContent = '✍️ Tác giả: ' + author;
                document.getElementById('hover-preview-category').textContent = category;
                document.getElementById('hover-preview-publisher').textContent = '🏢 NXB: ' + publisher;
                document.getElementById('hover-preview-year').textContent = '📅 Năm XB: ' + year;
                document.getElementById('hover-preview-stock').innerHTML = canBorrow
                    ? `<span class="text-emerald-600 font-bold">${escapeHtml(stockLabel)}</span>`
                    : `<span class="text-rose-600 font-bold">${escapeHtml(stockLabel)}</span>`;
                document.getElementById('hover-preview-desc').textContent = desc;

                const rect = trigger.getBoundingClientRect();
                const previewWidth = 315;
                const previewHeight = 270;

                let left = rect.left - previewWidth - 14;
                if (left < 10) {
                    left = rect.right + 14;
                    if (left + previewWidth > window.innerWidth - 10) {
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

    // Hiển thị tin nhắn Bot kèm Thẻ Sách Gợi Ý & Nút Liên Kết Trang Thuê Sách
    function typeBotMessage(rawText, suggestedBooks = []) {
        const div = document.createElement('div');
        div.className = 'flex items-start gap-2.5 message-bot';

        let booksHtml = '';
        if (Array.isArray(suggestedBooks) && suggestedBooks.length > 0) {
            booksHtml = `
                <div class="suggested-books-wrapper mt-2.5 pt-2.5 border-t border-slate-200/80 space-y-1.5">
                    <div class="text-[10.5px] font-bold text-indigo-700 uppercase tracking-wider flex items-center gap-1">
                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        <span>Sách gợi ý (Rê chuột vào ảnh để xem):</span>
                    </div>
                    <div class="grid grid-cols-1 gap-1.5">
                        ${suggestedBooks.map(b => `
                            <div class="p-2 rounded-xl bg-slate-50 border border-slate-200/80 hover:border-indigo-300 transition flex items-center justify-between gap-2 shadow-2xs">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="relative shrink-0 cursor-pointer book-hover-trigger"
                                         data-title="${escapeHtml(b.title)}"
                                         data-author="${escapeHtml(b.author || 'Chưa rõ')}"
                                         data-cover="${escapeHtml(b.cover_url || '')}"
                                         data-category="${escapeHtml(b.category || 'Tổng hợp')}"
                                         data-publisher="${escapeHtml(b.publisher || 'NXB Thư viện')}"
                                         data-year="${escapeHtml(b.publish_year || 'Đang cập nhật')}"
                                         data-copies="${b.available_copies ?? 0}"
                                         data-stock="${escapeHtml(b.stock_display || b.stock_status || (b.can_borrow ? 'Còn sách' : 'Hết sách'))}"
                                         data-can-borrow="${b.can_borrow === false ? '0' : '1'}"
                                         data-desc="${escapeHtml(b.description || 'Chưa có thông tin giới thiệu chi tiết.')}">
                                        <div class="w-10 h-12 rounded-md border border-slate-200 overflow-hidden bg-slate-100 flex items-center justify-center transition-transform hover:scale-105">
                                            ${b.cover_url ? `<img src="${b.cover_url}" alt="${escapeHtml(b.title)}" class="w-full h-full object-cover">` : `<span class="text-[8px] font-bold text-slate-400">SÁCH</span>`}
                                        </div>
                                    </div>
                                    <div class="min-w-0 leading-snug">
                                        <a href="${b.detail_url || ('/books/' + b.id)}" class="font-bold text-[11.5px] text-slate-900 hover:text-indigo-600 transition truncate block" title="${escapeHtml(b.title)}">${escapeHtml(b.title)}</a>
                                        <div class="text-[10px] text-slate-500 truncate">${escapeHtml(b.author || 'Chưa rõ')}</div>
                                    </div>
                                </div>
                                <a href="${b.detail_url || ('/books/' + b.id)}" 
                                   class="shrink-0 px-2 py-1 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-[10px] rounded-lg transition flex items-center gap-1 cursor-pointer no-underline"
                                   title="Chuyển đến trang chi tiết sách để thuê sách">
                                    <span>Thuê sách</span>
                                </a>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        }

        div.innerHTML = `
            <div class="w-7 h-7 rounded-lg bg-white border border-indigo-200 overflow-hidden flex items-center justify-center shrink-0 mt-0.5">
                <img src="{{ asset('images/ai-logo.jpg') }}" alt="TIỂU ĐỘI 2P AI" class="w-full h-full object-cover">
            </div>
            <div class="max-w-[88%] bg-white border border-slate-200/90 rounded-2xl rounded-tl-sm px-3.5 py-2.5 leading-relaxed shadow-xs text-slate-700 bot-markdown-content message-text-container overflow-visible"></div>
        `;
        messagesEl.appendChild(div);

        const container = div.querySelector('.message-text-container');
        const formattedFull = formatMarkdown(rawText);
        container.innerHTML = formattedFull + booksHtml;

        // Gắn link trực tiếp + hover preview lên tên các đầu sách trong câu trả lời văn bản của AI
        if (Array.isArray(suggestedBooks) && suggestedBooks.length > 0) {
            const normalizeStr = (s) => (s || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/[đĐ]/g, 'd')
                .replace(/[^a-z0-9\s]/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();

            const stopWords = new Set(['bo', 'tap', 'cuon', 'quyen', 'sach', 'tai', 'ban', 'tang', 'kem', 'va', 'cua', 'cho', 'voi']);

            const findMatchingBook = (rawLabel) => {
                const text = normalizeStr(rawLabel);
                if (text.length < 4) return null;

                // 1. Khớp chính xác hoặc chuỗi con trực tiếp
                const direct = suggestedBooks.find(b => {
                    const title = normalizeStr(b.title);
                    return title === text || (text.length >= 6 && title.includes(text)) || (title.length >= 6 && text.includes(title));
                });
                if (direct) return direct;

                // 2. Khớp theo tỷ lệ từ khóa khi AI rút gọn tên sách dài
                const words = text.split(' ').filter(w => w.length >= 2 && !stopWords.has(w));
                if (words.length === 0) return null;

                let bestBook = null;
                let bestScore = 0;
                for (const b of suggestedBooks) {
                    const titleWords = new Set(normalizeStr(b.title).split(' '));
                    const hits = words.filter(w => titleWords.has(w)).length;
                    const ratio = hits / words.length;
                    if (hits >= 2 && ratio >= 0.6 && ratio > bestScore) {
                        bestScore = ratio;
                        bestBook = b;
                    }
                }
                return bestBook;
            };

            const strongTags = container.querySelectorAll('strong');
            strongTags.forEach(strongEl => {
                if (strongEl.closest('.suggested-books-wrapper')) return;
                const matchedBook = findMatchingBook(strongEl.textContent || '');
                if (matchedBook) {
                    const link = document.createElement('a');
                    link.href = matchedBook.detail_url || ('/books/' + matchedBook.id);
                    link.className = 'book-hover-trigger font-bold text-indigo-700 hover:text-indigo-900 underline decoration-indigo-300 hover:decoration-indigo-600 underline-offset-2 transition cursor-pointer';
                    link.title = 'Bấm để xem chi tiết cuốn sách';
                    link.dataset.title = matchedBook.title || '';
                    link.dataset.author = matchedBook.author || 'Chưa rõ';
                    link.dataset.cover = matchedBook.cover_url || '';
                    link.dataset.category = matchedBook.category || 'Tổng hợp';
                    link.dataset.publisher = matchedBook.publisher || 'NXB Thư viện';
                    link.dataset.year = matchedBook.publish_year || 'Đang cập nhật';
                    link.dataset.copies = String(matchedBook.available_copies ?? 0);
                    link.dataset.stock = matchedBook.stock_display || matchedBook.stock_status || (matchedBook.can_borrow === false ? 'Hết sách' : 'Còn sách');
                    link.dataset.canBorrow = matchedBook.can_borrow === false ? '0' : '1';
                    link.dataset.desc = matchedBook.description || 'Chưa có thông tin giới thiệu chi tiết.';
                    link.textContent = strongEl.textContent;
                    strongEl.replaceWith(link);
                }
            });
        }

        attachBookHoverPreview(div);

        // Cuộn mượt đến đầu câu trả lời AI để không bị thẻ sách đẩy mất phần nội dung văn bản
        if (messagesEl) {
            messagesEl.scrollTo({
                top: Math.max(0, div.offsetTop - 12),
                behavior: 'smooth'
            });
        }
    }

    // Hàm gọi AJAX thuê/mượn sách nhanh trực tiếp trong Chatbox
    window.quickBorrowBook = async function(bookId, btn) {
        if (!isLoggedIn) {
            showGuestNotice();
            return;
        }

        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<svg class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> <span>Đang thuê...</span>`;

        try {
            const res = await fetch('{{ route('chatbot.borrow-quick') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ book_id: bookId })
            });

            const data = await res.json();
            if (res.ok && data.success) {
                btn.className = 'shrink-0 px-2.5 py-1.5 bg-emerald-600 text-white font-bold text-[11px] rounded-lg shadow-2xs flex items-center gap-1 cursor-default';
                btn.innerHTML = `<svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg> <span>Đã gửi yêu cầu</span>`;
                
                typeBotMessage(`🎉 **Thuê sách thành công!** ${data.message}\n\nBạn có thể kiểm tra trạng thái đơn tại trang **[Lịch sử mượn sách]({{ route('borrows.my') }})**.`);
            } else {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                typeBotMessage(`⚠️ **Không thể tạo phiếu mượn:**\n${data.message || 'Đã có lỗi xảy ra khi tạo phiếu mượn sách!'}`);
            }
        } catch (err) {
            console.error('Lỗi khi mượn sách nhanh qua chatbox:', err);
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            typeBotMessage('⚠️ Có lỗi đường truyền mạng khi gửi yêu cầu thuê sách. Vui lòng thử lại!');
        }
    };

    // Hiển thị hiệu ứng chờ gõ tin nhắn (Typing indicator)
    function showTypingIndicator() {
        const div = document.createElement('div');
        div.id = 'chatbot-typing-indicator';
        div.className = 'flex items-start gap-2.5';
        div.innerHTML = `
            <div class="w-7 h-7 rounded-lg bg-white border border-indigo-200 overflow-hidden flex items-center justify-center shrink-0 mt-0.5">
                <img src="{{ asset('images/ai-logo.jpg') }}" alt="TIỂU ĐỘI 2P AI" class="w-full h-full object-cover">
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl rounded-tl-sm px-4 py-3 flex items-center gap-2 shadow-xs">
                <span class="text-[11px] font-mono text-slate-500">Tiểu Đội 2P đang suy nghĩ...</span>
                <div class="flex items-center gap-1 ms-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 animate-bounce" style="animation-delay: 0ms"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 animate-bounce" style="animation-delay: 150ms"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 animate-bounce" style="animation-delay: 300ms"></span>
                </div>
            </div>
        `;
        messagesEl.appendChild(div);
        scrollToBottom();
    }

    function removeTypingIndicator() {
        const indicator = document.getElementById('chatbot-typing-indicator');
        if (indicator) indicator.remove();
    }

    // Gửi tin nhắn đến Backend Controller
    async function sendMessage(text) {
        if (!isLoggedIn) {
            showGuestNotice();
            return;
        }

        const trimmed = text.trim();
        if (!trimmed || isSending) return;

        isSending = true;
        sendBtn.disabled = true;
        inputEl.value = '';

        // Hiển thị tin nhắn người dùng (chỉ append mới, giữ nguyên tin nhắn cũ phía trên)
        appendUserMessage(trimmed);
        showTypingIndicator();

        const historyPayload = conversationHistory.slice(-10);
        const currentCategoryId = new URLSearchParams(window.location.search).get('category_id');

        try {
            const res = await fetch('{{ route('chatbot.message') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    message: trimmed,
                    history: historyPayload,
                    category_id: currentCategoryId ? Number(currentCategoryId) : null
                })
            });

            const data = await res.json();
            removeTypingIndicator();

            if (res.status === 401 || (data && data.message === AUTH_REQUIRED_MSG)) {
                showGuestNotice();
                return;
            }

            const responseText = data?.message || data?.reply;
            const suggestedBooks = data?.suggested_books || [];

            if (data && (data.success || data.source === 'borrow_context_action') && responseText) {
                pushToHistory('user', trimmed);
                pushToHistory('assistant', responseText, suggestedBooks);
                typeBotMessage(responseText, suggestedBooks);
            } else if (responseText) {
                pushToHistory('user', trimmed);
                pushToHistory('assistant', responseText, suggestedBooks);
                typeBotMessage(responseText, suggestedBooks);
            } else {
                typeBotMessage('Máy chủ đang bận hoặc có sự cố kết nối. Vui lòng thử lại sau giây lát!');
            }
        } catch (err) {
            console.error('Lỗi gửi tin nhắn chatbot:', err);
            removeTypingIndicator();
            typeBotMessage('Không thể kết nối đến máy chủ. Vui lòng kiểm tra đường truyền và thử lại!');
        } finally {
            isSending = false;
            sendBtn.disabled = false;
            inputEl.focus();
        }
    }

    // Xử lý gửi Form
    formEl.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!isLoggedIn) {
            showGuestNotice();
            return false;
        }
        sendMessage(inputEl.value);
    });

    // Xử lý phím bấm câu hỏi gợi ý nhanh (Chips)
    chips.forEach(chip => {
        chip.addEventListener('click', (e) => {
            if (!isLoggedIn) {
                e.preventDefault();
                showGuestNotice();
                return;
            }
            const prompt = chip.getAttribute('data-prompt');
            if (prompt) {
                sendMessage(prompt);
            }
        });
    });

    // Xử lý lăn chuột cuộn ngang (Horizontal Scroll by Wheel) cho câu hỏi gợi ý nhanh
    const quickPromptsContainer = document.getElementById('quick-prompts-container');
    if (quickPromptsContainer) {
        quickPromptsContainer.addEventListener('wheel', (evt) => {
            evt.preventDefault();
            quickPromptsContainer.scrollLeft += evt.deltaY;
        });
    }
    // Khôi phục lịch sử trò chuyện & trạng thái mở khi chuyển trang
    if (conversationHistory.length > 0) {
        conversationHistory.forEach(item => {
            if (item.role === 'user') {
                appendUserMessage(item.content || '');
            } else if (item.role === 'assistant') {
                typeBotMessage(item.content || '', item.books || []);
            }
        });
    }
    try {
        if (localStorage.getItem(OPEN_STATE_KEY) === 'true') {
            openChat(true);
        }
    } catch (e) {}
}

// Khởi chạy an toàn kể cả khi DOM đã sẵn sàng
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initChatbot);
} else {
    initChatbot();
}
</script>
