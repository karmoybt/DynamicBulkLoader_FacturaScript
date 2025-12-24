<?php
namespace FacturaScripts\Plugins\DynamicBulkLoader\Controller;

use FacturaScripts\Core\Base\Controller;
use FacturaScripts\Core\Tools;

class ImportConfig extends Controller
{
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['title'] = Tools::lang()->trans('csv-config');
        $data['menu'] = 'admin';
        $data['icon'] = 'fas fa-cogs';
        return $data;
    }

    public function privateCore(&$response, &$user, &$permissions)
    {
        parent::privateCore($response, $user, $permissions);
        if (!$this->user->can('DynamicBulkLoader', 'config')) {
            $this->response->setStatusCode(403);
            $this->response->send();
            exit;
        }

        if ($this->request->request->has('save')) {
            $this->saveConfig();
        }
        $this->loadConfig();
    }

    private function saveConfig(): void
    {
        $settings = [
            'chunk_size' => (int) $this->request->request->get('chunk_size', 100),
            'queue_limit' => (int) $this->request->request->get('queue_limit', 50000),
        ];
        foreach ($settings as $k => $v) {
            $this->toolBox()->appSettings()->set('DynamicBulkLoader', $k, $v);
        }
        Tools::log()->notice('Configuración guardada');
    }

    private function loadConfig(): void
    {
        $this->chunkSize  = $this->toolBox()->appSettings()->get('DynamicBulkLoader', 'chunk_size', 100);
        $this->queueLimit = $this->toolBox()->appSettings()->get('DynamicBulkLoader', 'queue_limit', 50000);
    }
}