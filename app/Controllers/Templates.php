<?php

namespace App\Controllers;

use App\Services\OrderService;

/**
 * Public template catalog and order checkout flow.
 */
class Templates extends BaseController
{
    /**
     * List available invite templates and add-ons.
     *
     * @return string
     */
    public function index()
    {
        $catalog = (new OrderService())->catalog();

        return view('marketing/templates', [
            'title'     => 'Templates',
            'templates' => $catalog['templates'],
            'addons'    => $catalog['addons'],
        ]);
    }

    /**
     * Show the order form for a specific template.
     *
     * @param string $slug Template slug
     *
     * @return string
     */
    public function order(string $slug)
    {
        $service  = new OrderService();
        $template = $service->findTemplateBySlug($slug);
        if ($template === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $catalog = $service->catalog();

        return view('marketing/order', [
            'title'    => 'Order ' . $template['name'],
            'template' => $template,
            'addons'   => $catalog['addons'],
        ]);
    }

    /**
     * Start checkout for a template order.
     *
     * @return ResponseInterface
     */
    public function checkout()
    {
        $rules = [
            'invite_template_id' => 'required|integer',
            'name'               => 'required|min_length[2]|max_length[120]',
            'email'              => 'required|valid_email|max_length[191]',
            'groom_name'         => 'required|max_length[120]',
            'bride_name'         => 'required|max_length[120]',
            'wedding_date'       => 'required|valid_date',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $addonIds = array_map('intval', (array) $this->request->getPost('addons'));
        $addonIds = array_values(array_filter($addonIds));

        try {
            $result = (new OrderService())->startCheckout([
                'invite_template_id' => (int) $this->request->getPost('invite_template_id'),
                'name'               => (string) $this->request->getPost('name'),
                'email'              => (string) $this->request->getPost('email'),
                'groom_name'         => (string) $this->request->getPost('groom_name'),
                'bride_name'         => (string) $this->request->getPost('bride_name'),
                'wedding_date'       => (string) $this->request->getPost('wedding_date'),
            ], $addonIds);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to($result['checkout_url']);
    }
}
