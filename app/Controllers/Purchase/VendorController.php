<?php

namespace App\Controllers\Purchase;

use App\Controllers\BaseController;
use App\Models\Purchase\VendorModel;

class VendorController extends BaseController
{
    private VendorModel $vendorModel;

    public function __construct()
    {
        $this->vendorModel = new VendorModel();
    }

    public function index()
    {
        $search = trim((string) $this->request->getGet('search'));

        $builder = $this->vendorModel->builder();
        if ($search !== '') {
            $builder->groupStart()
                ->like('name', $search)
                ->orLike('display_name', $search)
                ->orLike('email', $search)
                ->groupEnd();
        }

        $vendors = $builder->orderBy('name', 'ASC')->get()->getResultArray();

        return view('purchase/vendors/index', [
            'title' => 'Vendors',
            'vendors' => $vendors,
            'search' => $search,
            'active_menu' => 'purchase',
        ]);
    }

    public function create()
    {
        return view('purchase/vendors/form', [
            'title' => 'New Vendor',
            'vendor' => null,
            'isEdit' => false,
            'formAction' => site_url('purchase/vendors'),
            'active_menu' => 'purchase',
        ]);
    }

    public function store()
    {
        $payload = $this->buildVendorPayload();
        if ($payload['name'] === '') {
            return redirect()->back()->withInput()->with('error', 'Vendor name is required.');
        }

        $this->vendorModel->insert($payload);

        return redirect()->to(site_url('purchase/vendors'))->with('success', 'Vendor created successfully.');
    }

    public function show(int $id)
    {
        $vendor = $this->vendorModel->find($id);
        if (! is_array($vendor)) {
            return redirect()->to(site_url('purchase/vendors'))->with('error', 'Vendor not found.');
        }

        return view('purchase/vendors/show', [
            'title' => 'Vendor Details',
            'vendor' => $vendor,
            'active_menu' => 'purchase',
        ]);
    }

    public function edit(int $id)
    {
        $vendor = $this->vendorModel->find($id);
        if (! is_array($vendor)) {
            return redirect()->to(site_url('purchase/vendors'))->with('error', 'Vendor not found.');
        }

        return view('purchase/vendors/form', [
            'title' => 'Edit Vendor',
            'vendor' => $vendor,
            'isEdit' => true,
            'formAction' => site_url('purchase/vendors/' . $id),
            'active_menu' => 'purchase',
        ]);
    }

    public function update(int $id)
    {
        $vendor = $this->vendorModel->find($id);
        if (! is_array($vendor)) {
            return redirect()->to(site_url('purchase/vendors'))->with('error', 'Vendor not found.');
        }

        $payload = $this->buildVendorPayload();
        if ($payload['name'] === '') {
            return redirect()->back()->withInput()->with('error', 'Vendor name is required.');
        }

        $this->vendorModel->update($id, $payload);

        return redirect()->to(site_url('purchase/vendors/' . $id))->with('success', 'Vendor updated successfully.');
    }

    public function delete(int $id)
    {
        $vendor = $this->vendorModel->find($id);
        if (! is_array($vendor)) {
            return redirect()->to(site_url('purchase/vendors'))->with('error', 'Vendor not found.');
        }

        $this->vendorModel->delete($id);

        return redirect()->to(site_url('purchase/vendors'))->with('success', 'Vendor deleted successfully.');
    }

    public function quickCreate()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(405)->setJSON([
                'status'   => 'error',
                'message'  => 'Method not allowed.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $payload = $this->buildVendorPayload();
        if ($payload['name'] === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'   => 'error',
                'message'  => 'Vendor name is required.',
                'errors'   => ['name' => 'Vendor name is required.'],
                'csrfHash' => csrf_hash(),
            ]);
        }

