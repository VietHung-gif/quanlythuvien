<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="font-black text-2xl sm:text-3xl text-slate-950 tracking-tight flex items-center gap-3">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-slate-900 text-white shadow-xs">
                        <svg class="w-5 h-5 text-amber-400" fill="currentColor" viewBox="0 0 24 24"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>
                    </span>
                    <span>QUẢN LÝ THÀNH VIÊN & PHÂN QUYỀN (RBAC)</span>
                </h1>
                <p class="text-base font-semibold text-slate-800 mt-1">
                    Thiết lập và phân chia quyền hạn giữa Quản Trị Viên (Admin), Thủ Thư (Librarian) và Độc Giả (Reader).
                </p>
            </div>
            <div x-data="{ isEditing: false, isSaving: false }"
                 @inline-edit-toggled.window="isEditing = $event.detail.isEditing"
                 @inline-edit-saving.window="isSaving = $event.detail.isSaving"
                 class="flex items-center gap-2">
                <span class="bg-slate-900 text-white font-bold text-xs px-3 py-1.5 rounded-lg shadow-xs tracking-wider uppercase inline-flex items-center gap-1.5 shrink-0">
                    <svg class="w-3.5 h-3.5 text-amber-400" fill="currentColor" viewBox="0 0 24 24"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>
                    <span>KHU VỰC QUẢN TRỊ TỐI CAO</span>
                </span>

                <!-- Icon hình bút chì: Chỉnh sửa nâng cao -->
                <div class="relative group inline-flex items-center">
                    <button type="button" 
                            @click="$dispatch('toggle-inline-edit')" 
                            :class="isEditing ? 'bg-amber-500 text-white border-amber-600 ring-2 ring-amber-300 shadow-md' : 'bg-white text-slate-700 hover:text-amber-600 hover:bg-amber-50 border-slate-300 shadow-xs'"
                            class="p-2 rounded-lg border transition-all duration-200 cursor-pointer flex items-center justify-center focus:outline-none"
                            title="Chỉnh sửa nâng cao"
                            aria-label="Chỉnh sửa nâng cao">
                        <!-- Heroicons Pencil Square (Bút chì) -->
                        <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                        </svg>
                    </button>

                    <!-- Tooltip chữ: "Chỉnh sửa nâng cao" khi hover -->
                    <div class="absolute right-0 top-full mt-2 hidden group-hover:flex items-center justify-center pointer-events-none z-50">
                        <div class="bg-slate-900 text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-xl whitespace-nowrap flex items-center gap-1.5 border border-slate-700">
                            <svg class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                            <span>Chỉnh sửa nâng cao</span>
                        </div>
                    </div>
                </div>

                <!-- Nút Lưu thay đổi trên thanh Header (xuất hiện khi đang bật chế độ chỉnh sửa) -->
                <button type="button" 
                        x-show="isEditing" 
                        x-cloak
                        @click="$dispatch('save-all-users')" 
                        :disabled="isSaving"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-3 py-1.5 rounded-lg shadow-xs tracking-wider uppercase inline-flex items-center gap-1.5 transition-all duration-200 cursor-pointer disabled:opacity-50">
                    <template x-if="!isSaving">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </template>
                    <template x-if="isSaving">
                        <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </template>
                    <span x-text="isSaving ? 'ĐANG LƯU...' : 'LƯU THAY ĐỔI'">LƯU THAY ĐỔI</span>
                </button>
            </div>
        </div>
    </x-slot>

    <div x-data="userInlineEditor()" 
         @toggle-inline-edit.window="toggleEdit()"
         @save-all-users.window="saveAllUsers()"
         class="bg-slate-50 min-h-screen py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Flash Thông Báo -->
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-semibold flex items-center gap-3 shadow-xs">
                    <span class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    </span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm font-semibold flex items-center gap-3 shadow-xs">
                    <span class="w-6 h-6 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <!-- Banner Thông Báo Chế Độ Chỉnh Sửa Nâng Cao -->
            <div x-show="isEditing" x-cloak class="p-4 rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-950 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-sm transition">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    </span>
                    <div>
                        <div class="font-extrabold text-sm text-amber-950">ĐANG BẬT CHẾ ĐỘ CHỈNH SỬA NÂNG CAO (INLINE EDIT)</div>
                        <div class="text-xs text-amber-800 font-medium">Bạn có thể chỉnh sửa trực tiếp <strong>CÔNG LỰC (EXP)</strong> và <strong>TIỀN TỆ</strong> của từng người dùng trong bảng. Bấm nút <strong>Lưu thay đổi</strong> sau khi chỉnh sửa xong.</div>
                    </div>
                </div>
                <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
                    <button type="button" 
                            @click="saveAllUsers()" 
                            :disabled="isSavingAll"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                        <template x-if="!isSavingAll">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </template>
                        <template x-if="isSavingAll">
                            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        </template>
                        <span x-text="isSavingAll ? 'Đang lưu...' : 'Lưu tất cả thay đổi'">Lưu tất cả thay đổi</span>
                    </button>
                    <button type="button" 
                            @click="cancelEdit()" 
                            class="px-3.5 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold transition cursor-pointer">
                        Đóng
                    </button>
                </div>
            </div>

            <!-- 4 Thẻ Thống Kê Đầu Trang (User Stats Cards) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Thống kê 1: Tổng người dùng -->
                <div class="bg-white border-2 border-slate-200 rounded-2xl p-4 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-700">TỔNG NGƯỜI DÙNG</div>
                        <div class="text-3xl font-black text-slate-950 mt-1 tracking-tight">{{ number_format($totalUsers) }}</div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-300 flex items-center justify-center text-slate-800 shadow-2xs">
                        <svg class="w-6 h-6 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </div>
                </div>

                <!-- Thống kê 2: Quản trị viên -->
                <div class="bg-white border-2 border-slate-200 rounded-2xl p-4 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-700">QUẢN TRỊ VIÊN</div>
                        <div class="text-3xl font-black text-slate-950 mt-1 tracking-tight">{{ number_format($totalAdmins) }}</div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-300 flex items-center justify-center text-amber-700 shadow-2xs">
                        <svg class="w-6 h-6 text-amber-600" fill="currentColor" viewBox="0 0 24 24"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>
                    </div>
                </div>

                <!-- Thống kê 3: Thủ thư -->
                <div class="bg-white border-2 border-slate-200 rounded-2xl p-4 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-700">THỦ THƯ</div>
                        <div class="text-3xl font-black text-slate-950 mt-1 tracking-tight">{{ number_format($totalLibrarians) }}</div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-indigo-50 border border-indigo-300 flex items-center justify-center text-indigo-700 shadow-2xs">
                        <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                </div>

                <!-- Thống kê 4: Độc giả -->
                <div class="bg-white border-2 border-slate-200 rounded-2xl p-4 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-700">ĐỘC GIẢ</div>
                        <div class="text-3xl font-black text-slate-950 mt-1 tracking-tight">{{ number_format($totalReaders) }}</div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 border border-emerald-300 flex items-center justify-center text-emerald-700 shadow-2xs">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                </div>
            </div>

            <!-- Bộ Lọc & Tìm Kiếm -->
            <div class="bg-white border-2 border-slate-200 rounded-2xl p-5 shadow-sm">
                <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <!-- Ô Tìm Kiếm -->
                    <div class="w-full sm:w-80 relative">
                        <input type="text" 
                               name="search" 
                               value="{{ $search }}"
                               placeholder="Tìm theo tên, email, SĐT..."
                               class="w-full text-sm font-medium text-slate-900 placeholder:text-slate-500 py-2.5 px-3.5 pr-10 rounded-xl border-2 border-slate-300 bg-white focus:border-blue-600 focus:ring-4 focus:ring-blue-100 transition">
                        <button type="submit" class="absolute right-3 top-3 text-slate-500 hover:text-slate-900 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Pills Bộ Lọc Vai Trò -->
                    <div class="flex items-center gap-2 overflow-x-auto w-full sm:w-auto">
                        <span class="text-slate-800 font-bold text-xs uppercase me-1 shrink-0">VAI TRÒ:</span>
                        @foreach([
                            'all' => 'Tất Cả',
                            'admin' => 'Admin',
                            'librarian' => 'Thủ Thư',
                            'reader' => 'Độc Giả'
                        ] as $rKey => $rLabel)
                            <a href="{{ route('admin.users.index', ['role' => $rKey, 'search' => $search]) }}"
                               class="px-3.5 py-2 rounded-lg text-xs tracking-wide transition whitespace-nowrap {{ $role === $rKey ? 'bg-slate-900 text-white font-bold shadow-sm' : 'bg-slate-100 text-slate-800 hover:bg-slate-200 font-semibold border border-slate-300' }}">
                                {{ $rLabel }}
                            </a>
                        @endforeach
                    </div>
                </form>
            </div>

            <!-- Bảng Dữ Liệu Người Dùng (Data Table) -->
            <div class="bg-white rounded-2xl border-2 border-slate-200 overflow-hidden shadow-sm">
                <table class="w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-900 text-white uppercase tracking-wider">
                        <tr>
                            <th scope="col" class="py-3 px-2 text-center font-bold text-[11px] tracking-wider uppercase whitespace-nowrap">STT</th>
                            <th scope="col" class="py-3 px-2.5 font-bold text-[11px] tracking-wider uppercase whitespace-nowrap">THÀNH VIÊN</th>
                            <th scope="col" class="py-3 px-2 text-center font-bold text-[11px] tracking-wider uppercase whitespace-nowrap">DANH HIỆU</th>
                            <th scope="col" class="py-3 px-2 text-center font-bold text-[11px] tracking-wider uppercase whitespace-nowrap">CÔNG LỰC (EXP)</th>
                            <th scope="col" class="py-3 px-2 text-center font-bold text-[11px] tracking-wider uppercase whitespace-nowrap">TIỀN TỆ</th>
                            <th scope="col" class="py-3 px-2 text-center font-bold text-[11px] tracking-wider uppercase whitespace-nowrap">VAI TRÒ HIỆN TẠI</th>
                            <th scope="col" class="py-3 px-2 text-center font-bold text-[11px] tracking-wider uppercase whitespace-nowrap">THAY ĐỔI VAI TRÒ</th>
                            <th scope="col" class="py-3 px-2 text-center font-bold text-[11px] tracking-wider uppercase whitespace-nowrap">THAO TÁC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-slate-800">
                        @forelse($users as $index => $u)
                            <tr @dblclick="openQuickModal({ id: {{ $u->id }}, name: @js($u->name), email: @js($u->email), showUrl: '{{ route('admin.users.show', $u->id) }}' })"
                                class="hover:bg-slate-50 transition-colors cursor-pointer select-none {{ $u->id === auth()->id() ? 'bg-blue-50/40' : '' }}"
                                title="Nhấp đúp chuột để xem thông tin nhanh">
                                <!-- STT -->
                                <td class="px-2 py-3 text-center font-bold text-slate-900 text-xs whitespace-nowrap">
                                    #{{ str_pad($users->firstItem() + $index, 3, '0', STR_PAD_LEFT) }}
                                </td>

                                <!-- Thành viên (Tên & Email) -->
                                <td class="px-2.5 py-3 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <div class="w-8 h-8 rounded-full border border-slate-300 bg-slate-100 flex items-center justify-center font-bold text-[11px] shrink-0 overflow-hidden text-slate-800 shadow-2xs">
                                            @if($u->avatar)
                                                <img src="{{ asset('storage/' . $u->avatar) }}" alt="{{ $u->name }}" class="w-full h-full object-cover">
                                            @else
                                                {{ mb_strtoupper(mb_substr($u->name, 0, 2, 'UTF-8'), 'UTF-8') }}
                                            @endif
                                        </div>
                                        <div class="leading-tight">
                                            <div class="font-bold text-slate-950 text-xs flex items-center gap-1">
                                                <span>{{ $u->name }}</span>
                                                @if($u->id === auth()->id())
                                                    <span class="px-1 py-0.2 rounded text-[9px] font-bold bg-blue-100 text-blue-800 border border-blue-200">BẠN</span>
                                                @endif
                                            </div>
                                            <div class="text-slate-500 font-medium text-[10px] mt-0.5">{{ $u->email }}</div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Danh hiệu (tự động đồng bộ theo Công lực EXP) -->
                                <td class="px-2 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] shadow-2xs transition-all"
                                          :class="usersData[{{ $u->id }}]?.badge_color || '{{ $u->badge_color }}'">
                                        <span x-html="usersData[{{ $u->id }}]?.badge_icon">{!! $u->badge_icon !!}</span>
                                        <span x-text="usersData[{{ $u->id }}]?.title_badge">{{ $u->title_badge ?? 'Tân Thủ Nhập Môn' }}</span>
                                    </span>
                                </td>

                                <!-- CÔNG LỰC (EXP) -->
                                <td class="px-2 py-3 text-center font-extrabold text-slate-900 text-xs whitespace-nowrap">
                                    <span x-show="!isEditing" x-text="formatNumber(usersData[{{ $u->id }}]?.exp ?? {{ (int) ($u->exp ?? 0) }}) + ' EXP'">
                                        {{ number_format($u->exp ?? 0) }} EXP
                                    </span>

                                    <div x-show="isEditing" x-cloak class="flex items-center justify-center">
                                        @if($u->isManagementStaff())
                                            <input type="number"
                                                   disabled
                                                   :value="usersData[{{ $u->id }}].exp"
                                                   title="Ban Quản Trị mặc định 9.999.999 EXP & Độc Cô Cầu Bại"
                                                   class="w-20 text-center text-[11px] font-bold py-1 px-1 rounded border border-slate-300 bg-slate-100 text-slate-500 cursor-not-allowed outline-none">
                                        @else
                                            <input type="number" 
                                                   min="0" 
                                                   step="1"
                                                   x-model.number="usersData[{{ $u->id }}].exp"
                                                   @input="syncBadgeFromExp({{ $u->id }})"
                                                   @change="syncBadgeFromExp({{ $u->id }})"
                                                   class="w-20 text-center text-[11px] font-bold py-1 px-1 rounded border border-amber-400 focus:ring-1 focus:ring-amber-400 bg-amber-50/80 text-slate-900 outline-none">
                                        @endif
                                    </div>
                                </td>

                                <!-- TIỀN TỆ -->
                                <td class="px-2 py-3 text-center font-extrabold text-emerald-600 text-xs whitespace-nowrap">
                                    <span x-show="!isEditing" x-text="formatNumber(usersData[{{ $u->id }}]?.balance ?? {{ (float) ($u->wallet?->balance ?? 0) }}) + ' đ'">
                                        {{ number_format($u->wallet?->balance ?? 0, 0, ',', '.') }} đ
                                    </span>

                                    <div x-show="isEditing" x-cloak class="flex items-center justify-center">
                                        <input type="number" 
                                               min="0" 
                                               step="1000"
                                               x-model.number="usersData[{{ $u->id }}].balance"
                                               class="w-24 text-center text-[11px] font-bold py-1 px-1 rounded border border-emerald-400 focus:ring-1 focus:ring-emerald-400 bg-emerald-50/80 text-emerald-800 outline-none">
                                    </div>
                                </td>

                                <!-- Vai trò hiện tại -->
                                <td class="px-2 py-3 text-center whitespace-nowrap">
                                    @if($u->role === 'admin')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] bg-rose-100 text-rose-800 font-bold border border-rose-200 shadow-2xs">
                                            <svg class="w-3 h-3 text-rose-600" fill="currentColor" viewBox="0 0 24 24"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>
                                            <span>QUẢN TRỊ VIÊN</span>
                                        </span>
                                    @elseif($u->role === 'librarian')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] bg-indigo-100 text-indigo-800 font-bold border border-indigo-200 shadow-2xs">
                                            <svg class="w-3 h-3 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            <span>THỦ THƯ</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] bg-emerald-100 text-emerald-800 font-bold border border-emerald-200 shadow-2xs">
                                            <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                            <span>ĐỘC GIẢ</span>
                                        </span>
                                    @endif
                                </td>

                                <!-- Dropdown Thay đổi vai trò -->
                                <td class="px-2 py-3 text-center whitespace-nowrap">
                                    <form method="POST" action="{{ route('admin.users.update-role', $u->id) }}" class="inline-flex items-center">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" 
                                                onchange="this.form.submit()" 
                                                {{ $u->id === auth()->id() ? 'disabled' : '' }}
                                                class="border border-slate-300 text-slate-900 font-semibold rounded text-[11px] py-1 px-1.5 bg-white focus:border-blue-600 focus:ring-1 focus:ring-blue-100 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                            <option value="reader" {{ $u->role === 'reader' ? 'selected' : '' }}>Độc Giả</option>
                                            <option value="librarian" {{ $u->role === 'librarian' ? 'selected' : '' }}>Thủ Thư</option>
                                            <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Quản Trị Viên</option>
                                        </select>
                                    </form>
                                </td>

                                <!-- Thao tác: Soi chi tiết, Xóa hoặc Lưu inline -->
                                <td class="px-2 py-3 text-center whitespace-nowrap">
                                    <!-- Khi ở chế độ thường: Nút soi chi tiết & xóa tài khoản -->
                                    <div x-show="!isEditing" class="inline-flex items-center justify-center gap-1">
                                        <a href="{{ route('admin.users.show', $u->id) }}"
                                           title="Kiểm tra thông tin, cộng/trừ tiền & cấp lại mật khẩu"
                                           class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 text-[11px] font-bold transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>Check</span>
                                        </a>
                                        @if($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.destroy', $u->id) }}" class="inline-block" onsubmit="return confirm('Bạn có chắc chắn muốn xóa tài khoản {{ addslashes($u->name) }} khỏi hệ thống?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                        class="text-rose-600 hover:text-rose-800 hover:bg-rose-50 p-1 rounded transition border border-transparent hover:border-rose-200 cursor-pointer" 
                                                        title="Xóa tài khoản này">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>

                                    <!-- Khi ở chế độ chỉnh sửa nâng cao: Nút Lưu riêng cho từng dòng -->
                                    <div x-show="isEditing" x-cloak class="flex items-center justify-center">
                                        <button type="button" 
                                                @click="saveSingleUser({{ $u->id }})"
                                                :disabled="savingUserId === {{ $u->id }}"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-2xs transition cursor-pointer disabled:opacity-50"
                                                title="Lưu dòng này">
                                            <template x-if="savingUserId !== {{ $u->id }}">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            </template>
                                            <template x-if="savingUserId === {{ $u->id }}">
                                                <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                            </template>
                                            <span>Lưu</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-slate-500">
                                        <p class="text-base font-bold text-slate-800 tracking-wide">KHÔNG TÌM THẤY TÀI KHOẢN PHÙ HỢP</p>
                                        <p class="text-xs text-slate-500 mt-1">Vui lòng thử tìm kiếm với từ khóa hoặc bộ lọc vai trò khác.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($users->hasPages())
                    <div class="p-4 bg-slate-50 border-t border-slate-200">
                        {{ $users->links() }}
                    </div>
                @endif
            </div>

            <!-- Modal Thông Tin Nhanh (Double-click vào hàng thành viên) -->
            <div x-show="quickModalOpen" 
                 x-cloak 
                 class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs transition-opacity"
                 @keydown.escape.window="closeQuickModal()">
                <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden transform transition-all"
                     @click.away="closeQuickModal()">
                    <!-- Header -->
                    <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-amber-400/20 text-amber-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            </span>
                            <h3 class="font-bold text-sm tracking-wide uppercase">Thông Tin Nhanh Thành Viên</h3>
                        </div>
                        <button type="button" @click="closeQuickModal()" class="text-slate-400 hover:text-white transition p-1 rounded-lg">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <!-- Body: CHỈ hiển thị Họ tên và Gmail theo đúng yêu cầu -->
                    <div class="p-6 space-y-4">
                        <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/80 space-y-3">
                            <div>
                                <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Họ và tên</label>
                                <div class="text-base font-extrabold text-slate-950 mt-0.5" x-text="quickUser.name"></div>
                            </div>
                            <div class="border-t border-slate-200/60 pt-3">
                                <label class="text-[11px] font-bold text-slate-500 uppercase tracking-wider block">Gmail / Email</label>
                                <div class="text-sm font-semibold text-blue-600 mt-0.5 flex items-center gap-1.5 break-all">
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    <span x-text="quickUser.email"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer: Nút Đóng & Nút 'Xem thêm' ở góc dưới cùng bên phải chuyển hướng sang trang Chi tiết -->
                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                        <button type="button" @click="closeQuickModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-200 rounded-lg transition">
                            Đóng
                        </button>
                        <a :href="quickUser.showUrl" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-900 hover:bg-amber-500 hover:text-slate-950 text-white font-bold text-xs rounded-xl shadow-sm transition-all duration-200">
                            <span>Xem thêm</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Script Xử Lý Trạng Thái Chỉnh Sửa Nâng Cao (Alpine.js) -->
    <script>
    function userInlineEditor() {
        const initialUsersData = {
            @foreach($users as $u)
                {{ $u->id }}: {
                    id: {{ $u->id }},
                    name: @json($u->name),
                    is_staff: {{ $u->isManagementStaff() ? 'true' : 'false' }},
                    exp: {{ (int) ($u->exp ?? 0) }},
                    balance: {{ (float) ($u->wallet?->balance ?? 0) }},
                    title_badge: @json($u->title_badge ?? 'Tân Thủ Nhập Môn'),
                    badge_color: @json($u->badge_color),
                    badge_icon: @json($u->badge_icon)
                },
            @endforeach
        };

        return {
            isEditing: false,
            isSavingAll: false,
            savingUserId: null,
            quickModalOpen: false,
            quickUser: {
                id: null,
                name: '',
                email: '',
                showUrl: ''
            },
            usersData: JSON.parse(JSON.stringify(initialUsersData)),
            savedUsersData: JSON.parse(JSON.stringify(initialUsersData)),

            openQuickModal(user) {
                this.quickUser = user;
                this.quickModalOpen = true;
            },

            closeQuickModal() {
                this.quickModalOpen = false;
            },

            computeTierFromExp(exp, isStaff = false) {
                const numericExp = Math.max(0, parseInt(exp) || 0);
                if (isStaff || numericExp > 10000) {
                    return {
                        title_badge: 'Độc Cô Cầu Bại',
                        badge_color: 'bg-gradient-to-r from-red-600 to-amber-600 text-white border border-red-500 font-black shadow-md',
                        badge_icon: '<svg class="w-3.5 h-3.5 text-amber-300 inline" fill="currentColor" viewBox="0 0 24 24"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>'
                    };
                }
                if (numericExp <= 150) {
                    return {
                        title_badge: 'Tân Thủ Nhập Môn',
                        badge_color: 'bg-slate-100 text-slate-700 border border-slate-300 font-bold',
                        badge_icon: '<svg class="w-3.5 h-3.5 text-slate-500 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>'
                    };
                }
                if (numericExp <= 500) {
                    return {
                        title_badge: 'Tập Sự Học Đồ',
                        badge_color: 'bg-emerald-100 text-emerald-800 border border-emerald-300 font-bold',
                        badge_icon: '<svg class="w-3.5 h-3.5 text-emerald-600 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>'
                    };
                }
                if (numericExp <= 1500) {
                    return {
                        title_badge: 'Học Giả Uyên Thâm',
                        badge_color: 'bg-blue-100 text-blue-800 border border-blue-300 font-bold',
                        badge_icon: '<svg class="w-3.5 h-3.5 text-blue-600 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-5.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>'
                    };
                }
                if (numericExp <= 4000) {
                    return {
                        title_badge: 'Chiến Tướng Hack Map',
                        badge_color: 'bg-purple-100 text-purple-800 border border-purple-300 font-bold',
                        badge_icon: '<svg class="w-3.5 h-3.5 text-purple-600 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.286L13 21l-2.286-6.857L5 12l5.714-2.286L13 3z"/></svg>'
                    };
                }
                return {
                    title_badge: 'Thách Đấu Buff Bẩn',
                    badge_color: 'bg-amber-100 text-amber-900 border border-amber-400 font-black',
                    badge_icon: '<svg class="w-3.5 h-3.5 text-amber-600 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138z"/></svg>'
                };
            },

            syncBadgeFromExp(userId) {
                const user = this.usersData[userId];
                if (!user) return;
                const tier = this.computeTierFromExp(user.exp, user.is_staff);
                user.title_badge = tier.title_badge;
                user.badge_color = tier.badge_color;
                user.badge_icon = tier.badge_icon;
            },

            applyServerUserUpdate(serverUser) {
                if (!serverUser || !this.usersData[serverUser.id]) return;
                const target = this.usersData[serverUser.id];
                target.exp = serverUser.exp;
                target.balance = serverUser.balance;
                target.title_badge = serverUser.title_badge;
                target.badge_color = serverUser.badge_color;
                target.badge_icon = serverUser.badge_icon;
                if (typeof serverUser.is_management_staff === 'boolean') {
                    target.is_staff = serverUser.is_management_staff;
                }
                this.savedUsersData[serverUser.id] = JSON.parse(JSON.stringify(target));
            },

            toggleEdit() {
                this.isEditing = !this.isEditing;
                if (!this.isEditing) {
                    this.usersData = JSON.parse(JSON.stringify(this.savedUsersData));
                }
                window.dispatchEvent(new CustomEvent('inline-edit-toggled', {
                    detail: { isEditing: this.isEditing }
                }));
                this.showToast(this.isEditing 
                    ? 'Đã bật Chế độ chỉnh sửa nâng cao! Khi sửa Công lực (EXP), Danh hiệu cũng sẽ tự động thay đổi theo.' 
                    : 'Đã đóng Chế độ chỉnh sửa nâng cao.', 
                    this.isEditing ? 'success' : 'info');
            },

            cancelEdit() {
                this.isEditing = false;
                this.usersData = JSON.parse(JSON.stringify(this.savedUsersData));
                window.dispatchEvent(new CustomEvent('inline-edit-toggled', {
                    detail: { isEditing: false }
                }));
            },

            formatNumber(num) {
                return new Intl.NumberFormat('vi-VN').format(Math.round(num) || 0);
            },

            async saveSingleUser(userId) {
                const user = this.usersData[userId];
                if (!user) return;

                this.savingUserId = userId;
                try {
                    const res = await fetch(`{{ url('admin/users') }}/${userId}/quick-update`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            exp: Math.max(0, parseInt(user.exp) || 0),
                            balance: Math.max(0, parseFloat(user.balance) || 0)
                        })
                    });

                    const data = await res.json();
                    if (res.ok && data.success) {
                        if (data.user) {
                            this.applyServerUserUpdate(data.user);
                        }
                        this.showToast(data.message || `Đã cập nhật ${user.name} thành công!`, 'success');
                    } else {
                        this.showToast(data.message || 'Có lỗi xảy ra khi lưu thay đổi!', 'error');
                    }
                } catch (err) {
                    console.error(err);
                    this.showToast('Không thể kết nối máy chủ để lưu!', 'error');
                } finally {
                    this.savingUserId = null;
                }
            },

            async saveAllUsers() {
                if (this.isSavingAll) return;
                this.isSavingAll = true;
                window.dispatchEvent(new CustomEvent('inline-edit-saving', {
                    detail: { isSaving: true }
                }));

                try {
                    const userList = Object.values(this.usersData).map(u => ({
                        id: u.id,
                        exp: Math.max(0, parseInt(u.exp) || 0),
                        balance: Math.max(0, parseFloat(u.balance) || 0)
                    }));

                    const res = await fetch('{{ route('admin.users.batch-quick-update') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ users: userList })
                    });

                    const data = await res.json();
                    if (res.ok && data.success) {
                        if (Array.isArray(data.users)) {
                            data.users.forEach(serverUser => this.applyServerUserUpdate(serverUser));
                        }
                        this.showToast(data.message || 'Đã lưu tất cả thay đổi thành công!', 'success');
                        this.isEditing = false;
                        window.dispatchEvent(new CustomEvent('inline-edit-toggled', {
                            detail: { isEditing: false }
                        }));
                    } else {
                        this.showToast(data.message || 'Lỗi khi lưu dữ liệu!', 'error');
                    }
                } catch (err) {
                    console.error(err);
                    this.showToast('Lỗi đường truyền khi lưu dữ liệu!', 'error');
                } finally {
                    this.isSavingAll = false;
                    window.dispatchEvent(new CustomEvent('inline-edit-saving', {
                        detail: { isSaving: false }
                    }));
                }
            },

            showToast(message, type = 'success') {
                const bgClass = type === 'success' ? 'bg-emerald-600 text-white' : (type === 'error' ? 'bg-rose-600 text-white' : 'bg-slate-900 text-white');
                const toast = document.createElement('div');
                toast.className = `fixed bottom-6 left-6 z-[99999] px-4 py-3 rounded-xl shadow-xl flex items-center gap-3 text-xs sm:text-sm font-bold tracking-wide transition-all duration-300 transform translate-y-4 opacity-0 ${bgClass}`;
                toast.innerHTML = `
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>${message}</span>
                `;
                document.body.appendChild(toast);
                setTimeout(() => {
                    toast.classList.remove('translate-y-4', 'opacity-0');
                }, 10);
                setTimeout(() => {
                    toast.classList.add('translate-y-4', 'opacity-0');
                    setTimeout(() => toast.remove(), 300);
                }, 3500);
            }
        };
    }
    </script>
</x-app-layout>