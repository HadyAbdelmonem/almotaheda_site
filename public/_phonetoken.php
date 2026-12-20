<?php
if (($_GET['k'] ?? '') !== 'pt-9b41e77d') { http_response_code(404); exit('not found'); }
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
header('Content-Type: text/plain; charset=utf-8');
$dry = isset($_GET['dry']);
$only = array_filter(array_map('trim', explode(',', (string) ($_GET['slugs'] ?? ''))));
foreach (\App\Models\Page::query()->when($only !== [], fn ($q) => $q->whereIn('slug', $only))->orderBy('slug')->get() as $p) {
    $before = substr_count((string) $p->content, '01033808633');
    if ($before === 0 && ! str_contains((string) $p->content, '{phone}')) { continue; }
    $new = str_replace('01033808633', '{phone}', (string) $p->content);
    echo $p->slug.': literal_before='.$before.' tokens_after='.substr_count($new, '{phone}')."\n";
    if (! $dry && $before > 0) { $p->content = $new; $p->save(); echo "  saved\n"; }
}
echo $dry ? "DRY\n" : "DONE\n";
