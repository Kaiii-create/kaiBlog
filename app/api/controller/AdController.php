<?php
namespace app\api\controller;

use app\BaseController;
use app\common\service\AdService;
use app\common\trait_\ApiResponse;

class AdController extends BaseController
{
    use ApiResponse;

    public function index()
    {
        $pageKey = trim((string)$this->request->get('page_key', 'home'));
        $slotCode = trim((string)$this->request->get('slot_code', ''));
        $slotCodes = $slotCode === '' ? [] : array_values(array_filter(array_map('trim', explode(',', $slotCode))));

        $slots = AdService::getVisibleSlots($pageKey, $slotCodes);

        return $this->success([
            'page_key' => $pageKey,
            'slots' => $slots,
        ]);
    }
}
