<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Invoice</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@100;300&display=swap" rel="stylesheet">
    <style type="text/css">
        body {
            font-family: proxima_nova,'Open Sans','Lucida Grande','Segoe UI',Arial,Verdana,'Lucida Sans Unicode',Tahoma,'Sans Serif';
        }

        .wrapper {
            width:  50%;
            margin-left: auto;
            margin-right: auto;
            border:  1px solid #ccc;
            border-radius: 4px;
            padding: 40px;
        }

        p, h1, h2, h3, h4 {
            margin:  0;
        }

        .plan-details {
            margin-top: 20px;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background-color: #f9f9f9;
        }

        .plan-details h3 {
            color: #1C556C;
        }

        .plan-details ul {
            list-style-type: none;
            padding: 0;
        }

        .plan-details ul li {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        
        <img src="{{ $message->embed(public_path() . '/images/logo.png') }}" height="90px"  width="200px">

        <h2 style="margin: 20px 0; color:  #1C556C;">Dear {{ $data['user']->firstName }}</h2>

        @if($data['chk'])
        <p>Thank you for subscribing to our service. Your subscription payment has been successfully processed.</p>
        @else
        <p>Your subscription payment has been canceled. If you have any questions or concerns, please contact our support team at uniquefleet@gmail.com .</p>
        @endif

        <div class="plan-details">
            <h3>Plan Details:</h3>
            <ul>
                <li><strong>Plan Name:</strong> {{ $data['plan']->title }}</li>
                <li><strong>Amount:</strong> ${{ $data['plan']->price }}</li>
                <li><strong>Interval:</strong> {{ $data['plan']->duration}} </li>
                {{-- <li><strong>Currency:</strong> {{ $data['plan']->currency }}</li> --}}
            </ul>
        </div>

        <p>Thanks</p>
        If you have any questions or concerns, please contact our support team at uniquefleet@gmail.com </p>
        <p>UniqueFleet Team</p>
    </div>
</body>
</html>
