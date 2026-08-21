<?php

namespace App\Controllers;

use App\Services\GiftService;
use App\Services\RsvpService;
use App\Services\WeddingService;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Handles public wedding invitation pages for guests.
 */
class Invite extends BaseController
{
    /**
     * Show the published invite by slug.
     *
     * @param string $slug Wedding invite URL slug
     *
     * @return string
     */
    public function show(string $slug)
    {
        try {
            $data = (new WeddingService())->getBySlug($slug, true);
        } catch (\Throwable $e) {
            throw PageNotFoundException::forPageNotFound($e->getMessage());
        }

        $wedding = $data['wedding'];
        $seo     = $wedding->inviteSeo(site_url('i/' . $wedding->slug));
        $themeKey = $wedding->themeKey();
        $themeColor = match ($themeKey) {
            'ivory'    => '#2a2622',
            'dusk'     => '#1a2238',
            'sakura'   => '#5c3d4a',
            'midnight' => '#0e0e10',
            default    => '#1e332a',
        };
        $assets = (new \App\Services\TemplateAssetService())->layoutAssetsForWedding($wedding);

        return view($wedding->inviteView(), array_merge($data, $assets, [
            'title'           => $seo['title'],
            'metaDescription' => $seo['description'],
            'metaKeywords'    => $seo['keywords'],
            'metaAuthor'      => $seo['author'],
            'metaRobots'      => 'index, follow',
            'ogTitle'         => $seo['ogTitle'],
            'ogImage'         => $seo['ogImage'],
            'ogImageAlt'      => $seo['ogImageAlt'],
            'canonicalUrl'    => $seo['canonicalUrl'],
            'themeKey'        => $themeKey,
            'themeColor'      => $themeColor,
            'noCover'         => $themeKey !== 'garden',
            'guestName'       => trim((string) ($this->request->getGet('kpd') ?? '')),
        ]));
    }

    /**
     * Submit an RSVP from the public invite page.
     *
     * @param string $slug Wedding invite URL slug
     *
     * @return ResponseInterface
     */
    public function rsvp(string $slug)
    {
        $weddingService = new WeddingService();

        try {
            $payload = $weddingService->getBySlug($slug, true);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Pernikahan tidak ditemukan.');
        }

        $rules = [
            'name'        => 'required|min_length[2]|max_length[120]',
            'attendance'  => 'required|in_list[yes,no,maybe]',
            'guest_count' => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[10]',
            'wish'        => 'permit_empty|max_length[1000]',
            'message'     => 'permit_empty|max_length[500]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/i/' . $slug . '#rsvp')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        try {
            (new RsvpService())->submit([
                'wedding_id'  => (int) $payload['wedding']->id,
                'name'        => $this->request->getPost('name'),
                'attendance'  => $this->request->getPost('attendance'),
                'guest_count' => (int) $this->request->getPost('guest_count'),
                'message'     => $this->request->getPost('message'),
                'wish'        => $this->request->getPost('wish'),
            ]);
        } catch (\Throwable $e) {
            return redirect()->to('/i/' . $slug . '#rsvp')
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->to('/i/' . $slug . '#wishes')
            ->with('success', 'Terima kasih! RSVP Anda telah dicatat.');
    }

    /**
     * Submit a gift confirmation from the public invite page.
     *
     * @param string $slug Wedding invite URL slug
     *
     * @return ResponseInterface
     */
    public function gift(string $slug)
    {
        $weddingService = new WeddingService();

        try {
            $payload = $weddingService->getBySlug($slug, true);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Pernikahan tidak ditemukan.');
        }

        $rules = [
            'sender_name'     => 'required|min_length[2]|max_length[120]',
            'amount'          => 'required|decimal|greater_than[0]',
            'bank_account_id' => 'permit_empty|integer',
            'note'            => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/i/' . $slug . '#gift')
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        try {
            (new GiftService())->submit([
                'wedding_id'      => (int) $payload['wedding']->id,
                'sender_name'     => $this->request->getPost('sender_name'),
                'amount'          => $this->request->getPost('amount'),
                'bank_account_id' => $this->request->getPost('bank_account_id') ?: null,
                'note'            => $this->request->getPost('note'),
            ]);
        } catch (\Throwable $e) {
            return redirect()->to('/i/' . $slug . '#gift')
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->to('/i/' . $slug . '#gift')
            ->with('success', 'Konfirmasi hadiah diterima. Pasangan akan segera memverifikasinya.');
    }
}
