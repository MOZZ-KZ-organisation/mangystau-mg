@extends('voyager::master')
@section('content')
@php
    $dataTypeRows = $dataType->{(isset($dataTypeContent->id) ? 'editRows' : 'addRows')} ?? [];
@endphp
<div class="page-content edit-add container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-bordered">
                <form role="form"
                      class="form-edit-add"
                      action="@if(isset($dataTypeContent->id)){{ route('voyager.posts.update', $dataTypeContent->id) }}@else{{ route('voyager.posts.store') }}@endif"
                      method="POST" enctype="multipart/form-data">
                    @csrf
                    @if(isset($dataTypeContent->id))
                        {{ method_field("PUT") }}
                    @endif
                    <div class="panel-body">
                        @foreach($dataTypeRows as $row)
                            @php
                                $fieldValue = $dataTypeContent->{$row->field} ?? '';
                            @endphp
                            <div class="form-group">
                                <label for="{{ $row->field }}">{{ $row->display_name }}</label>
                                @if($row->type == 'text')
                                    <input type="text"
                                           class="form-control"
                                           name="{{ $row->field }}"
                                           value="{{ old($row->field, $fieldValue) }}">
                                @elseif($row->type == 'text_area')
                                    <textarea class="form-control"
                                              name="{{ $row->field }}"
                                              rows="5">{{ old($row->field, $fieldValue) }}</textarea>
                                @elseif($row->type == 'timestamp')
                                    <input type="datetime-local"
                                           class="form-control"
                                           name="{{ $row->field }}"
                                           value="{{ old($row->field, optional($dataTypeContent->{$row->field})->format('Y-m-d\TH:i')) }}">
                                @else
                                    <input type="text"
                                           class="form-control"
                                           name="{{ $row->field }}"
                                           value="{{ old($row->field, $fieldValue) }}">
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="panel-footer">
                        <button type="submit" class="btn btn-primary save">
                            <i class="voyager-check"></i> Сохранить
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@stop