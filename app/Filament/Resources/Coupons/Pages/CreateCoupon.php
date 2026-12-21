<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Filament\Resources\Coupons\CouponResource;
use App\Services\CouponService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateCoupon extends CreateRecord
{
    protected static string $resource = CouponResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $service = app(CouponService::class);
        $data['code'] = $service->normalizeCode((string) $data['code']);

        if ($service->codeTaken($data['code'])) {
            throw ValidationException::withMessages([
                'data.code' => 'الكود «'.$data['code'].'» مستخدم بالفعل — اختار كود تاني.',
            ]);
        }

        return $data;
    }
}
