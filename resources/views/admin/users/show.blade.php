<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.users.index') }}" 
                   class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 hover:text-slate-950 transition shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
                <div>
                    <h1 class="font-black text-2xl sm:text-3xl text-slate-950 tracking-tight flex items-center gap-2">
                        <span>HỒ SƠ CHI TIẾT NGƯỜI DÙNG</span>
                        <span class="text-xs px-2.5 py-1 rounded-full font-bold uppercase {{ $user->role === 'admin' ? 'bg-rose-100 text-rose-800 border border-rose-300' : ($user->role === 'librarian' ? 'bg-indigo-100 text-indigo-800 border border-indigo-300' : 'bg-slate-100 text-slate-800 border border-slate-300') }}">
                            {{ $user->role_name }}
                        </span>
                    </h1>
                    <p class="text-sm font-semibold text-slate-600 mt-0.5">
                        Theo dõi thông tin định danh, lịch sử tài chính và hoạt động mượn/trả sách của độc giả.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-slate-500 bg-white border border-slate-200 px-3 py-1.5 rounded-lg shadow-2xs">
                    ID Thành viên: #{{ str_pad($user->id, 4, '0', STR_PAD_LEFT) }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="bg-slate-50 min-h-screen py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            @if(session('success'))
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-2xs">
                    <span>✅ {{ session('success') }}</span>
                    @if(session('reset_password_preview'))
                        <span class="px-3 py-1 rounded-lg bg-white border border-emerald-300 font-mono text-xs text-slate-900">
                            Mật khẩu mới: <strong>{{ session('reset_password_preview') }}</strong>
                        </span>
                    @endif
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-bold shadow-2xs">
                    ⚠️ {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold space-y-1 shadow-2xs">
                    @foreach($errors->all() as $err)
                        <div>• {{ $err }}</div>
                    @endforeach
                </div>
            @endif

            <!-- THẺ THÔNG TIN CHI TIẾT NGƯỜI DÙNG -->
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200 p-6 sm:p-8">
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6 pb-6 border-b border-slate-200">
                    <div class="flex items-center gap-5">
                        <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-slate-800 to-slate-950 text-amber-400 font-black text-2xl flex items-center justify-center shadow-md shrink-0 overflow-hidden border-2 border-slate-200">
                            @if($user->avatar)
                                <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                            @else
                                {{ mb_strtoupper(mb_substr($user->name, 0, 2, 'UTF-8'), 'UTF-8') }}
                            @endif
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-2xl font-black text-slate-950">{{ $user->name }}</h2>
                                @if($user->id === auth()->id())
                                    <span class="px-2 py-0.5 text-xs font-black bg-blue-100 text-blue-800 rounded-md border border-blue-200">BẠN</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 mt-1">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs shadow-2xs {{ $user->badge_color }}">
                                    <span>{!! $user->badge_icon !!}</span>
                                    <span>{{ $user->title_badge ?? 'Tân Thủ Nhập Môn' }}</span>
                                </span>
                                <span class="text-xs font-bold text-slate-500">• {{ number_format($user->exp ?? 0) }} EXP</span>
                            </div>
                        </div>
                    </div>

                    <!-- Chỉ số nhanh -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 w-full md:w-auto">
                        <div class="p-3.5 bg-emerald-50/80 rounded-xl border border-emerald-200">
                            <div class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Số dư ví hiện tại</div>
                            <div class="text-lg font-black text-emerald-800 mt-0.5">
                                {{ number_format($user->wallet?->balance ?? 0, 0, ',', '.') }} đ
                            </div>
                        </div>
                        <div class="p-3.5 bg-indigo-50/80 rounded-xl border border-indigo-200">
                            <div class="text-[11px] font-bold text-indigo-700 uppercase tracking-wider">Sách đã mượn</div>
                            <div class="text-lg font-black text-indigo-800 mt-0.5">
                                {{ $borrows->total() }} lượt
                            </div>
                        </div>
                        <div class="p-3.5 bg-slate-100 rounded-xl border border-slate-200 col-span-2 sm:col-span-1">
                            <div class="text-[11px] font-bold text-slate-600 uppercase tracking-wider">Ngày tham gia</div>
                            <div class="text-sm font-bold text-slate-800 mt-1">
                                {{ $user->created_at ? $user->created_at->format('d/m/Y') : 'Không rõ' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3 THÔNG TIN CHÍNH THEO ĐẶC TẢ YÊU CẦU: Họ tên, Gmail, Số điện thoại -->
                <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>HỌ VÀ TÊN</span>
                        </span>
                        <div class="text-base font-extrabold text-slate-900 mt-1.5">{{ $user->name }}</div>
                    </div>

                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>GMAIL / EMAIL</span>
                        </span>
                        <div class="text-base font-extrabold text-blue-600 mt-1.5 break-all">{{ $user->email }}</div>
                    </div>

                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span>SỐ ĐIỆN THOẠI</span>
                        </span>
                        <div class="text-base font-extrabold text-slate-900 mt-1.5">
                            {{ $user->phone ?? $user->phone_number ?? 'Chưa cập nhật' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- KHỐI QUẢN TRỊ ADMIN: CỘNG/TRỪ TIỀN VÍ & CẤP LẠI MẬT KHẨU -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- 1. CỘNG / TRỪ TIỀN TRONG VÍ -->
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200 p-6">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-black text-slate-900 uppercase tracking-tight">Điều chỉnh số dư ví (+/-)</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Cộng hoàn tiền hoặc trừ tiền trực tiếp khi có sự cố phát sinh</p>
                        </div>
                        <span class="px-3 py-1 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 font-mono text-xs font-black">
                            {{ number_format($user->wallet?->balance ?? 0, 0, ',', '.') }} đ
                        </span>
                    </div>

                    <form method="POST" action="{{ route('admin.users.adjust-balance', $user->id) }}" class="mt-4 space-y-3.5">
                        @csrf
                        <div class="grid grid-cols-2 gap-2.5">
                            <label class="cursor-pointer">
                                <input type="radio" name="action" value="add" checked class="peer sr-only">
                                <div class="p-2.5 rounded-xl border-2 border-slate-200 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 text-center text-xs font-bold text-slate-700 peer-checked:text-emerald-700 transition">
                                    + Cộng tiền vào ví
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="action" value="subtract" class="peer sr-only">
                                <div class="p-2.5 rounded-xl border-2 border-slate-200 peer-checked:border-rose-500 peer-checked:bg-rose-50 text-center text-xs font-bold text-slate-700 peer-checked:text-rose-700 transition">
                                    − Trừ tiền trong ví
                                </div>
                            </label>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Số tiền (VNĐ)</label>
                            <input type="number" name="amount" min="1000" step="1000" required placeholder="Ví dụ: 50000"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono font-bold text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Lý do điều chỉnh</label>
                            <input type="text" name="reason" required maxlength="255" placeholder="Ví dụ: Hoàn tiền sự cố giao dịch / Khấu trừ bồi thường..."
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white font-bold text-xs uppercase tracking-wider transition cursor-pointer">
                            Xác nhận điều chỉnh ví
                        </button>
                    </form>
                </div>

                <!-- 2. THÔNG TIN ĐĂNG NHẬP & ĐẶT LẠI MẬT KHẨU -->
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200 p-6">
                    <div class="pb-4 border-b border-slate-100">
                        <h3 class="text-base font-black text-slate-900 uppercase tracking-tight">Tài khoản &amp; Cấp lại mật khẩu</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Kiểm tra thông tin đăng nhập và đặt lại mật khẩu mới cho người dùng/thủ thư</p>
                    </div>

                    <div class="mt-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 font-semibold">Tên đăng nhập:</span>
                            <span class="font-bold text-slate-900">{{ $user->name }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 font-semibold">Gmail đăng nhập:</span>
                            <span class="font-bold text-blue-600">{{ $user->email }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500 font-semibold">Trạng thái mật khẩu:</span>
                            <span class="font-mono font-semibold text-emerald-700">Đã mã hóa Bcrypt (Bảo mật 1 chiều)</span>
                        </div>
                        <p class="text-[11px] text-slate-500 pt-1 border-t border-slate-200/70">
                            Mật khẩu cũ được băm một chiều nên không thể xem ngược. Nếu người dùng quên mật khẩu, bạn có thể cấp lại mật khẩu mới bên dưới:
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.users.reset-password', $user->id) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="admin-new-password" class="text-xs font-bold text-slate-700 uppercase">Mật khẩu mới (tối thiểu 6 ký tự)</label>
                                <button type="button"
                                        onclick="document.getElementById('admin-new-password').value = '2P' + Math.floor(100000 + Math.random() * 900000)"
                                        class="text-[11px] font-bold text-indigo-600 hover:underline cursor-pointer">
                                    Tạo ngẫu nhiên
                                </button>
                            </div>
                            <input id="admin-new-password" type="text" name="new_password" minlength="6" required placeholder="Nhập mật khẩu mới để cấp cho tài khoản..."
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-mono font-bold text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs uppercase tracking-wider transition cursor-pointer">
                            Cập nhật mật khẩu mới
                        </button>
                    </form>
                </div>
            </div>

            <!-- 2 BẢNG DỮ LIỆU: LỊCH SỬ NẠP TIỀN & LỊCH SỬ THUÊ SÁCH -->
            <div class="space-y-8">

                <!-- BẢNG 1: LỊCH SỬ NẠP TIỀN -->
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 bg-slate-900 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                            <h3 class="font-extrabold text-base tracking-wide uppercase">BẢNG 1: LỊCH SỬ NẠP TIỀN</h3>
                        </div>
                        <span class="text-xs font-semibold text-slate-300">
                            Tổng số giao dịch: <strong class="text-white">{{ $deposits->total() }}</strong>
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-100 text-slate-700 font-bold text-xs uppercase tracking-wider">
                                    <th scope="col" class="py-3 px-4">MÃ GIAO DỊCH</th>
                                    <th scope="col" class="py-3 px-4 text-right">SỐ TIỀN</th>
                                    <th scope="col" class="py-3 px-4 text-center">THỜI GIAN</th>
                                    <th scope="col" class="py-3 px-4 text-center">TRẠNG THÁI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 text-sm">
                                @forelse($deposits as $deposit)
                                    <tr class="hover:bg-slate-50 transition">
                                        <!-- Mã giao dịch -->
                                        <td class="py-3 px-4 font-mono font-bold text-slate-900 text-xs">
                                            {{ $deposit->reference_id ?? ('GD-' . str_pad($deposit->id, 6, '0', STR_PAD_LEFT)) }}
                                            @if($deposit->description)
                                                <div class="text-[11px] font-sans font-normal text-slate-500 mt-0.5">{{ $deposit->description }}</div>
                                            @endif
                                        </td>

                                        <!-- Số tiền -->
                                        <td class="py-3 px-4 font-black text-right text-emerald-600 text-sm whitespace-nowrap">
                                            +{{ number_format($deposit->amount, 0, ',', '.') }} đ
                                        </td>

                                        <!-- Thời gian -->
                                        <td class="py-3 px-4 text-center text-xs font-medium text-slate-600 whitespace-nowrap">
                                            {{ $deposit->created_at ? $deposit->created_at->format('d/m/Y H:i:s') : 'N/A' }}
                                        </td>

                                        <!-- Trạng thái -->
                                        <td class="py-3 px-4 text-center whitespace-nowrap">
                                            @if($deposit->status === 'completed' || $deposit->status === 'success')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                                    Thành công
                                                </span>
                                            @elseif($deposit->status === 'pending')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                    <svg class="w-3.5 h-3.5 text-amber-600 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                                    Đang xử lý
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                                    Thất bại
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-8 text-center text-slate-500 font-medium text-xs">
                                            Chưa ghi nhận lịch sử nạp tiền nào cho thành viên này.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($deposits->hasPages())
                        <div class="p-4 bg-slate-50 border-t border-slate-200">
                            {{ $deposits->links() }}
                        </div>
                    @endif
                </div>

                <!-- BẢNG 2: LỊCH SỬ THUÊ SÁCH -->
                <div class="bg-white rounded-2xl shadow-xs border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 bg-slate-900 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            </span>
                            <h3 class="font-extrabold text-base tracking-wide uppercase">BẢNG 2: LỊCH SỬ THUÊ SÁCH</h3>
                        </div>
                        <span class="text-xs font-semibold text-slate-300">
                            Tổng số lượt mượn: <strong class="text-white">{{ $borrows->total() }}</strong>
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-100 text-slate-700 font-bold text-xs uppercase tracking-wider">
                                    <th scope="col" class="py-3 px-4">TÊN SÁCH</th>
                                    <th scope="col" class="py-3 px-4 text-center">NGÀY MƯỢN</th>
                                    <th scope="col" class="py-3 px-4 text-center">NGÀY TRẢ / HẠN TRẢ</th>
                                    <th scope="col" class="py-3 px-4 text-center">TRẠNG THÁI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 text-sm">
                                @forelse($borrows as $borrow)
                                    <tr class="hover:bg-slate-50 transition">
                                        <!-- Tên sách (kèm ảnh bìa & tác giả) -->
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-14 rounded-lg bg-slate-100 border border-slate-200 overflow-hidden shrink-0 shadow-2xs">
                                                    @if($borrow->book && $borrow->book->cover_url)
                                                        <img src="{{ $borrow->book->cover_url }}" alt="{{ $borrow->book->title }}" class="w-full h-full object-cover">
                                                    @else
                                                        <div class="w-full h-full flex items-center justify-center text-[10px] font-bold text-slate-400">SÁCH</div>
                                                    @endif
                                                </div>
                                                <div>
                                                    <div class="font-bold text-slate-950 text-sm line-clamp-1">
                                                        {{ $borrow->book->title ?? 'Sách đã xóa khỏi hệ thống' }}
                                                    </div>
                                                    <div class="text-xs text-slate-500 font-medium mt-0.5">
                                                        Tác giả: {{ $borrow->book->author ?? 'Không rõ' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Ngày mượn -->
                                        <td class="py-3 px-4 text-center text-xs font-semibold text-slate-800 whitespace-nowrap">
                                            {{ $borrow->borrow_date ? \Carbon\Carbon::parse($borrow->borrow_date)->format('d/m/Y') : 'Chưa cập nhật' }}
                                        </td>

                                        <!-- Ngày trả / Hạn trả -->
                                        <td class="py-3 px-4 text-center text-xs whitespace-nowrap">
                                            @if($borrow->return_date)
                                                <span class="font-bold text-emerald-700">
                                                    Đã trả: {{ \Carbon\Carbon::parse($borrow->return_date)->format('d/m/Y') }}
                                                </span>
                                            @elseif($borrow->due_date)
                                                @php
                                                    $isOverdue = \Carbon\Carbon::parse($borrow->due_date)->isPast() && in_array($borrow->status, ['borrowing', 'approved']);
                                                @endphp
                                                <span class="font-semibold {{ $isOverdue ? 'text-rose-600 font-black' : 'text-slate-700' }}">
                                                    Hạn: {{ \Carbon\Carbon::parse($borrow->due_date)->format('d/m/Y') }}
                                                    @if($isOverdue)
                                                        <span class="block text-[10px] text-rose-500 uppercase font-black tracking-wider">(Quá hạn)</span>
                                                    @endif
                                                </span>
                                            @else
                                                <span class="text-slate-400">Chưa xác định</span>
                                            @endif
                                        </td>

                                        <!-- Trạng thái -->
                                        <td class="py-3 px-4 text-center whitespace-nowrap">
                                            @if($borrow->status === 'returned')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                    Đã hoàn trả
                                                </span>
                                            @elseif($borrow->status === 'borrowing')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                                    Đang mượn
                                                </span>
                                            @elseif($borrow->status === 'pending')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                    Chờ phê duyệt
                                                </span>
                                            @elseif($borrow->status === 'approved')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                                    Đã duyệt (Chờ lấy)
                                                </span>
                                            @elseif($borrow->status === 'cancelled' || $borrow->status === 'rejected')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                                    Đã hủy / Từ chối
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                    {{ ucfirst($borrow->status) }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-8 text-center text-slate-500 font-medium text-xs">
                                            Chưa ghi nhận lịch sử thuê/mượn sách nào cho thành viên này.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($borrows->hasPages())
                        <div class="p-4 bg-slate-50 border-t border-slate-200">
                            {{ $borrows->links() }}
                        </div>
                    @endif
                </div>

            </div>

        </div>
    </div>
</x-app-layout>
