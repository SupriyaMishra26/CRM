<?php
namespace App\Controllers;

class SidebarController extends BaseController
{
    public function toggle()
    {
        if ($this->request->isAJAX()) {
            $session = session();
            $collapsed = !((bool) $session->get('sidebar_collapsed'));
            $session->set('sidebar_collapsed', $collapsed);
            return $this->response->setJSON(['collapsed' => $collapsed]);
        }
        return $this->response->setStatusCode(400);
    }
}
