@extends('yarm::layouts.app')


@section('content')

    <div class="w-100">
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead>
                <tr>
                    <th width="45%" class="sorting" data-sorting_type="asc" data-column_name="serial" style="cursor: pointer">@lang('Refs') <span id="serial_icon"></span></th>
                    <th width="45%" class="sorting" data-sorting_type="asc" data-column_name="author" style="cursor: pointer">@lang('Possible duplicates') <span id="author_icon"></span></th>
                    <th width="10%" class="sorting" data-sorting_type="asc" data-column_name="author" style="cursor: pointer">@lang('Actions') <span id="author_icon"></span></th>

                </tr>
                </thead>
                <tbody>
                @foreach($rows as $row)
                    <tr>
                    <td>{{$row->author}} </td>
                    <td></td>
                    <td>
                        <a  class="btn text-dark" href=""  data-toggle="tooltip" data-placement="top" title="Compare records">
                            <i class="fa-solid fa-code-compare"></i></a>
                        <a onclick="" id="" class="btn-delete text-danger"  data-toggle="tooltip" data-placement="top" title="Not duplicates">
                            <i class="fa-solid fa-ban"></i></a>
                    </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <input type="hidden" name="hidden_page" id="hidden_page" value="1" />
            <input type="hidden" name="hidden_column_name" id="hidden_column_name" value="serial" />
            <input type="hidden" name="hidden_sort_type" id="hidden_sort_type" value="asc" />
        </div>
    </div>

@endsection
