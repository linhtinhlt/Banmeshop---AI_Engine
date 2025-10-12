@extends('backend.layouts.master')
@section('content')

<div class = 'content'>
@include('backend.layouts.notification')
    <div class="intro-y flex items-center mt-8">
        <h2 class="text-lg font-medium mr-auto">
            Điều chỉnh khách hàng
        </h2>
    </div>
    <div class="grid grid-cols-12 gap-12 mt-5">
        <div class="intro-y col-span-12 lg:col-span-12">
             <!-- BEGIN: Form Layout -->
             <form method="post" action="{{route('invoiceout.updateuser')}}">
                @csrf
                
                <input type = "hidden" name="customer_id" value = "{{$customer->id}}" />
                <input type = "hidden" name="invoice_id" value = "{{$invoice->id}}" />
                <div class="intro-y box p-5">
                    <div>
                        <label for="regular-form-1" class="form-label">Tên</label>
                        <input id="title" name="full_name" type="text" value="{{$customer->full_name}}" class="form-control" placeholder="tên">
                    </div>
                    <div class="mt-3">
                        <label for="regular-form-1" class="form-label">Điện thoại</label>
                        <input id="phone" name="phone" type="text"  value="{{$customer->phone}}"  class="form-control" placeholder="điện thoại">
                        <div class="form-help">Kiểm tra lại số điện thoại, thông tin nãy sẽ không được chỉnh sửa sau khi hoàn thành việc thêm mới.</div>
                    </div>

                   
                    <div class="mt-3">
                        <label for="regular-form-1" class="form-label">Địa chỉ</label>
                        <input id="address" name="address" value="{{$customer->address}}"  type="text" class="form-control" >
                    </div>
                      <div class="mt-3">
                        <label for="regular-form-1" class="form-label">Tên cơ quan</label>
                        <input id="taxname" name="taxname" value="{{$customer->taxname}}"  type="text" class="form-control" >
                    </div>
                      <div class="mt-3">
                        <label for="regular-form-1" class="form-label">Địa chỉ cơ quan</label>
                        <input id="taxaddress" name="taxaddress" value="{{$customer->taxaddress}}"  type="text" class="form-control"  >
                    </div>
                      <div class="mt-3">
                        <label for="regular-form-1" class="form-label">Mã số thuế</label>
                        <input id="taxcode" name="taxcode" value="{{$customer->taxcode}}"  type="text" class="form-control"  >
                    </div>
                    
                    <div class="mt-3">
                        
                        <label for="" class="form-label">Mô tả</label>
                       
                        <textarea class="editor"   id="editor1" name="description" >
                            <?php echo $customer->description;?>
                        </textarea>
                    </div>
                   
                    
                    
                    <div class="mt-3">
                        <div class="flex flex-col sm:flex-row items-center">
                            <label style="min-width:70px  " class="form-select-label"  for="status">Tình trạng</label>
                           
                            <select name="status" class="form-select mt-2 sm:mr-2"   >
                              
                                <option value ="active" {{$customer->status=='active'?'selected':''}}>Active</option>
                                <option value = "inactive" {{$customer->status =='inactive'?'selected':''}}>Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3">
                        @if($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>    {{$error}} </li>
                                    @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>
                    <div class="text-right mt-5">
                        <button type="submit" class="btn btn-primary w-24">Lưu</button>
                    </div>
                </div>
            </form>
           <!-- end form -->
             
        </div>
    </div>
</div>
@endsection

@section ('scripts')


 
<script src="{{asset('js/js/ckeditor.js')}}"></script>
<script>
     
        // CKSource.Editor
        ClassicEditor.create( document.querySelector( '#editor1' ), 
        {
            ckfinder: {
                uploadUrl: '{{route("upload.ckeditor")."?_token=".csrf_token()}}'
                }
            
                ,
                mediaEmbed: {previewsInData: true}
        })

        .then( editor => {
            console.log( editor );
        })
        .catch( error => {
            console.error( error );
        })

</script>
@endsection