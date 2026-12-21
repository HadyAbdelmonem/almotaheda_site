<?php
if (($_GET['k'] ?? '') !== 'cc-7f3a91c2') { http_response_code(404); exit('not found'); }
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
header('Content-Type: text/plain; charset=utf-8');
$old = 'بنوصل لكل محافظات مصر';
$new = 'بنوصل لـ٢٧ محافظة';
foreach (\App\Models\Page::query()->get() as $page) {
    $content = (string) $page->content;
    if (! str_contains($content, $old)) { continue; }
    $page->content = str_replace($old, $new, $content);
    $page->save();
    echo 'updated '.$page->slug."\n";
}
echo "DONE\n";
