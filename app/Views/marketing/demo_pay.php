<?= $this->extend('layouts/marketing') ?>
<?= $this->section('content') ?>

<header class="sticky top-0 z-30 border-b border-white/10 bg-pine-deep/95 backdrop-blur-md">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 lg:px-8">
        <a href="<?= site_url('/') ?>" class="font-display text-xl font-semibold text-white">Vows</a>
    </div>
</header>

<section class="bg-sand">
    <div class="mx-auto max-w-lg px-4 py-16">
        <div class="rounded-2xl border border-pine/10 bg-white p-6 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-pine">Mode demo Stripe</p>
            <h1 class="mt-2 font-display text-3xl font-semibold text-ink">Konfirmasi pembayaran</h1>
            <p class="mt-2 text-sm text-mist">
                Belum ada kunci rahasia Stripe yang dikonfigurasi, jadi demo lokal ini menggantikan Checkout.
                Pesanan <strong><?= esc($order['order_code']) ?></strong> ·
                <?= esc(\App\Services\OrderService::formatIdr((int) $order['amount_total'])) ?>
            </p>
            <form method="post" action="<?= site_url('order/demo-pay/' . $order['order_code'] . '/confirm') ?>" class="mt-6">
                <?= csrf_field() ?>
                <button type="submit" class="w-full rounded-full bg-pine px-5 py-3 text-sm font-semibold text-white hover:bg-pine-deep">
                    Bayar sekarang (demo)
                </button>
            </form>
            <p class="mt-3 text-center text-xs text-mist">
                Tambahkan <code>stripe.secretKey</code> di <code>.env</code> untuk memakai Stripe Checkout yang sebenarnya.
            </p>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
