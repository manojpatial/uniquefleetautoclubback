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
    </style>
</head>
<body>
	<div class="wrapper">
		
		<img src="<?php echo $message->embed(public_path() . '/images/logo.png'); ?>" height="90px"  width="200px">

		<h2 style="margin: 20px 0; color:  #1C556C;">Dear {{$data->firstName}}</h2>
		<h2 style="margin: 20px 0; color:  #1C556C;">Welcome to UniqueFleet </h2>
		<p>Thanks for joining us as.</p>
		<br />
		<p>You can now login and perform your desired operations.</p>
		<br />
		<p>If you have any query contact us at support@mail.com</p>
		<br />

        <p>Thanks,</p>
        <p>UniqueFleet Team</p>
	</div>
</body>
</html>