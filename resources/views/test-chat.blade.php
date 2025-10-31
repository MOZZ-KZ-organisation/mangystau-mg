<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Тест Поддержки</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://js.pusher.com/7.0/pusher.min.js"></script>
</head>
<body>
    <div class="container">
        <h1>Чат с поддержкой</h1>
        <ul id="messages" class="list-group">
            <!-- Новые сообщения будут добавляться сюда -->
        </ul>
    </div>

    <script>
        Pusher.logToConsole = true;
        const pusher = new Pusher('{{ env('PUSHER_APP_KEY') }}', {
            cluster: '{{ env('PUSHER_APP_CLUSTER') }}'
        });

        // Подключение к каналу и прослушивание события
        const channel = pusher.subscribe(`chat.${chatID}`);
        channel.bind('support-message-sent', function(data) {
            const messageList = document.getElementById('messages');
                const newMessage = document.createElement('li');
                newMessage.classList.add('list-group-item');
                newMessage.innerText = `${data.created_at} | ${data.sender_name}: ${data.message}`;
                messageList.prepend(newMessage);
        });
    </script>
</body>
</html>
