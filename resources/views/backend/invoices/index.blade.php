@extends('backend.layouts.master')
@section('content')

<div class="content">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css">


@include('backend.layouts.notification')
   <h2 class="intro-y text-lg font-medium mt-10">Danh sách hóa đơn điện tử</h2>
    <div class="grid grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center mt-2">
            {{-- <a href="{{route('invoiceout.create')}}" class="btn btn-primary shadow-md mr-2">Thêm xuất kho</a> --}}
         
            
            <div class="hidden md:block mx-auto text-slate-500">Hiển thị trang {{$invoices->currentPage()}} trong {{$invoices->lastPage()}} trang</div>
            <div class="w-full sm:w-auto mt-3 sm:mt-0 sm:ml-auto md:ml-0">
               
                 
            </div>
        </div>
        <div   class=" intro-y col-span-12 flex flex-col sm:flex-row sm:items-end xl:items-start">
                    <form action="{{route('invoiceout.index')}}" method = "get" class="xl:flex sm:mr-auto" >
                        <!-- @csrf -->
                        <div class="sm:flex items-center sm:mr-4">
                                    <label style="min-width:80px" class="w-12 flex-none xl:w-auto xl:flex-initial mr-5">Lọc: </label>
                                         
                                        <div class="sm:flex items-center sm:mr-4 mt-2 xl:mt-0">
                                            <input type="text" id="date1" name = "date1"  placeholder="Chọn ngày">
                                           -  
                                            <input type="text" id="date2" name = "date2"  placeholder="Chọn ngày">
                                        
                                            <input type="text" id='customer_search' 
                                                class="form-control    " placeholder="Tên hoặc số điện thoại" value ="{{isset($customer_id)&& $customer_id > 0 && \App\Models\User::find($customer_id)?\App\Models\User::find($customer_id)->full_name:''}}">
                                            <input type="hidden" id="customer_id" name="customer_id" value="{{isset($customer_id)?$customer_id:0}}" />
                                        </div>
                            
                            <button id="btn_tim" type="submit" class="btn btn-primary w-full sm:w-16" >Chọn</button>
                        </div>
                        
                         
                    </form>
        </div>
        <!-- BEGIN: Data List -->
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible">
              <table class="table table-report -mt-2">
            <thead>
                <tr>
                    <th>MÃ HÓA ĐƠN</th>
                    <th>KHÁCH HÀNG</th>
                    <th>NGÀY XUẤT</th>
                    <th>THÀNH TIỀN</th>
                    <th>VAT</th>
                    <th>TỔNG TIỀN</th>
                    <th>Đã ký</th>
                     <th>TRẠNG THÁI</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoices as $invoice)
                <tr class="intro-x">
                    <td><a href="{{ route('invoiceout.show', $invoice->id) }}" class="text-primary">{{ $invoice->code }}</a></td>
                    <td>{{ $invoice->full_name?? $invoice->cus_buyer}}</td>
                    <td>{{ $invoice->date_export }}</td>
                    <td class="text-right">{{ number_format($invoice->total, 0, ',', '.') }}</td>
                    <td class="text-right">{{ $invoice->vat_rate }}% - {{ number_format($invoice->vat_amount, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($invoice->amount, 0, ',', '.') }}</td>
                    <td>
                        @if($invoice->is_signed)
                            <span class="text-success">Đã ký</span>
                        @else
                            <span class="text-warning">Chưa ký</span>
                        @endif
                    </td>
                    <td>
                        @if($invoice->status)
                            <span class="text-success">active</span>
                        @else
                            <span class="text-warning">deleted</span>
                        @endif
                    </td>
                    <td class="table-report__action">
                        <div class="flex justify-center items-center">
                            @if($invoice->status)
                            
                          
                             <form action="{{route('invoiceout.destroy',$invoice->id)}}" method = "post">
                                <input type="hidden" name="delete_reason" class="delete-reason">
                                            @csrf
                                            @method('delete')
                                            <a class=" dropdown-item flex items-center text-danger dltBtn"
                                             data-id="{{$invoice->id}}" 
                                             href="javascript:;" 
                                             data-tw-toggle="modal" data-tw-target="#delete-confirmation-modal">
                                              <i data-lucide="trash-2" class="w-4 h-4 mr-1"></i> Delete 
                                            </a>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
            
        </div>
    </div>
    <!-- END: HTML Table Data -->
        <!-- BEGIN: Pagination -->
        <div class="intro-y col-span-12 flex flex-wrap sm:flex-row sm:flex-nowrap items-center">
            <nav class="w-full sm:w-auto sm:mr-auto">
                {{$invoices->links('vendor.pagination.tailwind')}}
            </nav>
           
        </div>
        <!-- END: Pagination -->
</div>
  
@endsection
@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{asset('backend/assets/vendor/js/bootstrap-switch-button.min.js')}}"></script>
 
<link href="https://code.jquery.com/ui/1.12.0/themes/smoothness/jquery-ui.css" rel="Stylesheet"> 
<script src="{{asset('backend/assets/js/product_selling.js')}}"></script> 

<script src="https://code.jquery.com/ui/1.12.0/jquery-ui.js" ></script>
{{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script> --}}

<script>
   const myDatePicker =  new MyDatepicker("#date1");
    myDatePicker.setDefaultDate("{{$date1}}");
    const myDatePicker2 =  new MyDatepicker("#date2");
    myDatePicker2.setDefaultDate("{{$date2}}");
</script>

 
  

