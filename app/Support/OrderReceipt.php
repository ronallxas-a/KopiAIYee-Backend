<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrderReceipt
{
    public static function token(int $orderId, string $orderNumber): string
    {
        return hash_hmac('sha256', "kopiai-receipt:{$orderId}:{$orderNumber}", (string) config('app.key'));
    }

    public static function hasValidToken(int $orderId, string $orderNumber, ?string $provided): bool
    {
        return is_string($provided)
            && $provided !== ''
            && hash_equals(self::token($orderId, $orderNumber), $provided);
    }

    public static function url(string $baseUrl, int $orderId, string $orderNumber): string
    {
        $path = '/struk/' . rawurlencode($orderNumber) . '?token=' . self::token($orderId, $orderNumber);

        return $baseUrl !== '' ? rtrim($baseUrl, '/') . $path : $path;
    }

    /**
     * @return array{transfer_confirmed: bool, transfer_confirmed_at: ?string, transfer_proof_note: ?string}
     */
    public static function parseTransferPayload(?string $rawPayload): array
    {
        $decoded = is_string($rawPayload) && $rawPayload !== '' ? json_decode($rawPayload, true) : null;
        if (!is_array($decoded)) {
            return [
                'transfer_confirmed' => false,
                'transfer_confirmed_at' => null,
                'transfer_proof_note' => null,
            ];
        }

        return [
            'transfer_confirmed' => (bool) ($decoded['transfer_confirmed'] ?? false),
            'transfer_confirmed_at' => is_string($decoded['transfer_confirmed_at'] ?? null) ? $decoded['transfer_confirmed_at'] : null,
            'transfer_proof_note' => is_string($decoded['transfer_proof_note'] ?? null) ? $decoded['transfer_proof_note'] : null,
        ];
    }

    public static function findByOrderNumber(string $orderNumber, string $baseUrl = ''): ?object
    {
        $order = DB::table('orders as o')
            ->leftJoin('users as creator', 'creator.id', '=', 'o.created_by')
            ->where('o.order_number', $orderNumber)
            ->first([
                'o.id', 'o.order_number', 'o.user_id', 'o.created_by',
                'o.customer_name', 'o.customer_phone', 'o.service_type',
                'o.table_number', 'o.notes', 'o.subtotal', 'o.service_fee',
                'o.discount_amount', 'o.total_amount', 'o.order_status',
                'o.payment_status', 'o.order_channel', 'o.coins_earned',
                'o.coins_spent', 'o.coin_discount_amount', 'o.coin_reward_type',
                'o.coin_reward_summary', 'o.created_at', 'o.processed_at',
                'creator.name as created_by_name',
            ]);

        if (!$order) {
            return null;
        }

        $payment = DB::table('payments')
            ->where('order_id', $order->id)
            ->orderByDesc('id')
            ->first();

        $order->payment_method = $payment->method ?? null;
        $order->paid_at = $payment->paid_at ?? null;
        $order->transfer_destination = null;

        $transferMeta = self::parseTransferPayload($payment->provider_payload ?? null);
        $order->transfer_confirmed = $transferMeta['transfer_confirmed'];
        $order->transfer_confirmed_at = $transferMeta['transfer_confirmed_at'];
        $order->transfer_proof_note = $transferMeta['transfer_proof_note'];

        if (!empty($payment?->transfer_destination_id) && Schema::hasTable('transfer_destinations')) {
            $dest = DB::table('transfer_destinations')
                ->where('id', $payment->transfer_destination_id)
                ->first(['id', 'provider', 'account_name', 'account_number']);
            if ($dest) {
                $order->transfer_destination = $dest;
            }
        }

        $order->items = DB::table('order_items')
            ->where('order_id', $order->id)
            ->orderBy('id')
            ->get([
                'id', 'menu_item_id', 'item_name_snapshot', 'unit_price',
                'quantity', 'line_total', 'item_notes', 'temperature',
                'cup_type', 'cup_extra', 'discount_percent', 'discount_amount',
                'is_free_reward',
            ])
            ->values();

        $order->receipt_token = self::token((int) $order->id, (string) $order->order_number);
        $order->receipt_url = self::url($baseUrl, (int) $order->id, (string) $order->order_number);

        $cashierName = null;
        if (Schema::hasTable('staff_order_events')) {
            $cashierName = DB::table('staff_order_events as e')
                ->join('users as u', 'u.id', '=', 'e.user_id')
                ->where('e.order_id', $order->id)
                ->where('e.action', 'paid')
                ->orderByDesc('e.id')
                ->value('u.name');
        }
        if (!$cashierName && Schema::hasTable('ingredient_stock_movements')) {
            $cashierName = DB::table('ingredient_stock_movements as m')
                ->join('users as u', 'u.id', '=', 'm.user_id')
                ->where('m.order_id', $order->id)
                ->where('m.movement_type', 'sale')
                ->orderByDesc('m.id')
                ->value('u.name');
        }
        $order->cashier_name = $cashierName ?: ($order->created_by_name ?: null);

        return $order;
    }
}
