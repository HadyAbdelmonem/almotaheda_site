<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">استيراد مجمّع: ملف المنتجات + صور المنتجات في ملف ZIP واحد</x-slot>
            <p class="text-sm text-gray-500">
                ارفع ملف المنتجات بنفس أعمدة القالب مع ملف ZIP فيه صور المنتجات. تُطابق كل صورة بكود الموديل الموجود في اسمها:
                <span dir="ltr">BRK-32A.webp</span> أو <span dir="ltr">BRK-32A-2.webp</span>
                (الرقم هو ترتيب الصورة في معرض المنتج). أول خطوة معاينة فقط: لا يُكتب أي منتج ولا تُرفع أي صورة قبل أن تراجع النتيجة.
                إعادة رفع نفس الملفات لا تُنشئ نسخاً مكررة: المنتجات تُحدَّث بنفس الكود، والصورة التي اسمها موجود في المعرض تُتجاهل.
            </p>

            <div class="mt-4 grid gap-3 md:grid-cols-2">
                <div>
                    <label class="text-sm font-medium">ملف المنتجات (xlsx / csv)</label>
                    <input type="file" wire:model="combinedSheet" accept=".xlsx,.xls,.csv" class="mt-1 block w-full text-sm">
                    @error('combinedSheet') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-sm font-medium">ملف الصور (ZIP)</label>
                    <input type="file" wire:model="combinedZip" accept=".zip" class="mt-1 block w-full text-sm">
                    @error('combinedZip') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <x-filament::button wire:click="previewCombined" wire:loading.attr="disabled" icon="heroicon-o-eye">
                    معاينة (بدون كتابة)
                </x-filament::button>
                @if($combinedToken)
                    <x-filament::button wire:click="runCombinedRows" wire:loading.attr="disabled" color="success" icon="heroicon-o-arrow-down-on-square">
                        تنفيذ استيراد المنتجات
                    </x-filament::button>
                    <x-filament::button wire:click="runCombinedImages" wire:loading.attr="disabled" color="warning" icon="heroicon-o-photo">
                        ربط الصور
                    </x-filament::button>
                    <x-filament::button wire:click="downloadCombinedReport" color="gray" icon="heroicon-o-arrow-down-tray">
                        تقرير المعاينة (CSV)
                    </x-filament::button>
                @endif
            </div>

            @if($combinedToken)
                <div class="mt-5 space-y-4">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="rounded-lg bg-gray-50 p-3 text-sm">
                            <p class="font-semibold">المنتجات</p>
                            <p>جديد: {{ $combinedRowSummary['create'] }} · تحديث: {{ $combinedRowSummary['update'] }} · خطأ: {{ $combinedRowSummary['error'] }}</p>
                            <p class="mt-1 text-gray-500">نُفِّذ: {{ $combinedRowsDone }} / {{ $combinedRowsTotal }} — أُنشئ {{ $combinedCreated }} · حُدِّث {{ $combinedUpdated }}</p>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3 text-sm">
                            <p class="font-semibold">الصور</p>
                            <p>مطابقة: {{ $combinedImageSummary['matched'] }} · غير مطابقة: {{ $combinedImageSummary['unmatched'] }} · غامضة: {{ $combinedImageSummary['ambiguous'] }}</p>
                            <p class="mt-1 text-gray-500">رُبطت: {{ $combinedImagesAttached }} · موجودة مسبقاً: {{ $combinedImagesSkipped }} — {{ $combinedImagesDone }} / {{ $combinedImagesTotal }}</p>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3 text-sm">
                            <p class="font-semibold">الترتيب</p>
                            <p>1) معاينة 2) استيراد المنتجات 3) ربط الصور</p>
                            <p class="mt-1 text-gray-500">كل زر يعالج دفعة واحدة، اضغطه مرة أخرى حتى يكتمل العدّاد.</p>
                        </div>
                    </div>

                    @if($combinedRowPreview)
                        <div>
                            <p class="text-sm font-semibold">معاينة الصفوف (أول 40)</p>
                            <div class="mt-2 overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="text-gray-500">
                                        <tr>
                                            <th class="p-2 text-start">صف</th>
                                            <th class="p-2 text-start">كود الموديل</th>
                                            <th class="p-2 text-start">الاسم</th>
                                            <th class="p-2 text-start">النتيجة</th>
                                            <th class="p-2 text-start">السبب</th>
                                            <th class="p-2 text-start">هيتعمل جديد</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($combinedRowPreview as $row)
                                            <tr class="border-t border-gray-100">
                                                <td class="p-2">{{ $row['row'] }}</td>
                                                <td class="p-2" dir="ltr">{{ $row['model_code'] }}</td>
                                                <td class="p-2">{{ $row['name'] }}</td>
                                                <td class="p-2">
                                                    @if($row['action'] === 'create') إنشاء
                                                    @elseif($row['action'] === 'update') تحديث
                                                    @else <span class="text-danger-600">خطأ</span>
                                                    @endif
                                                </td>
                                                <td class="p-2 text-gray-500">{{ $row['reason'] }}</td>
                                                <td class="p-2 text-gray-700">
                                                    @foreach(($row['creates'] ?? []) as $creation)
                                                        <span class="block">{{ $creation }}</span>
                                                    @endforeach
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if($combinedImagePreview)
                        <div>
                            <p class="text-sm font-semibold">معاينة الصور (أول 60)</p>
                            <div class="mt-2 overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="text-gray-500">
                                        <tr>
                                            <th class="p-2 text-start">الملف</th>
                                            <th class="p-2 text-start">كود المنتج</th>
                                            <th class="p-2 text-start">الترتيب</th>
                                            <th class="p-2 text-start">الهدف</th>
                                            <th class="p-2 text-start">ملاحظة</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($combinedImagePreview as $image)
                                            <tr class="border-t border-gray-100">
                                                <td class="p-2" dir="ltr">{{ basename($image['name']) }}</td>
                                                <td class="p-2" dir="ltr">{{ $image['sku'] ?? '—' }}</td>
                                                <td class="p-2">{{ $image['order'] }}</td>
                                                <td class="p-2">
                                                    @if($image['target'] === 'existing') منتج موجود
                                                    @elseif($image['target'] === 'new') منتج جديد
                                                    @elseif($image['target'] === 'ambiguous') <span class="text-danger-600">غامض</span>
                                                    @else <span class="text-danger-600">غير مطابق</span>
                                                    @endif
                                                </td>
                                                <td class="p-2 text-gray-500">{{ $image['reason'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if(count($combinedRowErrors))
                        <div>
                            <p class="text-sm font-semibold text-danger-600">صفوف فشلت أثناء التنفيذ</p>
                            <ul class="mt-1 list-inside list-disc text-sm text-danger-600">
                                @foreach(array_slice($combinedRowErrors, 0, 10) as $failed)
                                    <li>صف {{ $failed['row'] }} ({{ $failed['model_code'] }}): {{ $failed['reason'] }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if(count($combinedImagesUnmatched))
                        <p class="text-sm text-danger-600">صور لم تُطابق أي منتج: {{ implode('، ', array_slice($combinedImagesUnmatched, 0, 15)) }}</p>
                    @endif
                    @if(count($combinedImagesAmbiguous))
                        <p class="text-sm text-danger-600">صور غامضة (أكثر من منتج بنفس الكود): {{ implode('، ', array_slice($combinedImagesAmbiguous, 0, 15)) }}</p>
                    @endif
                </div>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">قالب وتصدير الكتالوج</x-slot>
            <div class="flex flex-wrap gap-3">
                <x-filament::button wire:click="downloadTemplate" icon="heroicon-o-arrow-down-tray">
                    تحميل القالب
                </x-filament::button>
                <x-filament::button wire:click="downloadExport" color="gray" icon="heroicon-o-arrow-up-tray">
                    تصدير الكتالوج الحالي
                </x-filament::button>
            </div>
            <p class="mt-3 text-sm text-gray-500">
                @php
                    // The file's columns stay exactly as the template ships them,
                    // so each one is shown with its Arabic name next to the literal
                    // header — a bare "name, model_code, brand…" line told the
                    // owner nothing about what to put in each column.
                    $headerLabels = [
                        'name' => 'اسم المنتج',
                        'model_code' => 'كود الموديل',
                        'brand' => 'الماركة',
                        'category' => 'القسم',
                        'subcategory' => 'القسم الفرعي',
                        'cost_price' => 'سعر التكلفة',
                        'price' => 'السعر',
                        'sale_price' => 'سعر العرض',
                        'stock_quantity' => 'الكمية في المخزن',
                        'unit_code' => 'وحدة القياس',
                        'min_order_quantity' => 'أقل كمية للطلب',
                        'quantity_step' => 'خطوة الكمية',
                        'max_order_quantity' => 'أقصى كمية للطلب',
                        'specs' => 'المواصفات',
                        'attributes' => 'الخصائص',
                        'short_description' => 'وصف مختصر',
                    ];
                @endphp
            </p>
            <div class="mt-3">
                <span class="block text-sm font-semibold text-gray-700">أعمدة الملف بالترتيب (زي ما هي في القالب):</span>
                <table class="mt-2 w-full max-w-3xl text-start text-sm">
                    <thead>
                        <tr class="text-gray-500">
                            <th class="border-b border-gray-200 py-1 text-start font-semibold">العمود في الملف</th>
                            <th class="border-b border-gray-200 py-1 text-start font-semibold">المعنى</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(\App\Services\ProductImportService::HEADERS as $header)
                            <tr>
                                <td class="border-b border-gray-100 py-1 pe-4 font-mono text-xs text-gray-700" dir="ltr">{{ $header }}</td>
                                <td class="border-b border-gray-100 py-1">{{ $headerLabels[$header] ?? $header }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-sm text-gray-500">
                قيم وحدة القياس (unit_code) المسموحة: {{ collect(config('units'))->map(fn ($u, $code) => $u['label_ar'].' ('.$code.')')->implode('، ') }}.
                التحديث يعتمد على كود الموديل + الماركة (لا تُنشأ نسخ مكررة).
            </p>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">استيراد منتجات (حتى 200 صف في كل طلب، وبحد أقصى 5,000 صف)</x-slot>
            <div class="space-y-4">
                <div>
                    <label class="text-sm font-medium">ملف Excel / CSV</label>
                    <input type="file" wire:model="importFile" accept=".xlsx,.xls,.csv" class="mt-1 block w-full text-sm">
                    @error('importFile') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
                @if($taxonomyDecisions)
                    <div class="rounded-lg border border-warning-300 bg-warning-50 p-3 text-sm text-gray-800">
                        <p class="font-semibold">أسماء قريبة من أقسام أو ماركات موجودة ({{ count($taxonomyDecisions) }}) — اختار لكل واحد:</p>
                        <div class="mt-2 overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="text-gray-500">
                                    <tr>
                                        <th class="p-2 text-start">النوع</th>
                                        <th class="p-2 text-start">الاسم في الملف</th>
                                        <th class="p-2 text-start">الموجود بالفعل</th>
                                        <th class="p-2 text-start">القرار</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($taxonomyDecisions as $index => $decision)
                                        <tr class="border-t border-gray-200">
                                            <td class="p-2">{{ $decision['type'] }}</td>
                                            <td class="p-2 font-semibold">{{ $decision['typed'] }}</td>
                                            <td class="p-2">{{ $decision['existing'] }}</td>
                                            <td class="p-2">
                                                <select wire:model="taxonomyDecisions.{{ $index }}.action" class="rounded border-gray-300 text-sm">
                                                    <option value="existing">استخدم الموجود ({{ $decision['existing'] }})</option>
                                                    <option value="new">اعمل جديد ({{ $decision['typed'] }})</option>
                                                </select>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($awaitingTaxonomyConfirm)
                            <x-filament::button wire:click="confirmTaxonomy" class="mt-3" color="warning" icon="heroicon-o-check">
                                حفظ القرارات والسماح بالاستيراد
                            </x-filament::button>
                        @endif
                    </div>
                @endif

                @if($plannedCreations)
                    <div class="rounded-lg border border-warning-300 bg-warning-50 p-3 text-sm text-gray-800">
                        <p class="font-semibold">هيتعمل جديد مع الاستيراد:</p>
                        <ul class="mt-1 list-disc ps-5">
                            @foreach($plannedCreations as $creation)
                                <li>{{ $creation }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <x-filament::button wire:click="startImport" wire:loading.attr="disabled">
                    رفع الملف وبدء الاستيراد
                </x-filament::button>

                @if($importToken)
                    <div>
                        <div class="flex justify-between text-sm">
                            <span>التقدم: {{ $processedRows }} / {{ $totalRows }} صف</span>
                            <span>{{ $this->progressPercent }}%</span>
                        </div>
                        <div class="mt-1 h-3 w-full overflow-hidden rounded-full bg-gray-200">
                            <div class="h-full bg-primary-500" style="inline-size: {{ $this->progressPercent }}%"></div>
                        </div>
                        <p class="mt-2 text-sm">أُنشئ: {{ $createdCount }} · حُدّث: {{ $updatedCount }} · فشل: {{ count($failedRows) }}</p>
                        @if($processedRows < $totalRows)
                            <x-filament::button wire:click="processNextChunk" wire:loading.attr="disabled" class="mt-2">
                                معالجة الدفعة التالية (200 صف)
                            </x-filament::button>
                        @endif
                        @if(count($failedRows))
                            <div class="mt-3">
                                <x-filament::button wire:click="downloadFailedRows" color="danger" icon="heroicon-o-arrow-down-tray">
                                    تحميل تقرير الصفوف الفاشلة
                                </x-filament::button>
                                <ul class="mt-2 list-inside list-disc text-sm text-danger-600">
                                    @foreach(array_slice($failedRows, 0, 10) as $failed)
                                        <li>صف {{ $failed['row'] }} ({{ $failed['model_code'] }}): {{ $failed['reason'] }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">ربط الصور بالجملة (حتى 20 صورة في كل طلب)</x-slot>
            <div class="space-y-4">
                <p class="text-sm text-gray-500">اسم الملف يجب أن يكون بصيغة &lt;كود الموديل&gt;-&lt;الترتيب&gt; مثل CU-1.5-PVC-1.jpg — تُربط الصور بمعرض المنتج بنفس الترتيب ولا تُستبدل الصور الحالية.</p>
                <div>
                    <input type="file" wire:model="imageFiles" multiple accept="image/*" class="block w-full text-sm">
                    @error('imageFiles') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                    @error('imageFiles.*') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
                <x-filament::button wire:click="startImageAttach" wire:loading.attr="disabled">رفع الصور</x-filament::button>

                @if(count($pendingImages) || $imageResult['attached'])
                    <p class="text-sm">رُبطت: {{ $imageResult['attached'] }} · متبقية: {{ count($pendingImages) }}</p>
                    @if(count($pendingImages))
                        <x-filament::button wire:click="processNextImages" wire:loading.attr="disabled">معالجة الدفعة التالية (20 صورة)</x-filament::button>
                    @endif
                    @if($imageResult['unmatched'])
                        <p class="text-sm text-danger-600">ملفات لم تُطابق أي منتج: {{ implode('، ', $imageResult['unmatched']) }}</p>
                    @endif
                    @if($imageResult['ambiguous'])
                        <p class="text-sm text-danger-600">ملفات غامضة (أكثر من منتج بنفس الكود): {{ implode('، ', $imageResult['ambiguous']) }}</p>
                    @endif
                @endif
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">تحديث الأسعار فقط من ملف الأسعار (كود المنتج + السعر الصحيح)</x-slot>
            <p class="text-sm text-gray-500">
                ارفع ملف الأسعار زي ما رجع من صاحب المحل. الملف بيتقرأ بعناوين الأعمدة: <span dir="ltr">كود المنتج</span> و
                <span dir="ltr">السعر الصحيح</span>. الخانة الفاضية معناها «السعر يفضل زي ما هو»، والكود اللي مش موجود في المتجر
                بيتسجل في التقرير ولا يتم إنشاء أي منتج. التحديث بيكتب السعر بس: سعر التكلفة والمخزون والاسم والقسم مش بيتلمسوا.
                أول خطوة معاينة: بتشوف كل سعر هيتغير قبل/بعد قبل أي كتابة.
            </p>

            <div class="mt-4 grid gap-3 md:grid-cols-2">
                <div>
                    <label class="text-sm font-medium">ملف الأسعار (xlsx / csv)</label>
                    <input type="file" wire:model="priceFile" accept=".xlsx,.xls,.csv" class="mt-1 block w-full text-sm">
                    @error('priceFile') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <x-filament::button wire:click="previewPriceUpdate" wire:loading.attr="disabled" icon="heroicon-o-eye">
                    معاينة الأسعار (بدون كتابة)
                </x-filament::button>
                @if($priceToken)
                    <x-filament::button wire:click="runPriceUpdate" wire:loading.attr="disabled" color="success" icon="heroicon-o-check">
                        تنفيذ تحديث الأسعار
                    </x-filament::button>
                    <x-filament::button wire:click="downloadPriceReport" color="gray" icon="heroicon-o-arrow-down-tray">
                        تقرير المعاينة (CSV)
                    </x-filament::button>
                @endif
            </div>

            @if($priceToken)
                <div class="mt-5 space-y-4">
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="rounded-lg bg-gray-50 p-3 text-sm">
                            <p class="font-semibold">هيتغير</p>
                            <p>{{ $priceSummary['change'] }} سعر</p>
                            <p class="mt-1 text-gray-500">نُفِّذ: {{ $priceApplied['updated'] }} / {{ $priceApplied['total'] }}</p>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3 text-sm">
                            <p class="font-semibold">مفيش تغيير</p>
                            <p>نفس السعر: {{ $priceSummary['same'] }} · خانة فاضية: {{ $priceSummary['blank'] }}</p>
                            <p class="mt-1 text-gray-500">الفاضي معناه: السعر الحالي يفضل زي ما هو.</p>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-3 text-sm">
                            <p class="font-semibold">مش هيتنفذ</p>
                            <p>كود مش موجود: {{ $priceSummary['not_found'] }} · مكرر: {{ $priceSummary['ambiguous'] }} · خطأ: {{ $priceSummary['error'] }}</p>
                            <p class="mt-1 text-gray-500">مفيش منتجات جديدة بتتعمل من الملف ده.</p>
                        </div>
                    </div>

                    @if($pricePreview)
                        <div>
                            <p class="text-sm font-semibold">معاينة الأسعار (أول 60 صف)</p>
                            <div class="mt-2 overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="text-gray-500">
                                        <tr>
                                            <th class="p-2 text-start">صف</th>
                                            <th class="p-2 text-start">كود المنتج</th>
                                            <th class="p-2 text-start">اسم المنتج</th>
                                            <th class="p-2 text-start">السعر الحالي</th>
                                            <th class="p-2 text-start">السعر الجديد</th>
                                            <th class="p-2 text-start">الفرق</th>
                                            <th class="p-2 text-start">النتيجة</th>
                                            <th class="p-2 text-start">السبب</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pricePreview as $row)
                                            <tr class="border-t border-gray-100">
                                                <td class="p-2">{{ $row['row'] }}</td>
                                                <td class="p-2" dir="ltr">{{ $row['sku'] }}</td>
                                                <td class="p-2">{{ $row['name'] }}</td>
                                                <td class="p-2">{{ $row['old_price'] === null ? '—' : number_format($row['old_price'], 2) }}</td>
                                                <td class="p-2">{{ $row['new_price'] === null ? '—' : number_format($row['new_price'], 2) }}</td>
                                                <td class="p-2">{{ $row['delta'] === null ? '—' : number_format($row['delta'], 2) }}</td>
                                                <td class="p-2">
                                                    @switch($row['action'])
                                                        @case('change') هيتغير @break
                                                        @case('same') نفس السعر @break
                                                        @case('blank') فاضي @break
                                                        @case('not_found') كود مش موجود @break
                                                        @case('ambiguous') كود مكرر @break
                                                        @default خطأ
                                                    @endswitch
                                                </td>
                                                <td class="p-2">{{ $row['reason'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if($priceApplied['updated'] > 0)
                        <div>
                            <p class="text-sm font-semibold">الأسعار اللي اتحدثت فعلاً</p>
                            <div class="mt-2 overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="text-gray-500">
                                        <tr>
                                            <th class="p-2 text-start">كود المنتج</th>
                                            <th class="p-2 text-start">اسم المنتج</th>
                                            <th class="p-2 text-start">كان</th>
                                            <th class="p-2 text-start">بقى</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($priceApplied['rows'] as $row)
                                            <tr class="border-t border-gray-100">
                                                <td class="p-2" dir="ltr">{{ $row['sku'] }}</td>
                                                <td class="p-2">{{ $row['name'] }}</td>
                                                <td class="p-2">{{ number_format($row['old_price'], 2) }}</td>
                                                <td class="p-2">{{ number_format($row['new_price'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
