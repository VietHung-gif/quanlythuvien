<x-guest-layout>
    <!-- TAB CHUYỂN ĐỔI: ĐĂNG NHẬP / ĐĂNG KÝ -->
    <div class="grid grid-cols-2 gap-1.5 p-1 mb-6 bg-slate-100 rounded-xl border border-slate-200/80">
        <a href="{{ route('login') }}"
           class="inline-flex items-center justify-center gap-1.5 py-2.5 text-center font-semibold text-xs tracking-wide rounded-lg text-slate-600 hover:text-slate-900 transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
            </svg>
            <span>ĐĂNG NHẬP</span>
        </a>
        <a href="{{ route('register') }}"
           class="inline-flex items-center justify-center gap-1.5 py-2.5 text-center font-bold text-xs tracking-wide rounded-lg bg-white text-indigo-600 shadow-xs transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
            </svg>
            <span>ĐĂNG KÝ</span>
        </a>
    </div>

    <form method="POST" action="{{ route('register') }}" id="register-form" class="space-y-4">
        @csrf

        <!-- Tên đăng nhập -->
        <div>
            <label for="name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                <span class="text-rose-500">*</span> Tên đăng nhập
            </label>
            <input id="name"
                   type="text"
                   name="name"
                   value="{{ old('name') }}"
                   required
                   autofocus
                   autocomplete="name"
                   placeholder="Nhập tên đăng nhập của bạn..."
                   class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 text-sm text-slate-800 placeholder-slate-400 py-2.5 px-3.5 transition" />
            <p id="username-status" class="mt-1.5 text-xs font-medium hidden"></p>
            <x-input-error :messages="$errors->get('name')" class="mt-1.5 text-xs text-rose-600 font-medium" />
        </div>

        <!-- Địa chỉ Gmail -->
        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                <span class="text-rose-500">*</span> Địa chỉ Gmail
            </label>
            <div class="relative">
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autocomplete="username"
                       placeholder="example@gmail.com"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 text-sm text-slate-800 placeholder-slate-400 py-2.5 px-3.5 transition" />
            </div>
            <p id="email-otp-status" class="mt-1.5 text-xs font-medium hidden"></p>
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-rose-600 font-medium" />
        </div>

        <!-- Mã xác thực 2FA (tự động gửi khi nhập xong Gmail) -->
        <div id="otp-section" class="{{ ($errors->has('otp_code') || old('otp_code')) ? '' : 'hidden' }} p-3.5 rounded-xl bg-indigo-50/60 border border-indigo-200/80 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <label for="otp_code" class="text-xs font-bold text-indigo-900 uppercase tracking-wider flex items-center gap-1.5">
                    <span class="text-rose-500">*</span> Mã xác thực 2FA (6 số)
                </label>
                <button type="button"
                        id="resend-otp-btn"
                        class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 disabled:text-slate-400 disabled:cursor-not-allowed transition cursor-pointer">
                    Gửi lại mã
                </button>
            </div>
            <input id="otp_code"
                   type="text"
                   name="otp_code"
                   value="{{ old('otp_code') }}"
                   maxlength="6"
                   inputmode="numeric"
                   pattern="[0-9]{6}"
                   required
                   autocomplete="one-time-code"
                   placeholder="Nhập 6 số từ Gmail..."
                   class="w-full rounded-xl border border-indigo-200 bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 text-center font-mono text-base font-bold tracking-[0.4em] text-slate-900 placeholder:tracking-normal placeholder:font-sans placeholder:text-xs placeholder:font-normal placeholder:text-slate-400 py-2.5 px-3.5 transition" />
            <p id="dev-otp-hint" class="hidden text-[11px] font-mono text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5"></p>
            <x-input-error :messages="$errors->get('otp_code')" class="mt-1 text-xs text-rose-600 font-medium" />
        </div>

        <!-- Mật khẩu -->
        <div>
            <label for="password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                <span class="text-rose-500">*</span> Mật khẩu
            </label>
            <input id="password"
                   type="password"
                   name="password"
                   required
                   autocomplete="new-password"
                   placeholder="Tối thiểu 8 ký tự..."
                   class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 text-sm text-slate-800 placeholder-slate-400 py-2.5 px-3.5 transition" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-rose-600 font-medium" />
        </div>

        <!-- Xác nhận Mật khẩu -->
        <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                <span class="text-rose-500">*</span> Nhập lại mật khẩu
            </label>
            <input id="password_confirmation"
                   type="password"
                   name="password_confirmation"
                   required
                   autocomplete="new-password"
                   placeholder="Nhập lại mật khẩu để xác nhận..."
                   class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 text-sm text-slate-800 placeholder-slate-400 py-2.5 px-3.5 transition" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-xs text-rose-600 font-medium" />
        </div>

        <!-- Nút Đăng ký Indigo -->
        <div class="pt-3">
            <button type="submit"
                    id="register-submit-btn"
                    class="w-full py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-semibold text-sm tracking-wide uppercase transition shadow-xs hover:shadow flex items-center justify-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                {{ __('Đăng ký tài khoản') }}
            </button>
        </div>

        <div class="text-center pt-2">
            <span class="text-xs text-slate-500">Đã có tài khoản?</span>
            <a class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 ms-1 transition" href="{{ route('login') }}">
                {{ __('Đăng nhập ngay') }} &rarr;
            </a>
        </div>
    </form>

    <script>
        (function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const nameInput = document.getElementById('name');
            const usernameStatus = document.getElementById('username-status');
            const emailInput = document.getElementById('email');
            const emailOtpStatus = document.getElementById('email-otp-status');
            const otpSection = document.getElementById('otp-section');
            const otpInput = document.getElementById('otp_code');
            const resendBtn = document.getElementById('resend-otp-btn');
            const devOtpHint = document.getElementById('dev-otp-hint');
            const submitBtn = document.getElementById('register-submit-btn');

            let usernameTimer = null;
            let emailTimer = null;
            let lastSentEmail = '';
            let cooldownInterval = null;
            let isUsernameTaken = false;
            let isEmailTaken = false;

            function setStatus(el, message, type) {
                el.textContent = message;
                el.classList.remove('hidden', 'text-rose-600', 'text-emerald-600', 'text-indigo-600');
                if (type === 'error') {
                    el.classList.add('text-rose-600');
                } else if (type === 'success') {
                    el.classList.add('text-emerald-600');
                } else {
                    el.classList.add('text-indigo-600');
                }
            }

            function updateSubmitState() {
                if (submitBtn) {
                    submitBtn.disabled = isUsernameTaken || isEmailTaken;
                }
            }

            function startCooldown(seconds) {
                if (cooldownInterval) clearInterval(cooldownInterval);
                let remaining = seconds;
                resendBtn.disabled = true;
                resendBtn.textContent = `Gửi lại (${remaining}s)`;

                cooldownInterval = setInterval(() => {
                    remaining--;
                    if (remaining <= 0) {
                        clearInterval(cooldownInterval);
                        resendBtn.disabled = false;
                        resendBtn.textContent = 'Gửi lại mã';
                    } else {
                        resendBtn.textContent = `Gửi lại (${remaining}s)`;
                    }
                }, 1000);
            }

            async function checkUsername() {
                const val = nameInput.value.trim();
                if (!val) {
                    usernameStatus.classList.add('hidden');
                    isUsernameTaken = false;
                    updateSubmitState();
                    return;
                }
                try {
                    const res = await fetch('{{ route('register.check-username') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ name: val })
                    });
                    const data = await res.json();
                    if (data.available === false) {
                        isUsernameTaken = true;
                        setStatus(usernameStatus, data.message || 'Tên đăng nhập này đã có.', 'error');
                    } else {
                        isUsernameTaken = false;
                        setStatus(usernameStatus, data.message || 'Tên đăng nhập khả dụng.', 'success');
                    }
                } catch (e) {
                    isUsernameTaken = false;
                }
                updateSubmitState();
            }

            async function sendOtp(forceResend = false) {
                const email = emailInput.value.trim().toLowerCase();
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    return;
                }
                if (!forceResend && email === lastSentEmail) {
                    return;
                }

                setStatus(emailOtpStatus, 'Đang kiểm tra Gmail và gửi mã 2FA...', 'info');
                isEmailTaken = false;
                updateSubmitState();

                try {
                    const res = await fetch('{{ route('register.send-otp') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ email })
                    });
                    const data = await res.json();

                    if (res.status === 422) {
                        isEmailTaken = true;
                        setStatus(emailOtpStatus, data.message || 'Gmail này đã được sử dụng.', 'error');
                        otpSection.classList.add('hidden');
                        updateSubmitState();
                        return;
                    }

                    if (!res.ok) {
                        setStatus(emailOtpStatus, data.message || 'Không thể gửi mã 2FA lúc này.', 'error');
                        if (data.cooldown) {
                            otpSection.classList.remove('hidden');
                            startCooldown(data.cooldown);
                        }
                        return;
                    }

                    lastSentEmail = email;
                    isEmailTaken = false;
                    setStatus(emailOtpStatus, data.message, 'success');
                    otpSection.classList.remove('hidden');
                    startCooldown(data.cooldown || 60);

                    if (data.dev_otp) {
                        devOtpHint.textContent = `Chế độ Local (MAIL_MAILER=log): Mã 2FA của bạn là ${data.dev_otp}`;
                        devOtpHint.classList.remove('hidden');
                    } else {
                        devOtpHint.classList.add('hidden');
                    }

                    otpInput?.focus();
                } catch (e) {
                    setStatus(emailOtpStatus, 'Lỗi kết nối máy chủ khi gửi mã 2FA.', 'error');
                }
                updateSubmitState();
            }

            nameInput?.addEventListener('input', () => {
                clearTimeout(usernameTimer);
                usernameTimer = setTimeout(checkUsername, 450);
            });
            nameInput?.addEventListener('blur', checkUsername);

            emailInput?.addEventListener('input', () => {
                clearTimeout(emailTimer);
                const email = emailInput.value.trim().toLowerCase();
                if (email !== lastSentEmail) {
                    isEmailTaken = false;
                    updateSubmitState();
                }
                emailTimer = setTimeout(() => sendOtp(false), 900);
            });
            emailInput?.addEventListener('blur', () => {
                clearTimeout(emailTimer);
                sendOtp(false);
            });

            resendBtn?.addEventListener('click', () => sendOtp(true));
        })();
    </script>
</x-guest-layout>
