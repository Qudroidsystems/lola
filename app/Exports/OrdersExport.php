<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OrdersExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(protected $orders)
    {
    }

    public function collection()
    {
        return $this->orders;
    }

    public function headings(): array
    {
        return ['Order', 'Date', 'Customer', 'Email', 'Phone', 'City', 'State', 'Items', 'Subtotal', 'Shipping', 'Tax', 'Total', 'Paid in', 'Amount paid', 'Status', 'Payment status', 'Payment method', 'Paid at'];
    }

    public function map($order): array
    {
        return [
            $order->order_number ?? $order->id,
            $order->created_at?->format('Y-m-d H:i'),
            $order->customer_name,
            $order->customer_email,
            $order->phone,
            $order->city,
            $order->state,
            (int) $order->items->sum('quantity'),
            (float) $order->subtotal,
            (float) $order->shipping,
            (float) $order->tax,
            (float) $order->total,
            $order->charge_currency,
            $order->chargeAmount(),
            $order->status_label,
            $order->payment_status_label,
            $order->payment_method_label,
            $order->paid_at?->format('Y-m-d H:i'),
        ];
    }
}
