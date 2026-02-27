<?php

namespace App\Controllers\Inventory;

use App\Controllers\BaseController;
use App\Models\Inventory\WarehouseModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Warehouses extends BaseController
{
    public function index()
    {
        $model = new WarehouseModel();
        $warehouses = $model->orderBy('name', 'ASC')->findAll();

        return view('Inventory/warehouses/index', [
            'title'      => 'Warehouses',
            'warehouses' => $warehouses,
        ]);
    }

    public function create()
    {
        return view('Inventory/warehouses/create', [
            'title'     => 'New Warehouse',
            'warehouse' => [],
        ]);
    }

    public function store()
    {
        $rules = [
            'name'       => 'required|min_length[2]|max_length[120]',
            'code'       => 'permit_empty|max_length[50]',
            'address'    => 'permit_empty',
            'is_default' => 'permit_empty|in_list[0,1]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $model = new WarehouseModel();
        $isDefault = ! empty($this->request->getPost('is_default'));
        if ($isDefault) {
            $model->builder()->update(['is_default' => 0]);
        }

        $model->insert([
            'name'       => trim((string) $this->request->getPost('name')),
            'code'       => $this->request->getPost('code') ?: null,
            'address'    => $this->request->getPost('address') ?: null,
            'is_default' => $isDefault ? 1 : 0,
        ]);

        return redirect()->to(site_url('inventory/warehouses'));
    }

    public function edit($id)
    {
        $warehouse = $this->findWarehouseOrFail((int) $id);

        return view('Inventory/warehouses/edit', [
            'title'     => 'Edit Warehouse',
            'warehouse' => $warehouse,
        ]);
    }

    public function update($id)
    {
        $warehouseId = (int) $id;
        $this->findWarehouseOrFail($warehouseId);

        $rules = [
            'name'       => 'required|min_length[2]|max_length[120]',
            'code'       => 'permit_empty|max_length[50]',
            'address'    => 'permit_empty',
            'is_default' => 'permit_empty|in_list[0,1]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput();
        }

        $model = new WarehouseModel();
        $isDefault = ! empty($this->request->getPost('is_default'));
        if ($isDefault) {
            $model->builder()->update(['is_default' => 0]);
        }

        $model->update($warehouseId, [
            'name'       => trim((string) $this->request->getPost('name')),
            'code'       => $this->request->getPost('code') ?: null,
            'address'    => $this->request->getPost('address') ?: null,
            'is_default' => $isDefault ? 1 : 0,
        ]);

        return redirect()->to(site_url('inventory/warehouses'));
    }

    public function delete($id)
    {
        $warehouseId = (int) $id;
        $this->findWarehouseOrFail($warehouseId);

        $model = new WarehouseModel();
        $model->delete($warehouseId);

        return redirect()->to(site_url('inventory/warehouses'));
    }

    private function findWarehouseOrFail(int $id): array
    {
        $model = new WarehouseModel();
        $warehouse = $model->find($id);
        if (! $warehouse) {
            throw PageNotFoundException::forPageNotFound('Warehouse not found');
        }

        return $warehouse;
    }
}
