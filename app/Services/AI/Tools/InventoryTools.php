<?php

namespace App\Services\AI\Tools;

use App\Exceptions\AIAuthorizationException;
use App\Models\InventoryItem;
use App\Models\School;
use App\Models\User;

class InventoryTools
{
    public function getInventoryReport(array $args, User $user, School $school): array
    {
        if (!$user->can('view inventory')) {
            throw new AIAuthorizationException();
        }

        $query = InventoryItem::with('category')
            ->where('school_id', $school->id);

        if (!empty($args['category_id'])) {
            $query->where('inventory_category_id', (int) $args['category_id']);
        }

        if (!empty($args['status'])) {
            $allowed = ['available', 'low_stock', 'out_of_stock'];
            if (!in_array($args['status'], $allowed, true)) {
                throw new \InvalidArgumentException('Invalid status.');
            }
            $query->where('status', $args['status']);
        }

        $items = $query->orderBy('status')->orderBy('name')->limit(100)->get();

        $summary = [
            'available'    => $items->where('status', 'available')->count(),
            'low_stock'    => $items->where('status', 'low_stock')->count(),
            'out_of_stock' => $items->where('status', 'out_of_stock')->count(),
        ];

        return [
            'total'        => $items->count(),
            'summary'      => $summary,
            'data'         => $items->map(fn($i) => [
                'id'           => $i->id,
                'name'         => $i->name,
                'code'         => $i->code,
                'category'     => $i->category?->name,
                'quantity'     => $i->quantity,
                'min_quantity' => $i->min_quantity,
                'unit'         => $i->unit,
                'status'       => $i->status,
                'unit_price'   => $i->unit_price,
            ])->values()->toArray(),
        ];
    }
}
