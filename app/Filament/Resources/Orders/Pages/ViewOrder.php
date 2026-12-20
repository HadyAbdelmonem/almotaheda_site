<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            OrderResource::changeStatusAction(),
            OrderResource::whatsappAction(),
            OrderResource::invoiceAction(),
            OrderResource::receiptAction(),
            OrderResource::markBankPaidAction(),
            OrderResource::resolveDispositionAction(),
            EditAction::make(),
            // Same rule as the list: real orders are cancelled, never deleted;
            // this is for wiping a test order.
            DeleteAction::make()
                ->label('حذف الطلب')
                ->requiresConfirmation()
                ->modalHeading('حذف الطلب نهائياً')
                ->modalDescription('امسح الطلب ده بس لو كان طلب اختبار. الطلبات الحقيقية تتلغي مش تتحذف.')
                ->successRedirectUrl(fn () => \App\Filament\Resources\Orders\OrderResource::getUrl('index')),
        ];
    }
}
