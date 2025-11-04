@extends('voyager::master')
@section('content')
    <div class="page-content read container-fluid">
        <div class="row">
            <div class="col-md-12">
                <h3>Чат с пользователем: {{ $dataTypeContent->user->name ?? 'Без имени' }}</h3>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12" style="max-height:400px; overflow-y:auto; border:1px solid #ddd; padding:10px; border-radius:6px">
                @foreach($dataTypeContent->messages()->orderBy('id')->get() as $msg)
                    <div style="margin-bottom:10px; {{ $msg->user_id ? '' : 'text-align:right;' }}">
                        <div style="display:inline-block; padding:8px 12px; background:#f3f3f3; border-radius:6px;">
                            {{ $msg->body }}
                        </div>
                        <div style="font-size:11px; color:#888;">
                            {{ $msg->created_at->format('d.m.Y H:i') }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <br>
        <form method="POST" action="{{ route('admin.support-threads.send', $dataTypeContent->id) }}">
            @csrf
            <div class="row">
                <div class="col-md-10">
                    <input type="text" class="form-control" name="body" placeholder="Написать сообщение..." required>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-success btn-block">Отправить</button>
                </div>
            </div>
        </form>
    </div>
@endsection