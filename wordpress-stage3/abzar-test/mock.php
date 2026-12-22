<?php
// فقط برای سایت آزمایشی: این فایل را در wp-content/mu-plugins بگذارید.
// پنل پیامک و ایمیل ساختگی؛ هیچ درخواستی بیرون نمی‌رود.
add_filter('pre_http_request',function($p,$a,$u){
 $k=null; if(str_contains($u,'kavenegar'))$k='sms'; if(str_contains($u,'payamak-panel.com'))$k='mp'; if(!$k)return $p;
 $m=@json_decode(@file_get_contents('/tmp/mpmock.json'),true)?:[];
 file_put_contents('/tmp/'.$k.'-'.DB_NAME.'.jsonl',json_encode(['url'=>$u,'method'=>$a['method'],'body'=>$a['body'],'sslverify'=>$a['sslverify'],'t'=>microtime(true)])."\n",FILE_APPEND|LOCK_EX);
 $r=fn($b,$c=200)=>['response'=>['code'=>$c,'message'=>''],'body'=>is_string($b)?$b:json_encode($b),'headers'=>[],'cookies'=>[]];
 if($k==='sms')return file_exists('/tmp/smsfail')?$r(['return'=>['status'=>418,'message'=>'fail '.$a['body']['token'].' '.$a['body']['receptor']]],418):$r(['return'=>['status'=>200]]);
 if(!empty($m['sleep']))usleep((int)($m['sleep']*1e6));
 if(!empty($m['wperr']))return new WP_Error('http_request_failed',$m['wperr']);
 if(!empty($m['http']))return $r('<html>x</html>',$m['http']);
 if(!empty($m['raw']))return $r($m['raw']);
 if(str_ends_with($u,'GetCredit'))return isset($m['code'])?$r(['Value'=>'0','RetStatus'=>$m['code'],'StrRetStatus'=>'x']):$r(['Value'=>'1234.7','RetStatus'=>1,'StrRetStatus'=>'Ok']);
 return isset($m['code'])?$r(['Value'=>(string)$m['code'],'RetStatus'=>35,'StrRetStatus'=>'InvalidData']):$r('{"Value":"'.random_int(1000000000,9999999999).random_int(100000000,999999999).'","RetStatus":1,"StrRetStatus":"Ok"}');
},10,3);
add_filter('pre_wp_mail',function($p,$a){file_put_contents('/tmp/mail-'.DB_NAME.'.jsonl',json_encode($a)."\n",FILE_APPEND|LOCK_EX);return true;},10,2);