        if (($payload['vendor_number'] ?? '') === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'   => 'error',
                'message'  => 'Vendor Number is required.',
                'errors'   => ['vendor_number' => 'Vendor Number is required.'],
                'csrfHash' => csrf_hash(),
            ]);
        }

        if (($payload['gst_treatment'] ?? '') === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'   => 'error',
                'message'  => 'GST Treatment is required.',
                'errors'   => ['gst_treatment' => 'GST Treatment is required.'],
                'csrfHash' => csrf_hash(),
            ]);
        }

        if (($payload['source_of_supply'] ?? '') === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'   => 'error',
                'message'  => 'Source of Supply is required.',
                'errors'   => ['source_of_supply' => 'Source of Supply is required.'],
                'csrfHash' => csrf_hash(),
            ]);
        }

        $saved = $this->vendorModel->insert($payload);
        if (! $saved) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'   => 'error',
                'message'  => 'Failed to create vendor.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $newId = (int) $this->vendorModel->getInsertID();

        return $this->response->setJSON([
            'status'   => 'ok',
            'message'  => 'Vendor created successfully.',
            'vendor'   => [
                'id' => $newId,
                'name' => (string) ($payload['name'] ?? ''),
            ],
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function numberPreferences()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(405)->setJSON([
                'status'   => 'error',
                'message'  => 'Method not allowed.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $prefix = trim((string) $this->request->getPost('prefix'));
        $next = (int) $this->request->getPost('next');
        if ($prefix === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'status'   => 'error',
                'message'  => 'Prefix is required.',
                'errors'   => ['prefix' => 'Prefix is required.'],
                'csrfHash' => csrf_hash(),
            ]);
        }
        if ($next < 1) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'   => 'error',
                'message'  => 'Next Number must be at least 1.',
                'errors'   => ['next' => 'Next Number must be at least 1.'],
                'csrfHash' => csrf_hash(),
            ]);
        }

        $prefModel = new \App\Models\Sales\SalesDocumentPreferenceModel();
        $current = $prefModel->getOrCreate();
        if (isset($current['id'])) {
            $prefModel->update((int) $current['id'], [
                'vendor_number_prefix' => $prefix,
                'vendor_number_next' => $next,
            ]);
        }

        return $this->response->setJSON([
            'status'   => 'ok',
            'message'  => 'Vendor number preferences updated.',
            'csrfHash' => csrf_hash(),
        ]);
    }

    private function buildVendorPayload(): array
    {
        $get = function (string $key): string {
            return trim((string) $this->request->getPost($key));
        };

        $displayName = $get('display_name');
        $companyName = $get('company_name');
        $firstName = $get('first_name');
        $lastName = $get('last_name');
        $derivedName = $displayName !== '' ? $displayName : ($companyName !== '' ? $companyName : trim($firstName . ' ' . $lastName));
        $name = $derivedName !== '' ? $derivedName : $get('name');

        $phone = $get('phone');
        if ($phone === '') {
            $phone = $get('work_phone');
        }
        if ($phone === '') {
            $phone = $get('mobile');
        }

        $billingAddress = $get('billing_address');
        if ($billingAddress === '') {
            $billingParts = array_filter([
                $get('billing_street1'),
                $get('billing_street2'),
                $get('billing_city'),
                $get('billing_state'),
                $get('billing_country'),
                $get('billing_pin_code'),
            ], static fn ($value) => $value !== '');
            $billingAddress = implode(', ', $billingParts);
        }

        $shippingAddress = $get('shipping_address');
        if ($shippingAddress === '') {
            $shippingParts = array_filter([
                $get('shipping_street1'),
                $get('shipping_street2'),
                $get('shipping_city'),
                $get('shipping_state'),
                $get('shipping_country'),
                $get('shipping_pin_code'),
            ], static fn ($value) => $value !== '');
            $shippingAddress = implode(', ', $shippingParts);
        }

        $openingBalanceRaw = $get('opening_balance');
        $openingBalance = is_numeric($openingBalanceRaw) ? (float) $openingBalanceRaw : 0.0;

        return [
            'name' => $name,
            'display_name' => $displayName,
            'vendor_number' => $get('vendor_number'),
            'vendor_type' => $get('vendor_type') !== '' ? $get('vendor_type') : 'business',
            'salutation' => $get('salutation'),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'company_name' => $companyName,
            'email' => $get('email'),
            'phone' => $phone,
            'work_phone' => $get('work_phone'),
            'mobile' => $get('mobile'),
            'vendor_language' => $get('vendor_language'),
            'gstin' => $get('gstin'),
            'gst_treatment' => $get('gst_treatment'),
            'source_of_supply' => $get('source_of_supply') !== '' ? $get('source_of_supply') : $get('place_of_supply'),
            'pan' => $get('pan'),
            'msme_registered' => $this->request->getPost('msme_registered') ? 1 : 0,
            'currency' => $get('currency'),
            'opening_balance' => $openingBalance,
            'payment_terms' => $get('payment_terms'),
            'tds' => $get('tds'),
            'bank_details' => $get('bank_details'),
            'billing_address' => $billingAddress,
            'billing_attention' => $get('billing_attention'),
            'billing_country' => $get('billing_country'),
            'billing_street1' => $get('billing_street1'),
            'billing_street2' => $get('billing_street2'),
            'billing_city' => $get('billing_city'),
            'billing_state' => $get('billing_state'),
            'billing_pin_code' => $get('billing_pin_code'),
            'billing_phone' => $get('billing_phone'),
            'billing_fax_number' => $get('billing_fax_number'),
            'shipping_address' => $shippingAddress,
            'shipping_attention' => $get('shipping_attention'),
            'shipping_country' => $get('shipping_country'),
            'shipping_street1' => $get('shipping_street1'),
            'shipping_street2' => $get('shipping_street2'),
            'shipping_city' => $get('shipping_city'),
            'shipping_state' => $get('shipping_state'),
            'shipping_pin_code' => $get('shipping_pin_code'),
            'shipping_phone' => $get('shipping_phone'),
            'shipping_fax_number' => $get('shipping_fax_number'),
            'website_url' => $get('website_url'),
            'department' => $get('department'),
            'designation' => $get('designation'),
            'x_handle' => $get('x_handle'),
            'skype' => $get('skype'),
            'facebook_url' => $get('facebook_url'),
            'vendor_owner' => $get('vendor_owner'),
            'remarks' => $get('remarks'),
        ];
    }
}
