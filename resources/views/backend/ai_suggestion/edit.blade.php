@extends('backend.layouts.master')
@section('content')

<div class="content">

    <h2 class="intro-y text-lg font-medium mt-10">
        Chỉnh sửa phiếu nhập
    </h2>

    <div class="grid grid-cols-12 gap-5 mt-5">

        <!-- LEFT -->
        <div class="col-span-12 lg:col-span-8">

            <div class="box p-5">

                <table class="table table-report">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th class="text-center">Số lượng</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody id="product_list">

                        @foreach($receipt->items as $item)

                        <tr>

                            <td class="py-4">


                                <div class="flex items-center gap-4">


                                    {{-- image --}}
                                    <img

                                        src="{{ $item->product->photo }}"

                                        class="

                                            w-12

                                            h-12

                                            rounded-full

                                            object-cover

                                            border

                                            border-slate-200

                                            shadow-sm

                                        ">



                                    {{-- info --}}
                                    <div class="flex-1">


                                        <div

                                            class="

                                                font-medium

                                                text-slate-800

                                            ">

                                            {{ $item->product->title }}

                                        </div>



                                        <div

                                            class="

                                                mt-1

                                                flex

                                                gap-4

                                                text-xs

                                                text-slate-500

                                            ">


                                            <span>

                                                Tồn:

                                                <b>

                                                    {{

                                                        number_format(

                                                            \DB::table('inventories')

                                                                ->where(
                                                                    'product_id',
                                                                    $item->product_id
                                                                )

                                                                ->sum('quantity')

                                                        )

                                                    }}

                                                </b>

                                                {{ $item->product->unit }}

                                            </span>



                                            <span>

                                                Giá nhập:

                                                <b>

                                                    {{

                                                        number_format(

                                                            $item->product->price_in

                                                        )

                                                    }}

                                                </b>

                                            </span>


                                        </div>


                                    </div>


                                </div>


                            </td>




                            <td class="text-center">


                                <input

                                    type="number"

                                    value="{{ $item->quantity }}"

                                    min="1"


                                    class="

                                        quantity

                                        form-control

                                        w-44

                                        text-center

                                    "


                                    data-id="{{ $item->product_id }}"

                                >


                            </td>




                            <td class="text-center">


                                <button

                                    type="button"

                                    class="

                                        btn-remove

                                        text-red-500

                                        hover:text-red-700

                                        font-bold

                                    ">

                                    ×

                                </button>


                            </td>


                        </tr>

                        @endforeach

                    </tbody>

                    <div class="mt-4 relative">

                        {{-- search box --}}
                        <div class="relative">

                            <input

                                type="text"

                                id="product_search"

                                placeholder="Tìm và thêm sản phẩm..."

                                class="

                                    w-full

                                    rounded-xl

                                    border

                                    border-slate-200

                                    bg-white

                                    px-4

                                    py-3

                                    pr-10

                                    text-sm

                                    focus:border-primary

                                    focus:ring-2

                                    focus:ring-primary/20

                                    outline-none

                                ">


                            <i

                                data-lucide="search"

                                class="

                                    w-4

                                    h-4

                                    absolute

                                    right-3

                                    top-1/2

                                    -translate-y-1/2

                                    text-slate-400

                                ">

                            </i>

                        </div>



                        {{-- result --}}
                        <div

                            id="search-result"

                            class="

                                hidden

                                absolute

                                top-full

                                left-0

                                mt-2

                                w-full

                                bg-white

                                rounded-2xl

                                border

                                border-slate-200

                                shadow-lg

                                z-50

                                max-h-[420px]

                                overflow-y-auto

                            ">

                        </div>

                    </div>
                </table>

            </div>

        </div>

        <!-- RIGHT -->
        <div class="col-span-12 lg:col-span-4">

            <div class="box p-5">

                <label>Nhà cung cấp</label>

                <select id="supplier_id"
                        class="form-select mt-2">

                    @foreach(
                        \App\Models\User::where('role','supplier')->get()
                        as $sup
                    )

                        <option
                            value="{{ $sup->id }}"

                            {{ $receipt->supplier_id == $sup->id
                                ? 'selected'
                                : '' }}>
                                
                            {{ $sup->full_name }}

                        </option>

                    @endforeach

                </select>

                <button id="btn_update"
                        class="btn btn-primary w-full mt-5">

                    Lưu

                </button>

            </div>

        </div>

    </div>

</div>

@endsection


@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>


