@extends('backend.layouts.master')
@section('content')
<div class="content">
    <div class="intro-y flex flex-col sm:flex-row items-center mt-8">
        <h2 class="text-lg font-medium mr-auto">
            Thêm thông tin hoá đơn
        </h2>
        
    </div>
    <div class="intro-y grid grid-cols-12 gap-5 mt-5">
        <div class="col-span-12 lg:col-span-4">
            <form method="post" action="{{route('warehousein.savestoreinvoice')}}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" value="{{$wi->id}}" name = "id"/>
                <div class="mt-3"> 
                    <label style="min-width:50px text-danger " class="form-select-label" for="">
                    Số serial:
                    </label>
                    <input type="text" name='serial'  value="{{$wi->serial??""}}"
                    class="form-control py-3 mt-2 " placeholder="">
                </div> 
                <div class="mt-3"> 
                    <label style="min-width:50px text-danger " class="form-select-label" for="">
                    Số hoá đơn:
                    </label>
                    <input type="text" name='inv_number'   value='{{$wi->inv_number??""}} '
                    class="form-control py-3 mt-2 " placeholder="">
                </div> 
                <div class="mt-3"> 
                    <label style="min-width:50px text-danger " class="form-select-label" for="">
                        file pdf hoá đơn:
                    </label>
                    <input type="file" name='file_pdf'   
                    class="form-control py-3 mt-2 " placeholder="">
                    <a href="{{$wi->pdf_url??""}}">{{$wi->pdf_url??""}}</a>
                </div>
                <div class="text-right mt-5">
                    <button type="submit" class="btn btn-primary w-24">Lưu</button>
                </div>
            </div>
        </form>
    </div>
</div>
                 
@endsection
@section ('scripts')
 
@endsection