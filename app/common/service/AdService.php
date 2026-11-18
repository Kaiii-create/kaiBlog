<?php
namespace app\common\service;

use app\common\model\Ad;
use app\common\model\AdSlot;

class AdService
{
    public static function getVisibleSlots(string $pageKey, array $slotCodes = []): array
    {
        $slotQuery = AdSlot::where('status', 1)
            ->where('page_key', $pageKey)
            ->order('sort', 'asc')
            ->order('id', 'asc');

        if (!empty($slotCodes)) {
            $slotQuery->whereIn('code', $slotCodes);
        }

        $slots = $slotQuery->select();
        $now = date('Y-m-d H:i:s');
        $result = [];

        foreach ($slots as $slot) {
            $limit = max(1, (int)($slot->max_items ?? 1));
            if (!(int)$slot->allow_multiple) {
                $limit = 1;
            }

            $ads = Ad::where('slot_id', $slot->id)
                ->where('status', 1)
                ->where(function ($query) use ($now) {
                    $query->whereNull('start_time')->whereOr('start_time', '<=', $now);
                })
                ->where(function ($query) use ($now) {
                    $query->whereNull('end_time')->whereOr('end_time', '>=', $now);
                })
                ->order('sort', 'asc')
                ->order('id', 'desc')
                ->limit($limit)
                ->select()
                ->toArray();

            $result[] = [
                'id' => $slot->id,
                'code' => $slot->code,
                'name' => $slot->name,
                'page_key' => $slot->page_key,
                'position_key' => $slot->position_key,
                'allow_multiple' => (bool)$slot->allow_multiple,
                'max_items' => $limit,
                'ads' => $ads,
            ];
        }

        return $result;
    }
}
