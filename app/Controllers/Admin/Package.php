<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PackagePaymentModel;
use App\Models\PricingPlanModel;
use App\Services\CoupleService;
use App\Services\StripeService;
use App\Services\WeddingService;

/**
 * Couple admin pricing package selection and payment.
 */
class Package extends BaseController
{
    /**
     * Show available pricing plans and current package status.
     *
     * @return string
     */
    public function index()
    {
        $data  = (new WeddingService())->getPrimary();
        $plans = model(PricingPlanModel::class)->activeOrdered();
        $plan  = ! empty($data['wedding']->pricing_plan_id)
            ? model(PricingPlanModel::class)->findById((int) $data['wedding']->pricing_plan_id)
            : null;

        return view('admin/package/index', [
            'wedding'    => $data['wedding'],
            'plans'      => $plans,
            'plan'       => $plan,
            'stripeLive' => (new StripeService())->isLiveGateway(),
        ]);
    }

    /**
     * Select a pricing plan for the wedding.
     *
     * @return ResponseInterface
     */
    public function select()
    {
        $data   = (new WeddingService())->getPrimary();
        $planId = (int) $this->request->getPost('pricing_plan_id');

        try {
            (new CoupleService())->selectPackage((int) $data['wedding']->id, $planId);
        } catch (\Throwable $e) {
            return redirect()->to('/admin/package')->with('error', $e->getMessage());
        }

        return redirect()->to('/admin/package')->with('success', 'Paket dipilih. Selesaikan pembayaran untuk membuka Publikasikan.');
    }

    /**
     * Start Stripe checkout or complete demo package payment.
     *
     * @return ResponseInterface
     */
    public function pay()
    {
        $data    = (new WeddingService())->getPrimary();
        $wedding = $data['wedding'];

        if ($wedding->payment_status === 'paid') {
            return redirect()->to('/admin')->with('success', 'Sudah dibayar.');
        }

        $plan = ! empty($wedding->pricing_plan_id)
            ? model(PricingPlanModel::class)->findById((int) $wedding->pricing_plan_id)
            : null;

        if ($plan === null) {
            return redirect()->to('/admin/package')->with('error', 'Pilih paket terlebih dahulu.');
        }

        $amount = (int) preg_replace('/\D+/', '', (string) $plan['price_label']);
        $stripe = new StripeService();

        if ($stripe->isLiveGateway()) {
            try {
                $session = $stripe->createCheckoutSession(
                    [[
                        'name'   => 'Paket Vows: ' . $plan['name'],
                        'amount' => $amount,
                    ]],
                    site_url('admin/package/stripe-success') . '?session_id={CHECKOUT_SESSION_ID}',
                    site_url('admin/package'),
                    [
                        'wedding_id' => (string) $wedding->id,
                        'type'       => 'package',
                    ]
                );

                model(PackagePaymentModel::class)->updatePendingForWedding((int) $wedding->id, [
                    'stripe_session_id' => $session['id'],
                    'amount_total'      => $amount,
                    'method'            => 'stripe',
                ]);

                return redirect()->to($session['url']);
            } catch (\Throwable $e) {
                return redirect()->to('/admin/package')->with('error', $e->getMessage());
            }
        }

        try {
            (new CoupleService())->payDemo((int) $wedding->id);
        } catch (\Throwable $e) {
            return redirect()->to('/admin/package')->with('error', $e->getMessage());
        }

        return redirect()->to('/admin')->with('success', 'Pembayaran berhasil (mode demo Stripe). Anda bisa mempublikasikan sekarang.');
    }

    /**
     * Handle return from Stripe after a successful package payment.
     *
     * @return ResponseInterface
     */
    public function stripeSuccess()
    {
        $sessionId = (string) $this->request->getGet('session_id');
        $data      = (new WeddingService())->getPrimary();
        $weddingId = (int) $data['wedding']->id;

        try {
            $session = (new StripeService())->retrieveSession($sessionId);
            if (($session->payment_status ?? '') !== 'paid') {
                throw new \RuntimeException('Pembayaran belum selesai.');
            }

            $amount = null;
            if (isset($session->amount_total) && is_numeric($session->amount_total)) {
                // Stripe returns minor units; app stores major IDR units
                $amount = (int) round(((int) $session->amount_total) / 100);
            }

            (new CoupleService())->markPackagePaid($weddingId, [
                'method'                => 'stripe',
                'stripe_session_id'     => $sessionId,
                'stripe_payment_intent' => StripeService::paymentIntentId($session->payment_intent ?? null),
                'amount_total'          => $amount,
            ]);
        } catch (\Throwable $e) {
            return redirect()->to('/admin/package')->with('error', $e->getMessage());
        }

        return redirect()->to('/admin')->with('success', 'Pembayaran Stripe berhasil. Anda bisa mempublikasikan sekarang.');
    }
}
