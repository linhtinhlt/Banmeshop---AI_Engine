{{-- resources/views/backend/ai/warnings.blade.php --}}
@extends('backend.layouts.master')

@section('content')
<div class="content ai-warn-page">
  @include('backend.layouts.notification')

  <h2 class="intro-y text-lg font-medium mt-10">
    Cảnh báo tồn kho & Gợi ý xả hàng (AI)
  </h2>

  {{-- =========================
     STATS
     ========================= --}}
  @php
    $stats = $stats ?? [
      'stuck_capital' => 0,
      'red_count'     => 0,
      'recover_est'   => 0,
    ];
  @endphp

  <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-5">

      {{-- Card 1 --}}
      <div class="bg-white p-6 border-l-4 border-rose-500 rounded-xl shadow-sm hover:shadow-md transition-shadow">
          <div class="flex flex-col items-center justify-center text-center">

              <div class="text-2xl font-extrabold text-red-700 mb-2">
                  {{ number_format((float)($stats['stuck_capital'] ?? 0), 0, '.', ',') }} đ
              </div>

              <div class="flex items-center gap-2 text-slate-500 font-medium text-sm">
                  🔥
                  Vốn đang bị chôn
              </div>

          </div>
      </div>


      {{-- Card 2 --}}
      <div class="bg-white p-6 border-l-4 border-amber-500 rounded-xl shadow-sm hover:shadow-md transition-shadow">
          <div class="flex flex-col items-center justify-center text-center">

              <div class="text-2xl font-extrabold text-amber-600 mb-2">
                  {{ number_format((int)($stats['red_count'] ?? 0), 0, '.', ',') }}
              </div>

              <div class="flex items-center gap-2 text-slate-500 font-medium text-sm">
                  Sản phẩm cần ưu tiên xử lý
              </div>

          </div>
      </div>


      {{-- Card 3 --}}
      <div class="bg-white p-6 border-l-4 border-emerald-500 rounded-xl shadow-sm hover:shadow-md transition-shadow">
          <div class="flex flex-col items-center justify-center text-center">

              <div class="text-2xl font-extrabold text-green-700 mb-2">
                  {{ number_format((float)($stats['recover_est'] ?? 0), 0, '.', ',') }} đ
              </div>

              <div class="flex items-center gap-2 text-slate-500 font-medium text-sm">
                  💰
                  Ước tính thu hồi vốn
              </div>

          </div>
      </div>

  </div>

  {{-- =========================
     FILTERS
     ========================= --}}
  <div class="intro-y box p-5 mt-6">
    <form action="{{ route('clearance.alert.index') }}" method="get" class="grid grid-cols-12 gap-4 items-end">
      <div class="col-span-12 md:col-span-2">
        <label class="form-label">Kho</label>
        <select name="wh_id" class="form-select w-full">
          @php $whId = (int)request('wh_id', 1); @endphp
          @foreach(($warehouses ?? []) as $wh)
            <option value="{{ $wh->id }}" {{ (int)$wh->id === $whId ? 'selected' : '' }}>
              {{ $wh->title ?? ('Kho #'.$wh->id) }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="col-span-12 md:col-span-3">
        <label class="form-label">Tuổi thọ tồn kho</label>
        @php $ageMin = (int)request('age_min', 60); @endphp
        <select name="age_min" class="form-select w-full">
          <option value="30"  {{ $ageMin===30 ? 'selected' : '' }}>Tồn ≥ 30 ngày</option>
          <option value="60"  {{ $ageMin===60 ? 'selected' : '' }}>Tồn ≥ 60 ngày</option>
          <option value="90"  {{ $ageMin===90 ? 'selected' : '' }}>Tồn ≥ 90 ngày</option>
          <option value="120" {{ $ageMin===120 ? 'selected' : '' }}>Tồn ≥ 120 ngày</option>
          <option value="180" {{ $ageMin===180 ? 'selected' : '' }}>Tồn ≥ 180 ngày</option>
          <option value="360" {{ $ageMin===360 ? 'selected' : '' }}>Tồn ≥ 360 ngày</option>
        </select>
      </div>

      <div class="col-span-12 md:col-span-3">
        <label class="form-label">Xu hướng</label>
        @php $trend = request('trend','all'); @endphp
        <select name="trend" class="form-select w-full">
          <option value="all"  {{ $trend==='all' ? 'selected' : '' }}>Tất cả</option>
          <option value="up"   {{ $trend==='up' ? 'selected' : '' }}>UP</option>
          <option value="flat" {{ $trend==='flat' ? 'selected' : '' }}>FLAT</option>
          <option value="down" {{ $trend==='down' ? 'selected' : '' }}>DOWN</option>
        </select>
      </div>

      <div class="col-span-12 md:col-span-2">
        <label class="form-label">Mức cảnh báo</label>
        @php $risk = request('risk','all'); @endphp
        <select name="risk" class="form-select w-full">
          <option value="all"  {{ $risk==='all' ? 'selected' : '' }}>Tất cả</option>
          <option value="high" {{ $risk==='high' ? 'selected' : '' }}>🔥 Xả gấp</option>
          <option value="med"  {{ $risk==='med' ? 'selected' : '' }}>⚠ Theo dõi</option>
          <option value="low"  {{ $risk==='low' ? 'selected' : '' }}>✅ An toàn</option>
        </select>
      </div>

      <div class="col-span-12 md:col-span-2">
        <label class="form-label">Tìm</label>
        <input name="q" value="{{ request('q','') }}" type="text" class="form-control w-full" placeholder="Tên sản phẩm...">
      </div>

      <div class="col-span-12 flex justify-end gap-2 mt-2">
        <button type="submit" class="btn btn-primary">Lọc danh sách</button>
      </div>
    </form>
  </div>

  {{-- =========================
     TABLE
     ========================= --}}
  <div class="intro-y col-span-12 overflow-auto lg:overflow-visible mt-6">
    <table class="table table-report -mt-2" id="warnTable">
      <thead>
        <tr>
          <th class="whitespace-nowrap w-10">#</th>
          <th class="whitespace-nowrap">SẢN PHẨM</th>
          <th class="whitespace-nowrap">TỒN KHO &amp; VỐN</th>
          <th class="whitespace-nowrap">TUỔI KHO</th>
          <th class="whitespace-nowrap">AI ĐỀ XUẤT GIÁ</th>
          <th class="whitespace-nowrap">HÀNH ĐỘNG</th>
          <th class="whitespace-nowrap text-center w-12">
            <input type="checkbox" id="checkAll" class="form-check-input">
          </th>
        </tr>
      </thead>

      <tbody>
        @php $rows = $rows ?? []; @endphp

        @forelse($rows as $idx => $r)
          @php
            $a = is_array($r) ? $r : (array)$r;

            $id    = $a['id'] ?? 0;
            $name  = $a['name'] ?? ('SP #'.$id);
            $photo = $a['photo'] ?? ($a['thumb'] ?? '');

            $stock = (int)($a['stock'] ?? 0);
            $priceIn = (float)($a['price_in'] ?? 0);
            $priceSell = (float)($a['price_sell'] ?? 0);
            $capital = (float)($a['capital_locked'] ?? ($stock * $priceIn));

            $ageDays = (int)($a['age_days'] ?? 0);
            $trend   = (string)($a['trend'] ?? 'flat');
            $trendPct = (float)($a['trend_pct'] ?? 0);

            $risk = (string)($a['risk'] ?? 'low'); // high|med|low
            $riskText = '✅ An toàn';
            $riskClass = 'bg-success/10 text-success';
            if($risk === 'med'){ $riskText='⚠ Theo dõi'; $riskClass='bg-warning/10 text-warning'; }
            if($risk === 'high'){ $riskText='🔥 Xả gấp'; $riskClass='bg-danger/10 text-danger'; }

            $pct = $a['bar_pct'] ?? 0;
            $bar = $a['bar_class'] ?? 'bg-success';
            if($ageDays >= 180) $bar = 'bg-danger';
            elseif($ageDays >= 120) $bar = 'bg-warning';
            elseif($ageDays >= 60) $bar = 'bg-yellow-500';

            $trendIcon = '→';
            $trendColor = 'text-slate-500';
            if($trend === 'up'){ $trendIcon='↗'; $trendColor='text-success'; }
            if($trend === 'down'){ $trendIcon='↘'; $trendColor='text-danger'; }

            // ✅ NEW FIELDS (THEO NGUYÊN TẮC CHỐT)
            $needSetPrice = (bool)($a['need_set_price'] ?? false);
            $price_base   = (float)($a['price_base'] ?? 0);
            $discount_pct = (int)($a['discount_pct'] ?? 0); // integer %
            $price_new    = (float)($a['price_new'] ?? 0);
          @endphp

          <tr class="intro-x warn-row" data-id="{{ $id }}">
            <td class="text-center">
              @if(is_object($rows) && method_exists($rows,'firstItem') && $rows->firstItem())
                {{ $rows->firstItem() + $idx }}
              @else
                {{ $idx + 1 }}
              @endif
            </td>

            <td>
              <div class="flex items-center">
                <div class="w-12 h-12 flex-none image-fit rounded border overflow-hidden bg-slate-100">
                  @if($photo)
                    <img alt="{{ $name }}" src="{{ $photo }}">
                  @endif
                </div>

                <div class="ml-3 min-w-0 warn-title-wrap">
                  {{-- ✅ FIX tên dài: giới hạn 2 dòng --}}
  
                  <div class="warn-name">{{ $name }}</div>

                  @php
                      $abc = $a['abc_class'] ?? null;
                      $xyz = $a['xyz_class'] ?? null;

                      $abcLabel = [
                          'A' => 'Nhóm lợi nhuận cao',
                          'B' => 'Nhóm lợi nhuận trung bình',
                          'C' => 'Nhóm lợi nhuận thấp'
                      ];

                      $xyzLabel = [
                          'X' => 'Bán nhanh',
                          'Y' => 'Bán ổn định',
                          'Z' => 'Bán chậm'
                      ];

                      $abcColor = [
                          'A' => '#dc2626',
                          'B' => '#3b82f6',
                          'C' => '#16a34a'
                      ];

                      $xyzColor = [
                          'X' => '#16a34a',
                          'Y' => '#3b82f6',
                          'Z' => '#ef4444'
                      ];
                  @endphp

                  <div class="text-xs text-slate-400 flex items-center gap-2 mt-1">

                      @if(!$abc || !$xyz)
                          <span class="px-2 py-1 rounded bg-slate-100 text-slate-500">
                              ❓ Chưa phân loại
                          </span>
                      @else
                          <span style="display:inline-flex; align-items:center; gap:6px; padding:4px 8px; font-size:12px; font-weight:600;">

                              {{-- ICON --}}
                              @if($xyz == 'X') 🔥
                              @elseif($xyz == 'Y') ⚖️
                              @else 🐢
                              @endif

                              {{-- ABC --}}
                              <span style="color: {{ $abcColor[$abc] ?? '#64748b' }}">
                                  {{ $abcLabel[$abc] ?? '' }}
                              </span>

                              <span style="color:#94a3b8;">•</span>

                              {{-- XYZ --}}
                              <span style="color: {{ $xyzColor[$xyz] ?? '#64748b' }}">
                                  {{ $xyzLabel[$xyz] ?? '' }}
                              </span>

                          </span>
                      @endif
                  </div>
                  <div class="text-xs text-slate-500 mt-1">
                    <span class="px-2 py-0.5 rounded {{ $riskClass }} font-semibold">{{ $riskText }}</span>
                  </div>
                </div>
              </div>
            </td>

            <td>
              <div class="text-sm">
                <div>SL: <b class="text-slate-900">{{ number_format($stock,0,'.',',') }}</b></div>
                <div class="mt-1 text-slate-600">
                  Vốn: <b class="text-slate-900">{{ number_format($capital,0,'.',',') }}</b>
                </div>
                <div class="text-xs text-slate-500 mt-1">
                  Giá nhập: {{ number_format($priceIn,0,'.',',') }}
                </div>
              </div>
            </td>

            <td style="min-width:240px;">
              <div class="flex items-center justify-between">
                <div class="font-bold text-slate-900">
                  {{ number_format($ageDays,0,'.',',') }} ngày
                </div>
                <div class="text-xs {{ $trendColor }}">
                  <span class="font-bold">{{ $trendIcon }}</span>
                  {{ rtrim(rtrim(number_format($trendPct,1,'.',''), '0'), '.') }}%
                </div>
              </div>

              <div class="mt-2 w-full h-2 rounded bg-slate-200 overflow-hidden">
                <div class="h-2 {{ $bar }}" style="width: {{ $pct }}%"></div>
              </div>

              <div class="mt-2 text-xs text-slate-500">
                Thanh màu theo tuổi kho.
              </div>
            </td>

            {{-- ✅ AI ĐỀ XUẤT GIÁ (THEO YÊU CẦU CHỐT) --}}
            <td style="min-width:280px;">
              @if($needSetPrice ?? false)
                <div class="p-3 rounded bg-danger/10 text-danger text-sm font-semibold">
                  ⚠ Chưa có giá bán<br>
                  <span class="text-xs text-slate-600">
                    Cần thiết lập giá bán trước khi xả hàng
                  </span>
                </div>
              @else
                <div class="text-sm">
                  <div>Giá bán: <b>{{ number_format($price_base,0,'.',',') }}</b></div>
                  <div class="mt-1">
                    Giảm: <b class="text-danger">-{{ $discount_pct }}%</b>
                  </div>
                  <div class="mt-1">
                    Giá đề xuất: <b class="text-success">{{ number_format($price_new,0,'.',',') }}</b>
                  </div>
                  <div class="mt-2 text-xs text-slate-500">
                    (Không bao giờ thấp hơn giá nhập)
                  </div>
                </div>
              @endif
            </td>

            {{-- ✅ HÀNH ĐỘNG (CHẶN CTKM NẾU CHƯA CÓ GIÁ BÁN HOẶC ĐANG TRONG CTKM) --}}
            <td style="min-width:160px;">
              @if($needSetPrice ?? false)
                <a href="{{ route('product.edit',$id) }}"
                   class="btn btn-outline-warning btn-sm">
                  <i data-lucide="alert-triangle" class="w-4 h-4 mr-1"></i>
                  Set giá bán
                </a>
              @elseif(!empty($a['active_campaign_id']))
                {{-- 🔥 HIỂN THỊ TRẠNG THÁI NẾU ĐANG CÓ CAMPAIGN --}}
                <div class="px-2 py-1 rounded bg-success/10 text-success font-semibold text-sm inline-flex items-center">
                  <i data-lucide="check-circle" class="w-4 h-4 mr-1"></i> Đang xả hàng
                </div>
              @else
                <a href="{{ route('clearance.campaign.create', ['product_id' => $id, 'ai_pct' => $discount_pct]) }}" 
                  class="btn btn-outline-danger btn-sm">
                  <i data-lucide="plus" class="w-4 h-4 mr-1"></i> Tạo CTKM
                </a>
              @endif
            </td>

            <td class="text-center">
              <input type="checkbox" class="form-check-input rowCheck">
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="text-center text-slate-500 py-10">
              Không có dữ liệu theo bộ lọc hiện tại.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Pagination --}}
  @if(is_object($rows) && method_exists($rows,'links'))
    <div class="intro-y flex justify-center mt-4">
      {{ $rows->links() }}
    </div>
  @endif
</div>
@endsection

@section('scripts')
<style>
  .ai-warn-page .table-report td { vertical-align: top; }

  /* ✅ Fix tên dài: 2 dòng + ... */
  .warn-title-wrap{ min-width: 0; max-width: 560px; }
  .warn-name{
    font-weight: 900;
    color: #0f172a;
    font-size: 14px;
    line-height: 1.25;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    word-break: break-word;
  }

  @media (max-width: 768px){
    .warn-title-wrap{ max-width: 320px; }
  }

  /* hover nhẹ */
  #warnTable tbody tr:hover{ background: rgba(2,6,23,.02); }
</style>

<script>
  const checkAll = document.getElementById('checkAll');
  if(checkAll){
    checkAll.addEventListener('change', function(){
      document.querySelectorAll('#warnTable .rowCheck').forEach(ch => ch.checked = checkAll.checked);
    });
  }

</script>
@endsection
