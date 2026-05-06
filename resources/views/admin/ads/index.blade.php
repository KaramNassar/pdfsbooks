@extends("adminlte::page")

@section('title', 'Ads')

@section('content')

    <div class="col-12 p-3">
        <div class="col-12 col-lg-12 p-0 main-box">

            @php
                $heads = ['id', 'Title', 'Description', ['label' => 'Actions', 'no-export' => true, 'width' => 1]];

                $data = [];
                    foreach ($ads as $ad) {
                        $btnEdit =
                            '<a class="btn btn-xs btn-default text-primary mx-1 shadow" title="Edit" href="' .
                            route('update.advertisement', $ad->id) .
                            '"
                            target="_blank">
                            <i class="fa fa-lg fa-fw fa-pen"></i>
                            </a>';
                        $recored = [$ad->id, $ad->title, $ad->description,   '<nobr>' . $btnEdit . '</nobr>'];
                        array_push($data, $recored);
                    }
                $config = [
                    'data' => $data,
                    'order' => [[0, 'asc']],
                    'columns' => [null, null, null, ['orderable' => false]],
                ];
            @endphp

            <div class="py-5">
                <x-adminlte-datatable id="table2" :heads="$heads" head-theme="light" :config="$config" class="mb-5"
                                      striped hoverable bordered compressed/>
            </div>
@endsection
