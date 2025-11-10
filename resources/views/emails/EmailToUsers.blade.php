<!DOCTYPE html>
<html>
<head>
    <style>
        /* Embedded CSS for styling */
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background-color: #007BFF;
            color: #fff;
            text-align: center;
            padding: 20px;
        }

        .content {
            background-color: #fff;
            padding: 20px;
        }

        .footer {
            background-color: #007BFF;
            color: #fff;
            text-align: center;
            padding: 10px;
        }

        /* Media queries for responsiveness */
        @media screen and (max-width: 600px) {
            .container {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{$subject}}</h1>
        </div>
        <div class="content">
            {{-- <p>Dear {{$data['email']}},</p> --}}
            <p>Dear User</p>
            <p>Thank you for contacting us.</p>
            <p>{!! $data['content'] !!}</p>
            {{-- <blockquote>[Message Content]</blockquote> --}}
            <p>If you have any further questions or concerns, please don't hesitate to reach out to us.</p>
            <p>Best regards,<br>Unique Fleet Support.</p>
        </div>
        <div class="footer">
            &copy; 2024 CodeGenio.
        </div>
    </div>
</body>
</html>
