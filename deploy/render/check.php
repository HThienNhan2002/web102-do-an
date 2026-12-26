<?php
// A build must serve real pages and four demo images before it can be published.
declare(strict_types=1);
$host = 'boxing-demo.invalid';
$origin = 'http://127.0.0.1:10000';
$context = stream_context_create(['http' => [
    'header' => "Host: $host\r\nX-Forwarded-Proto: https\r\n",
    'timeout' => 8, 'follow_location' => 0, 'ignore_errors' => true,
]]);
function page(string $path): string
{
    global $origin, $context;
    $body = @file_get_contents($origin.$path, false, $context);
    if (is_string($body) && str_contains(http_get_last_response_headers()[0] ?? '', ' 200 ')) {
        return $body;
    }
    throw new RuntimeException('HTTP check failed for '.$path);
}
for ($i = 0; $i < 30; ++$i) {
    $ready = @fsockopen('127.0.0.1', 10000, $err, $reason, 0.5);
    if ($ready) {
        fclose($ready);
        break;
    }
    usleep(300000);
}
page('/up');
$home = page('/');
foreach ([10, 12, 14, 16] as $oz) {
    $path = "/storage/san-pham/demo/gang-$oz.png";
    if (!str_contains($home, "https://$host".$path) || !str_starts_with(page($path), "\x89PNG\r\n\x1a\n")) {
        throw new RuntimeException("Invalid public image for $oz oz");
    }
}
foreach (['/gang-tay-12-oz', '/gio-hang', '/dang-nhap', '/dang-ky', '/boxing/cua-hang.css'] as $path) {
    if (page($path) === '') {
        throw new RuntimeException('Empty response for '.$path);
    }
}
echo "Boxing Shop HTTP check passed.\n";
