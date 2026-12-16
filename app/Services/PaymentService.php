<?php

namespace App\Services;

/**
 * PaymentService
 *
 * Simple payment handler supporting Cash on Delivery, Card (demo), and Bank Transfer.
 */
class PaymentService
{
    public function process($method, $amount)
    {
        switch ($method) {
            case 'card':
                return [
                    'ok' => true,
                    'payment_status' => 'paid',
                    'message' => __('msg.pay_card', ['amount' => money($amount)]),
                ];

            case 'bank_transfer':
                return [
                    'ok' => true,
                    'payment_status' => 'unpaid',
                    'message' => __('msg.pay_bank'),
                ];

            default: // 'cod' (Cash on Delivery)
                return [
                    'ok' => true,
                    'payment_status' => 'unpaid',
                    'message' => __('msg.pay_cod'),
                ];
        }
    }
}
