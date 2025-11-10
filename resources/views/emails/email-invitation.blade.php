<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ScoutXtra Invitation</title>
    <style>
        /* Define your styles here */
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
        }
        .container {
            width: 80%;
            margin: 0 auto;
        }
        .email-header {
            background-color: #fff;
            border-radius: 4px;
            border: 1px solid #dceaf5;
            margin-bottom: 20px;
            text-align: center;
            padding: 20px 0;
        }
        .email-body {
            background-color: #fff;
            border-radius: 4px;
            border: 1px solid #dceaf5;
            padding: 30px;
            color: #444;
            font-size: 14px;
        }
        .email-footer {
            text-align: center;
            margin-top: 20px;
            color: #888;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #3498db;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
        }
        .button:hover {
            background-color: #2980b9;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="email-header">
            <img src="{{ $message->embed(public_path('images/logo.png')) }}" alt="ScoutXtra Logo" height="90px" style="max-width: 200px;">
        </div>
        <div class="email-body">
            <p><strong>Hello, {{ $data['name'] }},</strong></p>
            <p>Thank you for signing up to UniqueFleet! By clicking the button below, you will be directed to set up your password.</p>
            @isset($data['password'])
                <p>Your Default Password:</p>
                <p><strong>Password: {{ $data['password'] }}</strong></p><br>
            @endisset
            <a class="button" href="{{ $data['link'] }}" target="_blank">Verify Your Account</a>
            <p><small>If you did not sign up, please ignore this email.</small></p>
            <p>&copy; {{ date('Y') }} UniqueFleet</p>
            <p>Please do not reply to this email, as it is not monitored. If you have any questions, contact us at contact@uniquefleet.com.</p>
        </div>
        <div class="email-footer">
            <!-- Social media links or additional information can be added here -->
        </div>
    </div>
</body>
</html>
