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
		
		<img src="<?php echo $message->embed(public_path() . '/images/logo.png'); ?>" height="90px" width="120px">

		<h2 style="margin: 20px 0; color:  #1C556C;"> {{$data->first_name}}</h2>
		<h2 style="margin: 20px 0; color:  #1C556C;">Velkommen til Nabolager</h2>
		<p>Takk for at du ble med oss som.</p>
		<br />
		<p>Du kan nå logge inn og utføre ønsket operasjon.</p>
		<br />
		<p>Kontakt oss på support@mail.com hvis du har spørsmål</p>
		<br />

        <p>Takk,</p>
        <p>Nabolager Team</p>
	</div>
</body>
</html>