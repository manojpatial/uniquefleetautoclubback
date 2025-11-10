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
        	width:  60%;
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
		
		<img src="<?php echo $message->embed(public_path() . '/images/logo.png'); ?>" width="40%" height="90px"
        style="margin-bottom: 20px;">
        <br /><br />
        <h2>Dear {{$data->first_name}} {{$data->last_name}} </h2>
        <br /><br />

		<p>your password has been  changed successfully.</p>
		<br /> 
	    <p>please review below information.</p>
	    <p>Email :{{$data->email}}</p>
	    <p>Password : {{$new_password}}</p>

        <br /><br />
        <p>If you have any query contact us at support@uniquefleet.com</p>
        <br /><br />

        <p>Thanks,</p>
        <p>Team, UniqueFleet</p>
	</div>
</body>
</html>