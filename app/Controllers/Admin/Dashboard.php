<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\CoupleService;
use App\Services\WeddingService;

/**
 * Couple admin dashboard: summary, publish controls, and invite preview.
 */
class Dashboard extends BaseController
{
    /**
     * Show the couple admin dashboard with wedding summary stats.
     *
     * @return string
     */
    public function index()
    {
        $service = new WeddingService();
        $data    = $service->getPrimary();
        $summary = $service->summaryViaProcedure((int) $data['wedding']->id);

        return view('admin/dashboard', [
            'title'   => 'Dasbor',
            'wedding' => $data['wedding'],
            'summary' => $summary,
        ]);
    }

    /**
     * Publish the couple's wedding invitation.
     *
     * @return ResponseInterface
     */
    public function publish()
    {
        $data = (new WeddingService())->getPrimary();

        try {
            (new CoupleService())->publish((int) $data['wedding']->id);
        } catch (\Throwable $e) {
            return redirect()->to('/admin')->with('error', $e->getMessage());
        }

        return redirect()->to('/admin')->with(
            'success',
            'Undangan aktif di /i/' . $data['wedding']->slug
        );
    }

    /**
     * Unpublish the couple's wedding invitation.
     *
     * @return ResponseInterface
     */
    public function unpublish()
    {
        $data = (new WeddingService())->getPrimary();

        try {
            (new CoupleService())->unpublish((int) $data['wedding']->id);
        } catch (\Throwable $e) {
            return redirect()->to('/admin')->with('error', $e->getMessage());
        }

        return redirect()->to('/admin')->with('success', 'Undangan dibatalkan publikasinya.');
    }

    /**
     * Preview the invite as guests would see it (noindex).
     *
     * @return string
     */
    public function preview()
    {
        $data    = (new WeddingService())->getPrimary();
        $wedding = $data['wedding'];
        $seo     = $wedding->inviteSeo(site_url('admin/preview'));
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
            'title'           => 'Pratinjau · ' . $seo['title'],
            'metaDescription' => $seo['description'],
            'metaKeywords'    => $seo['keywords'],
            'metaAuthor'      => $seo['author'],
            'metaRobots'      => 'noindex, nofollow',
            'ogTitle'         => $seo['ogTitle'],
            'ogImage'         => $seo['ogImage'],
            'ogImageAlt'      => $seo['ogImageAlt'],
            'canonicalUrl'    => $seo['canonicalUrl'],
            'themeKey'        => $themeKey,
            'themeColor'      => $themeColor,
            'noCover'         => $themeKey !== 'garden',
            'isPreview'       => true,
            'guestName'       => 'Bapak Budi',
        ]));
    }
}
