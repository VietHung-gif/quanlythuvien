<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Mã xác thực 2FA - TIỂU ĐỘI 2P</title>
</head>
<body style="font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f5f7; margin: 0; padding: 24px;">
    <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden;">
        <div style="background: #C92127; color: #ffffff; padding: 20px 24px; text-align: center;">
            <h1 style="margin: 0; font-size: 18px; letter-spacing: 0.5px;">TIỂU ĐỘI 2P — THƯ VIỆN SỐ</h1>
        </div>
        <div style="padding: 24px; color: #334155; font-size: 14px; line-height: 1.6;">
            <p style="margin-top: 0;">Xin chào,</p>
            <p>Bạn đang thực hiện đăng ký tài khoản tại <strong>Thư viện số TIỂU ĐỘI 2P</strong>. Vui lòng nhập mã xác thực 2FA dưới đây để hoàn tất quá trình đăng ký:</p>
            <div style="margin: 24px 0; text-align: center;">
                <span style="display: inline-block; padding: 14px 28px; background: #f8fafc; border: 2px dashed #C92127; border-radius: 12px; font-size: 28px; font-weight: 800; letter-spacing: 8px; color: #C92127;">
                    {{ $otpCode }}
                </span>
            </div>
            <p style="font-size: 13px; color: #64748b;">
                Mã xác thực có hiệu lực trong vòng <strong>10 phút</strong>. Vui lòng không chia sẻ mã này cho bất kỳ ai.
            </p>
        </div>
    </div>
</body>
</html>
