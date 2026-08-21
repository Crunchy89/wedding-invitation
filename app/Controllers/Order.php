<?php

namespace App\Controllers;

use App\Services\OrderService;
use App\Services\StripeService;

/**
 * Handles order checkout success, demo payment, and Stripe webhooks.
 */
class Order extends BaseController
{
    /**
     * Show the demo payment confirmation page for an order.
     *
     * @param string $orderCode Public order code
     *
     * @return string
     */
    public function demoPay(string $orderCode)
    {
        $order = model(\App\Models\OrderModel::class)->findByCode($orderCode);
        if ($order === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('marketing/demo_pay', [
            'title' => 'Konfirmasi pembayaran',
            'order' => $order,
        ]);
    }

    /**
     * Confirm a demo payment and fulfill the order.
     *
     * @param string $orderCode Public order code
     *
     * @return ResponseInterface
     */
    public function demoConfirm(string $orderCode)
    {
        try {
            (new OrderService())->confirmDemoPay($orderCode);
        } catch (\Throwable $e) {
            return redirect()->to('/templates')->with('error', $e->getMessage());
        }

        return redirect()->to('/order/success?code=' . urlencode($orderCode))
            ->with('success', 'Pembayaran berhasil. Periksa email Anda untuk detail login.');
    }

    /**
     * Show order success after Stripe or demo payment fulfillment.
     *
     * @return string
     */
    public function success()
    {
        $sessionId = (string) ($this->request->getGet('session_id') ?? '');
        $code      = (string) ($this->request->getGet('code') ?? '');

        try {
            if ($sessionId !== '') {
                (new OrderService())->fulfillPaidOrder($sessionId);
            } elseif ($code !== '') {
                $order = model(\App\Models\OrderModel::class)->findByCode($code);
                if ($order && $order['status'] !== 'fulfilled') {
                    (new OrderService())->fulfillPaidOrder((string) ($order['stripe_session_id'] ?: $code));
                }
            }
        } catch (\Throwable $e) {
            return view('marketing/order_success', [
                'title'   => 'Masalah pembayaran',
                'ok'      => false,
                'message' => $e->getMessage(),
            ]);
        }

        return view('marketing/order_success', [
            'title'   => 'Pesanan selesai',
            'ok'      => true,
            'message' => 'Pembayaran diterima. Kami telah mengirim tautan login admin pasangan, nama pengguna, dan kata sandi ke email Anda.',
        ]);
    }

    /**
     * Receive Stripe webhook events and fulfill paid checkout sessions.
     *
     * @return ResponseInterface
     */
    public function webhook()
    {
        $payload   = $this->request->getBody() ?: file_get_contents('php://input');
        $signature = $this->request->getHeaderLine('Stripe-Signature');

        try {
            $event = (new StripeService())->constructWebhookEvent((string) $payload, $signature);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(400)->setBody($e->getMessage());
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;
            try {
                (new OrderService())->fulfillPaidOrder(
                    (string) $session->id,
                    StripeService::paymentIntentId($session->payment_intent ?? null)
                );
            } catch (\Throwable $e) {
                log_message('error', 'Stripe fulfill failed: ' . $e->getMessage());
            }
        }

        return $this->response->setJSON(['received' => true]);
    }
}
