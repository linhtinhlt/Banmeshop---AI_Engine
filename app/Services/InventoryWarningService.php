<?php

namespace App\Services;

class InventoryWarningService
{
    public function transformRow($item, $filters = [], $fifoMap = null,  $moveMap = null)
    {
        $a = (array) $item;

        $stock     = (int) ($a['stock'] ?? 0);
        $priceIn   = (float) ($a['price_in'] ?? 0);
        $priceSell = (float) ($a['price_sell'] ?? 0);
        $forecast  = (float) ($a['forecast'] ?? 0);

        $abc = $a['abc_class'] ?? 'C';
        $xyz = $a['xyz_class'] ?? 'Z';
        $isNoForecast =
        ($abc === 'B' && $xyz === 'Z')
        ||
        ($abc === 'C' && $xyz === 'Z');

        if ($stock <= 0) return null;

       $ageDays = $this->calcAuditAge(
            $a['id'],
            $fifoMap,
            $moveMap
        );

        // =========================================
        // 🔥 TREND (DYNAMIC)
        // =========================================
        $trendData = $this->calcTrend(
            $forecast,
            $stock,
            $ageDays,
            $abc,
            $xyz,
            $isNoForecast
        );
    

        $trend = $trendData['trend'];

        if (!empty($filters['trend']) && $filters['trend'] !== 'all' && $trend !== $filters['trend']) {
            return null;
        }

        // =========================================
        // 🔥 SELL THROUGH
        // =========================================
        if ($isNoForecast) {

        // BZ CZ đánh giá theo tuổi tồn
        if ($ageDays >= 180) {
            $sellThrough = 0.05;
        }
        elseif ($ageDays >= 90) {
            $sellThrough = 0.2;
        }
        else {
            $sellThrough = 0.5;
        }

    } else {

        $sellThrough =
            $stock > 0
            ? $forecast / $stock
            : 0;
    }
       
        $risk = 'low';

        if ($ageDays >= 180 || $sellThrough < 0.1) {
            $risk = 'high';
        }
        elseif ($ageDays >= 90 || $sellThrough < 0.3) {
            $risk = 'med';
        }
        // =========================================
        // 🔥 PRICING (THEO TUỔI)
        // =========================================
        $pricing = $this->calcPricingByAge(
            $ageDays,
            $priceSell,
            $priceIn
        );

        return array_merge($a, [
            'thumb'          => $a['photo'] ?? '',
            'age_days'       => $ageDays,

            'trend'          => $trend,
            'trend_pct'      => $trendData['trend_pct'],

            'sell_through'   => round($sellThrough, 2),

            'capital_locked' => $stock * $priceIn,

            // NEW
            'risk' => $risk,

            'bar_pct' => min(100, round(($ageDays / 360) * 100)),

            'bar_class' =>
                $ageDays >= 180 ? 'bg-danger' :
                ($ageDays >= 120 ? 'bg-warning' :
                ($ageDays >= 60 ? 'bg-yellow-500' : 'bg-success')),

        ], $pricing);
    }

    // =========================
    // 🔥 TREND MỚI (KHÔNG HARD CODE)
    // =========================

    private function calcTrend(
        $forecast,
        $stock,
        $ageDays,
        $abc = 'C',
        $xyz = 'Z',
        $isNoForecast = false
    ): array
    {
        if ($stock <= 0) {
            return [
                'trend' => 'flat',
                'trend_pct' => 0
            ];
        }

        // BZ CZ không dùng forecast
        if ($isNoForecast) {

            if ($ageDays >= 180) {
                return [
                    'trend' => 'down',
                    'trend_pct' => -20
                ];
            }

            if ($ageDays >= 90) {
                return [
                    'trend' => 'flat',
                    'trend_pct' => -5
                ];
            }

            return [
                'trend' => 'up',
                'trend_pct' => 5
            ];
        }

        $sellThrough = $forecast / $stock;

        // base
        if ($sellThrough >= 1) {
            $trend = 'up';
            $pct = 20;
        } elseif ($sellThrough >= 0.6) {
            $trend = 'up';
            $pct = 12;
        } elseif ($sellThrough >= 0.3) {
            $trend = 'flat';
            $pct = 3;
        } elseif ($sellThrough >= 0.1) {
            $trend = 'down';
            $pct = -5;
        } else {
            $trend = 'down';
            $pct = -15;
        }

        // tuổi tồn
        if ($ageDays > 120 && $trend === 'down') {
            $pct -= 5;
        }

        if ($ageDays > 180) {
            $pct -= 5;
        }

        if ($ageDays > 365) {
            $pct -= 5;
        }

        // XYZ
        if ($xyz === 'X') $pct += 3;
        elseif ($xyz === 'Z') $pct -= 3;

        // ABC
        if ($abc === 'A') $pct += 2;
        elseif ($abc === 'C') $pct -= 2;

        return [
            'trend' => $trend,
            'trend_pct' => round($pct)
        ];
    }

    // =========================
    // 🔥 PRICING THEO TUỔI (CHỦ SHOP)
    // =========================
    private function calcPricingByAge($ageDays, $priceSell, $priceIn): array
    {
        if ($priceSell <= 0) {
            return [
                'price_base' => 0,
                'discount_pct' => 0,
                'price_new' => 0,
                'need_set_price' => true,
            ];
        }

        // không giảm sớm
        if ($ageDays < 60) {
            $discount = 0;
        } elseif ($ageDays < 90) {
            $discount = 5;
        } elseif ($ageDays < 120) {
            $discount = 10;
        } elseif ($ageDays < 180) {
            $discount = 20;
        } elseif ($ageDays < 365) {
            $discount = 30;
        } else {
            $discount = 40;
        }

        $priceNew = round($priceSell * (100 - $discount) / 100);

        // không bán lỗ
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

    // =========================
    private function calcAgeDays($dt)
    {
        if (!$dt) return 0;
        $t = strtotime($dt);
        return $t ? (int)((time() - $t) / 86400) : 0;
    }

    // =========================
    public function calcStats($collection): array
    {
        $stuck = 0;
        $recover = 0;
        $redCount = 0;

        foreach ($collection as $a) {

            $stuck += $a['capital_locked'] ?? 0;

            if (($a['risk'] ?? 'low') === 'high') {
                $redCount++;
            }

            if (!($a['need_set_price'] ?? false)) {
                $recover += ($a['price_new'] ?? 0) * ($a['stock'] ?? 0);
            }
        }

        return [
            'stuck_capital' => $stuck,
            'red_count'     => $redCount,
            'recover_est'   => $recover,
        ];
    }
    
private function calcAuditAge(
    $productId,
    $fifoMap,
    $moveMap
){
    $lots =
        ($fifoMap[$productId] ?? collect())

        ->values();

    if(
        $lots->isEmpty()
    ){
        return 0;
    }

    $moves =
        ($moveMap[$productId] ?? collect());

    $sold =
        $moves->sum(
            'quantity'
        );

    foreach(
        $lots as $lot
    ){

        if(
            $sold >=
            $lot->quantity
        ){

            $sold -=
                $lot->quantity;

            continue;
        }

        return $this->calcAgeDays(
            $lot->created_at
        );
    }

    return 0;
}
    }