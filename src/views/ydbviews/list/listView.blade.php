@extends('yarm::layouts.app')


@section('content')

    <div class="row">
        <div class="col-md-9">
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <input type="text" name="search" id="search" class="form-control"/>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-bordered">
            <thead>
            <tr>
                <th width="10%" class="sorting" data-sorting_type="asc" data-column_name="serial"
                    style="cursor: pointer">@lang('Serial') <span id="serial_icon"></span></th>
                <th width="10%" class="sorting" data-sorting_type="asc" data-column_name="author"
                    style="cursor: pointer">@lang('Author') <span id="author_icon"></span></th>
                <th width="40%">@lang('Title')</th>
                <th width="10%">@lang('Publisher')</th>
                <th width="10%">@lang('Year')</th>
            </tr>
            </thead>
            <tbody>
            @include('inc.listView_data')
            </tbody>
        </table>
        <input type="hidden" name="hidden_page" id="hidden_page" value="1"/>
        <input type="hidden" name="hidden_column_name" id="hidden_column_name" value="serial"/>
        <input type="hidden" name="hidden_sort_type" id="hidden_sort_type" value="asc"/>
    </div>

@endsection
