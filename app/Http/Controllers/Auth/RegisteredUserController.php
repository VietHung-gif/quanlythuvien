<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\RegisterOtpMail;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Kiểm tra trùng tên đăng nhập theo thời gian thực.
     */
    public function checkUsername(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('name', ''));

        if ($name === '') {
            return response()->json([
                'available' => false,
                'message' => 'Vui lòng nhập tên đăng nhập.',
            ], 422);
        }

        $exists = User::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name, 'UTF-8')])
            ->exists();

        if ($exists) {
            return response()->json([
                'available' => false,
                'message' => 'Tên đăng nhập này đã có, vui lòng chọn tên khác.',
            ]);
        }

        return response()->json([
            'available' => true,
            'message' => 'Tên đăng nhập khả dụng.',
        ]);
    }

    /**
     * Gửi mã xác thực 2FA (6 số) tới Gmail người dùng khi đăng ký.
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ Gmail.',
            'email.email' => 'Địa chỉ Gmail không đúng định dạng.',
        ]);

        $email = $validated['email'];

        if (User::query()->where('email', $email)->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'Gmail đã tồn tại.',
            ], 422);
        }

        $cooldownKey = "register_otp_cooldown:{$email}";
        $cooldownUntil = Cache::get($cooldownKey);
        if (is_numeric($cooldownUntil) && (int) $cooldownUntil > time()) {
            $remaining = (int) $cooldownUntil - time();

            return response()->json([
                'ok' => false,
                'message' => "Mã 2FA đã được gửi trước đó. Vui lòng đợi {$remaining} giây để gửi lại.",
                'cooldown' => $remaining,
            ], 429);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put("register_otp:{$email}", Hash::make($otp), now()->addMinutes(10));
        Cache::put($cooldownKey, time() + 60, now()->addSeconds(60));

        Mail::to($email)->send(new RegisterOtpMail($otp));

        $payload = [
            'ok' => true,
            'message' => 'Mã xác thực 2FA (6 số) đã được gửi tới Gmail của bạn. Hiệu lực 10 phút.',
            'cooldown' => 60,
        ];

        if (app()->environment('local') && config('mail.default') === 'log') {
            $payload['dev_otp'] = $otp;
        }

        return response()->json($payload);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:users,name'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'otp_code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'name.unique' => 'Tên đăng nhập này đã có, vui lòng chọn tên khác.',
            'email.unique' => 'Gmail đã tồn tại.',
            'otp_code.required' => 'Vui lòng nhập mã xác thực 2FA đã gửi về Gmail.',
            'otp_code.digits' => 'Mã xác thực 2FA phải gồm đúng 6 chữ số.',
        ]);

        $name = trim((string) $request->input('name'));
        if (User::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name, 'UTF-8')])->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Tên đăng nhập này đã có, vui lòng chọn tên khác.',
            ]);
        }

        $email = mb_strtolower(trim((string) $request->input('email')), 'UTF-8');
        $otpKey = "register_otp:{$email}";
        $hashedOtp = Cache::get($otpKey);

        if (! is_string($hashedOtp) || ! Hash::check((string) $request->input('otp_code'), $hashedOtp)) {
            throw ValidationException::withMessages([
                'otp_code' => 'Mã xác thực 2FA không đúng hoặc đã hết hạn.',
            ]);
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => Hash::make((string) $request->input('password')),
        ]);

        Cache::forget($otpKey);
        Cache::forget("register_otp_cooldown:{$email}");

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('home', absolute: false));
    }
}
