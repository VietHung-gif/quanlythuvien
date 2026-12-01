<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-bold text-xl sm:text-2xl text-slate-900 tracking-tight flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                    <span>THEO DÕI PHIẾU ĐĂNG KÝ MƯỢN</span>
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Giám sát tiến độ phê duyệt, trạng thái nhận sách và hạn trả theo từng phiếu mượn hoặc đầu sách</p>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('books.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-semibold text-xs tracking-wide uppercase bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs hover:shadow transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Đăng ký mượn thêm
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8" x-data="{
        detailModalOpen: false,
        detailLoading: false,
        slipData: null,
        renewalModalOpen: false,
        renewalSlipId: null,
        renewalSlipCode: '',
        renewalSlipTitle: '',
        renewalDueDate: '',
        renewalIsOverdue: false,
        renewalDays: {{ $isVip ? 30 : 7 }},
        renewalMaxDays: {{ $isVip ? 30 : 7 }},
        renewalMinDays: 1,
        isVipUser: {{ $isVip ? 'true' : 'false' }},
        renewalReason: '',
        renewalSubmitting: false,

        init() {
            window.openRenewalModal = (slipId, slipTitle, dueDateStr = '', isOverdue = false) => {
                this.openRenewalModal(slipId, slipTitle, dueDateStr, isOverdue);
            };
            window.addEventListener('open-renewal-modal', (e) => {
                const d = e.detail || {};
                this.openRenewalModal(d.slipId, d.slipTitle, d.dueDateStr, d.isOverdue);
            });
        },

        openRenewalModal(slipId, slipTitle, dueDateStr = '', isOverdue = false) {
            this.renewalSlipId = slipId;
            this.renewalSlipCode = slipTitle;
            this.renewalSlipTitle = slipTitle;
            this.renewalDueDate = dueDateStr;
            this.renewalIsOverdue = !!isOverdue;
            this.renewalDays = this.isVipUser ? 30 : 7;
            this.renewalMaxDays = this.isVipUser ? 30 : 7;
            this.renewalMinDays = 1;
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
            if (this.renewalSubmitting || !this.renewalSlipId) return;
            this.renewalSubmitting = true;
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const res = await fetch(`/borrows/${this.renewalSlipId}/request-renewal`, {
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
                const data = await res.json();
                if (data.success) {
                    alert(data.message || 'Đã gửi yêu cầu gia hạn đến Ban Quản Trị thành công!');
                    this.renewalModalOpen = false;
                    window.location.reload();
                } else {
                    alert(data.message || 'Không thể gửi yêu cầu gia hạn.');
                }
            } catch (err) {
                console.error(err);
                alert('Lỗi kết nối máy chủ khi gửi yêu cầu gia hạn.');
            } finally {
                this.renewalSubmitting = false;
            }
        },

        async openSlipDetail(borrowId) {
            this.detailLoading = true;
            this.detailModalOpen = true;
            this.slipData = null;
            try {
                const res = await fetch(`/borrows-detail/${borrowId}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.success) {
                    this.slipData = data;
                } else {
                    alert('Không thể tải chi tiết phiếu mượn.');
                    this.detailModalOpen = false;
                }
            } catch (err) {
                console.error(err);
                alert('Lỗi kết nối máy chủ khi tải chi tiết.');
                this.detailModalOpen = false;
            } finally {
                this.detailLoading = false;
            }
        },
        async requestSlipRenewal(borrowId, slipTitle) {
            this.openRenewalModal(borrowId, slipTitle);
        },
        printSlip() {
            window.print();
        }
    }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- THỐNG KÊ TỔNG QUAN -->
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3.5">
                <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs relative overflow-hidden group hover:border-indigo-300 transition">
                    <div class="text-[11px] font-semibold uppercase text-slate-500 tracking-wider">TỔNG PHIẾU</div>
                    <div class="text-2xl font-bold font-mono text-slate-900 mt-1">{{ $totalAll }}</div>
                    <div class="text-[11px] text-slate-400 mt-0.5">Tất cả lượt đăng ký</div>
                </div>

                <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs relative overflow-hidden group hover:border-amber-300 transition">
                    <div class="text-[11px] font-semibold uppercase text-amber-700 tracking-wider">CHỜ DUYỆT</div>
                    <div class="text-2xl font-bold font-mono text-amber-600 mt-1">{{ $totalPending }}</div>
                    <div class="text-[11px] text-slate-400 mt-0.5">Thủ thư đang thẩm định</div>
                </div>

                <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs relative overflow-hidden group hover:border-emerald-300 transition">
                    <div class="text-[11px] font-semibold uppercase text-emerald-700 tracking-wider">ĐÃ DUYỆT</div>
                    <div class="text-2xl font-bold font-mono text-emerald-600 mt-1">{{ $totalApproved }}</div>
                    <div class="text-[11px] text-slate-400 mt-0.5">Đã được phê duyệt</div>
                </div>

                <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs relative overflow-hidden group hover:border-indigo-300 transition">
                    <div class="text-[11px] font-semibold uppercase text-indigo-700 tracking-wider">CHƯA MƯỢN</div>
                    <div class="text-2xl font-bold font-mono text-indigo-600 mt-1">{{ $totalNotBorrowed }}</div>
                    <div class="text-[11px] text-slate-400 mt-0.5">Chờ bạn đến nhận sách</div>
                </div>

                <div class="col-span-2 sm:col-span-1 p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs relative overflow-hidden group hover:border-rose-300 transition">
                    <div class="text-[11px] font-semibold uppercase text-rose-700 tracking-wider">QUÁ HẠN</div>
                    <div class="text-2xl font-bold font-mono text-rose-600 mt-1">{{ $totalOverdue }}</div>
                    <div class="text-[11px] text-slate-400 mt-0.5">Cần hoàn trả gấp</div>
                </div>
            </div>

            <!-- THANH ĐIỀU HƯỚNG CHẾ ĐỘ XEM & BỘ LỌC TRẠNG THÁI -->
            <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <!-- HAI NÚT CHUYỂN ĐỔI CHẾ ĐỘ XEM -->
                    <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200 text-xs font-semibold">
                        <a href="{{ route('borrows.tracking', ['mode' => 'slip', 'status' => $status]) }}"
                           class="flex items-center gap-2 px-4 py-2 rounded-lg transition {{ $mode === 'slip' ? 'bg-white text-indigo-600 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            Theo phiếu mượn
                        </a>
                        <a href="{{ route('borrows.tracking', ['mode' => 'book', 'status' => $status]) }}"
                           class="flex items-center gap-2 px-4 py-2 rounded-lg transition {{ $mode === 'book' ? 'bg-white text-indigo-600 font-bold shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            Theo đầu sách
                        </a>
                        <a href="{{ route('borrows.my') }}"
                           class="flex items-center gap-1.5 px-3 py-2 rounded-lg transition text-slate-600 hover:text-indigo-600 hover:bg-slate-200/50"
                           title="Xem danh sách sách đang mượn và xin gia hạn chi tiết">
                            <svg class="w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span>Sách cá nhân & Gia hạn</span>
                        </a>
                    </div>

                    <!-- BỘ LỌC TRẠNG THÁI -->
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 text-xs font-medium">
                        <span class="text-slate-400 font-semibold text-[11px] uppercase me-1 shrink-0">Lọc:</span>

                        @php
                            $filterOptions = [
                                'all' => 'Tất cả',
                                'approved' => 'Đã duyệt',
                                'pending' => 'Chưa duyệt',
                                'borrowing' => 'Đã mượn',
                                'not_borrowed' => 'Chưa mượn',
                                'overdue' => 'Quá hạn',
                            ];
                        @endphp

                        @foreach($filterOptions as $key => $label)
                            <a href="{{ route('borrows.tracking', ['mode' => $mode, 'status' => $key]) }}"
                               class="px-3 py-1.5 rounded-lg border transition whitespace-nowrap {{ $status === $key ? 'bg-indigo-50 text-indigo-700 border-indigo-300 font-semibold shadow-2xs' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 hover:text-slate-900' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- CHẾ ĐỘ 1: THEO PHIẾU MƯỢN -->
            @if($mode === 'slip')
                <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-xs">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                            <thead class="bg-slate-50/80 text-slate-500 uppercase text-[11px] font-semibold tracking-wider border-b border-slate-200/80">
                                <tr>
                                    <th scope="col" class="px-5 py-3.5">Số phiếu</th>
                                    <th scope="col" class="px-5 py-3.5">Ngày lập phiếu</th>
                                    <th scope="col" class="px-5 py-3.5">Ngày duyệt</th>
                                    <th scope="col" class="px-5 py-3.5">Ngày hết hạn phiếu</th>
                                    <th scope="col" class="px-5 py-3.5 text-center">Trạng thái duyệt</th>
                                    <th scope="col" class="px-5 py-3.5 text-center">SL sách duyệt</th>
                                    <th scope="col" class="px-5 py-3.5 text-center">Tình hình mượn</th>
                                    <th scope="col" class="px-5 py-3.5 text-center">Ngày hẹn trả</th>
                                    <th scope="col" class="px-5 py-3.5 text-center">Gia hạn / Thao tác</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-600">
                                @forelse ($slips as $slip)
                                    <tr class="hover:bg-slate-50/70 transition-colors">
                                        <!-- Số phiếu (Clickable link mở modal chi tiết) -->
                                        <td class="px-5 py-4 whitespace-nowrap">
                                            <button type="button"
                                                    @click="openSlipDetail({{ $slip->id }})"
                                                    class="inline-flex items-center gap-1.5 font-mono font-bold text-sm text-indigo-600 hover:text-indigo-800 underline decoration-indigo-300 underline-offset-4 transition cursor-pointer">
                                                <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                {{ $slip->code }}
                                            </button>
                                        </td>

                                        <!-- Ngày lập phiếu -->
                                        <td class="px-5 py-4 whitespace-nowrap text-xs font-mono text-slate-500">
                                            {{ $slip->borrow_date ? $slip->borrow_date->format('d/m/Y') : '—' }}
                                        </td>

                                        <!-- Ngày duyệt -->
                                        <td class="px-5 py-4 whitespace-nowrap text-xs font-mono">
                                            @if($slip->approved_date)
                                                <span class="text-emerald-700 font-semibold">{{ $slip->approved_date->format('d/m/Y') }}</span>
                                            @else
                                                <span class="text-slate-400 italic">Chưa duyệt</span>
                                            @endif
                                        </td>

                                        <!-- Ngày hết hạn phiếu (hoặc hạn nhận sách) -->
                                        <td class="px-5 py-4 whitespace-nowrap text-xs font-mono text-slate-500">
                                            @if($slip->due_date)
                                                {{ $slip->due_date->format('d/m/Y') }}
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>

                                        <!-- Trạng thái duyệt -->
                                        <td class="px-5 py-4 whitespace-nowrap text-center">
                                            @if($slip->status === 'approved' || $slip->status === 'borrowing')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                                    Đã duyệt
                                                </span>
                                            @elseif($slip->status === 'pending')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                    Chưa duyệt
                                                </span>
                                            @elseif($slip->status === 'returned')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                                                    Đã hoàn tất
                                                </span>
                                            @elseif($slip->status === 'rejected')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span>
                                                    Từ chối
                                                </span>
                                            @endif
                                        </td>

                                        <!-- SL sách duyệt -->
                                        <td class="px-5 py-4 whitespace-nowrap text-center font-mono font-bold text-sm text-slate-900">
                                            {{ $slip->total_quantity ?? $slip->details->sum('quantity') }}
                                        </td>

                                        <!-- Tình hình mượn (Đã mượn / Chưa mượn) -->
                                        <td class="px-5 py-4 whitespace-nowrap text-center">
                                            @if($slip->borrow_status === 'Đã mượn' || $slip->status === 'borrowing')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                                                    <span>Đã mượn</span>
                                                </span>
                                            @elseif($slip->status === 'returned')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                    <span>Đã trả sách</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                    <span>Chưa mượn</span>
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Ngày hẹn trả -->
                                        <td class="px-5 py-4 whitespace-nowrap text-center text-xs font-mono">
                                            @if($slip->due_date)
                                                @php
                                                    $isOverdue = $slip->status === 'borrowing' && $slip->due_date->isPast();
                                                @endphp
                                                <span class="{{ $isOverdue ? 'text-rose-600 font-bold bg-rose-50 px-2 py-0.5 rounded border border-rose-200' : 'text-slate-700' }}">
                                                    {{ $slip->due_date->format('d/m/Y') }}
                                                </span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>

                                        <!-- CỘT GIA HẠN / THAO TÁC CHO ĐỘC GIẢ -->
                                        <td class="px-5 py-4 whitespace-nowrap text-center">
                                            @php
                                                $isOverdue = ($slip->status === 'borrowing' || $slip->borrow_status === 'Đã mượn') && $slip->due_date && $slip->due_date->isPast();
                                                $isBorrowing = ($slip->status === 'borrowing' || $slip->status === 'approved' || $slip->borrow_status === 'Đã mượn') && $slip->status !== 'returned' && $slip->status !== 'rejected';
                                                $renewStatus = $slip->renewal_status ?? 'none';
                                                $maxAllowed = $isVip ? 2 : 1;
                                                $canRenew = $isBorrowing && $slip->borrow_status !== 'Chưa mượn' && $renewStatus === 'none' && ($slip->renewed_times ?? 0) < $maxAllowed;
                                            @endphp

                                            @if($renewStatus === 'pending')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-300 shadow-2xs animate-pulse" title="Yêu cầu xin gia hạn (+{{ $slip->renewal_days ?? 7 }} ngày) đang chờ Admin và Thủ thư duyệt">
                                                    <svg class="w-3.5 h-3.5 text-amber-700 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                    </svg>
                                                    <span>{{ $isOverdue ? 'Hết hạn • Chờ duyệt' : 'Chờ duyệt (+'.($slip->renewal_days ?? 7).'n)' }}</span>
                                                </span>
                                            @elseif($renewStatus === 'approved' || ($slip->renewed_times ?? 0) >= $maxAllowed)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300 shadow-2xs" title="Đã được Admin / Thủ thư duyệt gia hạn (+{{ $slip->renewal_days ?? 7 }} ngày)">
                                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                    <span>Đã gia hạn (+{{ $slip->renewal_days ?? 7 }}n)</span>
                                                </span>
                                            @elseif($renewStatus === 'rejected')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs" title="Yêu cầu xin gia hạn bị từ chối">
                                                    <svg class="w-3.5 h-3.5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                                    </svg>
                                                    <span>Từ chối gia hạn</span>
                                                </span>
                                            @elseif($canRenew)
                                                @if($isVip)
                                                    <button type="button"
                                                            data-action="open-renewal-modal"
                                                            data-slip-id="{{ $slip->id }}"
                                                            data-slip-code="{{ $slip->code }}"
                                                            data-due-date="{{ $slip->due_date ? $slip->due_date->format('d/m/Y') : '' }}"
                                                            data-is-overdue="{{ $isOverdue ? '1' : '0' }}"
                                                            @click="openRenewalModal({{ $slip->id }}, '{{ addslashes($slip->code) }}', '{{ $slip->due_date ? $slip->due_date->format('d/m/Y') : '' }}', {{ $isOverdue ? 'true' : 'false' }})"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-black text-amber-950 bg-gradient-to-r from-amber-100 via-amber-200 to-yellow-300 hover:from-amber-200 hover:to-yellow-400 border border-amber-300/80 transition shadow-2xs hover:shadow active:scale-95 cursor-pointer whitespace-nowrap"
                                                            title="Đặc quyền VIP: Gia hạn linh hoạt lên tới 30 ngày (Chờ Admin/Thủ thư duyệt)">
                                                        <span class="text-amber-700">👑</span>
                                                        <span>Gia hạn VIP (Tới 30n)</span>
                                                    </button>
                                                @else
                                                    <button type="button"
                                                            data-action="open-renewal-modal"
                                                            data-slip-id="{{ $slip->id }}"
                                                            data-slip-code="{{ $slip->code }}"
                                                            data-due-date="{{ $slip->due_date ? $slip->due_date->format('d/m/Y') : '' }}"
                                                            data-is-overdue="{{ $isOverdue ? '1' : '0' }}"
                                                            @click="openRenewalModal({{ $slip->id }}, '{{ addslashes($slip->code) }}', '{{ $slip->due_date ? $slip->due_date->format('d/m/Y') : '' }}', {{ $isOverdue ? 'true' : 'false' }})"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-black {{ $isOverdue ? 'text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-300' : 'text-indigo-700 bg-indigo-50 hover:bg-indigo-100 hover:text-indigo-800 border border-indigo-200 hover:border-indigo-300' }} transition shadow-2xs active:scale-95 cursor-pointer whitespace-nowrap"
                                                            title="Gia hạn sách từ 1-7 ngày (Tối đa 3 cuốn sách, chờ Admin/Thủ thư duyệt)">
                                                        <svg class="w-3.5 h-3.5 {{ $isOverdue ? 'text-amber-600' : 'text-indigo-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                        </svg>
                                                        <span>{{ $isOverdue ? 'Gia hạn (1-7 ngày)' : 'Gia hạn (+1-7 ngày)' }}</span>
                                                    </button>
                                                @endif
                                            @elseif($isOverdue)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs" title="Sách đã quá hạn, vui lòng mang đến quầy thư viện trả và nộp phạt">
                                                    <svg class="w-3.5 h-3.5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                                    </svg>
                                                    <span>Quá hạn trả</span>
                                                </span>
                                            @elseif($slip->status === 'returned')
                                                <span class="text-xs text-slate-400 font-mono">Đã hoàn tất</span>
                                            @else
                                                <span class="text-xs text-slate-400 font-mono">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="px-6 py-16 text-center text-slate-400">
                                            <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 mb-3 shadow-2xs">
                                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                            </div>
                                            <p class="text-sm font-semibold text-slate-700">Chưa có phiếu đăng ký nào</p>
                                            <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                                                Không có dữ liệu phiếu mượn tương ứng với bộ lọc đã chọn. Hãy thêm sách vào giỏ để đăng ký nhé!
                                            </p>
                                            <div class="mt-4">
                                                <a href="{{ route('books.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs">
                                                    Khám phá kho sách ngay
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($slips && $slips->hasPages())
                        <div class="p-4 bg-slate-50/60 border-t border-slate-200/80">
                            {{ $slips->links() }}
                        </div>
                    @endif
                </div>
            @endif

            <!-- CHẾ ĐỘ 2: THEO ĐẦU SÁCH -->
            @if($mode === 'book')
                <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-xs">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                            <thead class="bg-slate-50/80 text-slate-500 uppercase text-[11px] font-semibold tracking-wider border-b border-slate-200/80">
                                <tr>
                                    <th scope="col" class="px-5 py-3.5">Nhan đề & Đầu sách</th>
                                    <th scope="col" class="px-5 py-3.5">Số phiếu</th>
                                    <th scope="col" class="px-5 py-3.5">Tác giả</th>
                                    <th scope="col" class="px-5 py-3.5">Ngày lập phiếu</th>
                                    <th scope="col" class="px-5 py-3.5">Ngày duyệt</th>
                                    <th scope="col" class="px-5 py-3.5 text-center">Trạng thái</th>
                                    <th scope="col" class="px-5 py-3.5 text-center">Tình hình mượn</th>
                                    <th scope="col" class="px-5 py-3.5 text-center">Ngày hẹn trả</th>
                                    <th scope="col" class="px-5 py-3.5 text-center">Gia hạn / Thao tác</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-600">
                                @forelse ($bookItems as $item)
                                    @php
                                        $slip = $item->borrow;
                                        $book = $item->book;
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 transition-colors">
                                        <!-- Nhan đề & Đầu sách -->
                                        <td class="px-5 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-14 rounded-lg overflow-hidden bg-slate-100 border border-slate-200 shrink-0 shadow-2xs">
                                                    <img src="{{ $book->cover_url }}"
                                                         alt="{{ $book->title }}"
                                                         class="w-full h-full object-cover"
                                                         onerror="this.onerror=null; this.src='https://placehold.co/400x600/1e293b/00f0ff?text=2P';">
                                                </div>
                                                <div class="min-w-0 max-w-xs">
                                                    <div class="font-semibold text-slate-900 text-sm truncate hover:text-indigo-600 transition" title="{{ $book->title }}">
                                                        {{ $book->title }}
                                                    </div>
                                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                                        Số lượng mượn: <strong class="text-slate-800">{{ $item->quantity }}</strong>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Số phiếu -->
                                        <td class="px-5 py-4 whitespace-nowrap">
                                            <button type="button"
                                                    @click="openSlipDetail({{ $slip->id }})"
                                                    class="font-mono font-bold text-sm text-indigo-600 hover:text-indigo-800 underline decoration-indigo-300 underline-offset-4 transition cursor-pointer">
                                                {{ $slip->code }}
                                            </button>
                                        </td>

                                        <!-- Tác giả -->
                                        <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-500 font-medium">
                                            {{ $book->author }}
                                        </td>

                                        <!-- Ngày lập phiếu -->
                                        <td class="px-5 py-4 whitespace-nowrap text-xs font-mono text-slate-500">
                                            {{ $slip->borrow_date ? $slip->borrow_date->format('d/m/Y') : '—' }}
                                        </td>

                                        <!-- Ngày duyệt -->
                                        <td class="px-5 py-4 whitespace-nowrap text-xs font-mono">
                                            @if($slip->approved_date)
                                                <span class="text-emerald-700 font-semibold">{{ $slip->approved_date->format('d/m/Y') }}</span>
                                            @else
                                                <span class="text-slate-400 italic">Chưa duyệt</span>
                                            @endif
                                        </td>

                                        <!-- Trạng thái -->
                                        <td class="px-5 py-4 whitespace-nowrap text-center">
                                            @if($slip->status === 'approved' || $slip->status === 'borrowing')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    Đã duyệt
                                                </span>
                                            @elseif($slip->status === 'pending')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                    Chưa duyệt
                                                </span>
                                            @elseif($slip->status === 'returned')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                    Đã trả
                                                </span>
                                            @elseif($slip->status === 'rejected')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                    Từ chối
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Tình hình mượn -->
                                        <td class="px-5 py-4 whitespace-nowrap text-center">
                                            @if($slip->borrow_status === 'Đã mượn' || $slip->status === 'borrowing')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                    Đã mượn
                                                </span>
                                            @elseif($slip->status === 'returned')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    Đã trả
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                                    Chưa mượn
                                                </span>
                                            @endif
                                        </td>

                                        <!-- Ngày hẹn trả -->
                                        <td class="px-5 py-4 whitespace-nowrap text-center text-xs font-mono">
                                            @if($slip->due_date)
                                                @php
                                                    $isOverdue = $slip->status === 'borrowing' && $slip->due_date->isPast();
                                                @endphp
                                                <span class="{{ $isOverdue ? 'text-rose-600 font-bold bg-rose-50 px-2 py-0.5 rounded border border-rose-200' : 'text-slate-700' }}">
                                                    {{ $slip->due_date->format('d/m/Y') }}
                                                </span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>

                                        <!-- CỘT GIA HẠN / THAO TÁC CHO ĐỘC GIẢ (THEO ĐẦU SÁCH) -->
                                        <td class="px-5 py-4 whitespace-nowrap text-center">
                                            @php
                                                $isOverdue = ($slip->status === 'borrowing' || $slip->borrow_status === 'Đã mượn') && $slip->due_date && $slip->due_date->isPast();
                                                $isBorrowing = ($slip->status === 'borrowing' || $slip->status === 'approved' || $slip->borrow_status === 'Đã mượn') && $slip->status !== 'returned' && $slip->status !== 'rejected';
                                                $renewStatus = $slip->renewal_status ?? 'none';
                                                $maxAllowed = $isVip ? 2 : 1;
                                                $canRenew = $isBorrowing && $slip->borrow_status !== 'Chưa mượn' && $renewStatus === 'none' && ($slip->renewed_times ?? 0) < $maxAllowed;
                                            @endphp

                                            @if($renewStatus === 'pending')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-300 shadow-2xs animate-pulse" title="Yêu cầu xin gia hạn (+{{ $slip->renewal_days ?? 7 }} ngày) đang chờ Admin và Thủ thư duyệt">
                                                    <svg class="w-3.5 h-3.5 text-amber-700 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                    </svg>
                                                    <span>{{ $isOverdue ? 'Hết hạn • Chờ duyệt' : 'Chờ duyệt (+'.($slip->renewal_days ?? 7).'n)' }}</span>
                                                </span>
                                            @elseif($renewStatus === 'approved' || ($slip->renewed_times ?? 0) >= $maxAllowed)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300 shadow-2xs" title="Đã được Admin / Thủ thư duyệt gia hạn (+{{ $slip->renewal_days ?? 7 }} ngày)">
                                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                    <span>Đã gia hạn (+{{ $slip->renewal_days ?? 7 }}n)</span>
                                                </span>
                                            @elseif($renewStatus === 'rejected')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs" title="Yêu cầu xin gia hạn bị từ chối">
                                                    <svg class="w-3.5 h-3.5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                                    </svg>
                                                    <span>Từ chối</span>
                                                </span>
                                            @elseif($canRenew)
                                                @if($isVip)
                                                    <button type="button"
                                                            data-action="open-renewal-modal"
                                                            data-slip-id="{{ $slip->id }}"
                                                            data-slip-code="{{ $book->title . ' (' . $slip->code . ')' }}"
                                                            data-due-date="{{ $slip->due_date ? $slip->due_date->format('d/m/Y') : '' }}"
                                                            data-is-overdue="{{ $isOverdue ? '1' : '0' }}"
                                                            @click="openRenewalModal({{ $slip->id }}, '{{ addslashes($book->title . ' (' . $slip->code . ')') }}', '{{ $slip->due_date ? $slip->due_date->format('d/m/Y') : '' }}', {{ $isOverdue ? 'true' : 'false' }})"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-black text-amber-950 bg-gradient-to-r from-amber-100 via-amber-200 to-yellow-300 hover:from-amber-200 hover:to-yellow-400 border border-amber-300/80 transition shadow-2xs hover:shadow active:scale-95 cursor-pointer whitespace-nowrap"
                                                            title="Đặc quyền VIP: Gia hạn linh hoạt lên tới 30 ngày (Chờ Admin/Thủ thư duyệt)">
                                                        <span class="text-amber-700">👑</span>
                                                        <span>Gia hạn VIP (Tới 30n)</span>
                                                    </button>
                                                @else
                                                    <button type="button"
                                                            data-action="open-renewal-modal"
                                                            data-slip-id="{{ $slip->id }}"
                                                            data-slip-code="{{ $book->title . ' (' . $slip->code . ')' }}"
                                                            data-due-date="{{ $slip->due_date ? $slip->due_date->format('d/m/Y') : '' }}"
                                                            data-is-overdue="{{ $isOverdue ? '1' : '0' }}"
                                                            @click="openRenewalModal({{ $slip->id }}, '{{ addslashes($book->title . ' (' . $slip->code . ')') }}', '{{ $slip->due_date ? $slip->due_date->format('d/m/Y') : '' }}', {{ $isOverdue ? 'true' : 'false' }})"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-black {{ $isOverdue ? 'text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-300' : 'text-indigo-700 bg-indigo-50 hover:bg-indigo-100 hover:text-indigo-800 border border-indigo-200 hover:border-indigo-300' }} transition shadow-2xs active:scale-95 cursor-pointer whitespace-nowrap"
                                                            title="Gia hạn sách từ 1-7 ngày (Tối đa 3 cuốn sách, chờ Admin/Thủ thư duyệt)">
                                                        <svg class="w-3.5 h-3.5 {{ $isOverdue ? 'text-amber-600' : 'text-indigo-600' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                        </svg>
                                                        <span>{{ $isOverdue ? 'Gia hạn (1-7 ngày)' : 'Gia hạn (+1-7 ngày)' }}</span>
                                                    </button>
                                                @endif
                                            @elseif($isOverdue)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs" title="Quá hạn trả sách">
                                                    <svg class="w-3.5 h-3.5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                                    </svg>
                                                    <span>Quá hạn</span>
                                                </span>
                                            @elseif($slip->status === 'returned')
                                                <span class="text-xs text-slate-400 font-mono">Đã hoàn tất</span>
                                            @else
                                                <span class="text-xs text-slate-400 font-mono">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="px-6 py-16 text-center text-slate-400">
                                            <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 mb-3 shadow-2xs">
                                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                                </svg>
                                            </div>
                                            <p class="text-sm font-semibold text-slate-700">Chưa có đầu sách nào trong phiếu</p>
                                            <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                                                Không có đầu sách nào tương ứng với bộ lọc đã chọn.
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($bookItems && $bookItems->hasPages())
                        <div class="p-4 bg-slate-50/60 border-t border-slate-200/80">
                            {{ $bookItems->links() }}
                        </div>
                    @endif
                </div>
            @endif

        </div>

        <!-- ========================================================================= -->
        <!-- MODAL XEM CHI TIẾT PHIẾU MƯỢN (POPUP BẢNG DANH SÁCH ĐẦU SÁCH TRONG PHIẾU) -->
        <!-- ========================================================================= -->
        <div x-show="detailModalOpen"
             x-cloak
             style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto"
             role="dialog"
             aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="detailModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="detailModalOpen = false"
                     class="fixed inset-0 transition-opacity bg-slate-900/40 backdrop-blur-xs"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

                <div x-show="detailModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full border border-slate-200 p-6 relative">

                    <!-- Modal Header -->
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-5">
                        <div class="flex items-center gap-3">
                            <span class="w-3 h-3 rounded-full bg-indigo-600"></span>
                            <div>
                                <h3 class="font-bold text-lg text-slate-900 flex items-center gap-2">
                                    <span>Chi tiết phiếu mượn:</span>
                                    <span class="text-indigo-600 font-mono" x-text="slipData ? slipData.code : '...'"></span>
                                </h3>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Độc giả: <strong class="text-slate-800" x-text="slipData ? slipData.borrower_name : ''"></strong>
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="printSlip()" title="In phiếu mượn" class="text-slate-500 hover:text-indigo-600 hover:bg-slate-50 p-2 rounded-xl border border-slate-200 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                            </button>
                            <button type="button" @click="detailModalOpen = false" class="text-slate-400 hover:text-slate-700 transition p-2 rounded-xl hover:bg-slate-50">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Loading State -->
                    <div x-show="detailLoading" class="py-16 text-center space-y-3">
                        <div class="inline-block w-8 h-8 border-2 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
                        <p class="text-xs text-slate-400">Đang nạp dữ liệu chi tiết phiếu mượn...</p>
                    </div>

                    <!-- Modal Body (Data Loaded) -->
                    <div x-show="!detailLoading && slipData" class="space-y-5">
                        <!-- Thông tin metadata của phiếu -->
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs">
                            <div>
                                <div class="text-slate-400 font-semibold text-[10px] uppercase">Ngày lập phiếu</div>
                                <div class="font-bold text-slate-800 font-mono mt-0.5" x-text="slipData ? slipData.borrow_date : ''"></div>
                            </div>
                            <div>
                                <div class="text-slate-400 font-semibold text-[10px] uppercase">Thời hạn mượn</div>
                                <div class="font-bold text-indigo-700 font-mono mt-0.5" x-text="slipData ? (slipData.borrow_days || 14) + ' ngày' : '14 ngày'"></div>
                            </div>
                            <div>
                                <div class="text-slate-400 font-semibold text-[10px] uppercase">Ngày duyệt</div>
                                <div class="font-bold text-emerald-700 font-mono mt-0.5" x-text="slipData ? slipData.approved_date : ''"></div>
                            </div>
                            <div>
                                <div class="text-slate-400 font-semibold text-[10px] uppercase">Ngày hẹn trả</div>
                                <div class="font-bold text-indigo-600 font-mono mt-0.5" x-text="slipData ? slipData.due_date : ''"></div>
                            </div>
                            <div>
                                <div class="text-slate-400 font-semibold text-[10px] uppercase">Tình hình mượn</div>
                                <div class="font-bold text-slate-800 mt-0.5" x-text="slipData ? slipData.borrow_status : ''"></div>
                            </div>
                        </div>

                        <!-- Bảng chi tiết các đầu sách trong phiếu -->
                        <div class="border border-slate-200/80 rounded-xl overflow-hidden shadow-2xs">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                                    <thead class="bg-slate-50 text-slate-500 uppercase font-semibold">
                                        <tr>
                                            <th class="px-4 py-3">STT</th>
                                            <th class="px-4 py-3">Nhan đề sách</th>
                                            <th class="px-4 py-3 text-center">SL mượn</th>
                                            <th class="px-4 py-3">Tác giả</th>
                                            <th class="px-4 py-3">Loại sách</th>
                                            <th class="px-4 py-3">Nhà xuất bản</th>
                                            <th class="px-4 py-3 text-center">Năm XB</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-slate-600">
                                        <template x-if="slipData && slipData.items">
                                            <template x-for="(item, idx) in slipData.items" :key="item.id">
                                                <tr class="hover:bg-slate-50/70">
                                                    <td class="px-4 py-3 font-mono text-slate-400 text-center" x-text="idx + 1"></td>
                                                    <td class="px-4 py-3">
                                                        <div class="flex items-center gap-2.5">
                                                            <img :src="item.cover_url"
                                                                 :alt="item.title"
                                                                 class="w-7 h-10 rounded object-cover border border-slate-200 bg-slate-50 shrink-0"
                                                                 onerror="this.onerror=null; this.src='https://placehold.co/400x600/1e293b/00f0ff?text=2P';">
                                                            <span class="font-semibold text-slate-900 text-xs" x-text="item.title"></span>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3 text-center font-bold font-mono text-indigo-600" x-text="item.quantity"></td>
                                                    <td class="px-4 py-3 text-slate-500" x-text="item.author"></td>
                                                    <td class="px-4 py-3">
                                                        <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200" x-text="item.category"></span>
                                                    </td>
                                                    <td class="px-4 py-3 text-slate-500" x-text="item.publisher"></td>
                                                    <td class="px-4 py-3 text-center font-mono text-slate-500" x-text="item.publish_year"></td>
                                                </tr>
                                            </template>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Ghi chú nếu có -->
                        <template x-if="slipData && slipData.notes">
                            <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 text-xs">
                                <div class="flex items-center gap-1.5 font-bold text-amber-900 uppercase text-[11px] mb-1">
                                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                                    </svg>
                                    <span>Ghi chú mượn của độc giả:</span>
                                </div>
                                <p class="text-slate-700 whitespace-pre-line bg-white p-2.5 rounded-lg border border-amber-100" x-text="slipData.notes"></p>
                            </div>
                        </template>

                        <!-- Footer -->
                        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-slate-100">
                            <div class="text-xs text-slate-500">
                                Tổng số sách đăng ký: <strong class="text-indigo-600 font-mono text-sm" x-text="slipData ? slipData.total_quantity : 0"></strong> cuốn
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <template x-if="slipData && slipData.can_renew">
                                    <button type="button"
                                            @click="detailModalOpen = false; openRenewalModal(slipData.id, slipData.code, slipData.due_date, slipData.is_overdue)"
                                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-black shadow-2xs transition cursor-pointer active:scale-95"
                                            :class="isVipUser ? 'text-amber-950 bg-gradient-to-r from-amber-100 via-amber-200 to-yellow-300 hover:from-amber-200 hover:to-yellow-400 border border-amber-300' : 'text-white bg-indigo-600 hover:bg-indigo-700'">
                                        <template x-if="isVipUser">
                                            <span class="text-amber-700">👑</span>
                                        </template>
                                        <template x-if="!isVipUser">
                                            <svg class="w-3.5 h-3.5 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                            </svg>
                                        </template>
                                        <span x-text="isVipUser ? 'Gia hạn VIP (Tới 30 ngày)' : 'Yêu cầu gia hạn (+7 ngày)'"></span>
                                    </button>
                                </template>
                                <template x-if="slipData && slipData.renewal_status === 'pending'">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-50 text-amber-800 border border-amber-300">
                                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        <span x-text="'Đang chờ duyệt (+' + (slipData.renewal_days || 7) + 'n)'"></span>
                                    </span>
                                </template>
                                <template x-if="slipData && slipData.renewal_status === 'approved'">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-300">
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span x-text="'Đã gia hạn (+' + (slipData.renewal_days || 7) + 'n)'"></span>
                                    </span>
                                </template>

                                <button type="button"
                                        @click="printSlip()"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 shadow-2xs transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                    </svg>
                                    In phiếu mượn
                                </button>
                                <button type="button"
                                        @click="detailModalOpen = false"
                                        class="px-5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                                    Đóng
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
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
                                <span class="text-slate-500 font-medium">Phiếu / Đầu sách:</span>
                                <span class="font-mono font-bold text-slate-900 text-right truncate max-w-[240px]" x-text="renewalSlipTitle"></span>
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
                                            <span>Quy định độc giả chưa nâng cấp VIP:</span>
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
                            <span>Sau khi gửi, phiếu sẽ chuyển sang trạng thái <strong>Chờ duyệt</strong>. Admin hoặc Thủ thư thư viện sẽ thẩm định và phê duyệt cho bạn.</span>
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

    <style>
        @media print {
            nav, header, footer, .py-8 > div:first-child {
                display: none !important;
            }
            body {
                background: white !important;
                color: black !important;
            }
            .fixed[role="dialog"] {
                position: static !important;
                display: block !important;
                overflow: visible !important;
                padding: 0 !important;
            }
            .fixed[role="dialog"] > div > div:first-child {
                display: none !important;
            }
            .fixed[role="dialog"] .relative {
                border: 1px solid #cbd5e1 !important;
                box-shadow: none !important;
                max-width: 100% !important;
                width: 100% !important;
                padding: 24px !important;
            }
            .fixed[role="dialog"] button {
                display: none !important;
            }
        }
    </style>

    @push('scripts')
    <script>
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('[data-action="open-renewal-modal"]');
            if (!btn) return;
            const slipId = btn.getAttribute('data-slip-id');
            const slipCode = btn.getAttribute('data-slip-code');
            const dueDate = btn.getAttribute('data-due-date') || '';
            const isOverdue = btn.getAttribute('data-is-overdue') === '1';
            if (window.openRenewalModal) {
                window.openRenewalModal(slipId, slipCode, dueDate, isOverdue);
            }
        });
    </script>
    @endpush
</x-app-layout>
