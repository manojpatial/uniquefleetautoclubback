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
			/*font-family: 'Lato', sans-serif;*/
			font-family: proxima_nova,'Open Sans','Lucida Grande','Segoe UI',Arial,Verdana,'Lucida Sans Unicode',Tahoma,'Sans Serif';
		}

        .wrapper {
        	width:  40%;
        	margin-left: auto;
        	margin-right: auto;
        	border:  1px solid #ccc;
        	border-radius: 4px;
        	padding: 40px;
        }

        p, h1, h2, h3, h4 {
        	margin:  0;
        }
    </style>
</head>
<body>
	<div class="wrapper">
		
		<img src="<?php echo $message->embed(public_path() . '/images/logo.png'); ?>" height="90px" width="80px">
		
		<!-- <h1 style="margin: 20px 0; color:#1C556C;"></h1> -->

		<h2> {{'Reset your password'}} </h2>						
		<p> 
            Please visit the link given below to reset your password. Please note that the link is valid for next 24 hours only. </p>
        <br />
        <p>{{$data['name']}}</p>
        <br />
		<p>{!! $custom_message !!}</p>

        <br /><br />
        <p>If you have any query, Please contact us at admin@uniquefleet.com</p>
        <br /><br />

        <p>Thanks,</p>
        <p>UniqueFleet Team</p>
	</div>
</body>
</html>