@extends('voyager::master')
@section('content')
    <div class="page-content container" style="max-width:700px;">
        <h3 style="margin-bottom:25px;">
            Чат с пользователем: {{ $dataTypeContent->user->name ?? 'Без имени' }}
        </h3>
        <div class="panel" style="border-radius:10px;">
            <div class="panel-body" style="padding:0; background:#fff; border-radius:10px;">
                <div id="messages" style="height:400px; overflow-y:auto; padding:15px 20px; border-bottom:1px solid #ececec;">
                    @foreach($dataTypeContent->messages()->orderBy('id')->get() as $msg)
                        @php
                            $isAdmin = $msg->user_id != $dataTypeContent->user_id; // вот так
                        @endphp
                        <div style="margin-bottom:15px; display:flex; {{ $isAdmin ? 'justify-content:flex-end;' : '' }}">
                            <div style="
                                max-width:70%;
                                padding:10px 14px;
                                border-radius:10px;
                                background:{{ $isAdmin ? '#e3ffd9' : '#f3f3f3' }};
                            ">
                                <div style="white-space:pre-wrap; overflow-wrap:anywhere;">{{ $msg->body }}</div>
                                <div style="font-size:11px; color:#888; margin-top:4px; text-align:right;">
                                    {{ $msg->created_at->format('d.m.Y H:i') }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('admin.support-threads.send', $dataTypeContent->id) }}" style="padding:15px 20px;">
                    @csrf
                    <div class="input-group" style="display: flex; align-items:center; gap: 10px;">
                        <input type="text" class="form-control" name="body" placeholder="Написать сообщение..." maxlength="1000" required>
                        <span class="input-group-btn" style="width:auto;">
                            <button class="btn btn-success" style="padding-left:20px; padding-right:20px">Отправить</button>
                        </span>
                    </div>
                </form>
                <script>
                    const messages = document.getElementById('messages');
                    messages.scrollTop = messages.scrollHeight;
                </script>
            </div>
        </div>
    </div>
@endsection