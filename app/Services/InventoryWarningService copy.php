<?php

namespace App\Services;

class InventoryWarningService
{
    public function transformRow($item, $filters = [])
    {
        $a = (array) $item;

        $stock     = (int) ($a['stock'] ?? 0);
        $priceIn   = (float) ($a['price_in'] ?? 0);
        $priceSell = (float) ($a['price_sell'] ?? 0);

        // 👉 nếu không có tồn thì bỏ luôn
        if ($stock <= 0) return null;

        $ageDays = $this->calcAgeDays($a['last_in_at'] ?? null);

        // Trend
        $trendData = $this->calcTrend($ageDays);
        $trend = $trendData['trend'];

        if (!empty($filters['trend']) && $filters['trend'] !== 'all' && $trend !== $filters['trend']) {
            return null;
        }

        // Risk
        $risk = $this->calcRisk($ageDays, $trend);

        if (!empty($filters['risk']) && $filters['risk'] !== 'all' && $risk !== $filters['risk']) {
            return null;
        }

        // Pricing
        $pricing = $this->calcPricing($risk, $priceSell, $priceIn);

        return array_merge($a, [
            'thumb'          => $a['photo'] ?? '',
            'age_days'       => $ageDays,
            'trend'          => $trend,
            'trend_pct'      => $trendData['trend_pct'],
            'risk'           => $risk,
            'capital_locked' => $stock * $priceIn,
        ], $pricing);
    }

    // =========================

    private function calcAgeDays($dt)
    {
        if (!$dt) return 0;
        $t = strtotime($dt);
        return $t ? (int)((time() - $t) / 86400) : 0;
    }

    private function calcTrend(int $ageDays): array
    {
        return match (true) {
            $ageDays >= 180 => ['trend' => 'down', 'trend_pct' => -18],
            $ageDays >= 120 => ['trend' => 'down', 'trend_pct' => -10],
            $ageDays >= 90  => ['trend' => 'flat', 'trend_pct' => 0],
            default         => ['trend' => 'up',   'trend_pct' => 8],
        };
    }

    private function calcRisk(int $ageDays, string $trend): string
    {
        if ($trend === 'up') return 'low';

        if ($ageDays >= 120 && $trend === 'down') return 'high';
        if ($ageDays >= 90  && $trend === 'down') return 'med';

        return 'low';
    }

    private function calcPricing($risk, $priceSell, $priceIn): array
    {
        if ($priceSell <= 0) {
            return [
                'price_base' => 0,
                'discount_pct' => 0,
                'price_new' => 0,
                'need_set_price' => true,
            ];
        }

        $discount = match ($risk) {
            'high' => 25,
            'med'  => 15,
            default => 0,
        };

        $priceNew = round($priceSell * (100 - $discount) / 100);

        if ($priceNew < $priceIn) {
            $priceNew = $priceIn;
            $discount = round(100 * (1 - $priceNew / $priceSell));
        }

        return [
            'price_base'   => $priceSell,
            'discount_pct' => $discount,
            'price_new'    => $priceNew,
            'need_set_price' => false,
        ];
    }

    public function calcStats($collection): array
    {
        $stuck = 0;
        $red = 0;
        $recover = 0;

        foreach ($collection as $a) {
            $stuck += $a['capital_locked'] ?? 0;

            if (($a['risk'] ?? '') === 'high') $red++;

            if (!($a['need_set_price'] ?? false)) {
                $recover += ($a['price_new'] ?? 0) * ($a['stock'] ?? 0);
            }
        }

        return [
            'stuck_capital' => $stuck,
            'red_count'     => $red,
            'recover_est'   => $recover,
        ];
    }
}