<script>
    $.ajaxSetup({
        headers: {'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')}
    });
    
    $('.publishinv').click(function(e)
    {
        var form=$(this).closest('form');
        var dataID = $(this).data('id');
        e.preventDefault();
        Swal.fire({
            title: 'Bạn có muốn cho phép truy cập hóa đơn từ xa?',
            text: "Hóa đơn sau khi đẩy lên hệ thống không nên chỉnh sửa!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Vâng, tôi muốn!'
            }).then((result) => {
            if (result.isConfirmed) {
                // alert(form);
                form.submit();
             
            }
        });
    });

    $('.dltBtn').click(function(e) {
    e.preventDefault();

    var form = $(this).closest('form');

    Swal.fire({
        title: 'Bạn có chắc muốn xóa không?',
        text: "Bạn không thể lấy lại dữ liệu sau khi xóa.",
        icon: 'warning',
        input: 'textarea',
        inputPlaceholder: 'Nhập lý do xóa...',
        inputAttributes: {
            'aria-label': 'Nhập lý do xóa'
        },
        showCancelButton: true,
        confirmButtonText: 'Vâng, tôi muốn xóa!',
        cancelButtonText: 'Hủy bỏ',
        preConfirm: (reason) => {
            if (!reason) {
                Swal.showValidationMessage('Bạn phải nhập lý do xóa!');
            }
            return reason;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Gán lý do vào input hidden trước khi submit
            form.find('.delete-reason').val(result.value);
            form.submit();
        }
    });
});
    $('.dltBtn1').click(function(e)
    {
        var form=$(this).closest('form');
        var dataID = $(this).data('id');
        e.preventDefault();
        Swal.fire({
            title: 'Bạn có chắc muốn trả hàng?',
            text: "Bạn không thể thay đổi sau khi trả hàng",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Vâng, tôi muốn trả hàng!'
            }).then((result) => {
            if (result.isConfirmed) {
                // alert(form);
                form.submit();
                // Swal.fire(
                // 'Deleted!',
                // 'Your file has been deleted.',
                // 'success'
                // );
            }
        });
    });
    $('.dltBtn3').click(function(e)
    {
        var form=$(this).closest('form');
        var dataID = $(this).data('id');
        e.preventDefault();
        Swal.fire({
            title: 'Bạn có muốn tạo hóa đơn?',
            text: "Hãy kiểm tra kỹ thông tin tỉ suất vat và thông tin mst khách hàng trong màn hình tiếp theo!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Vâng, tôi muốn!'
            }).then((result) => {
            if (result.isConfirmed) {
                // alert(form);
                form.submit();
                // Swal.fire(
                // 'Deleted!',
                // 'Your file has been deleted.',
                // 'success'
                // );
            }
        });
    });
    $('.dltBtn2').click(function(e)
    {
        var form=$(this).closest('form');
        var dataID = $(this).data('id');
        e.preventDefault();
        Swal.fire({
            title: 'Bạn có chắc muốn trả hàng và hoàn tiền?',
            text: "Bạn không thể thay đổi sau khi trả hàng",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Vâng, tôi muốn trả hàng!'
            }).then((result) => {
            if (result.isConfirmed) {
                // alert(form);
                form.submit();
                // Swal.fire(
                // 'Deleted!',
                // 'Your file has been deleted.',
                // 'success'
                // );
            }
        });
    });
</script>
<script>
    $(".ipsearch").on('keyup', function (e) {
        e.preventDefault();
        if (e.key === 'Enter' || e.keyCode === 13) {
           
            // Do something
            var data=$(this).val();
            var form=$(this).closest('form');
            if(data.length > 0)
            {
                form.submit();
            }
            else
            {
                  Swal.fire(
                    'Không tìm được!',
                    'Bạn cần nhập thông tin tìm kiếm.',
                    'error'
                );
            }
        }
    });


      // /////////customer search//////////////////////
    ///////////////////////////////////////////////
    var customer_search = $('#customer_search');
    customer_search.autocomplete({
        source: function(request, response) {
            $('#btn_tim').prop('disabled', true);
            $.ajax({
                type: 'GET',
                url: '{{route('customer.jsearch')}}',
                data: {
                    data: request.term,
                },
                success: function(data) {
                    console.log(data);
                    response( jQuery.map( data.msg, function( item ) {
                        return {
                        id: item.id,
                        value: item.title,
                       
                        }
                    }));
                }
            });
        },
        response: function(event, ui) {
        
        },
        select: function(event, ui) {

           $('#customer_id').val(ui.item.id);
           $('#btn_tim').prop('disabled', false);
        }
    }).data('ui-autocomplete')._renderItem = function(ul, item){
        $( ul ).addClass('dropdown-content overflow-y-auto h-52 ');
        return $("<li class='mt-10 dropdown-item  '></li>")
            .data("item.autocomplete", item )
            // .append('<div  style="clear:both"><div style="  pointer-events: none; width:50; float:left; "><img width="50" height="50" src="'+item.imgurl+'"/></div> <div style="float:left"> <span style=" pointer-events: none;">'+item.value+' </span> <br/> <span>số lượng: '+ item.qty +'</span> &nbsp;&nbsp;&nbsp;&nbsp; <span> giá: '+  Intl.NumberFormat('en-US').format(item.price)+'</div></div>' )
            .append('<table style=" border:none; background:none" > <tr><td>'
            +'<span   style="line-height:220%">'+ item.value +'</span></td></tr></table>')
            .appendTo(ul);
        };;
    //////////end product search /////////////////////////

  
</script>
@endsection

 