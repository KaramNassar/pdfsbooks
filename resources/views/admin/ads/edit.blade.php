@extends("adminlte::page")

@section('title', 'Ads-edit')

@section('content')
    <div class="col-12 py-0 px-3 row">
        <div class="col-12  pt-4" style="background: #fff;min-height: 80vh">
            <div class="col-12 px-3">
                <h3>Update {{ $ad->title }} Advertisement</h3>
            </div>
            <div class="col-12 px-3 mt-3">
                <h4 class="text-success">Notes:</h4>
                <p>Desktop and Mobile Ads <span class="text-danger">Height</span> should be less than or equal to <span
                        class="font-weight-bold">250px</span></p>
                <p>Mobile Ads <span class="text-danger">Width</span> should be less than or equal to <span
                        class="font-weight-bold">350px</span></p>
                <p>Book Ads <span class="text-danger">Width</span> should be less than or equal to <span
                        class="font-weight-bold">300px</span></p>
                <p>Book Ads <span class="text-danger">Height</span> should be less than or equal to <span
                        class="font-weight-bold">570px</span></p>
            </div>
            @if (session()->has('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <span class="text-white">{{ session('success') }}</span>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @elseif (session()->has('failed'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <span class="text-white">{{ session('failed') }}</span>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif
            <div class="col-12 col-lg-9 py-5">
                <form class="col-12" method="POST" action="{{ route('update.advertisement', $ad->id) }}"
                      enctype="multipart/form-data">
                    @csrf
                    <div class="my-2">
                        <label for="code">Code</label>
                        <textarea id="code" type="text" class="form-control"
                                  name="code">{{ old('code',$ad->code) }}</textarea>
                    </div>
                    <div class="my-2">
                        <label for="description">Description</label>
                        <input id="description" type="text" class="form-control" name="description"
                               value="{{ old('description',$ad->description) }}">
                    </div>

                    <button type="submit" class="btn btn-primary mt-3" name="addForm">Update</button>
                </form>

            </div>

        </div>
    </div>
@endsection
