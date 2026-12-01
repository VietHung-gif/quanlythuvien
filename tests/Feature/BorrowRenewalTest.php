<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\BorrowRecord;
use App\Models\Category;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BorrowRenewalTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_can_choose_borrow_days_when_borrowing_from_cart(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Công nghệ', 'description' => 'Tech']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'quantity' => 5,
            'available_copies' => 5,
        ]);

        // Thêm sách vào giỏ
        $this->actingAs($user)->post(route('cart.add'), ['book_id' => $book->id]);

        // Độc giả chọn số ngày mượn là 7 ngày
        $response = $this->actingAs($user)->post(route('borrow.create'), [
            'borrow_days' => 7,
            'notes' => 'Mượn 1 tuần',
        ]);

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHas('success');

        $expectedDueDate = Carbon::now()->addDays(7)->toDateString();

        $borrow = Borrow::where('user_id', $user->id)->first();
        $this->assertNotNull($borrow);
        $this->assertEquals($expectedDueDate, $borrow->due_date->toDateString());
        $this->assertEquals('pending', $borrow->status);

        $record = BorrowRecord::where('user_id', $user->id)->where('book_id', $book->id)->first();
        $this->assertNotNull($record);
        $this->assertEquals($expectedDueDate, $record->due_date->toDateString());
        $this->assertEquals('pending', $record->status);
    }

    public function test_reader_can_choose_borrow_days_when_requesting_book(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Văn học', 'description' => 'Literature']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Số Đỏ',
            'author' => 'Vũ Trọng Phụng',
            'quantity' => 5,
            'available_copies' => 5,
        ]);

        // Độc giả yêu cầu mượn trực tiếp 10 ngày
        $response = $this->actingAs($user)->post(route('borrows.request', $book->id), [
            'book_id' => $book->id,
            'quantity' => 1,
            'borrow_days' => 10,
        ]);

        $response->assertRedirect(route('borrows.my'));
        $response->assertSessionHas('success');

        $expectedDueDate = Carbon::now()->addDays(10)->toDateString();

        $record = BorrowRecord::where('user_id', $user->id)->where('book_id', $book->id)->first();
        $this->assertNotNull($record);
        $this->assertEquals($expectedDueDate, $record->due_date->toDateString());
        $this->assertEquals('pending', $record->status);
    }

    public function test_reader_can_request_renewal_when_book_is_overdue(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'Kinh tế', 'description' => 'Economics']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Tư Duy Nhanh Và Chậm',
            'author' => 'Daniel Kahneman',
            'quantity' => 5,
            'available_copies' => 4,
        ]);

        // Tạo bản ghi mượn sách đã quá hạn 5 ngày
        $pastDueDate = Carbon::now()->subDays(5)->toDateString();
        $borrowRecord = BorrowRecord::create([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'borrower_name' => $user->name,
            'borrower_email' => $user->email,
            'quantity' => 1,
            'borrow_date' => Carbon::now()->subDays(19)->toDateString(),
            'due_date' => $pastDueDate,
            'status' => 'borrowing',
            'renewal_status' => 'none',
            'renewed_times' => 0,
            'fine_amount' => 25000,
        ]);

        $this->assertTrue($borrowRecord->isOverdue());

        // Độc giả gửi yêu cầu gia hạn cho sách đã hết hạn
        $response = $this->actingAs($user)->post(route('borrows.request-renewal', $borrowRecord->id));

        $response->assertSessionHas('success');

        $borrowRecord->refresh();
        $this->assertEquals('pending', $borrowRecord->renewal_status);
        $this->assertNotNull($borrowRecord->renewal_requested_at);
        $this->assertStringContainsString('Sách đã hết hạn mượn', $borrowRecord->notes);
    }

    public function test_admin_can_approve_renewal_for_overdue_book(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reader = User::factory()->create(['role' => 'reader']);
        $category = Category::create(['name' => 'Lịch sử', 'description' => 'History']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Đại Việt Sử Ký Toàn Thư',
            'author' => 'Ngô Sĩ Liên',
            'quantity' => 5,
            'available_copies' => 4,
        ]);

        // Sách đang mượn, đã quá hạn 3 ngày, đang có yêu cầu gia hạn pending
        $pastDueDate = Carbon::now()->subDays(3)->toDateString();
        $borrowRecord = BorrowRecord::create([
            'book_id' => $book->id,
            'user_id' => $reader->id,
            'borrower_name' => $reader->name,
            'borrower_email' => $reader->email,
            'quantity' => 1,
            'borrow_date' => Carbon::now()->subDays(17)->toDateString(),
            'due_date' => $pastDueDate,
            'status' => 'borrowing',
            'renewal_status' => 'pending',
            'renewal_requested_at' => Carbon::now()->subHour(),
            'renewed_times' => 0,
            'fine_amount' => 15000,
            'fine_status' => 'unpaid',
        ]);

        // Admin phê duyệt yêu cầu gia hạn
        $response = $this->actingAs($admin)->post(route('admin.borrows.approve-renewal', $borrowRecord->id));
        $response->assertSessionHas('success');

        $borrowRecord->refresh();
        $this->assertEquals('approved', $borrowRecord->renewal_status);
        $this->assertEquals(1, $borrowRecord->renewed_times);
        $this->assertEquals(0, (float) $borrowRecord->fine_amount);
        $this->assertEquals('none', $borrowRecord->fine_status);

        // Hạn mới phải được tính +7 ngày từ ngày duyệt (hôm nay)
        $expectedNewDueDate = Carbon::now()->addDays(7)->toDateString();
        $this->assertEquals($expectedNewDueDate, $borrowRecord->due_date->toDateString());
        $this->assertFalse($borrowRecord->isOverdue());
    }

    public function test_admin_can_reject_renewal_for_overdue_book(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reader = User::factory()->create(['role' => 'reader']);
        $category = Category::create(['name' => 'Kỹ năng', 'description' => 'Skills']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Đắc Nhân Tâm',
            'author' => 'Dale Carnegie',
            'quantity' => 5,
            'available_copies' => 4,
        ]);

        $borrowRecord = BorrowRecord::create([
            'book_id' => $book->id,
            'user_id' => $reader->id,
            'borrower_name' => $reader->name,
            'borrower_email' => $reader->email,
            'quantity' => 1,
            'borrow_date' => Carbon::now()->subDays(20)->toDateString(),
            'due_date' => Carbon::now()->subDays(6)->toDateString(),
            'status' => 'borrowing',
            'renewal_status' => 'pending',
            'renewal_requested_at' => Carbon::now()->subHour(),
            'renewed_times' => 0,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.borrows.reject-renewal', $borrowRecord->id), [
            'reason' => 'Sách có danh sách chờ mượn dài, vui lòng trả đúng hẹn.',
        ]);

        $response->assertSessionHas('success');

        $borrowRecord->refresh();
        $this->assertEquals('rejected', $borrowRecord->renewal_status);
        $this->assertStringContainsString('Từ chối gia hạn', $borrowRecord->notes);
    }

    public function test_standard_reader_can_request_renewal_up_to_7_days_and_requires_approval(): void
    {
        $reader = User::factory()->create(['role' => 'reader', 'membership_tier' => 'standard']);
        $category = Category::create(['name' => 'Toán học', 'description' => 'Math']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Giải Tích 1',
            'author' => 'Nguyễn Đình Trí',
            'quantity' => 5,
            'available_copies' => 4,
        ]);

        $borrowRecord = BorrowRecord::create([
            'book_id' => $book->id,
            'user_id' => $reader->id,
            'borrower_name' => $reader->name,
            'borrower_email' => $reader->email,
            'quantity' => 1,
            'borrow_date' => Carbon::now()->subDays(10)->toDateString(),
            'due_date' => Carbon::now()->addDays(4)->toDateString(),
            'status' => 'borrowing',
            'renewal_status' => 'none',
            'renewed_times' => 0,
        ]);

        $response = $this->actingAs($reader)->postJson(route('borrows.request-renewal', $borrowRecord->id), [
            'renewal_days' => 7,
            'reason' => 'Cần thêm thời gian làm bài tập lớn',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $borrowRecord->refresh();
        $this->assertEquals('pending', $borrowRecord->renewal_status);
        $this->assertEquals(7, $borrowRecord->renewal_days);
        $this->assertNotNull($borrowRecord->renewal_requested_at);
        $this->assertStringContainsString('Cần thêm thời gian làm bài tập lớn', $borrowRecord->notes);
    }

    public function test_standard_reader_cannot_request_renewal_over_7_days(): void
    {
        $reader = User::factory()->create(['role' => 'reader', 'membership_tier' => 'standard']);
        $category = Category::create(['name' => 'Vật lý', 'description' => 'Physics']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Vật Lý Đại Cương',
            'author' => 'Lương Duyên Bình',
            'quantity' => 5,
            'available_copies' => 4,
        ]);

        $borrowRecord = BorrowRecord::create([
            'book_id' => $book->id,
            'user_id' => $reader->id,
            'borrower_name' => $reader->name,
            'borrower_email' => $reader->email,
            'quantity' => 1,
            'borrow_date' => Carbon::now()->subDays(10)->toDateString(),
            'due_date' => Carbon::now()->addDays(4)->toDateString(),
            'status' => 'borrowing',
            'renewal_status' => 'none',
            'renewed_times' => 0,
        ]);

        // Yêu cầu 14 ngày (vượt quá 7 ngày cho độc giả thường)
        $response = $this->actingAs($reader)->postJson(route('borrows.request-renewal', $borrowRecord->id), [
            'renewal_days' => 14,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);

        $borrowRecord->refresh();
        $this->assertEquals('none', $borrowRecord->renewal_status);
    }

    public function test_vip_reader_can_request_renewal_up_to_30_days_and_requires_approval(): void
    {
        $vipReader = User::factory()->create([
            'role' => 'reader',
            'membership_tier' => 'vip',
            'membership_type' => 'vip',
            'vip_expires_at' => Carbon::now()->addMonths(6),
        ]);
        $category = Category::create(['name' => 'Triết học', 'description' => 'Philosophy']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Hiện Tượng Học Tinh Thần',
            'author' => 'Hegel',
            'quantity' => 5,
            'available_copies' => 4,
        ]);

        $this->assertTrue($vipReader->isVip());
        $this->assertEquals(30, $vipReader->maxRenewalDays());

        $borrowRecord = BorrowRecord::create([
            'book_id' => $book->id,
            'user_id' => $vipReader->id,
            'borrower_name' => $vipReader->name,
            'borrower_email' => $vipReader->email,
            'quantity' => 1,
            'borrow_date' => Carbon::now()->subDays(20)->toDateString(),
            'due_date' => Carbon::now()->addDays(5)->toDateString(),
            'status' => 'borrowing',
            'renewal_status' => 'none',
            'renewed_times' => 0,
        ]);

        // Độc giả VIP xin gia hạn 30 ngày
        $response = $this->actingAs($vipReader)->postJson(route('borrows.request-renewal', $borrowRecord->id), [
            'renewal_days' => 30,
            'reason' => 'Nghiên cứu đề tài khoa học cấp trường',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $borrowRecord->refresh();
        $this->assertEquals('pending', $borrowRecord->renewal_status);
        $this->assertEquals(30, $borrowRecord->renewal_days);
        $this->assertNotNull($borrowRecord->renewal_requested_at);
        $this->assertStringContainsString('Nghiên cứu đề tài khoa học', $borrowRecord->notes);
    }

    public function test_vip_reader_cannot_request_renewal_over_30_days(): void
    {
        $vipReader = User::factory()->create([
            'role' => 'reader',
            'membership_tier' => 'vip',
            'membership_type' => 'vip',
            'vip_expires_at' => Carbon::now()->addMonths(6),
        ]);
        $category = Category::create(['name' => 'Ngoại ngữ', 'description' => 'Language']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'IELTS Advanced Grammar',
            'author' => 'Cambridge',
            'quantity' => 5,
            'available_copies' => 4,
        ]);

        $borrowRecord = BorrowRecord::create([
            'book_id' => $book->id,
            'user_id' => $vipReader->id,
            'borrower_name' => $vipReader->name,
            'borrower_email' => $vipReader->email,
            'quantity' => 1,
            'borrow_date' => Carbon::now()->subDays(10)->toDateString(),
            'due_date' => Carbon::now()->addDays(10)->toDateString(),
            'status' => 'borrowing',
            'renewal_status' => 'none',
            'renewed_times' => 0,
        ]);

        // Yêu cầu 45 ngày (vượt quá hạn mức 30 ngày của VIP)
        $response = $this->actingAs($vipReader)->postJson(route('borrows.request-renewal', $borrowRecord->id), [
            'renewal_days' => 45,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);

        $borrowRecord->refresh();
        $this->assertEquals('none', $borrowRecord->renewal_status);
    }

    public function test_admin_approving_vip_renewal_extends_due_date_by_30_days_and_awards_vip_exp(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $vipReader = User::factory()->create([
            'role' => 'reader',
            'membership_tier' => 'vip',
            'membership_type' => 'vip',
            'vip_expires_at' => Carbon::now()->addMonths(6),
            'exp' => 100,
        ]);
        $category = Category::create(['name' => 'Lập trình', 'description' => 'Coding']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Design Patterns',
            'author' => 'Gang of Four',
            'quantity' => 5,
            'available_copies' => 4,
        ]);

        $borrowRecord = BorrowRecord::create([
            'book_id' => $book->id,
            'user_id' => $vipReader->id,
            'borrower_name' => $vipReader->name,
            'borrower_email' => $vipReader->email,
            'quantity' => 1,
            'borrow_date' => Carbon::now()->subDays(25)->toDateString(),
            'due_date' => Carbon::now()->subDays(2)->toDateString(),
            'status' => 'borrowing',
            'renewal_status' => 'pending',
            'renewal_days' => 30,
            'renewal_requested_at' => Carbon::now()->subHour(),
            'renewed_times' => 0,
            'fine_amount' => 10000,
            'fine_status' => 'unpaid',
        ]);

        // Admin phê duyệt gia hạn
        $response = $this->actingAs($admin)->post(route('admin.borrows.approve-renewal', $borrowRecord->id));
        $response->assertSessionHas('success');

        $borrowRecord->refresh();
        $vipReader->refresh();

        $this->assertEquals('approved', $borrowRecord->renewal_status);
        $this->assertEquals(1, $borrowRecord->renewed_times);
        $this->assertEquals(0, (float) $borrowRecord->fine_amount);
        $this->assertEquals('none', $borrowRecord->fine_status);

        // Hạn mới phải được cộng 30 ngày (tính từ hôm nay do đã quá hạn)
        $expectedDueDate = Carbon::now()->addDays(30)->toDateString();
        $this->assertEquals($expectedDueDate, $borrowRecord->due_date->toDateString());

        // Kiểm tra độc giả VIP được thưởng EXP (30 EXP vì VIP có hệ số x2: 15 * 2)
        $this->assertEquals(130, $vipReader->exp);
    }

    public function test_non_vip_cannot_request_renewal_more_than_7_days(): void
    {
        $reader = User::factory()->create(['role' => 'reader', 'membership_tier' => 'standard']);
        $category = Category::create(['name' => 'Toán học 2', 'description' => 'Math']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Đại Số Tuyến Tính',
            'author' => 'Nguyễn Đình Trí',
            'quantity' => 5,
            'available_copies' => 4,
        ]);

        $borrowRecord = BorrowRecord::create([
            'book_id' => $book->id,
            'user_id' => $reader->id,
            'borrower_name' => $reader->name,
            'borrower_email' => $reader->email,
            'quantity' => 1,
            'borrow_date' => Carbon::now()->subDays(5)->toDateString(),
            'due_date' => Carbon::now()->addDays(9)->toDateString(),
            'status' => 'borrowing',
            'renewal_status' => 'none',
            'renewed_times' => 0,
        ]);

        // Độc giả chưa VIP cố tình gửi yêu cầu 8 ngày -> phải bị từ chối
        $response = $this->actingAs($reader)->postJson(route('borrows.request-renewal', $borrowRecord->id), [
            'renewal_days' => 8,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $response->assertJsonFragment([
            'message' => 'Độc giả chưa đăng ký VIP chỉ được chọn số ngày gia hạn từ 1 đến 7 ngày! Hãy nâng cấp VIP để gia hạn lên tới 30 ngày.',
        ]);
    }

    public function test_non_vip_cannot_request_renewal_more_than_3_books(): void
    {
        $reader = User::factory()->create(['role' => 'reader', 'membership_tier' => 'standard']);
        $category = Category::create(['name' => 'Văn học VN', 'description' => 'Lit']);

        // Tạo trước 3 cuốn sách đã/đang gia hạn
        for ($i = 1; $i <= 3; $i++) {
            $b = Book::create([
                'category_id' => $category->id,
                'title' => "Sách Gia Hạn {$i}",
                'author' => 'Tác giả',
                'quantity' => 5,
                'available_copies' => 4,
            ]);

            BorrowRecord::create([
                'book_id' => $b->id,
                'user_id' => $reader->id,
                'borrower_name' => $reader->name,
                'borrower_email' => $reader->email,
                'quantity' => 1,
                'borrow_date' => Carbon::now()->subDays(5)->toDateString(),
                'due_date' => Carbon::now()->addDays(5)->toDateString(),
                'status' => 'borrowing',
                'renewal_status' => 'pending', // Đang chờ duyệt
                'renewal_days' => 7,
                'renewed_times' => 0,
            ]);
        }

        // Tạo cuốn sách thứ 4 mà độc giả đang mượn và muốn xin gia hạn tiếp
        $book4 = Book::create([
            'category_id' => $category->id,
            'title' => 'Sách Thứ 4 Cố Gia Hạn',
            'author' => 'Tác giả',
            'quantity' => 5,
            'available_copies' => 4,
        ]);

        $borrowRecord4 = BorrowRecord::create([
            'book_id' => $book4->id,
            'user_id' => $reader->id,
            'borrower_name' => $reader->name,
            'borrower_email' => $reader->email,
            'quantity' => 1,
            'borrow_date' => Carbon::now()->subDays(5)->toDateString(),
            'due_date' => Carbon::now()->addDays(5)->toDateString(),
            'status' => 'borrowing',
            'renewal_status' => 'none',
            'renewed_times' => 0,
        ]);

        // Độc giả chưa VIP cố xin gia hạn cuốn thứ 4 -> Phải bị chặn 422
        $response = $this->actingAs($reader)->postJson(route('borrows.request-renewal', $borrowRecord4->id), [
            'renewal_days' => 5,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
        ]);
        $this->assertStringContainsString('tối đa 3 cuốn sách', $response->json('message'));

        $borrowRecord4->refresh();
        $this->assertEquals('none', $borrowRecord4->renewal_status);
    }

    public function test_vip_can_request_renewal_up_to_30_days_without_3_books_limit(): void
    {
        $vipReader = User::factory()->create([
            'role' => 'reader',
            'membership_tier' => 'vip',
            'membership_type' => 'vip',
            'vip_expires_at' => Carbon::now()->addMonths(6),
        ]);
        $category = Category::create(['name' => 'Công nghệ thông tin', 'description' => 'IT']);

        // Tạo trước 3 cuốn sách đã gia hạn cho VIP
        for ($i = 1; $i <= 3; $i++) {
            $b = Book::create([
                'category_id' => $category->id,
                'title' => "Sách VIP {$i}",
                'author' => 'Author',
                'quantity' => 5,
                'available_copies' => 4,
            ]);

            BorrowRecord::create([
                'book_id' => $b->id,
                'user_id' => $vipReader->id,
                'borrower_name' => $vipReader->name,
                'borrower_email' => $vipReader->email,
                'quantity' => 1,
                'borrow_date' => Carbon::now()->subDays(5)->toDateString(),
                'due_date' => Carbon::now()->addDays(5)->toDateString(),
                'status' => 'borrowing',
                'renewal_status' => 'approved',
                'renewal_days' => 30,
                'renewed_times' => 1,
            ]);
        }

        // Tạo cuốn sách thứ 4 và VIP xin gia hạn 30 ngày
        $book4 = Book::create([
            'category_id' => $category->id,
            'title' => 'Sách VIP Thứ 4',
            'author' => 'Author',
            'quantity' => 5,
            'available_copies' => 4,
        ]);

        $borrowRecord4 = BorrowRecord::create([
            'book_id' => $book4->id,
            'user_id' => $vipReader->id,
            'borrower_name' => $vipReader->name,
            'borrower_email' => $vipReader->email,
            'quantity' => 1,
            'borrow_date' => Carbon::now()->subDays(5)->toDateString(),
            'due_date' => Carbon::now()->addDays(5)->toDateString(),
            'status' => 'borrowing',
            'renewal_status' => 'none',
            'renewed_times' => 0,
        ]);

        // Độc giả VIP xin gia hạn 30 ngày cho cuốn thứ 4 -> Thành công!
        $response = $this->actingAs($vipReader)->postJson(route('borrows.request-renewal', $borrowRecord4->id), [
            'renewal_days' => 30,
            'reason' => 'VIP nghiên cứu luận văn tiến sĩ',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'renewal_status' => 'pending',
            'renewal_days' => 30,
        ]);

        $borrowRecord4->refresh();
        $this->assertEquals('pending', $borrowRecord4->renewal_status);
        $this->assertEquals(30, $borrowRecord4->renewal_days);
    }
}
