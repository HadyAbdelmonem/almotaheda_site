<?php

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * Owner decisions of 22 Dec 2026, applied to the rows that are already in the
 * database. Changing the seeders alone would not touch a live install: the
 * pages and the settings are stored rows that were written once.
 *
 *  - the branch address, opening hours and email become real settings, so the
 *    branch page, the contact page, the map and the CMS pages read one value;
 *  - the privacy page names the party responsible for data protection;
 *  - the terms stop claiming the product photos are the shop's own: they are
 *    temporary photos from Wikimedia Commons and Pexels, which the
 *    photo-credits page already says;
 *  - the payment method is an instant manual transfer (InstaPay / Vodafone
 *    Cash) and the transfer details are sent on WhatsApp, not presented as a
 *    bank account.
 *
 * Every replacement is a regex or a string that is only applied when it is
 * actually there, so the migration is safe on a page the owner has already
 * edited and safe to re-run.
 */
return new class extends Migration
{
    private const ADDRESS = 'القاهرة، التجمع الخامس، الحي الثالث، مول عنابة، محل الصفا';

    private const HOURS = 'من ٨ صباحًا لـ١٠ مساءً كل يوم';

    private const EMAIL = 'alsafaelectric2027@gmail.com';

    public function up(): void
    {
        $this->settings();
        $this->pages();
    }

    public function down(): void
    {
        // The settings written here are the owner's real public details, and
        // the page wording this replaced is in git, so nothing is rolled back:
        // re-seeding or editing the page in admin is the way back.
    }

    private function settings(): void
    {
        // A short "التجمع الخامس، القاهرة" is what the store shipped with; the
        // full address is the one the owner gave for the branch page.
        $address = trim((string) $this->value('address'));
        if ($address === '' || ! str_contains($address, 'عنابة')) {
            $this->put('address', self::ADDRESS);
        }

        if (trim((string) $this->value('working_hours')) === '') {
            $this->put('working_hours', self::HOURS);
        }

        // Only when it was never set: an address the owner typed himself is
        // his decision, not ours to overwrite.
        if (trim((string) $this->value('email')) === '') {
            $this->put('email', self::EMAIL);
        }
    }

    private function pages(): void
    {
        $replacements = [
            // Privacy: who is responsible for data protection. Covers both the
            // seeded placeholder and the empty ":" the page ended up with.
            '/المسؤول عن حماية البيانات:\s*(?:<strong>.*?<\/strong>\s*)?\.?/u'
                => 'المسؤول عن حماية البيانات: <strong>محل الصفا للتوريدات الكهربائية</strong> — '
                    .'<a href="mailto:'.self::EMAIL.'">'.self::EMAIL.'</a>.',

            // Terms: the photos are not the shop's own yet.
            '<p>اسم المتجر وشعاره وصور المنتجات ومحتوى الموقع ملك للمتجر، ولا يجوز استخدامها تجارياً دون إذن.</p>'
                => '<p>اسم المتجر وشعاره ملك للمتجر، ولا يجوز استخدامهما تجارياً دون إذن. '
                    .'صور المنتجات المعروضة حاليًا صور مؤقتة من مصادر مفتوحة (Wikimedia Commons وPexels) بتراخيصها، '
                    .'وبتتبدل بصور المنتجات الحقيقية، وتفاصيل المصادر في '
                    .'<a href="/photo-credits">صفحة مصادر الصور</a>. '
                    .'شعارات الماركات مملوكة لأصحابها وبتُستخدم للتعريف بها فقط.</p>',

            // The payment method, everywhere the CMS pages name it.
            'التحويل البنكي' => 'التحويل الفوري اليدوي',
            'تحويل بنكي' => 'تحويل فوري يدوي (إنستاباي / فودافون كاش)',

            // Where to send the money: the details arrive on WhatsApp.
            '/بيانات الحساب البنكي للتحويل:[^<]*(?:<strong>.*?<\/strong>)?[^<]*\.?/u'
                => 'بيانات التحويل بتتبعتلك على واتساب بعد تأكيد الطلب.',
            '/بيانات التحويل:\s*<strong>.*?<\/strong>\.?/u'
                => 'بيانات التحويل بتتبعتلك على واتساب بعد تأكيد الطلب.',

            // The address line the store pages carry, in its seeded and its
            // already-trimmed form.
            '/العنوان:\s*التجمع الخامس، القاهرة[^<]*(?:<strong>.*?<\/strong>)?[^<]*/u'
                => 'العنوان: '.self::ADDRESS,
        ];

        foreach (Page::query()->get() as $page) {
            $content = (string) $page->content;
            $updated = $content;

            foreach ($replacements as $search => $replace) {
                $updated = str_starts_with($search, '/')
                    ? (string) preg_replace($search, $replace, $updated)
                    : str_replace($search, $replace, $updated);
            }

            if ($updated !== $content) {
                $page->forceFill(['content' => $updated])->save();
            }
        }
    }

    private function value(string $key): mixed
    {
        return Setting::query()->where('key', $key)->value('value');
    }

    private function put(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("setting.{$key}");
    }
};
