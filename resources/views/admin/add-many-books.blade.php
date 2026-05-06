@extends("adminlte::page")

@section('title', 'Add Book')

@section('plugins.BsCustomFileInput', true)

@section('plugins.Select2', true)

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                @if (session()->has('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <span class="text-white">{!! session('success') !!}</span>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @elseif (session()->has('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <span class="text-white">{{ session('error') }}</span>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                <form action="{{ route('store.many.books') }}" method="POST" class="border p-4 rounded mb-4"
                      enctype="multipart/form-data">
                    @csrf
                    <label for="file">Upload File</label>
                    <x-adminlte-input-file name="file" id="file" igroup-size="md" placeholder="Choose a file...">
                        <x-slot name="prependSlot">
                            <div class="input-group-text bg-lightblue">
                                <i class="fas fa-upload"></i>
                            </div>
                        </x-slot>
                    </x-adminlte-input-file>
                    @error('file')
                    <div class="text-danger">
                        {{ $message }}
                    </div>
                    @enderror
                    <button type="submit" name="addManyBooks" class="btn btn-dark mt-3">Add</button>
                </form>
                <div class="my-2">
                    <label for="filesList">Uploaded Files</label>
                    <x-adminlte-select2 name="filesList" id="filesList" class="form-control bg-white">
                        <option value="" selected>Choose file</option>
                        @foreach ($files as $file)
                            <option
                                value="{{ $file->getPathname() }}">
                                {{ $file->getFilename() }}
                            </option>
                        @endforeach
                    </x-adminlte-select2>
                </div>
                <button type="button" name="startAddingBooks" id="startAddingBooks" class="btn btn-dark mt-3 mb-3">Start
                    adding books
                </button>
                <button type="button" name="startAddingBooks" id="startAddingBooks" class="btn btn-danger mt-3 mb-3" onclick="stopProcess = true">Stop
                    adding books
                </button>

                <div id="urls_count"></div>
            </div>
        </div>
    </div>
@stop
@section('Myjs')
    <script>
        let stopProcess;

        function startAddingBooks() {
            let path = $('#filesList').val();
            if (path !== "") {
                $.ajax({
                    url: "{{ route('start.adding.files') }}",
                    type: "GET",
                    data: {
                        path: path,
                    },
                    success: function (response) {
                        if (response) {
                            $("#urls_count").html("");
                            $("#urls_count").append("<p class='h3'>Total links: " + response.total + "</p>"
                            );
                            if (!response.stop && !stopProcess) {
                                startAddingBooks();
                            } else {
                                $("#urls_count").append("<p class='h3'>Process has been stopped!</p>");
                            }
                        }
                    },
                    error: function (error) {
                        console.log(error);
                    }
                });
            }
        }

        $("#startAddingBooks").on("click", (function (event) {
            stopProcess = false;
            startAddingBooks();
        }));
    </script>
    <script>
        $("#filesList").on("change", (function (event) {
            let path = $('#filesList').val();
            if (path !== "") {
                $.ajax({
                    url: "{{ route('files.urls.count') }}",
                    type: "GET",
                    data: {
                        path: path,
                    },
                    success: function (response) {
                        if (response) {
                            $("#urls_count").html("");
                            $("#urls_count").append("<p class='h3'>Total links: " + response.total + "</p>"
                            );
                        }
                    },
                    error: function (error) {
                        console.log(error);
                    }
                });
            }
        }));
    </script>
@stop
