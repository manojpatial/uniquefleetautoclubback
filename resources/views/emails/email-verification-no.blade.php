<br><br>
<table cellpadding="0" cellspacing="0" style="border-radius:4px; border-collapse: collapse;border:1px #dceaf5 solid" align="center" width="50%">
	<tbody>
		<tr>
			<td style="padding-top: 10px; border-bottom: 1px solid #ccc;" align="center">
				<img height="90px"  src="<?php echo $message->embed(public_path() . '/images/logo.png'); ?>">
			</td>
		</tr>
		<tr>
			<td style="padding: 30px; color:#444; font-size:11pt;">
								
				<p><strong>{{__('Hi')}} {{$data['name']}},</strong></p>
				
				<p>{{__('Thank you for registering for ScoutXtra! After clicking the link below, you will be redirected to your create password page.')}}</p>
				@if(isset($data['password']))
					<p>	{{__('Password:')}} {{$data['password']}}</p><br>
				@endif
				<a href="{{$data['link']}}" target="_blank">{{__('Click her for create password')}}</a>

				
				{{-- <p><small>{{__('Hvis du ikke registrerte deg. ignorer denne e -posten.')}}</small></p> --}}
<!-- 
				<p> Follow us on Facebook </p>
				<p> Follow us on Instagram </p>
				<p> Follow us on Linked-In </p>
				<p> Follow us on Twitter  </p> -->
				
				<p>{{__('Copyright© 2024')}} ScoutXtra.</p>

<p>{{__('Do not reply to this email, as it is not monitored. If you have any questions, please contact us at')}} contact@scoutxtra.com."</p>
			</td>
		</tr>
	</tbody>
</table>