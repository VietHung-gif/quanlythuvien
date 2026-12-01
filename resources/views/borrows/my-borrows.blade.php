<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-bold text-xl sm:text-2xl text-slate-900 tracking-tight flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                    {{ __('DANH SÁCH SÁCH TÔI MƯỢN') }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Theo dõi các đầu sách bạn đã đăng ký mượn, hạn trả và xin gia hạn trực tuyến</p>
            </div>
            <a href="{{ route('books.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-semibold text-xs tracking-wide uppercase bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs hover:shadow transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                Tra cứu thêm sách
            </a>
        </div>
    </x-slot>

    <div class="py-8" x-data="readerBorrowManager()">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- CỤM TOAST NOTIFICATIONS TRỰC QUAN -->
            <div class="fixed top-20 right-5 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none">
                <template x-for="toast in toasts" :key="toast.id">
                    <div class="pointer-events-auto p-4 rounded-2xl shadow-xl flex items-center justify-between gap-3 text-xs font-bold border transition transform duration-300"
                         :class="{
                             'bg-emerald-600 text-white border-emerald-500': toast.type === 'success',
                             'bg-amber-500 text-white border-amber-400': toast.type === 'warning',
                             'bg-rose-600 text-white border-rose-500': toast.type === 'error',
                             'bg-indigo-600 text-white border-indigo-500': toast.type === 'info' || toast.type === 'purple'
                         }"
                         x-transition:enter="ease-out duration-300"
                         x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="ease-in duration-200"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-2 scale-95">
                        <div class="flex items-center gap-2.5">
                            <template x-if="toast.type === 'success'">
                                <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                            </template>
                            <template x-if="toast.type === 'error'">
                                <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </template>
                            <template x-if="toast.type !== 'success' && toast.type !== 'error'">
                                <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </template>
                            <span x-text="toast.message"></span>
                        </div>
                        <button type="button" @click="removeToast(toast.id)" class="text-white/80 hover:text-white cursor-pointer ml-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </template>
            </div>

            <!-- Thông báo thành công từ Session -->
            @if (session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200/80 rounded-2xl shadow-xs flex items-center justify-between text-emerald-800">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <span class="text-sm font-semibold">{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            <!-- Thông báo lỗi từ Session -->
            @if (session('error'))
                <div class="p-4 bg-rose-50 border border-rose-200/80 rounded-2xl shadow-xs flex items-center justify-between text-rose-800">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-rose-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <span class="text-sm font-semibold">{{ session('error') }}</span>
                    </div>
                </div>
            @endif

            <!-- Bảng dữ liệu sách mượn -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between text-xs text-slate-500 bg-slate-50/50">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                        <span class="font-medium">Tổng số lượt đăng ký của bạn:</span>
                        <span class="font-bold text-indigo-600 text-sm">{{ $borrows->total() }}</span>
                    </div>
                    <div class="text-[11px] text-slate-400 font-medium">
                        Quy định: Độc giả thường được gia hạn tối đa 7 ngày, Hội viên VIP được gia hạn lên tới 30 ngày (Mọi yêu cầu đều chờ Admin & Thủ thư duyệt).
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                        <thead class="bg-slate-50/80 text-slate-500 uppercase text-[11px] font-semibold tracking-wider border-b border-slate-200">
                            <tr>
                                <th scope="col" class="px-6 py-3.5 w-16 text-center">STT</th>
                                <th scope="col" class="px-6 py-3.5">TÊN ĐẦU SÁCH</th>
                                <th scope="col" class="px-6 py-3.5">TÁC GIẢ</th>
                                <th scope="col" class="px-6 py-3.5">NGÀY GỬI / MƯỢN</th>
                                <th scope="col" class="px-6 py-3.5">HẠN TRẢ SÁCH</th>
                                <th scope="col" class="px-6 py-3.5">NGÀY THỰC TRẢ</th>
                                <th scope="col" class="px-6 py-3.5 text-center">TRẠNG THÁI</th>
                                <th scope="col" class="px-6 py-3.5 text-center">THAO TÁC</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-600">
                            @forelse ($borrows as $index => $borrow)
                                @php
                                    $isOverdue = $borrow->isOverdue();
                                    $overdueDays = $borrow->getOverdueDays();
                                    $renewalStatus = $borrow->renewal_status ?? 'none';
                                    $renewedTimes = $borrow->renewed_times ?? 0;
                                    $hasRenewed = $renewedTimes >= 1 || $renewalStatus === 'approved' || str_contains($borrow->notes ?? '', '[Gia hạn]') || str_contains($borrow->notes ?? '', '[Đồng ý gia hạn]');
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition-colors {{ $isOverdue ? 'bg-rose-50/30' : '' }}">
                                    <td class="px-6 py-4 whitespace-nowrap text-center font-mono text-xs text-slate-400">
                                        #{{ str_pad($borrows->firstItem() + $index, 3, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="font-semibold text-slate-900 text-sm">{{ $borrow->book->title }}</div>
                                        @if($borrow->notes)
                                            <div class="text-[11px] text-slate-400 mt-0.5 line-clamp-1 italic max-w-xs" title="{{ $borrow->notes }}">
                                                {{ $borrow->notes }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-slate-500 text-xs">
                                        {{ $borrow->book->author }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap font-mono text-xs text-slate-500">
                                        {{ $borrow->borrow_date ? $borrow->borrow_date->format('d/m/Y') : '—' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap font-mono text-xs">
                                        @if($borrow->status === 'pending')
                                            <span class="text-amber-600 italic">Dự kiến +{{ $borrow->due_date && $borrow->borrow_date ? max(1, $borrow->borrow_date->diffInDays($borrow->due_date)) : 14 }} ngày sau duyệt</span>
                                        @elseif($borrow->due_date)
                                            <div class="flex flex-col items-start">
                                                <span class="{{ $isOverdue ? 'text-rose-600 font-bold' : 'text-slate-700 font-medium' }}">
                                                    {{ $borrow->due_date->format('d/m/Y') }}
                                                </span>
                                                @if($isOverdue)
                                                    <span class="text-[10px] text-rose-600 font-bold">Quá hạn {{ $overdueDays }} ngày</span>
                                                @elseif($renewalStatus === 'pending')
                                                    <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 mt-0.5">Xin +7 ngày</span>
                                                @elseif($renewalStatus === 'approved')
                                                    <span class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 mt-0.5">Đã +7 ngày</span>
                                                @endif
                                            </div>
                                        @else
                                            <span>—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap font-mono text-xs">
                                        @if($borrow->return_date)
                                            <span class="text-emerald-700 font-semibold">{{ $borrow->return_date->format('d/m/Y') }}</span>
                                        @elseif($borrow->status === 'pending')
                                            <span class="text-slate-400 italic">Chờ duyệt mượn</span>
                                        @elseif($borrow->status === 'rejected')
                                            <span class="text-slate-400 italic">Đã đóng</span>
                                        @else
                                            <span class="text-slate-400 italic">Đang cầm giữ</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        @if($borrow->status === 'pending')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                                                <span>Chờ duyệt</span>
                                            </span>
                                        @elseif($borrow->status === 'rejected')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                <svg class="w-3 h-3 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                                <span>Bị từ chối</span>
                                            </span>
                                        @elseif($borrow->status === 'returned')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span>Đã trả sách</span>
                                            </span>
                                        @elseif($renewalStatus === 'pending')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-300">
                                                <svg class="w-3 h-3 text-amber-700 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                </svg>
                                                <span>{{ $isOverdue ? 'Hết hạn • Chờ duyệt' : 'Chờ duyệt gia hạn' }}</span>
                                            </span>
                                        @elseif($isOverdue)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                <svg class="w-3 h-3 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                                </svg>
                                                <span>Quá hạn</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                                                <span>Đang mượn</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center space-x-1.5">
                                        @if($borrow->status === 'pending')
                                            <form action="{{ route('borrows.cancel', $borrow->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Bạn có chắc chắn muốn hủy yêu cầu mượn cuốn sách này?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition cursor-pointer active:scale-95 shadow-2xs">
                                                    Hủy yêu cầu
                                                </button>
                                            </form>
                                        @elseif($borrow->status === 'borrowing')
                                            @if($renewalStatus === 'pending')
                                                {{-- ĐANG CHỜ DUYỆT: Hiện badge "ĐANG CHỜ ADMIN DUYỆT GIA HẠN" --}}
                                                <button type="button" 
                                                        disabled 
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-50 text-amber-800 border border-amber-300 shadow-2xs opacity-90 cursor-not-allowed"
                                                        title="Yêu cầu xin gia hạn (+{{ $borrow->renewal_days ?? 7 }} ngày) đang chờ Admin / Thủ thư phê duyệt">
                                                    <span class="inline-block w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
                                                    <span>{{ $isOverdue ? 'HẾT HẠN • CHỜ DUYỆT' : 'CHỜ DUYỆT (+'.($borrow->renewal_days ?? 7).'N)' }}</span>
                                                </button>
                                            @elseif($renewalStatus === 'approved' || $hasRenewed)
                                                {{-- ĐÃ ĐƯỢC GIA HẠN --}}
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-300 shadow-2xs" title="Đã được duyệt gia hạn (+{{ $borrow->renewal_days ?? 7 }} ngày)">
                                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                    <span>ĐÃ GIA HẠN (+{{ $borrow->renewal_days ?? 7 }}N)</span>
                                                </span>
                                            @elseif($renewalStatus === 'rejected')
                                                {{-- BỊ TỪ CHỐI GIA HẠN --}}
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs" title="{{ $borrow->notes ?? 'Ban Quản Trị đã từ chối yêu cầu gia hạn' }}">
                                                    <svg class="w-3.5 h-3.5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                                    </svg>
                                                    <span>TỪ CHỐI GIA HẠN</span>
                                                </span>
                                            @elseif($isVip)
                                                {{-- VIP ĐỘC GIẢ: Gia hạn linh hoạt tối đa 30 ngày --}}
                                                <button type="button" 
                                                        data-action="open-renewal-modal"
                                                        data-borrow-id="{{ $borrow->id }}"
                                                        data-book-title="{{ $borrow->book->title }}"
                                                        data-due-date="{{ $borrow->due_date ? $borrow->due_date->format('d/m/Y') : '' }}"
                                                        data-is-overdue="{{ $isOverdue ? '1' : '0' }}"
                                                        @click="openRenewalModal({{ $borrow->id }}, '{{ addslashes($borrow->book->title) }}', '{{ $borrow->due_date ? $borrow->due_date->format('d/m/Y') : '' }}', {{ $isOverdue ? 'true' : 'false' }})"
                                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black uppercase tracking-wider text-amber-950 bg-gradient-to-r from-amber-100 via-amber-200 to-yellow-300 hover:from-amber-200 hover:to-yellow-400 border border-amber-300/80 transition active:scale-95 shadow-2xs hover:shadow cursor-pointer"
                                                        title="Đặc quyền VIP: Gia hạn linh hoạt lên tới 30 ngày (Chờ Admin/Thủ thư duyệt)">
                                                    <span class="text-amber-700 font-bold">👑</span>
                                                    <span>GIA HẠN VIP (TỚI 30N)</span>
                                                </button>
                                            @else
                                                {{-- ĐỘC GIẢ TIÊU CHUẨN: Gia hạn từ 1-7 ngày, tối đa 3 cuốn --}}
                                                <button type="button" 
                                                        data-action="open-renewal-modal"
                                                        data-borrow-id="{{ $borrow->id }}"
                                                        data-book-title="{{ $borrow->book->title }}"
                                                        data-due-date="{{ $borrow->due_date ? $borrow->due_date->format('d/m/Y') : '' }}"
                                                        data-is-overdue="{{ $isOverdue ? '1' : '0' }}"
                                                        @click="openRenewalModal({{ $borrow->id }}, '{{ addslashes($borrow->book->title) }}', '{{ $borrow->due_date ? $borrow->due_date->format('d/m/Y') : '' }}', {{ $isOverdue ? 'true' : 'false' }})"
                                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-black uppercase tracking-wider text-white {{ $isOverdue ? 'bg-amber-600 hover:bg-amber-700' : 'bg-indigo-600 hover:bg-indigo-700' }} active:scale-95 shadow-xs hover:shadow transition cursor-pointer"
                                                        title="Gửi yêu cầu xin gia hạn từ 1-7 ngày (Tối đa 3 cuốn sách, chờ Admin/Thủ thư duyệt)">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    <span>{{ $isOverdue ? 'GIA HẠN (1-7 NGÀY)' : 'YÊU CẦU GIA HẠN (+1-7N)' }}</span>
                                                </button>
                                            @endif
                                        @else
                                            <span class="text-xs text-slate-400 font-mono">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-14 text-center text-slate-400">
                                        <div class="w-12 h-12 mx-auto rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 mb-3 shadow-2xs">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-semibold text-slate-700">Bạn chưa mượn hoặc gửi yêu cầu nào</p>
                                        <p class="text-xs text-slate-400 mt-1">Hãy khám phá kho tài liệu và gửi yêu cầu mượn trực tuyến nhé.</p>
                                        <div class="mt-4">
                                            <a href="{{ route('books.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs">
                                                Khám phá kho sách
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($borrows->hasPages())
                    <div class="p-4 bg-slate-50/60 border-t border-slate-200">
                        {{ $borrows->links() }}
                    </div>
                @endif
            </div>

        </div>

        <!-- ========================================================================= -->
        <!-- MODAL GIA HẠN MƯỢN SÁCH (POPUP CHỌN SỐ NGÀY & GỬI ADMIN / THỦ THƯ DUYỆT) -->
        <!-- ========================================================================= -->
        <div x-show="renewalModalOpen"
             x-cloak
             style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto"
             role="dialog"
             aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
                <!-- Overlay Backdrop -->
                <div x-show="renewalModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="if(!renewalSubmitting) renewalModalOpen = false"
                     class="fixed inset-0 transition-opacity bg-slate-900/60 backdrop-blur-sm"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <!-- Modal Dialog -->
                <div x-show="renewalModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block w-full max-w-lg p-6 sm:p-7 my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-3xl border border-slate-100 relative">

                    <!-- Close button -->
                    <button type="button"
                            :disabled="renewalSubmitting"
                            @click="renewalModalOpen = false"
                            class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 p-2 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>

                    <!-- Header -->
                    <div class="flex items-start gap-4 pb-5 border-b border-slate-100">
                        <div class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 shadow-sm"
                             :class="isVipUser ? 'bg-gradient-to-br from-amber-400 to-yellow-500 text-amber-950' : 'bg-gradient-to-br from-indigo-500 to-indigo-700 text-white'">
                            @if($isVip)
                                <span class="text-2xl">👑</span>
                            @else
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            @endif
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-black text-slate-900 tracking-tight">XIN GIA HẠN MƯỢN SÁCH</h3>
                                @if($isVip)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-amber-100 text-amber-900 border border-amber-300">
                                        VIP SCHOLAR (1-30 NGÀY)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        TIÊU CHUẨN (1-7 NGÀY)
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                Yêu cầu sẽ được chuyển đến <strong class="text-slate-800">Admin & Thủ thư</strong> phê duyệt trước khi cập nhật hạn mới.
                            </p>
                        </div>
                    </div>

                    <!-- Body Content -->
                    <div class="mt-5 space-y-5">
                        <!-- Thông tin tóm tắt phiếu mượn -->
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-500 font-medium">Tên đầu sách:</span>
                                <span class="font-mono font-bold text-slate-900 text-right truncate max-w-[240px]" x-text="renewalBookTitle"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-500 font-medium">Hạn trả hiện tại:</span>
                                <span class="font-mono font-bold text-slate-800" x-text="renewalDueDate || 'Đang cập nhật'"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs pt-2 border-t border-slate-200/60">
                                <span class="text-indigo-700 font-bold flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                    Hạn trả mới dự kiến:
                                </span>
                                <span class="font-mono font-extrabold text-sm text-emerald-600 bg-emerald-50 px-2.5 py-0.5 rounded-lg border border-emerald-200" x-text="calculatedNewDueDate"></span>
                            </div>
                        </div>

                        <!-- Chọn số ngày gia hạn -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-bold uppercase tracking-wider text-slate-700">
                                    Số ngày gia hạn thêm:
                                </label>
                                <span class="font-mono font-black text-indigo-600 text-base">
                                    +<span x-text="renewalDays"></span> ngày
                                </span>
                            </div>

                            <!-- Preset buttons -->
                            <div class="grid grid-cols-4 gap-2">
                                @if($isVip)
                                    <!-- VIP Presets: 7, 14, 21, 30 -->
                                    <button type="button"
                                            @click="renewalDays = 7"
                                            :class="renewalDays == 7 ? 'bg-amber-500 text-white font-black shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold'"
                                            class="py-2 text-xs rounded-xl transition cursor-pointer text-center">
                                        +7 ngày
                                    </button>
                                    <button type="button"
                                            @click="renewalDays = 14"
                                            :class="renewalDays == 14 ? 'bg-amber-500 text-white font-black shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold'"
                                            class="py-2 text-xs rounded-xl transition cursor-pointer text-center">
                                        +14 ngày
                                    </button>
                                    <button type="button"
                                            @click="renewalDays = 21"
                                            :class="renewalDays == 21 ? 'bg-amber-500 text-white font-black shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold'"
                                            class="py-2 text-xs rounded-xl transition cursor-pointer text-center">
                                        +21 ngày
                                    </button>
                                    <button type="button"
                                            @click="renewalDays = 30"
                                            :class="renewalDays == 30 ? 'bg-gradient-to-r from-amber-500 to-yellow-500 text-white font-black shadow-xs' : 'bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 font-bold'"
                                            class="py-2 text-xs rounded-xl transition cursor-pointer text-center">
                                        👑 +30n Max
                                    </button>
                                @else
                                    <!-- Standard Presets: 1, 3, 5, 7 -->
                                    <button type="button"
                                            @click="renewalDays = 1"
                                            :class="renewalDays == 1 ? 'bg-indigo-600 text-white font-black shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold'"
                                            class="py-2 text-xs rounded-xl transition cursor-pointer text-center">
                                        +1 ngày
                                    </button>
                                    <button type="button"
                                            @click="renewalDays = 3"
                                            :class="renewalDays == 3 ? 'bg-indigo-600 text-white font-black shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold'"
                                            class="py-2 text-xs rounded-xl transition cursor-pointer text-center">
                                        +3 ngày
                                    </button>
                                    <button type="button"
                                            @click="renewalDays = 5"
                                            :class="renewalDays == 5 ? 'bg-indigo-600 text-white font-black shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold'"
                                            class="py-2 text-xs rounded-xl transition cursor-pointer text-center">
                                        +5 ngày
                                    </button>
                                    <button type="button"
                                            @click="renewalDays = 7"
                                            :class="renewalDays == 7 ? 'bg-indigo-600 text-white font-black shadow-xs' : 'bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 font-bold'"
                                            class="py-2 text-xs rounded-xl transition cursor-pointer text-center">
                                        +7n (Tối đa)
                                    </button>
                                @endif
                            </div>

                            <!-- Slider & Input -->
                            <div class="flex items-center gap-3 pt-1">
                                <input type="range"
                                       min="1"
                                       max="{{ $isVip ? 30 : 7 }}"
                                       x-model.number="renewalDays"
                                       class="w-full h-2 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-indigo-600">
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <input type="number"
                                           min="1"
                                           max="{{ $isVip ? 30 : 7 }}"
                                           x-model.number="renewalDays"
                                           @input="if(renewalDays > {{ $isVip ? 30 : 7 }}) renewalDays = {{ $isVip ? 30 : 7 }}; if(renewalDays < 1) renewalDays = 1;"
                                           class="w-16 px-2.5 py-1.5 text-center font-mono font-bold text-sm rounded-xl border border-slate-300 focus:ring-2 focus:ring-indigo-500 focus:outline-hidden">
                                    <span class="text-xs font-semibold text-slate-500">ngày</span>
                                </div>
                            </div>

                            <div class="text-[11px] space-y-1">
                                @if($isVip)
                                    <p class="text-amber-700 font-medium flex items-center gap-1">
                                        <span>👑</span>
                                        <span>Đặc quyền VIP: Được lựa chọn gia hạn linh hoạt từ <strong>1 đến 30 ngày</strong> không giới hạn số sách!</span>
                                    </p>
                                @else
                                    <div class="p-2.5 rounded-xl bg-amber-50/80 border border-amber-200 text-amber-900 space-y-1">
                                        <div class="flex items-center gap-1 font-semibold text-amber-800">
                                            <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>Quy định độc giả chưa đăng ký VIP:</span>
                                        </div>
                                        <p class="text-[11px] text-amber-800/90 pl-4.5">
                                            • Số ngày gia hạn: Tối thiểu <strong>1 ngày</strong>, tối đa <strong>7 ngày</strong>.<br>
                                            • Giới hạn số lượng: Chỉ được gia hạn <strong>tối đa 3 cuốn sách</strong>.
                                        </p>
                                    </div>
                                    <div class="p-3.5 rounded-2xl bg-gradient-to-r from-amber-50 to-yellow-50 border border-amber-200 flex items-start gap-3 mt-2">
                                        <div class="text-xl shrink-0">👑</div>
                                        <div class="text-xs text-amber-950">
                                            <div class="font-bold">Muốn gia hạn dài ngày lên tới 30 ngày?</div>
                                            <p class="text-[11px] text-amber-800 mt-0.5 leading-relaxed">
                                                Nâng cấp <strong>Scholar VIP</strong> để được gia hạn tối đa 30 ngày/lượt, mượn 10 cuốn cùng lúc, miễn 100% tiền cọc và x2 điểm EXP!
                                            </p>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Lý do xin gia hạn (Notes) -->
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-slate-700">
                                Lý do gia hạn (không bắt buộc):
                            </label>
                            <textarea x-model="renewalReason"
                                      rows="2"
                                      placeholder="Ví dụ: Em cần thêm thời gian nghiên cứu tài liệu cho đề tài tốt nghiệp..."
                                      class="w-full text-xs rounded-xl border-slate-300 shadow-2xs focus:border-indigo-500 focus:ring-indigo-500 placeholder-slate-400 resize-none"></textarea>
                        </div>

                        <!-- Ghi chú quy trình -->
                        <div class="p-3 rounded-xl bg-slate-50 text-[11px] text-slate-500 flex items-start gap-2">
                            <svg class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Sau khi gửi, yêu cầu sẽ chuyển sang trạng thái <strong>Chờ duyệt</strong>. Admin hoặc Thủ thư thư viện sẽ thẩm định và phê duyệt cho bạn.</span>
                        </div>
                    </div>

                    <!-- Footer buttons -->
                    <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button type="button"
                                :disabled="renewalSubmitting"
                                @click="renewalModalOpen = false"
                                class="px-5 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                            Hủy bỏ
                        </button>
                        <button type="button"
                                :disabled="renewalSubmitting"
                                @click="submitRenewalRequest()"
                                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider text-white shadow-md hover:shadow-lg transition cursor-pointer active:scale-95 disabled:opacity-60"
                                :class="isVipUser ? 'bg-gradient-to-r from-amber-500 to-yellow-600 hover:from-amber-600 hover:to-yellow-700' : 'bg-indigo-600 hover:bg-indigo-700'">
                            <template x-if="renewalSubmitting">
                                <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                            </template>
                            <template x-if="!renewalSubmitting">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </template>
                            <span x-text="renewalSubmitting ? 'ĐANG GỬI...' : 'GỬI YÊU CẦU GIA HẠN'"></span>
                        </button>
                    </div>

                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        function readerBorrowManager() {
            return {
                toasts: [],
                renewalModalOpen: false,
                renewalBorrowId: null,
                renewalBookTitle: '',
                renewalDueDate: '',
                renewalIsOverdue: false,
                renewalDays: {{ $isVip ? 30 : 7 }},
                renewalMaxDays: {{ $maxRenewalDays ?? ($isVip ? 30 : 7) }},
                isVipUser: {{ $isVip ? 'true' : 'false' }},
                renewalReason: '',
                init() {
                    window.openRenewalModal = (borrowId, bookTitle, dueDateStr = '', isOverdue = false) => {
                        this.openRenewalModal(borrowId, bookTitle, dueDateStr, isOverdue);
                    };
                    window.addEventListener('open-renewal-modal', (e) => {
                        const d = e.detail || {};
                        this.openRenewalModal(d.borrowId || d.slipId, d.bookTitle || d.slipTitle, d.dueDateStr, d.isOverdue);
                    });
                },

                openRenewalModal(borrowId, bookTitle, dueDateStr = '', isOverdue = false) {
                    this.renewalBorrowId = borrowId;
                    this.renewalBookTitle = bookTitle;
                    this.renewalDueDate = dueDateStr;
                    this.renewalIsOverdue = !!isOverdue;
                    this.renewalDays = this.isVipUser ? 30 : 7;
                    this.renewalReason = '';
                    this.renewalSubmitting = false;
                    this.renewalModalOpen = true;
                },

                get calculatedNewDueDate() {
                    let baseDate = new Date();
                    if (!this.renewalIsOverdue && this.renewalDueDate) {
                        const parts = this.renewalDueDate.split(/[\/\-]/);
                        if (parts.length === 3) {
                            if (parts[0].length === 4) {
                                baseDate = new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2]));
                            } else {
                                baseDate = new Date(parseInt(parts[2]), parseInt(parts[1]) - 1, parseInt(parts[0]));
                            }
                        }
                    }
                    const days = parseInt(this.renewalDays) || (this.isVipUser ? 30 : 7);
                    const newDate = new Date(baseDate.getTime() + days * 24 * 60 * 60 * 1000);
                    const dd = String(newDate.getDate()).padStart(2, '0');
                    const mm = String(newDate.getMonth() + 1).padStart(2, '0');
                    const yyyy = newDate.getFullYear();
                    return `${dd}/${mm}/${yyyy}`;
                },

                async submitRenewalRequest() {
                    if (this.renewalSubmitting || !this.renewalBorrowId) return;
                    this.renewalSubmitting = true;
                    try {
                        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                        const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
                        const response = await fetch(`/borrows/${this.renewalBorrowId}/request-renewal`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                renewal_days: parseInt(this.renewalDays) || (this.isVipUser ? 30 : 7),
                                reason: this.renewalReason
                            })
                        });
                        const data = await response.json();
                        if (response.ok && data.success) {
                            this.showToast(data.message || 'Đã gửi yêu cầu gia hạn đến Ban Quản Trị thành công!', 'success');
                            this.renewalModalOpen = false;
                            setTimeout(() => {
                                window.location.reload();
                            }, 1000);
                        } else {
                            this.showToast(data.message || 'Có lỗi xảy ra khi gửi yêu cầu gia hạn', 'error');
                        }
                    } catch (err) {
                        console.error(err);
                        this.showToast('Lỗi kết nối máy chủ', 'error');
                    } finally {
                        this.renewalSubmitting = false;
                    }
                },

                showToast(message, type = 'info') {
                    const id = Date.now() + Math.random();
                    this.toasts.push({ id, message, type });
                    setTimeout(() => {
                        this.removeToast(id);
                    }, 4000);
                },

                removeToast(id) {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                },

                async handleRequestRenewal(event, borrowId, bookTitle) {
                    this.openRenewalModal(borrowId, bookTitle);
                }
            };
        }

        if (window.Alpine) {
            window.Alpine.data('readerBorrowManager', readerBorrowManager);
        } else {
            document.addEventListener('alpine:init', () => {
                window.Alpine.data('readerBorrowManager', readerBorrowManager);
            });
        }

        document.addEventListener('click', function(e) {
            const btn = e.target.closest('[data-action="open-renewal-modal"]');
            if (!btn) return;
            const borrowId = btn.getAttribute('data-borrow-id');
            const bookTitle = btn.getAttribute('data-book-title');
            const dueDate = btn.getAttribute('data-due-date') || '';
            const isOverdue = btn.getAttribute('data-is-overdue') === '1';
            if (window.openRenewalModal) {
                window.openRenewalModal(borrowId, bookTitle, dueDate, isOverdue);
            }
        });
    </script>
    @endpush
</x-app-layout>
