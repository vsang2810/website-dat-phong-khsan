<?php
declare(strict_types=1);

return [
    'bank' => 'TPBank',
    'bank_name' => 'Ngân hàng TMCP Tiên Phong (TPBank)',
    'account_number' => '38386230507',
    'account_name' => 'TRAN HUY PHUC',
    'store' => 'LOTTE HOTEL HANOI',
    'template' => 'compact',
    'fullacc' => 'true',
    'qr_base_url' => 'https://vietqr.app/img',
    'deposit_rate' => 0.30,
    // Dán API Key Webhook cấu hình trên trang quản trị SePay (Authorization: Apikey <KEY>) nếu triển khai public HTTPS.
    'webhook_api_key' => '',
    // Tùy chọn: Dán SePay User API Token (my.sepay.vn -> API Access) để tự động đối soát giao dịch ngay trên localhost.
    'api_token' => 'AINWASZ1BUPPOL9X9K0IFJHB8KQEUROWFQGL2QRBL3EREC7CZ0ARC3DTIKYHHT6O',
];
