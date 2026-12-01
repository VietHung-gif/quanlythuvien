<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * Danh sách tài khoản người dùng và phân quyền hệ thống.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $role = $request->input('role', 'all');

        $users = User::query()
            ->with('wallet')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($role !== 'all', function ($query) use ($role) {
                $query->where('role', $role);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $totalUsers = User::count();
        $totalAdmins = User::where('role', 'admin')->count();
        $totalLibrarians = User::where('role', 'librarian')->count();
        $totalReaders = User::where('role', 'reader')->count();

        return view('admin.users.index', compact(
            'users',
            'search',
            'role',
            'totalUsers',
            'totalAdmins',
            'totalLibrarians',
            'totalReaders'
        ));
    }

    /**
     * Chi tiết thông tin người dùng, lịch sử nạp tiền và lịch sử thuê sách.
     */
    public function show(User $user): View
    {
        $user->load('wallet');

        $deposits = $user->transactions()
            ->latest()
            ->paginate(10, ['*'], 'deposits_page');

        $borrows = $user->borrowRecords()
            ->with('book')
            ->latest()
            ->paginate(10, ['*'], 'borrows_page');

        return view('admin.users.show', compact('user', 'deposits', 'borrows'));
    }

    /**
     * Cập nhật phân quyền vai trò người dùng (Admin, Thủ thư, Độc giả).
     */
    public function updateRole(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'role' => 'required|in:admin,librarian,reader',
        ], [
            'role.required' => 'Vui lòng chọn vai trò hợp lệ.',
            'role.in' => 'Vai trò không hợp lệ trong hệ thống.',
        ]);

        // Không cho phép tự hạ quyền của chính mình nếu là Admin
        if ($user->id === $request->user()->id && $validated['role'] !== 'admin') {
            $msg = 'Bạn không thể tự hạ quyền Quản trị viên của chính tài khoản mình đang đăng nhập!';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->with('error', $msg);
        }

        $oldRole = $user->role_name;
        $oldRoleKey = $user->role;
        $oldTitle = $user->title_badge;
        $user->update(['role' => $validated['role']]);
        $user->updateMartialTitle();
        $user->save();
        $newRole = $user->role_name;

        // Ghi AuditLog phân quyền người dùng
        AuditLogger::log(
            action: 'UPDATE_USER_ROLE',
            description: "Admin {$request->user()->name} đã thay đổi vai trò của người dùng \"{$user->name}\" từ [{$oldRole}] sang [{$newRole}].",
            targetType: 'User',
            targetId: $user->id,
            oldValues: ['role' => $oldRoleKey, 'role_name' => $oldRole, 'title_badge' => $oldTitle],
            newValues: ['role' => $user->role, 'role_name' => $newRole, 'title_badge' => $user->title_badge]
        );

        $message = "Đã cập nhật vai trò cho người dùng \"{$user->name}\" từ [{$oldRole}] thành [{$newRole}] thành công!";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'user_id' => $user->id,
                'new_role' => $user->role,
                'new_role_name' => $newRole,
                'exp' => $user->exp,
                'title_badge' => $user->title_badge,
                'badge_color' => $user->badge_color,
                'badge_icon' => $user->badge_icon,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Xóa tài khoản người dùng (chỉ Admin tối cao).
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()->back()->with('error', 'Bạn không thể xóa tài khoản của chính mình!');
        }

        // Kiểm tra an toàn: Không cho phép xóa độc giả đang mượn sách hoặc có phiếu chờ duyệt
        if ($user->borrowRecords()->whereIn('status', ['borrowing', 'pending'])->exists()) {
            return redirect()->back()->with('error', "Không thể xóa tài khoản \"{$user->name}\" vì người này đang có sách mượn chưa hoàn trả hoặc phiếu mượn đang chờ duyệt!");
        }

        // Kiểm tra an toàn: Không cho phép xóa độc giả đang có tiền phạt chưa thanh toán
        if ($user->unpaid_fine > 0) {
            $formattedFine = number_format($user->unpaid_fine, 0, ',', '.').' VNĐ';

            return redirect()->back()->with('error', "Không thể xóa tài khoản \"{$user->name}\" vì người này đang nợ tiền phạt chưa thanh toán ({$formattedFine})!");
        }

        $userName = $user->name;
        $userEmail = $user->email;
        $userRole = $user->role_name;
        $userId = $user->id;
        $user->delete();

        // Ghi AuditLog xóa người dùng
        AuditLogger::log(
            action: 'DELETE_USER',
            description: "Admin {$request->user()->name} đã xóa tài khoản người dùng \"{$userName}\" ({$userEmail} - {$userRole}).",
            targetType: 'User',
            targetId: $userId,
            oldValues: ['name' => $userName, 'email' => $userEmail, 'role' => $userRole],
            newValues: null
        );

        return redirect()->back()->with('success', "Đã xóa tài khoản \"{$userName}\" khỏi hệ thống thành công!");
    }

    /**
     * Cập nhật nhanh EXP và Tiền tệ (Inline Edit) cho một người dùng.
     */
    public function quickUpdate(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'exp' => 'required|integer|min:0|max:99999999',
            'balance' => 'required|numeric|min:0|max:999999999',
        ], [
            'exp.required' => 'Vui lòng nhập công lực EXP.',
            'exp.integer' => 'Công lực EXP phải là số nguyên.',
            'balance.required' => 'Vui lòng nhập số tiền.',
            'balance.numeric' => 'Số tiền phải là số hợp lệ.',
        ]);

        $oldExp = $user->exp;
        $oldTitle = $user->title_badge;
        if (! $user->isManagementStaff()) {
            $user->exp = $validated['exp'];
        }
        $user->updateMartialTitle();
        $user->save();

        $wallet = $user->getOrCreateWallet();
        $oldBalance = (float) $wallet->balance;
        $wallet->balance = $validated['balance'];
        $wallet->save();

        // Ghi AuditLog
        AuditLogger::log(
            action: 'QUICK_EDIT_USER',
            description: "Admin {$request->user()->name} đã chỉnh sửa trực tiếp tài khoản \"{$user->name}\": EXP [{$oldExp} -> {$user->exp}], Danh hiệu [{$oldTitle} -> {$user->title_badge}], Tiền tệ [".number_format($oldBalance, 0, ',', '.').' đ -> '.number_format($wallet->balance, 0, ',', '.').' đ].',
            targetType: 'User',
            targetId: $user->id,
            oldValues: ['exp' => $oldExp, 'title_badge' => $oldTitle, 'balance' => $oldBalance],
            newValues: ['exp' => $user->exp, 'title_badge' => $user->title_badge, 'balance' => (float) $wallet->balance]
        );

        $message = "Đã cập nhật Công lực & Tiền tệ cho \"{$user->name}\" thành công!";
        if ($user->isManagementStaff()) {
            $message = "Đã cập nhật Tiền tệ cho \"{$user->name}\" (Ban Quản Trị luôn giữ 9.999.999 EXP & Độc Cô Cầu Bại).";
        } elseif ($oldTitle !== $user->title_badge) {
            $message = "Đã cập nhật Công lực & Danh hiệu ([{$user->title_badge}]) cho \"{$user->name}\" thành công!";
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'user' => $this->formatQuickUpdateUserPayload($user, (float) $wallet->balance),
        ]);
    }

    /**
     * Lưu hàng loạt thay đổi EXP và Tiền tệ sau khi inline edit nhiều dòng.
     */
    public function batchQuickUpdate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'users' => 'required|array',
            'users.*.id' => 'required|exists:users,id',
            'users.*.exp' => 'required|integer|min:0|max:99999999',
            'users.*.balance' => 'required|numeric|min:0|max:999999999',
        ]);

        $updatedUsers = [];
        foreach ($validated['users'] as $item) {
            $u = User::find($item['id']);
            if (! $u) {
                continue;
            }

            if (! $u->isManagementStaff()) {
                $u->exp = $item['exp'];
            }
            $u->updateMartialTitle();
            $u->save();

            $w = $u->getOrCreateWallet();
            $w->balance = $item['balance'];
            $w->save();

            $updatedUsers[] = $this->formatQuickUpdateUserPayload($u, (float) $w->balance);
        }

        $updatedCount = count($updatedUsers);

        AuditLogger::log(
            action: 'BATCH_QUICK_EDIT_USERS',
            description: "Admin {$request->user()->name} đã lưu chỉnh sửa nhanh cho {$updatedCount} người dùng (đã đồng bộ danh hiệu theo EXP).",
            targetType: 'User',
            targetId: $request->user()->id,
            oldValues: null,
            newValues: ['updated_count' => $updatedCount]
        );

        return response()->json([
            'success' => true,
            'message' => "Đã lưu Công lực, Danh hiệu & Tiền tệ cho {$updatedCount} người dùng thành công!",
            'users' => $updatedUsers,
        ]);
    }

    /**
     * Cộng hoặc trừ tiền trực tiếp vào ví của người dùng / thủ thư (kèm lịch sử & AuditLog).
     */
    public function adjustBalance(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:add,subtract',
            'amount' => 'required|numeric|min:1000|max:999999999',
            'reason' => 'required|string|max:255',
        ], [
            'action.required' => 'Vui lòng chọn thao tác cộng hoặc trừ tiền.',
            'amount.required' => 'Vui lòng nhập số tiền.',
            'amount.min' => 'Số tiền tối thiểu là 1.000đ.',
            'reason.required' => 'Vui lòng nhập lý do điều chỉnh tiền.',
        ]);

        $amount = (float) $validated['amount'];
        $isAdd = $validated['action'] === 'add';
        $reason = trim($validated['reason']);
        $adminName = $request->user()->name;

        try {
            $result = DB::transaction(function () use ($user, $amount, $isAdd, $reason, $adminName): array {
                $wallet = $user->getOrCreateWallet();
                $lockedWallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();

                $oldBalance = (float) $lockedWallet->balance;
                if (! $isAdd && $oldBalance < $amount) {
                    throw new \RuntimeException('Số dư hiện tại ('.number_format($oldBalance, 0, ',', '.').' đ) không đủ để trừ '.number_format($amount, 0, ',', '.').' đ.');
                }

                $newBalance = $isAdd ? $oldBalance + $amount : $oldBalance - $amount;
                $lockedWallet->balance = $newBalance;
                $lockedWallet->save();

                $prefix = $isAdd ? '[Admin cộng tiền]' : '[Admin trừ tiền]';
                Transaction::create([
                    'user_id' => $user->id,
                    'type' => $isAdd ? 'deposit' : 'fine_payment',
                    'amount' => $amount,
                    'status' => 'completed',
                    'description' => "{$prefix} {$reason} (Thực hiện bởi {$adminName})",
                    'reference_id' => 'ADM-'.strtoupper(Str::random(10)),
                ]);

                return [
                    'old_balance' => $oldBalance,
                    'new_balance' => $newBalance,
                ];
            });
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $actionLabel = $isAdd ? 'cộng thêm' : 'trừ bớt';
        AuditLogger::log(
            action: 'ADJUST_USER_BALANCE',
            description: "Admin {$adminName} đã {$actionLabel} ".number_format($amount, 0, ',', '.')." đ vào ví của \"{$user->name}\" ({$user->email}). Lý do: {$reason}.",
            targetType: 'User',
            targetId: $user->id,
            oldValues: ['balance' => $result['old_balance']],
            newValues: ['balance' => $result['new_balance'], 'reason' => $reason]
        );

        return redirect()->back()->with(
            'success',
            "Đã {$actionLabel} ".number_format($amount, 0, ',', '.')." đ cho tài khoản \"{$user->name}\". Số dư mới: ".number_format($result['new_balance'], 0, ',', '.').' đ.'
        );
    }

    /**
     * Đặt lại / cấp mật khẩu mới cho tài khoản người dùng hoặc thủ thư.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => 'required|string|min:6|max:100',
        ], [
            'new_password.required' => 'Vui lòng nhập mật khẩu mới.',
            'new_password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
        ]);

        $newPassword = $validated['new_password'];
        $user->password = Hash::make($newPassword);
        $user->save();

        AuditLogger::log(
            action: 'ADMIN_RESET_USER_PASSWORD',
            description: "Admin {$request->user()->name} đã đặt lại mật khẩu mới cho tài khoản \"{$user->name}\" ({$user->email}).",
            targetType: 'User',
            targetId: $user->id,
            oldValues: null,
            newValues: ['password_reset_at' => now()->toDateTimeString()]
        );

        return redirect()
            ->back()
            ->with('success', "Đã cấp lại mật khẩu mới cho \"{$user->name}\" thành công!")
            ->with('reset_password_preview', $newPassword);
    }

    /**
     * Chuẩn hóa dữ liệu user trả về cho giao diện inline edit (kèm danh hiệu & badge).
     *
     * @return array{id: int, role: string, is_management_staff: bool, exp: int, formatted_exp: string, balance: float, formatted_balance: string, title_badge: string|null, badge_color: string, badge_icon: string}
     */
    private function formatQuickUpdateUserPayload(User $user, float $balance): array
    {
        return [
            'id' => $user->id,
            'role' => $user->role,
            'is_management_staff' => $user->isManagementStaff(),
            'exp' => $user->exp,
            'formatted_exp' => number_format($user->exp).' EXP',
            'balance' => $balance,
            'formatted_balance' => number_format($balance, 0, ',', '.').' đ',
            'title_badge' => $user->title_badge,
            'badge_color' => $user->badge_color,
            'badge_icon' => $user->badge_icon,
        ];
    }
}
