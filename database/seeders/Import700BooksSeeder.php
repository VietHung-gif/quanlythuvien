<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class Import700BooksSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 20 từ khóa x 40 cuốn/từ khóa = tối đa 800 cuốn sách
        $keywords = [
            'Lập trình' => 'CNTT',
            'Công nghệ thông tin' => 'CNTT',
            'PHP' => 'PHP',
            'Cơ sở dữ liệu' => 'CNTT',
            'Mạng máy tính' => 'CNTT',
            'Trí tuệ nhân tạo' => 'Trí tuệ nhân tạo',
            'Kinh tế học' => 'Kinh tế',
            'Quản trị kinh doanh' => 'Kinh doanh',
            'Marketing' => 'Kinh doanh',
            'Tài chính' => 'Chứng khoán',
            'Tâm lý học' => 'Tâm lý học',
            'Kỹ năng sống' => 'Kỹ năng sống',
            'Văn học Việt Nam' => 'Văn học',
            'Tiểu thuyết' => 'Tiểu thuyết',
            'Lịch sử' => 'Lịch sử',
            'Khoa học' => 'Khoa học',
            'Toán học' => 'Toán học',
            'Tiếng Anh' => 'Học ngoại ngữ',
            'Thiết kế đồ họa' => 'Thiết kế',
            'Khởi nghiệp' => 'Kinh doanh',
        ];

        $apiKey = env('GOOGLE_BOOKS_API_KEY');
        $count = 0;

        foreach ($keywords as $keyword => $categoryName) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            $params = [
                'q' => $keyword,
                'maxResults' => 40,
                'printType' => 'books',
            ];

            if (! empty($apiKey)) {
                $params['key'] = $apiKey;
            }

            $response = Http::timeout(15)->get('https://www.googleapis.com/books/v1/volumes', $params);

            if ($response->successful()) {
                $items = $response->json('items') ?? [];

                foreach ($items as $item) {
                    $info = $item['volumeInfo'] ?? [];
                    $title = mb_substr(trim($info['title'] ?? ''), 0, 250);
                    $lowerTitle = mb_strtolower($title, 'UTF-8');

                    // 1. Kiểm tra tên sách hợp lệ
                    if ($title === '' || in_array($lowerTitle, ['chưa cập nhật', 'untitled', 'no title'], true)) {
                        continue;
                    }

                    // 2. Kiểm tra tác giả rõ ràng
                    $rawAuthor = trim((string) ($info['authors'][0] ?? ''));
                    $author = mb_substr($rawAuthor, 0, 250);
                    $lowerAuthor = mb_strtolower($author, 'UTF-8');
                    if ($author === '' || in_array($lowerAuthor, ['đang cập nhật', 'chưa cập nhật', 'unknown', 'unknown author', 'anonymous', 'n/a'], true)) {
                        continue;
                    }

                    // 3. Ưu tiên lấy ảnh độ phân giải cao và loại bỏ link ảnh giữ chỗ (image not available)
                    $imageLinks = $info['imageLinks'] ?? [];
                    $rawThumbnail = $imageLinks['extraLarge']
                        ?? $imageLinks['large']
                        ?? $imageLinks['medium']
                        ?? $imageLinks['zoom=1']
                        ?? $imageLinks['thumbnail']
                        ?? $imageLinks['smallThumbnail']
                        ?? null;

                    if (! $rawThumbnail) {
                        continue;
                    }

                    $lowerThumb = mb_strtolower($rawThumbnail, 'UTF-8');
                    if (str_contains($lowerThumb, 'image_not_available') || str_contains($lowerThumb, 'no_cover') || str_contains($lowerThumb, 'placeholder')) {
                        continue;
                    }

                    // Tránh trùng lặp sách đã có trong DB
                    if (DB::table('books')->where('title', $title)->exists()) {
                        continue;
                    }

                    // Chuẩn hóa https, bỏ edge=curl và đi qua proxy wsrv.nl để đảm bảo sắc nét & không lỗi 404
                    $cleanUrl = str_replace(['http://', '&edge=curl'], ['https://', ''], $rawThumbnail);
                    $proxyThumbnail = 'https://wsrv.nl/?url='.urlencode($cleanUrl).'&w=300&h=450&fit=cover';

                    $qty = rand(5, 20);
                    $publishedYear = isset($info['publishedDate']) && preg_match('/^\d{4}/', $info['publishedDate'], $m)
                        ? (int) $m[0]
                        : null;

                    DB::table('books')->insert([
                        'category_id' => $category->id,
                        'title' => $title,
                        'author' => $author,
                        'publisher' => mb_substr($info['publisher'] ?? 'NXB Tổng hợp', 0, 250),
                        'publish_year' => $publishedYear,
                        'description' => $info['description'] ?? 'Đang cập nhật mô tả sách.',
                        'cover_image' => $proxyThumbnail,
                        'quantity' => $qty,
                        'available_copies' => $qty,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $count++;
                    if ($count >= 750) {
                        $this->command?->info("Đã nhập thành công {$count} cuốn sách từ Google Books.");

                        return;
                    }
                }
            }

            sleep(1); // Nghỉ 1 giây để không bị Google giới hạn
        }

        $this->command?->info("Hoàn tất! Đã nhập thêm {$count} cuốn sách mới từ Google Books.");
    }
}
