@extends('backend.layouts.master')
@section('content')

<div class="content">

    <h2 class="intro-y text-lg font-medium mt-10">
        Danh sách phiếu nhập hàng
    </h2>

    <div class="intro-y col-span-12 overflow-auto lg:overflow-visible mt-5">

        <table class="table table-report -mt-2">
            <thead>
                <tr>
                    <th class="whitespace-nowrap">CODE</th>
                    <th class="whitespace-nowrap">NHÀ CUNG CẤP</th>
                    <th class="text-center whitespace-nowrap">SỐ SẢN PHẨM</th>
                    <th class="text-center whitespace-nowrap">NGÀY TẠO</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                @foreach($receipts as $item)
                <tr class="intro-x hover:bg-slate-100 transition">

                    <!-- CODE -->
                    <td>
                        <a href="{{ route('aisuggestion.details', ['id' => $item->id]) }}" 
                           class="font-medium text-primary">
                            {{ $item->receipt_code }}
                        </a>
                    </td>

                    <!-- NCC (KHÔNG QUERY LẠI) -->
                    <td>
                        {{ $item->supplier->full_name ?? '' }}
                    </td>

                    <!-- SỐ SP -->
                    <td class="text-center">
                        {{ $item->items->count() }}
                    </td>

                    <!-- NGÀY -->
                    <td class="text-center">
                        {{ $item->created_at }}
                    </td>

                    <!-- ACTION -->
                    <td class="table-report__action w-56">
                        <div class="flex justify-center items-center">

                            <div class="dropdown py-3 px-1">
                                <a class="btn btn-primary" data-tw-toggle="dropdown">
                                    hoạt động
                                </a>

                            <div class="dropdown-menu w-40">
                                <ul class="dropdown-content">

                                    <!-- XEM -->
                                    <li>
                                        <a href="{{ route('aisuggestion.details', ['id' => $item->id]) }}" 
                                        class="dropdown-item flex items-center">
                                            <i data-lucide="eye" class="w-4 h-4 mr-1"></i>
                                            Xem
                                        </a>
                                    </li>

                                    <!-- EDIT -->
                                    <li>
                                        <a href="{{ route('aisuggestion.edit', $item->id) }}" 
                                        class="dropdown-item flex items-center">
                                            <i data-lucide="edit" class="w-4 h-4 mr-1"></i>
                                            Sửa
                                        </a>
                                    </li>

                                    <!-- DELETE -->
                                    <li>
                                        <form action="{{ route('aisuggestion.delete', $item->id) }}" method="POST"
                                            onsubmit="return confirm('Xóa phiếu này?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="dropdown-item flex items-center text-danger">
                                                <i data-lucide="trash" class="w-4 h-4 mr-1"></i>
                                                Xóa
                                            </button>
                                        </form>
                                    </li>

                                </ul>
                            </div>
                            </div>

                        </div>
                    </td>

                </tr>
                @endforeach
            </tbody>
        </table>

    </div>

    <!-- PAGINATION -->
    <div class="mt-5">
        {{ $receipts->links('vendor.pagination.tailwind') }}
    </div>

</div>

@endsection