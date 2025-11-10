<br><br>
<table cellpadding="0" cellspacing="0" style="border-radius:4px; border-collapse: collapse;border:1px #dceaf5 solid" align="center" width="50%">
	<tbody>
		<tr>
			<td style="padding-top: 10px; width: 200px; border-bottom: 1px solid #ccc;" align="center">
				<img height="90px" src="<?php echo $message->embed(public_path() . '/images/logo.png'); ?>">
			</td>
		</tr>
		<tr>
			<td style="padding: 30px; color:#444; font-size:11pt;">
								
				<p><strong>{{__('Hi')}} {{$data['name']}},</strong></p>
				
				<p>{{__('Thankyou for signing up to UniqueFleet! After clicking on the below link, you will be delivered to your profile page. ')}}</p>
				{{-- @if(isset($data['code']))

					<p>	{{__('Code:')}} {{$data['code']}}</p><br>
				@endif --}}
				
				@if(isset($data['password']))
					<p>	{{__('Password:')}} {{$data['password']}}</p><br>
				@endif
				<a href="{{$data['link']}}" target="_blank">{{__('Click here to Verify')}}</a>

				
				<p><small>{{__('If you did not signup. please ignore this email.')}}</small></p>
<!-- 
				<p> Follow us on Facebook </p>
				<p> Follow us on Instagram </p>
				<p> Follow us on Linked-In </p>
				<p> Follow us on Twitter  </p> -->
				
				<p>{{__('Copyright©  2021')}} UniqueFleet</p>
				<p>{{__('Please do not reply to this email, as it is not monitored.  Should you have any questions, please contact us on')}} contact@uniquefleet.com."</p>
			</td>
		</tr>
	</tbody>
</table>