// =====================================
// SEARCH
// =====================================
$('#product_search').on(
    'keyup',

    function(){

        let keyword =
            $(this).val();


        if(
            keyword.length < 2
        ){

            $('#search-result')

                .addClass('hidden')

                .html('');

            return;
        }



        $.ajax({

            url:
                "{{ route('product.jsearchwi') }}",


            type:'GET',


            data:{

                data:
                    keyword,

                warehouse_id:
                    1

            },


            success:function(res){

                let html = '';



                if(
                    res.status &&
                    res.msg.length > 0
                ){

                    res.msg.forEach(function(p){

                    let photo =
                        "{{ asset('backend/images/no-image.png') }}";


                    if(p.photo){

                        if(

                            p.photo.includes('http')

                        ){

                            photo =
                                p.photo;

                        }
                        else{

                            photo =
                                "{{ asset('') }}" + p.photo;

                        }

                    }

                        let stock =
                            p.quantity ?? 0;



                        let price =
                            p.price ?? 0;



                        let unit =
                            p.unit ?? '';



                        html += `

                            <div

                                class="

                                    search-item

                                    flex

                                    items-center

                                    gap-3

                                    px-4

                                    py-3

                                    border-b

                                    border-slate-100

                                    hover:bg-slate-50

                                    cursor-pointer

                                "


                                data-id="${p.id}"


                                data-name="${p.title}">



                                <img

                                    src="${photo}"

                                    class="

                                        w-12

                                        h-12

                                        rounded-full

                                        object-cover

                                        border

                                        border-slate-200

                                    ">



                                <div class="flex-1 min-w-0">



                                    <div

                                        class="

                                            text-sm

                                            font-semibold

                                            text-slate-800

                                            truncate

                                        ">

                                        ${p.title}

                                    </div>



                                    <div

                                        class="

                                            flex

                                            gap-4

                                            mt-1

                                            text-xs

                                            text-slate-500

                                        ">


                                        <span>

                                            Tồn:

                                            <b>

                                                ${stock}

                                            </b>

                                            ${unit}

                                        </span>



                                        <span>

                                            Giá nhập:

                                            <b>

                                                ${Number(price)

                                                    .toLocaleString()}

                                            </b>

                                        </span>


                                    </div>


                                </div>


                            </div>

                        `;

                    });

                }
                else{

                    html = `

                        <div

                            class="

                                px-4

                                py-3

                                text-sm

                                text-slate-500

                            ">

                            Không tìm thấy

                        </div>

                    `;

                }



                $('#search-result')

                    .removeClass('hidden')

                    .html(html);

            }

        });

    }
);





// =====================================
// CHỌN PRODUCT
// =====================================
$(document).on(

    'click',

    '.search-item',

    function(){


        let id =
            $(this).data('id');


        let name =
            $(this).data('name');



        let existed = false;


        // chỉ check trong bảng sản phẩm
        $('#product_list tr').each(function(){


            let oldId =

                $(this)

                .find('.quantity')

                .attr('data-id');



            if(

                String(oldId) === String(id)

            ){

                existed = true;

                return false;

            }

        });



        if(existed){

            Swal.fire(

                'Thông báo',

                'Sản phẩm đã có',

                'warning'

            );

            return;

        }




        $('#product_list').append(`

            <tr>


                <td>

                    ${name}

                </td>



                <td class="text-center">

                    <input

                        type="number"

                        min="1"

                        value="1"


                        class="

                            quantity

                            form-control

                        "


                        data-id="${id}"

                    >

                </td>



                <td class="text-center">

                    <button

                        type="button"


                        class="

                            btn-remove

                            text-red-500

                            hover:text-red-700

                            font-bold

                        ">

                        ×

                    </button>

                </td>


            </tr>

        `);




        $('#product_search')

            .val('');



        $('#search-result')

            .html('')

            .addClass('hidden');

    }

);




// =====================================
// REMOVE
// =====================================
$(document).on(

    'click',

    '.btn-remove',

    function(){

        $(this)

            .closest('tr')

            .remove();

    }

);




// =====================================
// UPDATE
// =====================================
$('#btn_update').click(function(){


    let products = [];


    let hasError = false;



    $('#product_list tr').each(function(){


        let qty =

            parseFloat(

                $(this)

                .find('.quantity')

                .val()

            ) || 0;



        let productId =

            $(this)

            .find('.quantity')

            .data('id');



        if(qty <= 0){

            hasError = true;

            return false;

        }



        products.push({

            id:
                productId,

            quantity:
                qty

        });

    });




    if(hasError){

        Swal.fire(

            'Lỗi',

            'Số lượng phải > 0',

            'error'

        );

        return;

    }




    $.ajax({


        url:
            "{{ route('aisuggestion.update',$receipt->id) }}",


        type:'POST',


        data:{

            _token:
                "{{ csrf_token() }}",


            supplier_id:
                $('#supplier_id').val(),


            products:
                products

        },



        success:function(res){

            if(res.status){

                Swal.fire(

                    'OK',

                    res.msg,

                    'success'

                );

            }
            else{

                Swal.fire(

                    'Lỗi',

                    res.msg,

                    'error'

                );

            }

        }

    });

});


</script>
@endsection