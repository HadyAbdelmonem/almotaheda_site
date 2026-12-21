<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Filament\Resources\Coupons\CouponResource;
use App\Services\CouponService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditCoupon extends EditRecord
{
    protected static string $resource = CouponResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $service = app(CouponService::class);
        $data['code'] = $service->normalizeCode((string) $data['code']);

        if ($service->codeTaken($data['code'], $this->getRecord()->getKey())) {
            throw ValidationException::withMessages([
                'data.code' => 'الكود «'.$data['code'].'» مستخدم بالفعل — اختار كود تاني.',
            ]);
        }

        return $data;
    }
}
